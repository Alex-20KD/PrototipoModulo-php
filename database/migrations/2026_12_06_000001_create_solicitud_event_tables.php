<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('solicitudes', function (Blueprint $table) {
            $table->id();
            $table->string('asunto', 180);
            $table->uuid('correlation_id')->unique();
            $table->timestamps();
        });

        Schema::create('solicitudes_auditoria', function (Blueprint $table) {
            $table->id();
            $table->foreignId('solicitud_id')->constrained('solicitudes')->cascadeOnDelete();
            $table->unique('solicitud_id');
            $table->uuid('correlation_id')->index();
            $table->string('accion');
            $table->timestamp('registrado_en');
        });

        Schema::create('solicitudes_notificaciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('solicitud_id')->constrained('solicitudes')->cascadeOnDelete();
            $table->unique('solicitud_id');
            $table->uuid('correlation_id')->index();
            $table->string('destinatario');
            $table->string('mensaje');
            $table->string('estado');
            $table->timestamp('simulada_en');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('solicitudes_notificaciones');
        Schema::dropIfExists('solicitudes_auditoria');
        Schema::dropIfExists('solicitudes');
    }
};
