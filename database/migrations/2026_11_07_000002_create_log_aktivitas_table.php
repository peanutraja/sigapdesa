<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Jejak audit perubahan data warga (tambah, edit, hapus, meninggal, verifikasi pengajuan) beserta
 * pelakunya. Hanya bisa dilihat GMLS; aplikasi tidak menyediakan cara mengubah/menghapus log.
 */
class CreateLogAktivitasTable extends Migration
{
    public function up()
    {
        Schema::create('log_aktivitas', function (Blueprint $table) {
            $table->bigIncrements('id_log');

            // Pelaku (disalin, agar log tetap terbaca walau akunnya kelak dihapus)
            $table->integer('id_admin')->nullable();
            $table->string('username', 100)->nullable();
            $table->string('nama_admin')->nullable();
            $table->string('role', 30)->nullable()->index();

            $table->string('aksi', 20)->index(); // tambah, edit, hapus, meninggal, setujui, tolak

            // Warga yang terdampak
            $table->integer('id_warga')->nullable()->index();
            $table->string('nik', 16)->nullable()->index();
            $table->string('nama_warga')->nullable();

            // Wilayah warga saat aksi dilakukan
            $table->integer('id_provinsi')->nullable();
            $table->integer('id_kabupaten')->nullable();
            $table->integer('id_kecamatan')->nullable();
            $table->integer('id_desa')->nullable();
            $table->integer('id_rw')->nullable();
            $table->integer('id_rt')->nullable();
            $table->string('wilayah')->nullable();

            $table->longText('data_lama')->nullable(); // JSON
            $table->longText('data_baru')->nullable(); // JSON
            $table->string('keterangan', 500)->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamp('created_at')->useCurrent()->index();
        });
    }

    public function down()
    {
        Schema::dropIfExists('log_aktivitas');
    }
}
