<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('messages', function (Blueprint $table): void {
            // Id aleatório: um sequencial, posto ao lado do log de acesso, diria quem escreveu cada mensagem.
            $table->unsignedBigInteger('id')->primary();
            $table->foreignUuid('receiver_id')->constrained('participants')->cascadeOnDelete();
            $table->string('side');
            $table->text('body');
            $table->unsignedInteger('position');
            $table->date('created_at');

            $table->unique(['receiver_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('messages');
    }
};
