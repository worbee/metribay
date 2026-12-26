<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Top pages, countries and devices of a search data source per reporting window, replaced per dimension when
        // they are read (about once a day). Unlike breakdown_rows these count searches: clicks, impressions, position.
        Schema::create('search_breakdowns', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            $t->unsignedBigInteger('source_id');
            $t->string('dimension', 32);
            $t->unsignedSmallInteger('days');
            $t->boolean('previous')->default(false);
            $t->date('start_date');
            $t->date('end_date');
            $t->text('item');
            $t->double('clicks');
            $t->double('impressions');
            $t->double('position')->nullable();
            $t->boolean('is_partial')->default(false);
            $t->timestamp('collected_at');
            $t->index(['workspace_id', 'source_id', 'dimension', 'days']);
            $t->foreign(['workspace_id', 'source_id'])->references(['workspace_id', 'id'])->on('sources')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('search_breakdowns');
    }
};
