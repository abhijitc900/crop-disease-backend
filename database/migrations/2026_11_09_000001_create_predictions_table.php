<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('predictions', function (Blueprint $table) {
            $table->id();
            $table->string('image_path');
            $table->string('predicted_class');
            $table->string('crop_name')->nullable();
            $table->string('disease_name')->nullable();
            $table->decimal('confidence', 6, 2);
            $table->string('status', 40);
            $table->json('top_predictions')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('predictions');
    }
};
