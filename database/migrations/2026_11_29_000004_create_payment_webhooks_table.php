<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_webhooks', function (Blueprint $table): void {
            $table->id();
            $table->string('provider', 50);
            $table->string('event_id', 100);
            $table->string('event_type', 100);
            $table->string('payment_reference', 64)->nullable()->index();
            $table->string('transaction_code', 32)->nullable()->index();
            $table->boolean('signature_valid')->default(false);
            $table->string('status', 30)->default('RECEIVED')->index();
            $table->json('payload');
            $table->json('headers')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamp('received_at');
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();

            $table->unique(['provider', 'event_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_webhooks');
    }
};
