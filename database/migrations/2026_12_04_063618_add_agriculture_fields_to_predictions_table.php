<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('predictions', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->after('id')->constrained()->nullOnDelete();
            $table->foreignId('farm_id')->nullable()->after('user_id')->constrained()->nullOnDelete();
            $table->foreignId('plot_id')->nullable()->after('farm_id')->constrained()->nullOnDelete();
            $table->foreignId('follow_up_of_id')->nullable()->after('plot_id')->constrained('predictions')->nullOnDelete();
            $table->decimal('latitude', 10, 7)->nullable()->after('analysis');
            $table->decimal('longitude', 10, 7)->nullable()->after('latitude');
            $table->string('share_token', 64)->nullable()->unique()->after('longitude');
            $table->string('outcome', 32)->nullable()->after('share_token');
            $table->text('notes')->nullable()->after('outcome');

            $table->index(['predicted_class', 'created_at']);
            $table->index(['crop_name', 'created_at']);
            $table->index(['latitude', 'longitude']);
        });
    }

    public function down(): void
    {
        Schema::table('predictions', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->dropForeign(['farm_id']);
            $table->dropForeign(['plot_id']);
            $table->dropForeign(['follow_up_of_id']);
            $table->dropColumn([
                'user_id', 'farm_id', 'plot_id', 'follow_up_of_id',
                'latitude', 'longitude', 'share_token', 'outcome', 'notes',
            ]);
        });
    }
};
