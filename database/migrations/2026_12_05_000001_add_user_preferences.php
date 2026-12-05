<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Display preferences that follow a person across devices: theme, number format, spacing, index layout and folded groups. */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t): void {
            $t->json('preferences')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $t): void {
            $t->dropColumn('preferences');
        });
    }
};
