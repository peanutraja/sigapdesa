<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Indeks bahaya InaRISK BNPB per rumah untuk SETIAP jenis bahaya (tsunami, banjir, longsor, ...),
 * dipakai visualisasi "Penduduk di Zona Rawan" pada dashboard. Zona utama rumah (Merah/Kuning/Hijau)
 * tetap di kolom rumah.status_zona_tsunami.
 */
class CreateRumahBahayaTable extends Migration
{
    public function up()
    {
        Schema::create('rumah_bahaya', function (Blueprint $table) {
            $table->integer('id_rumah');
            $table->string('layer', 30);
            $table->decimal('indeks', 6, 4)->nullable(); // null = di luar area bahaya
            $table->string('level', 10)->nullable();     // tinggi / sedang / rendah; null = di luar area bahaya
            $table->timestamp('dianalisis_at')->nullable();

            $table->primary(['id_rumah', 'layer']);
            $table->index('layer');
            $table->foreign('id_rumah')->references('id_rumah')->on('rumah')->onDelete('cascade');
        });
    }

    public function down()
    {
        Schema::dropIfExists('rumah_bahaya');
    }
}
