<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('triage_appointments', function (Blueprint $table) {
            $table->json('ant_family')->nullable()->after('ant_observations');
            $table->string('ant_family_other', 300)->nullable()->after('ant_family');
            $table->json('ros')->nullable()->after('ant_family_other');
            $table->text('ros_notes')->nullable()->after('ros');
        });
    }

    public function down(): void
    {
        Schema::table('triage_appointments', function (Blueprint $table) {
            $table->dropColumn(['ant_family', 'ant_family_other', 'ros', 'ros_notes']);
        });
    }
};
