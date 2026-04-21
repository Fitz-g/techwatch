<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('articles', function (Blueprint $table) {
            $table->string('external_id')->nullable()->after('status');
            $table->string('external_source')->nullable()->after('external_id');
            // Reserved for v2: track score evolution on recent articles
            $table->unsignedInteger('hn_score')->nullable()->after('external_source');

            $table->unique(['external_id', 'external_source']);
            $table->index('external_source');
        });
    }

    public function down(): void
    {
        Schema::table('articles', function (Blueprint $table) {
            $table->dropUnique(['external_id', 'external_source']);
            $table->dropIndex(['external_source']);
            $table->dropColumn(['external_id', 'external_source', 'hn_score']);
        });
    }
};
