<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('improvement_scans', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            $t->unsignedBigInteger('project_id');
            $t->unique(['workspace_id', 'project_id']);
            $t->foreign(['workspace_id', 'project_id'])->references(['workspace_id', 'id'])->on('projects')->cascadeOnDelete();
            $t->unsignedBigInteger('gsc_source_id');
            $t->unsignedBigInteger('sitemap_source_id');
            $t->foreign(['workspace_id', 'gsc_source_id'])->references(['workspace_id', 'id'])->on('sources')->cascadeOnDelete();
            $t->foreign(['workspace_id', 'sitemap_source_id'])->references(['workspace_id', 'id'])->on('sources')->cascadeOnDelete();
            $t->string('identity', 64);
            $t->string('generation', 36);
            $t->string('status', 16);
            $t->timestamp('requested_at');
            $t->timestamp('completed_at')->nullable();
            $t->unsignedInteger('pages_checked')->default(0);
            $t->unsignedInteger('pages_total')->default(0);
            $t->json('results');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('improvement_scans');
    }
};
