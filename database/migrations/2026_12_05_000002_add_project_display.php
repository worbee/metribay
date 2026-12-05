<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Shared display settings of a project, such as the volume floors for unusual days and the metrics on its index card. */
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $t): void {
            $t->json('display')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('projects', function (Blueprint $t): void {
            $t->dropColumn('display');
        });
    }
};
