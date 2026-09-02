<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sales', function (Blueprint $table) {
            $table->string('vehicle_make', 100)->nullable()->after('phone');
            $table->string('vehicle_model', 100)->nullable()->after('vehicle_make');
        });
    }

    public function down(): void
    {
        Schema::table('sales', function (Blueprint $table) {
            $table->dropColumn(['vehicle_make', 'vehicle_model']);
        });
    }
};
