<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('groups', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 6)->unique();
            $table->string('admin_token_hash', 64)->unique();
            $table->string('name');
            $table->text('rules')->nullable();
            $table->unsignedInteger('gift_value_cents')->nullable();
            $table->string('location')->nullable();
            $table->date('join_deadline')->nullable();
            $table->date('event_date')->index();
            $table->string('password_hash')->nullable();
            $table->timestamp('locked_at')->nullable();
            $table->unsignedInteger('draw_version')->default(0);
            $table->timestamp('drawn_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('groups');
    }
};
