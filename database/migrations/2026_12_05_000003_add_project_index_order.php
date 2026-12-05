<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** The project index order editors choose (null: by name) and the workspace's table columns (null: the suggested ones). */
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $t): void {
            $t->unsignedInteger('position')->nullable();
        });
        Schema::table('workspaces', function (Blueprint $t): void {
            $t->json('overview_columns')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('projects', function (Blueprint $t): void {
            $t->dropColumn('position');
        });
        Schema::table('workspaces', function (Blueprint $t): void {
            $t->dropColumn('overview_columns');
        });
    }
};
