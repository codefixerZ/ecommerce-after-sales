<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('webhook_endpoints', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('url');
            $table->string('secret')->comment('HMAC signing secret');
            $table->json('events')->comment('Array of subscribed event types');
            $table->boolean('is_active')->default(true);
            $table->integer('timeout_seconds')->default(30);
            $table->integer('max_retries')->default(3);
            $table->string('api_version')->default('v1');
            $table->json('headers')->nullable()->comment('Custom headers to send');
            $table->json('metadata')->nullable();
            $table->timestamp('last_triggered_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['is_active']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('webhook_endpoints');
    }
};
