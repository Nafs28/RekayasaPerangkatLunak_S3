<?php

namespace Tests\Feature;

use App\Exceptions\SlotUnavailableException;
use App\Models\Booking;
use App\Models\JadwalSlot;
use App\Services\BookingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookingFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_book_single_available_slot_without_login(): void
    {
        [$lapangan, $slot1] = $this->seedBaseVenue();

        $response = $this->post(route('booking.store'), [
            'slot_ids' => [$slot1->id_slot],
            'nama_pelanggan' => 'Rizky Pratama',
            'no_telepon' => '081234567890',
            'email_pelanggan' => 'rizky@example.com',
            'catatan' => 'Tim Garuda FC',
        ]);

        $booking = Booking::query()->first();
        $this->assertNotNull($booking);
        $response->assertRedirect(route('payment.select', $booking->kode_booking));

        $this->assertSame(Booking::STATUS_SEMENTARA, $booking->status_booking);
        $this->assertEquals(150000.0, (float) $booking->total_harga);
        $this->assertSame(JadwalSlot::STATUS_DITAHAN, $slot1->fresh()->status_slot);
        $this->assertDatabaseHas('riwayat_status_booking', [
            'id_booking' => $booking->id_booking,
            'status_sesudah' => Booking::STATUS_SEMENTARA,
        ]);
        $this->assertDatabaseHas('notifikasi_booking', [
            'id_booking' => $booking->id_booking,
            'jenis_event' => 'booking_dibuat',
        ]);
    }

    public function test_multi_slot_booking_and_price_snapshot_are_preserved(): void
    {
        [$lapangan, $slot1, $slot2] = $this->seedBaseVenue();

        $booking = app(BookingService::class)->createBooking([
            'slot_ids' => [$slot1->id_slot, $slot2->id_slot],
            'nama_pelanggan' => 'Multi Slot Team',
            'no_telepon' => '081299990000',
        ]);

        $this->assertCount(2, $booking->details);
        $this->assertEquals(300000.0, (float) $booking->total_harga);

        // Field tariff change later must not affect old booking snapshot
        $lapangan->update(['harga_per_jam' => 220000]);
        $slot1->update(['harga_slot' => 220000]);

        $this->assertEquals(300000.0, (float) $booking->fresh()->total_harga);
        $this->assertEquals(150000.0, (float) $booking->details->first()->harga_slot);
    }

    public function test_cannot_double_book_same_slot_by_two_customers(): void
    {
        [, $slot1] = $this->seedBaseVenue();
        $service = app(BookingService::class);

        $service->createBooking([
            'slot_ids' => [$slot1->id_slot],
            'nama_pelanggan' => 'Pelanggan A',
            'no_telepon' => '081211112222',
        ]);

        $this->expectException(SlotUnavailableException::class);

        $service->createBooking([
            'slot_ids' => [$slot1->id_slot],
            'nama_pelanggan' => 'Pelanggan B',
            'no_telepon' => '081233334444',
        ]);
    }

    public function test_invalid_customer_data_is_rejected_by_server_validation(): void
    {
        [, $slot1] = $this->seedBaseVenue();

        $response = $this->from(route('booking.form', ['slot_ids' => [$slot1->id_slot]]))
            ->post(route('booking.store'), [
                'slot_ids' => [$slot1->id_slot],
                'nama_pelanggan' => '',
                'no_telepon' => 'abc',
                'email_pelanggan' => 'not-an-email',
            ]);

        $response->assertSessionHasErrors(['nama_pelanggan', 'no_telepon', 'email_pelanggan']);
        $this->assertSame(0, Booking::query()->count());
        $this->assertSame(JadwalSlot::STATUS_TERSEDIA, $slot1->fresh()->status_slot);
    }
}
