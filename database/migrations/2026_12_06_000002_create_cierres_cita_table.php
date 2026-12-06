<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cierres_cita', function (Blueprint $table) {
            $table->id();
            $table->foreignId('appointment_id')->unique()
                ->constrained('triage_appointments')->cascadeOnDelete();
            $table->unsignedBigInteger('doctor_id');
            $table->unsignedBigInteger('user_id');
            $table->string('estado_anterior');
            $table->string('estado_nuevo');
            $table->dateTime('completed_at', 6);
            $table->uuid('correlation_id')->unique();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cierres_cita');
    }
};
