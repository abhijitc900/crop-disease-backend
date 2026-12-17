<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('predictions', function (Blueprint $table) {
            // Language-neutral result so it can be re-rendered in any language.
            $table->json('analysis')->nullable()->after('top_predictions');

            // "Not a leaf" and "unsupported crop" results have no model class.
            $table->string('predicted_class')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('predictions', function (Blueprint $table) {
            $table->dropColumn('analysis');
        });
    }
};
