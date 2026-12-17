<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The bounded, credential-free connector message behind a failed collection (for example "GitHub returned HTTP 502"),
     * next to the error class already kept in error_code. Operators need it to tell a rate limit from an outage or a
     * permission change; error_code alone says only ConnectorException.
     */
    public function up(): void
    {
        Schema::table('sync_runs', function (Blueprint $t): void {
            $t->string('error_detail', 255)->nullable()->after('error_code');
        });
        Schema::table('sources', function (Blueprint $t): void {
            $t->string('error_detail', 255)->nullable()->after('error_code');
        });
    }

    public function down(): void
    {
        Schema::table('sources', fn (Blueprint $t) => $t->dropColumn('error_detail'));
        Schema::table('sync_runs', fn (Blueprint $t) => $t->dropColumn('error_detail'));
    }
};
