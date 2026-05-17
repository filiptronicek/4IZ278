<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('views', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('video_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('user_id')->nullable()->constrained()->nullOnDelete();
            $table->uuid('session_id');
            $table->float('timestamp_from')->unsigned();
            $table->float('timestamp_to')->unsigned();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['video_id', 'session_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('views');
    }
};
