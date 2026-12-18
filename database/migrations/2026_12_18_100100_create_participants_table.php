<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('participants', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignId('group_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('name_key');
            $table->string('token_hash', 64)->unique();
            $table->string('public_key');
            $table->string('encrypted_secret_key');
            $table->string('kdf_salt');
            $table->unsignedInteger('kdf_opslimit');
            $table->unsignedBigInteger('kdf_memlimit');
            $table->text('sealed_match')->nullable();
            $table->text('address')->nullable();
            $table->text('delivery_notes')->nullable();
            $table->string('gift_status')->default('none');
            $table->text('tracking_code')->nullable();
            // Sem updated_at: o horário em que o presente muda de status denunciaria quem presenteia.
            $table->timestamp('created_at')->nullable();

            $table->unique(['group_id', 'name_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('participants');
    }
};
