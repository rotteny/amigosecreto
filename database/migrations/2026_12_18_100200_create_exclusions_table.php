<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exclusions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('group_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('participant_a_id')->constrained('participants')->cascadeOnDelete();
            $table->foreignUuid('participant_b_id')->constrained('participants')->cascadeOnDelete();

            $table->unique(['participant_a_id', 'participant_b_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exclusions');
    }
};
