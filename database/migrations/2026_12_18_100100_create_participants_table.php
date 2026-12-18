<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('participants', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignId('group_id')->constrained()->cascadeOnDelete();
            $table->text('name');
            $table->string('name_key', 64);
            $table->string('token_hash', 64)->unique();
            $table->string('public_key');
            $table->string('encrypted_secret_key');
            $table->text('sealed_match')->nullable();
            $table->text('address')->nullable();
            $table->text('delivery_notes')->nullable();
            $table->string('gift_status')->default('none');
            $table->text('tracking_code')->nullable();
            // Sem updated_at e só a data em created_at: horário, cruzado com log de acesso, denuncia quem agiu.
            $table->date('created_at')->nullable();
            $table->boolean('left')->default(false);

            $table->unique(['group_id', 'name_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('participants');
    }
};
