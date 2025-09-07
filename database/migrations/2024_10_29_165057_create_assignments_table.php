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
        Schema::create('assignments', function (Blueprint $table) {
            $table->comment('Establece relacion entre los servicios y los equipos');
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->foreignId('service_id')->constrained('services');
            $table->foreignId('team_id')->constrained('teams');
            $table->timestamp('assigned_at');
            $table->timestamp('unassigned_at')->nullable();
            $table->tinyInteger('status')->coments('1: activo, 2: pausa, 3:inactivo')->unsigned()->default(1);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('assignments');
    }
};
