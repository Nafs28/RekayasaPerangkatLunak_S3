<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Pembayaran;
use App\Models\User;
use App\Services\BookingService;
use App\Services\Payment\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_application_returns_a_successful_response(): void
    {
        $this->seedBaseVenue();

        $this->get('/')->assertStatus(200)->assertSee('BOOK YOUR GAME.');
        $this->get(route('how-to-book'))->assertStatus(200);
        $this->get(route('about'))->assertStatus(200);
        $this->get(route('booking.index'))->assertStatus(200);
        $this->get(route('booking.status'))->assertStatus(200);
        $this->get(route('login'))->assertStatus(200);
    }

    public function test_receipt_and_manager_csv_export_and_all_portal_pages_render(): void
    {
        [, $slot1] = $this->seedBaseVenue();
        $booking = app(BookingService::class)->createBooking([
            'slot_ids' => [$slot1->id_slot],
            'nama_pelanggan' => 'Receipt User',
            'no_telepon' => '081288887777',
            'email_pelanggan' => 'receipt@example.com',
        ]);
        app(PaymentService::class)->initiatePayment($booking, Pembayaran::METODE_TUNAI, 'tunai');

        // Authorized customer can open booking detail and printable receipt
        $this->withSession(['owned_booking_codes' => [$booking->kode_booking]])
            ->get(route('booking.receipt', $booking->kode_booking))
            ->assertOk()
            ->assertSee($booking->kode_booking)
            ->assertSee('Receipt User');

        // Admin pages render cleanly
        $petugas = User::factory()->create(['role' => User::ROLE_PETUGAS]);
        $this->actingAs($petugas)->get(route('admin.dashboard'))->assertOk();
        $this->actingAs($petugas)->get(route('admin.fields.index'))->assertOk();
        $this->actingAs($petugas)->get(route('admin.bookings.index'))->assertOk();
        $this->actingAs($petugas)->get(route('admin.bookings.show', $booking))->assertOk();
        $this->actingAs($petugas)->get(route('admin.payments.index'))->assertOk();
        $this->actingAs($petugas)->get(route('admin.cancellations.index'))->assertOk();
        $this->actingAs($petugas)->get(route('admin.history.index'))->assertOk();

        // Manager pages and CSV export render cleanly
        $manager = User::factory()->manager()->create();
        $this->actingAs($manager)->get(route('manager.dashboard'))->assertOk();
        $this->actingAs($manager)->get(route('manager.reports'))->assertOk();
        $this->actingAs($manager)->get(route('manager.history'))->assertOk();
        $csv = $this->actingAs($manager)->get(route('manager.reports.export'));
        $csv->assertOk();
        $this->assertStringContainsString('text/csv', (string) $csv->headers->get('content-type'));
    }
}
