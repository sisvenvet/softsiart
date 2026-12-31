<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('two_factor_method')->nullable();
            $table->text('two_factor_secret')->nullable();
            $table->unsignedBigInteger('two_factor_last_step')->nullable();
            $table->string('telegram_chat_id')->nullable();
        });

        DB::table('users')->where('two_factor_enabled', true)->update(['two_factor_method' => 'email']);

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('two_factor_enabled');
        });
    }

    /**
     * Reverse the migrations. Everyone who used a code gets it by email again.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('two_factor_enabled')->default(false);
        });

        DB::table('users')->whereNotNull('two_factor_method')->update(['two_factor_enabled' => true]);

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['two_factor_method', 'two_factor_secret', 'two_factor_last_step', 'telegram_chat_id']);
        });
    }
};
