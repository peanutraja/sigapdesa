<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * - admin.dibuat_oleh: username pembuat akun (GMLS / Pemerintah Desa), agar GMLS tahu asal setiap akun.
 * - log_aktivitas.disembunyikan_*: log dapat disembunyikan dari tampilan (mis. log uji coba)
 *   tanpa dihapus dari database, sehingga jejak audit tetap utuh.
 */
class TambahKolomKelolaAkunDanLog extends Migration
{
    public function up()
    {
        Schema::table('admin', function (Blueprint $table) {
            $table->string('dibuat_oleh', 100)->nullable()->after('can_create_akun');
        });
        Schema::table('log_aktivitas', function (Blueprint $table) {
            $table->timestamp('disembunyikan_at')->nullable()->after('ip')->index();
            $table->string('disembunyikan_oleh', 100)->nullable()->after('disembunyikan_at');
        });
    }

    public function down()
    {
        Schema::table('admin', function (Blueprint $table) {
            $table->dropColumn('dibuat_oleh');
        });
        Schema::table('log_aktivitas', function (Blueprint $table) {
            $table->dropIndex(['disembunyikan_at']);
            $table->dropColumn(['disembunyikan_at', 'disembunyikan_oleh']);
        });
    }
}
