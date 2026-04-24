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
        Schema::create('integration_logs', function (Blueprint $table) {
            $table->id();
            $table->enum('integration', ['erp', 'shopify', 'stripe', 'internal']);
            $table->string('action')->comment('sync_order, fetch_products, payment_intent, etc.');
            $table->string('external_reference')->nullable()->comment('External ID being synced');
            $table->enum('direction', ['outbound', 'inbound'])->default('outbound');
            $table->enum('status', ['success', 'failed', 'partial'])->default('success');
            $table->json('request_payload')->nullable();
            $table->json('response_payload')->nullable();
            $table->integer('response_status')->nullable();
            $table->text('error_message')->nullable();
            $table->decimal('duration_ms', 10, 2)->nullable();
            $table->nullableMorphs('subject');
            $table->json('metadata')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['integration', 'status', 'created_at']);
            $table->index(['integration', 'action']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('integration_logs');
    }
};
