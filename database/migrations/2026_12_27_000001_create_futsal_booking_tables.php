<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lapangan', function (Blueprint $table) {
            $table->id('id_lapangan');
            $table->string('nama_lapangan', 100);
            $table->string('jenis_lapangan', 50);
            $table->text('deskripsi')->nullable();
            $table->json('fasilitas')->nullable();
            $table->string('gambar', 255)->nullable();
            $table->decimal('harga_per_jam', 12, 2);
            $table->time('jam_buka');
            $table->time('jam_tutup');
            $table->enum('status', ['aktif', 'maintenance', 'nonaktif'])->default('aktif');
            $table->timestamps();
        });

        Schema::create('jadwal_slot', function (Blueprint $table) {
            $table->id('id_slot');
            $table->unsignedBigInteger('id_lapangan');
            $table->date('tanggal');
            $table->time('jam_mulai');
            $table->time('jam_selesai');
            $table->decimal('harga_slot', 12, 2);
            $table->enum('status_slot', ['tersedia', 'ditahan', 'terisi'])->default('tersedia');
            $table->timestamps();

            $table->foreign('id_lapangan')
                ->references('id_lapangan')
                ->on('lapangan')
                ->cascadeOnDelete();

            // UK1: Prevent duplicate slots for the same court, date, and start time
            $table->unique(['id_lapangan', 'tanggal', 'jam_mulai'], 'jadwal_slot_uk1');
            $table->index(['tanggal', 'status_slot'], 'jadwal_slot_tanggal_status_idx');
        });

        Schema::create('booking', function (Blueprint $table) {
            $table->id('id_booking');
            $table->string('kode_booking', 30)->unique();
            $table->unsignedBigInteger('id_petugas')->nullable();
            $table->string('nama_pelanggan', 100);
            $table->string('no_telepon', 20);
            $table->string('email_pelanggan', 120)->nullable();
            $table->text('catatan')->nullable();
            $table->decimal('total_harga', 12, 2);
            $table->enum('status_booking', [
                'sementara',
                'menunggu_konfirmasi',
                'terkonfirmasi',
                'dibatalkan',
                'expired',
            ])->default('sementara');
            $table->dateTime('batas_waktu_bayar')->nullable();
            $table->timestamps();

            $table->foreign('id_petugas')
                ->references('id_user')
                ->on('users')
                ->nullOnDelete();

            $table->index(['status_booking', 'batas_waktu_bayar'], 'booking_status_deadline_idx');
            $table->index(['no_telepon'], 'booking_telepon_idx');
        });

        Schema::create('detail_booking', function (Blueprint $table) {
            $table->id('id_detail');
            $table->unsignedBigInteger('id_booking');
            $table->unsignedBigInteger('id_slot');
            $table->decimal('harga_slot', 12, 2);
            $table->timestamps();

            $table->foreign('id_booking')
                ->references('id_booking')
                ->on('booking')
                ->cascadeOnDelete();

            $table->foreign('id_slot')
                ->references('id_slot')
                ->on('jadwal_slot')
                ->restrictOnDelete();

            $table->unique(['id_booking', 'id_slot'], 'detail_booking_unique');
        });

        Schema::create('pembayaran', function (Blueprint $table) {
            $table->id('id_pembayaran');
            $table->unsignedBigInteger('id_booking');
            $table->unsignedBigInteger('id_petugas_konfirmasi')->nullable();
            $table->string('id_transaksi_eksternal', 100)->unique();
            $table->enum('jenis_pembayaran', ['dp', 'pelunasan', 'penuh'])->default('penuh');
            $table->enum('metode_pembayaran', ['gateway', 'tunai', 'manual']);
            $table->string('kanal_pembayaran', 40);
            $table->decimal('nominal', 12, 2);
            $table->char('mata_uang', 3)->default('IDR');
            $table->text('instruksi_bayar')->nullable();
            $table->string('bukti_bayar_path', 255)->nullable();
            $table->string('referensi_penyedia', 100)->nullable();
            $table->text('catatan_verifikasi')->nullable();
            $table->enum('status_pembayaran', [
                'MENUNGGU',
                'LUNAS',
                'GAGAL',
                'KEDALUWARSA',
                'REFUND',
                'DITOLAK',
            ])->default('MENUNGGU');
            $table->boolean('is_anomali_late_payment')->default(false);
            $table->dateTime('waktu_bayar')->nullable();
            $table->dateTime('expired_at')->nullable();
            $table->timestamps();

            $table->foreign('id_booking')
                ->references('id_booking')
                ->on('booking')
                ->cascadeOnDelete();

            $table->foreign('id_petugas_konfirmasi')
                ->references('id_user')
                ->on('users')
                ->nullOnDelete();

            $table->index(['status_pembayaran', 'metode_pembayaran'], 'pembayaran_status_metode_idx');
        });

        Schema::create('pembatalan_refund', function (Blueprint $table) {
            $table->id('id_refund');
            $table->unsignedBigInteger('id_booking')->unique();
            $table->unsignedBigInteger('id_pembayaran')->nullable();
            $table->unsignedBigInteger('diproses_oleh')->nullable();
            $table->text('alasan_pembatalan');
            $table->text('catatan_penolakan')->nullable();
            $table->string('bukti_refund_path', 255)->nullable();
            $table->text('catatan_refund')->nullable();
            $table->enum('status_persetujuan', ['menunggu', 'disetujui', 'ditolak'])->default('menunggu');
            $table->enum('metode_refund', ['gateway', 'manual', 'tanpa_refund'])->nullable();
            $table->string('id_refund_penyedia', 100)->nullable();
            $table->decimal('nominal_refund', 12, 2)->default(0);
            $table->enum('status_refund', [
                'MENUNGGU',
                'DISETUJUI',
                'DIPROSES',
                'BERHASIL',
                'DITOLAK',
                'GAGAL',
            ])->default('MENUNGGU');
            $table->dateTime('diproses_pada')->nullable();
            $table->timestamps();

            $table->foreign('id_booking')
                ->references('id_booking')
                ->on('booking')
                ->cascadeOnDelete();

            $table->foreign('id_pembayaran')
                ->references('id_pembayaran')
                ->on('pembayaran')
                ->nullOnDelete();

            $table->foreign('diproses_oleh')
                ->references('id_user')
                ->on('users')
                ->nullOnDelete();
        });

        Schema::create('riwayat_status_booking', function (Blueprint $table) {
            $table->id('id_riwayat');
            $table->unsignedBigInteger('id_booking');
            $table->unsignedBigInteger('diubah_oleh')->nullable();
            $table->string('status_sebelum', 30)->nullable();
            $table->string('status_sesudah', 30);
            $table->text('catatan')->nullable();
            $table->dateTime('waktu_perubahan');

            $table->foreign('id_booking')
                ->references('id_booking')
                ->on('booking')
                ->cascadeOnDelete();

            $table->foreign('diubah_oleh')
                ->references('id_user')
                ->on('users')
                ->nullOnDelete();

            $table->index(['id_booking', 'waktu_perubahan'], 'riwayat_booking_waktu_idx');
        });

        $driver = DB::getDriverName();

        Schema::create('log_webhook_pembayaran', function (Blueprint $table) use ($driver) {
            $table->id('id_log');
            $table->unsignedBigInteger('id_pembayaran')->nullable();
            $table->string('event_id', 100);
            $table->boolean('signature_valid')->default(false);
            $table->string('status_penyedia', 30)->nullable();
            $table->longText('payload_json');
            $table->dateTime('diterima_pada');

            $table->foreign('id_pembayaran')
                ->references('id_pembayaran')
                ->on('pembayaran')
                ->nullOnDelete();

            $table->index(['event_id', 'signature_valid'], 'webhook_event_sig_idx');

            // UK*: Partial Unique Index on MariaDB/MySQL via persistent generated column
            if (in_array($driver, ['mysql', 'mariadb'], true)) {
                $table->string('valid_event_id', 100)
                    ->nullable()
                    ->storedAs('IF(signature_valid = 1, event_id, NULL)');
                $table->unique('valid_event_id', 'log_webhook_valid_event_uk');
            }
        });

        // UK*: Partial Unique Index on SQLite / PostgreSQL
        if (in_array($driver, ['sqlite', 'pgsql'], true)) {
            DB::statement('CREATE UNIQUE INDEX log_webhook_valid_event_uk ON log_webhook_pembayaran(event_id) WHERE signature_valid = 1');
        }

        Schema::create('notifikasi_booking', function (Blueprint $table) {
            $table->id('id_notifikasi');
            $table->unsignedBigInteger('id_booking');
            $table->enum('kanal', ['in_app', 'email', 'whatsapp'])->default('in_app');
            $table->string('tujuan', 120)->nullable();
            $table->string('jenis_event', 60);
            $table->string('judul', 160);
            $table->text('pesan');
            $table->enum('status_kirim', ['terkirim', 'dicatat', 'gagal'])->default('terkirim');
            $table->dateTime('dikirim_pada');
            $table->timestamps();

            $table->foreign('id_booking')
                ->references('id_booking')
                ->on('booking')
                ->cascadeOnDelete();

            $table->index(['id_booking', 'dikirim_pada'], 'notifikasi_booking_idx');
        });

        Schema::create('pengaturan_sistem', function (Blueprint $table) {
            $table->string('kunci', 60)->primary();
            $table->text('nilai')->nullable();
            $table->string('keterangan', 255)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengaturan_sistem');
        Schema::dropIfExists('notifikasi_booking');
        Schema::dropIfExists('log_webhook_pembayaran');
        Schema::dropIfExists('riwayat_status_booking');
        Schema::dropIfExists('pembatalan_refund');
        Schema::dropIfExists('pembayaran');
        Schema::dropIfExists('detail_booking');
        Schema::dropIfExists('booking');
        Schema::dropIfExists('jadwal_slot');
        Schema::dropIfExists('lapangan');
    }
};
