<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('schedules', function (Blueprint $table) {
            // Kolom nominal uang (default 0)
            $table->decimal('persembahan', 15, 2)->default(0)->after('status');
            
            // Kolom untuk simpan nama file/path foto bukti transfer (boleh kosong)
            $table->string('bukti_transfer')->nullable()->after('persembahan');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('schedules', function (Blueprint $table) {
            $table->dropColumn(['persembahan', 'bukti_transfer']);
        });
    }
};