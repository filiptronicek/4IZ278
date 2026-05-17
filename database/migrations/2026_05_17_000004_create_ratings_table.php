<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ratings', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('video_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('user_id')->constrained()->cascadeOnDelete();
            $table->decimal('stars', 2, 1);
            $table->text('comment')->nullable();
            $table->timestamps();

            $table->unique(['video_id', 'user_id']);
            $table->index(['video_id', 'stars']);
        });

        if (in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement(
                'ALTER TABLE ratings ADD CONSTRAINT ratings_stars_half_step '.
                'CHECK (stars BETWEEN 1.0 AND 5.0 AND MOD(stars * 2, 1) = 0)'
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ratings');
    }
};
