<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\JadwalSlot;
use App\Models\PembatalanRefund;
use App\Models\Pembayaran;
use App\Services\BookingService;
use App\Services\ExpirySchedulerService;
use App\Services\Payment\PaymentService;
use App\Services\Payment\SandboxGatewayAdapter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SchedulerAndLatePaymentTest extends TestCase
{
    use RefreshDatabase;

    public function test_scheduler_expires_overdue_booking_releases_slot_and_is_idempotent(): void
    {
        [, $slot1] = $this->seedBaseVenue();
        $booking = app(BookingService::class)->createBooking([
            'slot_ids' => [$slot1->id_slot],
            'nama_pelanggan' => 'Telat Bayar',
            'no_telepon' => '081200001111',
        ]);

        $pembayaran = app(PaymentService::class)->initiatePayment($booking, Pembayaran::METODE_GATEWAY, 'qris');

        // Force both booking deadline and transaction expiry into the past
        $booking->update(['batas_waktu_bayar' => now()->subMinutes(5)]);
        $pembayaran->update(['expired_at' => now()->subMinutes(5)]);

        $scheduler = app(ExpirySchedulerService::class);
        $run1 = $scheduler->processExpiredBookings();
        $this->assertSame(1, $run1['expired']);
        $this->assertSame(Booking::STATUS_EXPIRED, $booking->fresh()->status_booking);
        $this->assertSame(JadwalSlot::STATUS_TERSEDIA, $slot1->fresh()->status_slot);

        // Running scheduler again produces no duplicate effect
        $run2 = $scheduler->processExpiredBookings();
        $this->assertSame(0, $run2['checked']);
        $this->assertSame(0, $run2['expired']);
    }

    public function test_scheduler_retains_booking_if_gateway_still_pending_within_tx_expiry(): void
    {
        [, $slot1] = $this->seedBaseVenue();
        $booking = app(BookingService::class)->createBooking([
            'slot_ids' => [$slot1->id_slot],
            'nama_pelanggan' => 'Pending Tx',
            'no_telepon' => '081200002222',
        ]);

        $pembayaran = app(PaymentService::class)->initiatePayment($booking, Pembayaran::METODE_GATEWAY, 'bca_va');

        // Booking hold passed, but gateway transaction expiry is still future
        $booking->update(['batas_waktu_bayar' => now()->subMinute()]);
        $pembayaran->update(['expired_at' => now()->addHours(2)]);

        $run = app(ExpirySchedulerService::class)->processExpiredBookings();
        $this->assertSame(1, $run['retained_pending']);
        $this->assertSame(Booking::STATUS_SEMENTARA, $booking->fresh()->status_booking);
        $this->assertSame(JadwalSlot::STATUS_DITAHAN, $slot1->fresh()->status_slot);
    }

    public function test_late_payment_when_slot_taken_by_another_customer_marks_anomaly_and_refunds_without_overwriting(): void
    {
        [, $slot1] = $this->seedBaseVenue();
        $bookingService = app(BookingService::class);
        $payService = app(PaymentService::class);
        $sandbox = app(SandboxGatewayAdapter::class);

        // Customer A books & gets expired
        $bookingA = $bookingService->createBooking([
            'slot_ids' => [$slot1->id_slot],
            'nama_pelanggan' => 'Pelanggan A',
            'no_telepon' => '081211110001',
        ]);
        $payA = $payService->initiatePayment($bookingA, Pembayaran::METODE_GATEWAY, 'qris');
        $bookingA->update(['batas_waktu_bayar' => now()->subMinutes(10)]);
        $payA->update(['expired_at' => now()->subMinutes(10)]);
        app(ExpirySchedulerService::class)->processExpiredBookings();

        // Customer B books and pays for the freed slot
        $bookingB = $bookingService->createBooking([
            'slot_ids' => [$slot1->id_slot],
            'nama_pelanggan' => 'Pelanggan B',
            'no_telepon' => '081211110002',
        ]);
        $payB = $payService->initiatePayment($bookingB, Pembayaran::METODE_GATEWAY, 'qris');
        $signedB = $sandbox->buildSignedWebhook($payB, 'SUCCESS', 'EVT-B-OK');
        $this->postJson(route('payment.webhook'), $signedB['payload'], $signedB['headers'])->assertOk();
        $this->assertSame(Booking::STATUS_TERKONFIRMASI, $bookingB->fresh()->status_booking);

        // Now late payment callback arrives for Customer A
        $signedA = $sandbox->buildSignedWebhook($payA, 'SUCCESS', 'EVT-A-LATE');
        $this->postJson(route('payment.webhook'), $signedA['payload'], $signedA['headers'])->assertOk();

        // Customer B's confirmed booking & occupied slot remain untouched!
        $this->assertSame(Booking::STATUS_TERKONFIRMASI, $bookingB->fresh()->status_booking);
        $this->assertSame(JadwalSlot::STATUS_TERISI, $slot1->fresh()->status_slot);

        // Customer A is flagged anomaly and refunded automatically
        $this->assertTrue($payA->fresh()->is_anomali_late_payment);
        $this->assertSame(Pembayaran::STATUS_REFUND, $payA->fresh()->status_pembayaran);
        $this->assertDatabaseHas('pembatalan_refund', [
            'id_booking' => $bookingA->id_booking,
            'metode_refund' => PembatalanRefund::METODE_GATEWAY,
            'status_refund' => PembatalanRefund::REFUND_BERHASIL,
        ]);
    }
}
