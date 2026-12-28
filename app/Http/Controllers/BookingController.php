<?php

namespace App\Http\Controllers;

use App\Exceptions\SlotUnavailableException;
use App\Models\Booking;
use App\Models\JadwalSlot;
use App\Models\Lapangan;
use App\Models\PengaturanSistem;
use App\Services\BookingService;
use App\Services\SlotGeneratorService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class BookingController extends Controller
{
    public function __construct(
        private readonly BookingService $bookingService,
        private readonly SlotGeneratorService $slotGenerator,
    ) {}

    public function index(Request $request)
    {
        $lapangans = Lapangan::query()
            ->where('status', Lapangan::STATUS_AKTIF)
            ->orderBy('id_lapangan')
            ->get();

        $selectedLapanganId = (int) ($request->query('lapangan_id') ?: ($lapangans->first()?->id_lapangan ?? 0));
        $selectedLapangan = $lapangans->firstWhere('id_lapangan', $selectedLapanganId) ?? $lapangans->first();

        $rawDate = (string) $request->query('tanggal', Carbon::today()->format('Y-m-d'));
        try {
            $selectedDate = Carbon::parse($rawDate)->format('Y-m-d');
        } catch (\Throwable) {
            $selectedDate = Carbon::today()->format('Y-m-d');
        }

        $isPastDate = Carbon::parse($selectedDate)->lt(Carbon::today());
        $slots = collect();

        if ($selectedLapangan && ! $isPastDate) {
            $slots = JadwalSlot::query()
                ->where('id_lapangan', $selectedLapangan->id_lapangan)
                ->whereDate('tanggal', $selectedDate)
                ->orderBy('jam_mulai')
                ->get();

            // Auto-generate slots for upcoming dates within 30 days if none exist yet
            if ($slots->isEmpty() && Carbon::parse($selectedDate)->lte(Carbon::today()->addDays(30))) {
                $this->slotGenerator->generateForDateRange(
                    $selectedLapangan,
                    Carbon::parse($selectedDate),
                    Carbon::parse($selectedDate)
                );

                $slots = JadwalSlot::query()
                    ->where('id_lapangan', $selectedLapangan->id_lapangan)
                    ->whereDate('tanggal', $selectedDate)
                    ->orderBy('jam_mulai')
                    ->get();
            }
        }

        $preselectedIds = collect(explode(',', (string) $request->query('slot_ids', '')))
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->values()
            ->all();

        if ($request->filled('slot_id') && ! in_array((int) $request->query('slot_id'), $preselectedIds, true)) {
            $preselectedIds[] = (int) $request->query('slot_id');
        }

        return view('customer.booking-slots', [
            'lapangans' => $lapangans,
            'selectedLapangan' => $selectedLapangan,
            'selectedDate' => $selectedDate,
            'isPastDate' => $isPastDate,
            'slots' => $slots,
            'preselectedIds' => $preselectedIds,
            'holdMinutes' => PengaturanSistem::getValue('batas_waktu_bayar_menit', 15),
        ]);
    }

    public function form(Request $request)
    {
        $slotIds = collect($request->input('slot_ids', []))
            ->when(is_string($request->query('slot_ids')), fn ($c) => $c->merge(explode(',', (string) $request->query('slot_ids'))))
            ->map(fn ($id) => (int) $id)
            ->filter(fn (int $id) => $id > 0)
            ->unique()
            ->sort()
            ->values();

        if ($slotIds->isEmpty()) {
            return redirect()->route('booking.index')
                ->with('error', 'Silakan pilih minimal satu slot waktu yang tersedia terlebih dahulu.');
        }

        $slots = JadwalSlot::query()
            ->with('lapangan')
            ->whereIn('id_slot', $slotIds->all())
            ->orderBy('jam_mulai')
            ->get();

        if ($slots->count() !== $slotIds->count()
            || $slots->contains(fn (JadwalSlot $s) => ! $s->isAvailable() || $s->startDateTime()->lte(now()))) {
            return redirect()->route('booking.index', [
                'tanggal' => $slots->first()?->tanggal?->format('Y-m-d') ?? Carbon::today()->format('Y-m-d'),
                'lapangan_id' => $slots->first()?->id_lapangan,
            ])->with('error', 'Maaf, salah satu slot yang Anda pilih baru saja terisi atau sudah lewat. Silakan pilih waktu lain.');
        }

        return view('customer.booking-form', [
            'slots' => $slots,
            'lapangan' => $slots->first()->lapangan,
            'totalHarga' => $slots->sum(fn (JadwalSlot $s) => (float) $s->harga_slot),
            'holdMinutes' => PengaturanSistem::getValue('batas_waktu_bayar_menit', 15),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'slot_ids' => ['required', 'array', 'min:1'],
            'slot_ids.*' => ['integer', 'distinct'],
            'nama_pelanggan' => ['required', 'string', 'min:2', 'max:100'],
            'no_telepon' => ['required', 'string', 'regex:/^[0-9+\-\s]{9,20}$/'],
            'email_pelanggan' => ['nullable', 'email:rfc', 'max:120'],
            'catatan' => ['nullable', 'string', 'max:500'],
        ], [
            'slot_ids.required' => 'Pilih minimal satu slot waktu.',
            'nama_pelanggan.required' => 'Nama lengkap pelanggan wajib diisi.',
            'no_telepon.required' => 'Nomor telepon / WhatsApp wajib diisi.',
            'no_telepon.regex' => 'Format nomor telepon tidak valid (minimal 9 digit angka).',
            'email_pelanggan.email' => 'Format email tidak valid.',
        ]);

        try {
            $booking = $this->bookingService->createBooking($validated);
        } catch (SlotUnavailableException $e) {
            return redirect()->route('booking.index')
                ->withInput()
                ->with('error', $e->getMessage());
        }

        // Remember booking ownership in customer's encrypted browser session
        $owned = collect($request->session()->get('owned_booking_codes', []))
            ->push($booking->kode_booking)
            ->unique()
            ->values()
            ->all();
        $request->session()->put('owned_booking_codes', $owned);

        return redirect()->route('payment.select', $booking->kode_booking)
            ->with('success', "Booking {$booking->kode_booking} berhasil dibuat. Silakan pilih metode pembayaran sebelum batas waktu habis.");
    }

    public function status(Request $request)
    {
        $ownedCodes = collect($request->session()->get('owned_booking_codes', []))->filter()->values()->all();
        $searchCode = strtoupper(trim((string) $request->query('kode_booking', '')));
        $searchPhone = trim((string) $request->query('no_telepon', ''));
        $lookupError = null;
        $searchedBooking = null;

        if ($searchCode !== '') {
            if ($searchPhone === '') {
                $lookupError = 'Masukkan nomor telepon yang digunakan saat booking untuk verifikasi kepemilikan.';
            } else {
                $searchedBooking = $this->bookingService->findVerifiedForCustomer($searchCode, $searchPhone);
                if (! $searchedBooking) {
                    $lookupError = 'Kode booking atau nomor telepon tidak cocok / tidak ditemukan.';
                } else {
                    $owned = collect($ownedCodes)->push($searchedBooking->kode_booking)->unique()->values()->all();
                    $request->session()->put('owned_booking_codes', $owned);
                    $ownedCodes = $owned;
                }
            }
        }

        $bookings = $ownedCodes !== []
            ? Booking::query()
                ->with(['details.slot.lapangan', 'latestPembayaran', 'pembatalanRefund'])
                ->whereIn('kode_booking', $ownedCodes)
                ->latest('id_booking')
                ->get()
            : collect();

        return view('customer.booking-status', [
            'bookings' => $bookings,
            'searchedBooking' => $searchedBooking,
            'searchCode' => $searchCode,
            'searchPhone' => $searchPhone,
            'lookupError' => $lookupError,
            'cancelMinHours' => PengaturanSistem::getValue('batas_pembatalan_jam', 6),
        ]);
    }

    public function show(Request $request, string $kodeBooking)
    {
        $booking = $this->resolveAuthorizedCustomerBooking($request, $kodeBooking);
        if (! $booking) {
            return redirect()->route('booking.status', ['kode_booking' => strtoupper($kodeBooking)])
                ->with('error', 'Untuk menjaga privasi data pelanggan, verifikasi kode booking dan nomor telepon Anda terlebih dahulu.');
        }

        return view('customer.booking-detail', [
            'booking' => $booking,
            'cancelMinHours' => PengaturanSistem::getValue('batas_pembatalan_jam', 6),
        ]);
    }

    public function receipt(Request $request, string $kodeBooking)
    {
        $booking = $this->resolveAuthorizedCustomerBooking($request, $kodeBooking);
        if (! $booking) {
            abort(403, 'Verifikasi kode booking dan nomor telepon diperlukan untuk mengakses bukti booking.');
        }

        return view('customer.booking-receipt', [
            'booking' => $booking,
        ]);
    }

    public static function resolveAuthorizedCustomerBooking(Request $request, string $kodeBooking): ?Booking
    {
        $normalizedCode = strtoupper(trim($kodeBooking));
        $ownedCodes = collect($request->session()->get('owned_booking_codes', []))->all();

        if (! in_array($normalizedCode, $ownedCodes, true)) {
            $phone = (string) ($request->query('no_telepon') ?? $request->input('no_telepon') ?? '');
            if ($phone === '') {
                return null;
            }

            $verified = app(BookingService::class)->findVerifiedForCustomer($normalizedCode, $phone);
            if (! $verified) {
                return null;
            }

            $ownedCodes[] = $verified->kode_booking;
            $request->session()->put('owned_booking_codes', array_values(array_unique($ownedCodes)));

            return $verified;
        }

        return Booking::query()
            ->with(['details.slot.lapangan', 'pembayarans', 'pembatalanRefund', 'riwayatStatuses.actor', 'notifikasis'])
            ->where('kode_booking', $normalizedCode)
            ->first();
    }
}
