<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\JadwalSlot;
use App\Models\LogWebhookPembayaran;
use App\Models\Pembayaran;
use App\Models\User;
use App\Services\BookingService;
use App\Services\Payment\PaymentService;
use App\Services\Payment\SandboxGatewayAdapter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PaymentAndWebhookTest extends TestCase
{
    use RefreshDatabase;

    public function test_online_payment_webhook_valid_confirms_booking_and_ignores_duplicate_event(): void
    {
        [, $slot1] = $this->seedBaseVenue();
        $booking = app(BookingService::class)->createBooking([
            'slot_ids' => [$slot1->id_slot],
            'nama_pelanggan' => 'Rizky',
            'no_telepon' => '081234567890',
        ]);

        $pembayaran = app(PaymentService::class)->initiatePayment($booking, Pembayaran::METODE_GATEWAY, 'qris');
        $signed = app(SandboxGatewayAdapter::class)->buildSignedWebhook($pembayaran, 'SUCCESS', 'EVT-TEST-001');

        // First valid callback
        $res1 = $this->postJson(route('payment.webhook'), $signed['payload'], $signed['headers']);
        $res1->assertOk()->assertJson(['status_pembayaran' => Pembayaran::STATUS_LUNAS]);

        $this->assertSame(Booking::STATUS_TERKONFIRMASI, $booking->fresh()->status_booking);
        $this->assertSame(JadwalSlot::STATUS_TERISI, $slot1->fresh()->status_slot);

        // Duplicate event_id callback must be ignored idempotently
        $res2 = $this->postJson(route('payment.webhook'), $signed['payload'], $signed['headers']);
        $res2->assertOk()->assertJson(['duplicate' => true]);

        $this->assertSame(1, LogWebhookPembayaran::query()->where('event_id', 'EVT-TEST-001')->count());
    }

    public function test_invalid_webhook_signature_is_rejected_without_locking_event_id(): void
    {
        [, $slot1] = $this->seedBaseVenue();
        $booking = app(BookingService::class)->createBooking([
            'slot_ids' => [$slot1->id_slot],
            'nama_pelanggan' => 'Rizky',
            'no_telepon' => '081234567890',
        ]);

        $pembayaran = app(PaymentService::class)->initiatePayment($booking, Pembayaran::METODE_GATEWAY, 'qris');
        $signed = app(SandboxGatewayAdapter::class)->buildSignedWebhook($pembayaran, 'SUCCESS', 'EVT-REPLAY-002');

        // Forged signature must fail 401 and NOT block legitimate retry with same event_id
        $badRes = $this->postJson(route('payment.webhook'), $signed['payload'], ['X-Signature' => 'forged-signature']);
        $badRes->assertStatus(401);

        $this->assertDatabaseHas('log_webhook_pembayaran', [
            'event_id' => 'EVT-REPLAY-002',
            'signature_valid' => false,
        ]);
        $this->assertSame(Pembayaran::STATUS_MENUNGGU, $pembayaran->fresh()->status_pembayaran);

        // Genuine webhook with the same event_id still succeeds
        $goodRes = $this->postJson(route('payment.webhook'), $signed['payload'], $signed['headers']);
        $goodRes->assertOk()->assertJson(['status_pembayaran' => Pembayaran::STATUS_LUNAS]);
    }

    public function test_webhook_amount_mismatch_is_rejected_and_status_pending_failed_expired_work(): void
    {
        [, $slot1] = $this->seedBaseVenue();
        $booking = app(BookingService::class)->createBooking([
            'slot_ids' => [$slot1->id_slot],
            'nama_pelanggan' => 'Rizky',
            'no_telepon' => '081234567890',
        ]);

        $payService = app(PaymentService::class);
        $sandbox = app(SandboxGatewayAdapter::class);
        $pembayaran = $payService->initiatePayment($booking, Pembayaran::METODE_GATEWAY, 'bca_va');

        // Mismatched amount
        $mismatch = $sandbox->buildSignedWebhook($pembayaran, 'SUCCESS', 'EVT-BAD-AMT', 50000);
        $this->postJson(route('payment.webhook'), $mismatch['payload'], $mismatch['headers'])->assertStatus(400);
        $this->assertSame(Pembayaran::STATUS_MENUNGGU, $pembayaran->fresh()->status_pembayaran);

        // PENDING keeps MENUNGGU and does not create duplicate transaction
        $pending = $sandbox->buildSignedWebhook($pembayaran, 'PENDING', 'EVT-PENDING-1');
        $this->postJson(route('payment.webhook'), $pending['payload'], $pending['headers'])->assertOk();
        $this->assertSame(Pembayaran::STATUS_MENUNGGU, $pembayaran->fresh()->status_pembayaran);
        $samePay = $payService->initiatePayment($booking, Pembayaran::METODE_GATEWAY, 'bca_va');
        $this->assertSame($pembayaran->id_pembayaran, $samePay->id_pembayaran);

        // FAILED marks GAGAL and allows creating new transaction before expiry
        $failed = $sandbox->buildSignedWebhook($pembayaran, 'FAILED', 'EVT-FAILED-1');
        $this->postJson(route('payment.webhook'), $failed['payload'], $failed['headers'])->assertOk();
        $this->assertSame(Pembayaran::STATUS_GAGAL, $pembayaran->fresh()->status_pembayaran);

        $retryPay = $payService->initiatePayment($booking, Pembayaran::METODE_GATEWAY, 'qris');
        $this->assertNotSame($pembayaran->id_pembayaran, $retryPay->id_pembayaran);

        // EXPIRED cancels booking and frees slot
        $expired = $sandbox->buildSignedWebhook($retryPay, 'EXPIRED', 'EVT-EXPIRED-1');
        $this->postJson(route('payment.webhook'), $expired['payload'], $expired['headers'])->assertOk();
        $this->assertSame(Pembayaran::STATUS_KEDALUWARSA, $retryPay->fresh()->status_pembayaran);
        $this->assertSame(Booking::STATUS_EXPIRED, $booking->fresh()->status_booking);
        $this->assertSame(JadwalSlot::STATUS_TERSEDIA, $slot1->fresh()->status_slot);
    }

    public function test_manual_upload_does_not_mark_lunas_until_petugas_confirms(): void
    {
        Storage::fake('public');
        [, $slot1] = $this->seedBaseVenue();

        $booking = app(BookingService::class)->createBooking([
            'slot_ids' => [$slot1->id_slot],
            'nama_pelanggan' => 'Dimas',
            'no_telepon' => '081277778888',
        ]);

        $payService = app(PaymentService::class);
        $pembayaran = $payService->initiatePayment($booking, Pembayaran::METODE_MANUAL, 'transfer_manual');

        $this->withSession(['owned_booking_codes' => [$booking->kode_booking]])
            ->post(route('payment.upload-proof', [$booking->kode_booking, $pembayaran->id_pembayaran]), [
                'bukti_bayar' => UploadedFile::fake()->createWithContent(
                    'bukti.png',
                    base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==')
                ),
                'catatan_transfer' => 'Transfer BCA a.n Dimas',
            ])
            ->assertRedirect();

        // Still MENUNGGU until petugas explicitly confirms
        $this->assertSame(Pembayaran::STATUS_MENUNGGU, $pembayaran->fresh()->status_pembayaran);
        $this->assertSame(Booking::STATUS_MENUNGGU_KONFIRMASI, $booking->fresh()->status_booking);

        $petugas = User::factory()->create(['role' => User::ROLE_PETUGAS]);

        $this->actingAs($petugas)
            ->post(route('admin.payments.confirm', $pembayaran->id_pembayaran))
            ->assertRedirect();

        $this->assertSame(Pembayaran::STATUS_LUNAS, $pembayaran->fresh()->status_pembayaran);
        $this->assertSame($petugas->id_user, $pembayaran->fresh()->id_petugas_konfirmasi);
        $this->assertSame(Booking::STATUS_TERKONFIRMASI, $booking->fresh()->status_booking);
        $this->assertSame(JadwalSlot::STATUS_TERISI, $slot1->fresh()->status_slot);
    }
}
