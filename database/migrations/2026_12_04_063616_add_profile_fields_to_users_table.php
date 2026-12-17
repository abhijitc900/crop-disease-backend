<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone', 32)->nullable()->after('email');
            $table->string('role', 32)->default('farmer')->after('phone');
            $table->string('locale', 8)->default('en')->after('role');
            $table->string('village')->nullable()->after('locale');
            $table->string('district')->nullable()->after('village');
            $table->string('state')->nullable()->after('district');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['phone', 'role', 'locale', 'village', 'district', 'state']);
        });
    }
};
