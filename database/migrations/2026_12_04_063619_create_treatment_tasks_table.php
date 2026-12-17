<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('treatment_tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('farm_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('plot_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('prediction_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title');
            $table->string('type', 32)->default('treatment');
            $table->date('due_date');
            $table->unsignedInteger('repeat_every_days')->nullable();
            $table->string('status', 16)->default('pending');
            $table->string('product_name')->nullable();
            $table->string('dosage')->nullable();
            $table->unsignedInteger('safety_interval_days')->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status', 'due_date']);
            $table->index(['plot_id', 'due_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('treatment_tasks');
    }
};
