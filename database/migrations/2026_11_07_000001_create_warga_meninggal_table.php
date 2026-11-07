<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Arsip warga yang meninggal dunia. Warga dikeluarkan dari tabel warga (dan dari KK-nya),
 * tetapi datanya tetap tersimpan di sini beserta tanggal meninggal dan pencatatnya.
 */
class CreateWargaMeninggalTable extends Migration
{
    public function up()
    {
        Schema::create('warga_meninggal', function (Blueprint $table) {
            $table->increments('id_meninggal');
            $table->integer('id_warga_lama')->nullable();
            $table->string('nik', 16)->index();
            $table->string('nama_lengkap');
            $table->date('tanggal_lahir')->nullable();
            $table->char('jenis_kelamin', 1)->nullable();
            $table->string('nomor_kk', 16)->nullable();
            $table->boolean('was_kepala_keluarga')->default(false);
            $table->string('alamat_lengkap')->nullable();
            // Wilayah tempat tinggal terakhir (untuk membatasi siapa yang boleh melihat arsip)
            $table->integer('id_provinsi')->nullable();
            $table->integer('id_kabupaten')->nullable();
            $table->integer('id_kecamatan')->nullable();
            $table->integer('id_desa')->nullable()->index();
            $table->integer('id_rw')->nullable();
            $table->integer('id_rt')->nullable();
            $table->date('tanggal_meninggal');
            $table->string('keterangan')->nullable();
            $table->string('dicatat_oleh', 100)->nullable();
            $table->longText('data_warga')->nullable(); // salinan lengkap baris warga (JSON)
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down()
    {
        Schema::dropIfExists('warga_meninggal');
    }
}
