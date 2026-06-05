<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('videos', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
        });

        Schema::table('videos', function (Blueprint $table) {
            $table->uuid('user_id')->nullable()->change();
        });

        Schema::table('videos', function (Blueprint $table) {
            $table->foreign('user_id')
                ->references('id')
                ->on('users')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        DB::table('videos')->whereNull('user_id')->delete();

        Schema::table('videos', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
        });

        Schema::table('videos', function (Blueprint $table) {
            $table->uuid('user_id')->nullable(false)->change();
        });

        Schema::table('videos', function (Blueprint $table) {
            $table->foreign('user_id')
                ->references('id')
                ->on('users')
                ->cascadeOnDelete();
        });
    }
};
