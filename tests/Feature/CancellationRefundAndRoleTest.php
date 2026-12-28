<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\JadwalSlot;
use App\Models\PembatalanRefund;
use App\Models\Pembayaran;
use App\Models\User;
use App\Services\BookingService;
use App\Services\CancellationRefundService;
use App\Services\Payment\PaymentService;
use App\Services\Payment\SandboxGatewayAdapter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CancellationRefundAndRoleTest extends TestCase
{
    use RefreshDatabase;

    public function test_cancellation_before_payment_releases_slot_with_no_refund(): void
    {
        [, $slot1] = $this->seedBaseVenue();
        $booking = app(BookingService::class)->createBooking([
            'slot_ids' => [$slot1->id_slot],
            'nama_pelanggan' => 'Batal Awal',
            'no_telepon' => '081255550001',
        ]);

        $cancelService = app(CancellationRefundService::class);
        $req = $cancelService->submitRequest($booking, 'Perubahan Jadwal Tim');
        $petugas = User::factory()->create(['role' => User::ROLE_PETUGAS]);

        $processed = $cancelService->approveAndProcessRefund($req, $petugas);

        $this->assertSame(Booking::STATUS_DIBATALKAN, $booking->fresh()->status_booking);
        $this->assertSame(JadwalSlot::STATUS_TERSEDIA, $slot1->fresh()->status_slot);
        $this->assertSame(PembatalanRefund::METODE_TANPA_REFUND, $processed->metode_refund);
        $this->assertEquals(0.0, (float) $processed->nominal_refund);
    }

    public function test_online_and_manual_refund_and_double_refund_prevention(): void
    {
        [, $slot1, $slot2] = $this->seedBaseVenue();
        $bookingService = app(BookingService::class);
        $payService = app(PaymentService::class);
        $cancelService = app(CancellationRefundService::class);
        $petugas = User::factory()->create(['role' => User::ROLE_PETUGAS]);

        // 1. Online payment + online refund
        $b1 = $bookingService->createBooking([
            'slot_ids' => [$slot1->id_slot],
            'nama_pelanggan' => 'Online User',
            'no_telepon' => '081255550002',
        ]);
        $p1 = $payService->initiatePayment($b1, Pembayaran::METODE_GATEWAY, 'qris');
        $signed = app(SandboxGatewayAdapter::class)->buildSignedWebhook($p1, 'SUCCESS', 'EVT-ONL-1');
        $this->postJson(route('payment.webhook'), $signed['payload'], $signed['headers'])->assertOk();

        $req1 = $cancelService->submitRequest($b1, 'Perubahan Jadwal Tim');
        $res1 = $cancelService->approveAndProcessRefund($req1, $petugas);

        $this->assertSame(PembatalanRefund::METODE_GATEWAY, $res1->metode_refund);
        $this->assertSame(PembatalanRefund::REFUND_BERHASIL, $res1->status_refund);
        $this->assertSame(Pembayaran::STATUS_REFUND, $p1->fresh()->status_pembayaran);

        // Processing same refund twice must throw
        try {
            $cancelService->approveAndProcessRefund($res1, $petugas);
            $this->fail('Double refund should have been prevented.');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('ganda', strtolower($e->getMessage()));
        }

        // 2. Manual payment + manual refund
        $b2 = $bookingService->createBooking([
            'slot_ids' => [$slot2->id_slot],
            'nama_pelanggan' => 'Manual User',
            'no_telepon' => '081255550003',
        ]);
        $p2 = $payService->initiatePayment($b2, Pembayaran::METODE_TUNAI, 'tunai');
        $payService->confirmManualPayment($p2, $petugas);

        $req2 = $cancelService->submitRequest($b2, 'Kondisi Darurat');
        $res2 = $cancelService->approveAndProcessRefund($req2, $petugas, ['catatan_refund' => 'Cash dikembalikan di kasir']);

        $this->assertSame(PembatalanRefund::METODE_MANUAL, $res2->metode_refund);
        $this->assertSame(PembatalanRefund::REFUND_BERHASIL, $res2->status_refund);
        $this->assertSame(Pembayaran::STATUS_REFUND, $p2->fresh()->status_pembayaran);
    }

    public function test_cancellation_rejection_and_failed_gateway_refund_and_policy_ineligibility(): void
    {
        [$lapangan, $slot1, $slot2] = $this->seedBaseVenue();
        $bookingService = app(BookingService::class);
        $payService = app(PaymentService::class);
        $cancelService = app(CancellationRefundService::class);
        $petugas = User::factory()->create(['role' => User::ROLE_PETUGAS]);

        // Rejection flow keeps booking confirmed
        $b1 = $bookingService->createBooking([
            'slot_ids' => [$slot1->id_slot],
            'nama_pelanggan' => 'Reject Test',
            'no_telepon' => '081255550004',
        ]);
        $p1 = $payService->initiatePayment($b1, Pembayaran::METODE_TUNAI, 'tunai');
        $payService->confirmManualPayment($p1, $petugas);

        $req1 = $cancelService->submitRequest($b1, 'Ingin ganti jam');
        $rejected = $cancelService->reject($req1, $petugas, 'Mendekati jadwal main');
        $this->assertSame(PembatalanRefund::PERSETUJUAN_DITOLAK, $rejected->status_persetujuan);
        $this->assertSame(Booking::STATUS_TERKONFIRMASI, $b1->fresh()->status_booking);

        // Policy ineligibility (< 6 hours before play)
        $nearSlot = JadwalSlot::query()->create([
            'id_lapangan' => $lapangan->id_lapangan,
            'tanggal' => now()->addHours(2)->format('Y-m-d'),
            'jam_mulai' => now()->addHours(2)->format('H:00:00'),
            'jam_selesai' => now()->addHours(3)->format('H:00:00'),
            'harga_slot' => 150000,
            'status_slot' => JadwalSlot::STATUS_TERSEDIA,
        ]);
        $bNear = $bookingService->createBooking([
            'slot_ids' => [$nearSlot->id_slot],
            'nama_pelanggan' => 'Near Slot',
            'no_telepon' => '081255550005',
        ]);
        $pNear = $payService->initiatePayment($bNear, Pembayaran::METODE_TUNAI, 'tunai');
        $payService->confirmManualPayment($pNear, $petugas);

        $policy = $cancelService->evaluatePolicy($bNear);
        $this->assertFalse($policy['eligible_for_refund']);

        // Failed online refund simulation
        $bFail = $bookingService->createBooking([
            'slot_ids' => [$slot2->id_slot],
            'nama_pelanggan' => 'Fail Refund',
            'no_telepon' => '081255550006',
        ]);
        $pFail = $payService->initiatePayment($bFail, Pembayaran::METODE_GATEWAY, 'qris');
        $signedFail = app(SandboxGatewayAdapter::class)->buildSignedWebhook($pFail, 'SUCCESS', 'EVT-FAIL-REF');
        $this->postJson(route('payment.webhook'), $signedFail['payload'], $signedFail['headers'])->assertOk();

        $reqFail = $cancelService->submitRequest($bFail, '[simulasi-gagal] Gangguan bank');
        $resFail = $cancelService->approveAndProcessRefund($reqFail, $petugas);
        $this->assertSame(PembatalanRefund::REFUND_GAGAL, $resFail->status_refund);
    }

    public function test_role_access_control_inactive_user_and_customer_booking_isolation(): void
    {
        [, $slot1] = $this->seedBaseVenue();
        $booking = app(BookingService::class)->createBooking([
            'slot_ids' => [$slot1->id_slot],
            'nama_pelanggan' => 'Pemilik Asli',
            'no_telepon' => '081299998888',
        ]);

        // Guest accessing customer pages succeeds
        $this->get(route('home'))->assertOk();
        $this->get(route('booking.index'))->assertOk();

        // Guest trying admin or manager dashboards is redirected to login
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
        $this->get(route('manager.dashboard'))->assertRedirect(route('login'));

        // Customer cannot view another customer's booking without verified session / phone
        $this->get(route('booking.show', $booking->kode_booking))
            ->assertRedirect(route('booking.status', ['kode_booking' => $booking->kode_booking]));

        // Verification with wrong phone fails
        $this->get(route('booking.status', [
            'kode_booking' => $booking->kode_booking,
            'no_telepon' => '081100000000',
        ]))->assertSee('tidak cocok');

        // Verification with matching phone succeeds
        $this->get(route('booking.status', [
            'kode_booking' => $booking->kode_booking,
            'no_telepon' => '0812-9999-8888',
        ]))->assertOk()->assertSee($booking->kode_booking);

        // Inactive user cannot login
        $inactive = User::factory()->inactive()->create(['email' => 'nonaktif@blpfutsal.id']);
        $this->post(route('login.submit'), [
            'email' => $inactive->email,
            'password' => 'password123',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();

        // Manager can access manager reports, NOT admin routes (403)
        $manager = User::factory()->manager()->create();
        $this->actingAs($manager)->get(route('manager.dashboard'))->assertOk();
        $this->actingAs($manager)->get(route('manager.reports'))->assertOk();
        $this->actingAs($manager)->get(route('admin.dashboard'))->assertForbidden();

        // Admin/Petugas can access admin dashboard, NOT manager portal (403)
        $admin = User::factory()->create(['role' => User::ROLE_PETUGAS]);
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();
        $this->actingAs($admin)->get(route('manager.dashboard'))->assertForbidden();
    }
}
