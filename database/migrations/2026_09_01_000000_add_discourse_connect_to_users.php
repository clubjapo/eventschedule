<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('discourse_user_id', 191)->nullable()->unique();
        });

        Schema::create('discourse_connect_nonces', function (Blueprint $table) {
            $table->id();
            $table->char('nonce_hash', 64)->unique();
            $table->timestamp('expires_at')->index();
            $table->timestamp('consumed_at')->nullable()->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('discourse_connect_nonces');
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['discourse_user_id']);
            $table->dropColumn('discourse_user_id');
        });
    }
};
