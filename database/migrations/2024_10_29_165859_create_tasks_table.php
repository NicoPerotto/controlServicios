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
            $table->json('photos')->nullable();
            $table->json('photos_metadata')->nullable();
            $table->foreignId('user_id')->constrained();
            $table->text('user_comments')->nullable();
            $table->text('auditor_comments')->nullable();
            $table->foreignId('auditor_id')->nullable()->constrained('users'); // Se asume que el 'auditor' también es un 'user'
            $table->json('location')->nullable();
            $table->tinyInteger('status')->comment('1: activo, 2: certificado, 3: aprobado, 4:rechazado, 5:pausado, 6:inactivo')->unsigned()->default(1);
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