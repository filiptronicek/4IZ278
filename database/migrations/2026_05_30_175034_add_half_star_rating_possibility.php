<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        if (in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement('ALTER TABLE ratings DROP CONSTRAINT ratings_stars_half_step');
            DB::statement(
                'ALTER TABLE ratings ADD CONSTRAINT ratings_stars_half_step '.
                'CHECK (stars BETWEEN 0.5 AND 5.0 AND MOD(stars * 2, 1) = 0)'
            );
        }
    }

    public function down(): void
    {
        if (in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement('ALTER TABLE ratings DROP CONSTRAINT ratings_stars_half_step');
            DB::statement(
                'ALTER TABLE ratings ADD CONSTRAINT ratings_stars_half_step '.
                'CHECK (stars BETWEEN 1.0 AND 5.0 AND MOD(stars * 2, 1) = 0)'
            );
        }
    }
};