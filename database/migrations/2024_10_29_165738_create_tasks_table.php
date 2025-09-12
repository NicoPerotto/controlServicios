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
        Schema::create('tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assignment_id')->constrained('assignments');
            $table->timestamp('send_at');
            $table->timestamp('certificated_at')->nullable();
            $table->string('photos')->nullable();
            $table->text('supervisor_comments')->nullable();
            $table->text('auditor_comments')->nullable();
            $table->json('metadata')->nullable(); // Para almacenar datos adicionales como geolocalización
            
            $table->string('location')->nullable();
            $table->decimal('lat', $precision = 10, $scale = 8)->nullable();
            $table->decimal('lng', $precision = 11, $scale = 8)->nullable();
            
            
            $table->tinyInteger('status')->coments('1: activo, 2: certificado, 3: aprobado, 4:rechazado','5:pausado','6:inactivo')->unsigned()->default(1);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tasks');
    }
};
