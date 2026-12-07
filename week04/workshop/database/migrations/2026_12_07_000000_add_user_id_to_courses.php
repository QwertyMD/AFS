<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::table('courses')->exists()) {
            throw new RuntimeException(
                'Existing courses have no known owner. Back up the database and create an explicit course-to-user mapping migration before adding ownership.'
            );
        }

        Schema::table('courses', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained();
        });
    }

    public function down(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_id');
        });
    }
};
