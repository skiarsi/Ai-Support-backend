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
        Schema::create('tickets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticketgrp_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();

            $table->string('subject');
            $table->string('slug')->unique();

            $table->enum('status', ['open', 'pending', 'resolved', 'closed'])->default('open');
            $table->enum('priority', ['low', 'medium', 'high', 'urgent'])->default('medium');

            $table->enum('handled_by', ['ai', 'human'])->default('ai');
            $table->string('ai_category')->nullable();
            $table->text('ai_summary')->nullable();
            $table->decimal('ai_confidence', 3, 2)->nullable();

            $table->boolean('is_starred')->default(false);
            $table->timestamp('archived_at')->nullable();

            $table->timestamp('closed_at')->nullable();
            $table->timestamps();

            $table->index(['ticketgrp_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tickets');
    }
};
