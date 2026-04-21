<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('scrape_logs', function (Blueprint $table) {
            $table->id();
            $table->string('source');
            $table->timestamp('started_at');
            $table->timestamp('finished_at')->nullable();
            // running → success | partial | failed
            $table->string('status')->default('running');
            $table->unsignedInteger('articles_created')->default(0);
            $table->unsignedInteger('articles_skipped')->default(0);
            $table->unsignedInteger('articles_filtered')->default(0);
            $table->unsignedInteger('articles_failed')->default(0);
            $table->text('error_message')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('scrape_logs');
    }
};
