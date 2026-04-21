<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('articles', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('url')->unique();
            $table->string('source');
            $table->timestamp('date_published')->nullable();
            $table->text('summary')->nullable();
            $table->string('category')->nullable();
            // pending: scraped but not yet reviewed
            // published: visible in the feed
            // ignored: filtered out
            $table->string('status')->default('pending');
            $table->timestamps();

            $table->index('source');
            $table->index('date_published');
            $table->index(['status', 'date_published']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('articles');
    }
};
