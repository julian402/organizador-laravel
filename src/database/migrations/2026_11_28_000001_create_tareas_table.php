<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * HU-06: tabla de tareas del organizador (Sprint 3).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tareas', function (Blueprint $table) {
            $table->id();

            // Dueño de la tarea. Si se borra el usuario, se borran sus tareas.
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            $table->string('nombre', 120);
            $table->text('descripcion')->nullable();

            // Solo fecha (sin hora): el calendario es mensual y la tarea ocupa días completos.
            $table->date('fecha_inicio');
            $table->date('fecha_fin');

            // Valor de App\Enums\EstadoTarea.
            $table->string('estado', 20)->default('pendiente');

            $table->timestamps();

            // El calendario busca "tareas de este usuario que cruzan el mes visible".
            $table->index(['user_id', 'fecha_inicio', 'fecha_fin']);
        });

        // Defensa en profundidad: la BD también rechaza fechas invertidas y estados inválidos,
        // aunque algún día se guarde una tarea sin pasar por el formulario (CA-06.2 y CA-06.10).
        // Los CHECK con ALTER TABLE no existen en SQLite, por eso solo se agregan en PostgreSQL.
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE tareas ADD CONSTRAINT tareas_fechas_check CHECK (fecha_fin >= fecha_inicio)');
            DB::statement("ALTER TABLE tareas ADD CONSTRAINT tareas_estado_check CHECK (estado IN ('pendiente', 'en_progreso', 'completada'))");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('tareas');
    }
};
