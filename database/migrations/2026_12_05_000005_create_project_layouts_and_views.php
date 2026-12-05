<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A project page as editors arranged it, shared with the workspace: the order of chart groups, and the order, size
     * and visibility of each chart. A row exists only where someone changed the suggested layout. Saved views (named
     * mixes of chart groups) move from the browser to the project.
     */
    public function up(): void
    {
        Schema::create('project_layouts', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            $t->unsignedBigInteger('project_id');
            $t->string('kind', 10);
            $t->string('key', 60);
            $t->unsignedSmallInteger('position')->nullable();
            $t->string('size', 1)->nullable();
            $t->boolean('hidden')->default(false);
            $t->timestamps();
            $t->unique(['project_id', 'kind', 'key']);
            $t->foreign(['workspace_id', 'project_id'])->references(['workspace_id', 'id'])->on('projects')->cascadeOnDelete();
        });
        Schema::create('project_views', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            $t->unsignedBigInteger('project_id');
            $t->string('view_key', 16);
            $t->string('name', 40);
            $t->json('groups');
            $t->unsignedSmallInteger('position');
            $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->unique(['project_id', 'name']);
            $t->foreign(['workspace_id', 'project_id'])->references(['workspace_id', 'id'])->on('projects')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_views');
        Schema::dropIfExists('project_layouts');
    }
};
