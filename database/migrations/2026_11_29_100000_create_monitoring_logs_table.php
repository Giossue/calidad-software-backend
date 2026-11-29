<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Bitácora de Monitoreo (RF-04): quién crea, edita o elimina qué en el sistema, más eventos de autenticación. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('monitoring_logs', function (Blueprint $table): void {
            $table->id();
            $table->string('type', 20)->default('info');
            // created | updated | deleted | login | login_failed | logout
            $table->string('action', 30);
            $table->string('message', 255);
            $table->string('affected_table', 50)->nullable();
            $table->unsignedBigInteger('affected_record_id')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('usuario', 'id_usuario')->nullOnDelete();
            $table->string('ip', 45)->nullable();
            $table->unsignedSmallInteger('http_status')->nullable();
            $table->json('context')->nullable();
            $table->timestamp('occurred_at')->useCurrent();

            $table->index('type');
            $table->index('occurred_at');
            $table->index(['affected_table', 'affected_record_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('monitoring_logs');
    }
};
