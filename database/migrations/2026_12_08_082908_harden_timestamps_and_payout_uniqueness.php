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
        if (Schema::getConnection()->getDriverName() !== 'sqlite') {
            Schema::table('transactions', function (Blueprint $table): void {
                $table->dateTime('approval_deadline')->change();
                $table->dateTime('payment_deadline')->change();
            });

            Schema::table('payment_webhooks', function (Blueprint $table): void {
                $table->dateTime('received_at')->change();
            });

            Schema::table('confirmations', function (Blueprint $table): void {
                $table->dateTime('confirmed_at')->change();
            });

            Schema::table('payouts', function (Blueprint $table): void {
                $table->string('status', 40)->default('PENDING')->change();
            });
        }

        $indexes = Schema::getIndexes('payouts');
        $hasUnique = collect($indexes)->contains(
            fn (array $index): bool => ($index['unique'] ?? false) && $index['columns'] === ['transaction_id', 'type'],
        );
        $nonUniqueIndex = collect($indexes)->first(
            fn (array $index): bool => ! ($index['unique'] ?? false) && $index['columns'] === ['transaction_id', 'type'],
        );

        if (! $hasUnique) {
            Schema::table('payouts', function (Blueprint $table): void {
                $table->unique(['transaction_id', 'type']);
            });
        }

        if ($nonUniqueIndex !== null && isset($nonUniqueIndex['name'])) {
            Schema::table('payouts', function (Blueprint $table) use ($nonUniqueIndex): void {
                $table->dropIndex($nonUniqueIndex['name']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $indexes = Schema::getIndexes('payouts');
        $hasNonUnique = collect($indexes)->contains(
            fn (array $index): bool => ! ($index['unique'] ?? false) && $index['columns'] === ['transaction_id', 'type'],
        );
        $uniqueIndex = collect($indexes)->first(
            fn (array $index): bool => ($index['unique'] ?? false) && $index['columns'] === ['transaction_id', 'type'],
        );

        if (! $hasNonUnique) {
            Schema::table('payouts', function (Blueprint $table): void {
                $table->index(['transaction_id', 'type']);
            });
        }

        if ($uniqueIndex !== null && isset($uniqueIndex['name'])) {
            Schema::table('payouts', function (Blueprint $table) use ($uniqueIndex): void {
                $table->dropUnique($uniqueIndex['name']);
            });
        }

        if (Schema::getConnection()->getDriverName() !== 'sqlite') {
            Schema::table('transactions', function (Blueprint $table): void {
                $table->timestamp('approval_deadline')->change();
                $table->timestamp('payment_deadline')->change();
            });

            Schema::table('payment_webhooks', function (Blueprint $table): void {
                $table->timestamp('received_at')->change();
            });

            Schema::table('confirmations', function (Blueprint $table): void {
                $table->timestamp('confirmed_at')->change();
            });

            Schema::table('payouts', function (Blueprint $table): void {
                $table->string('status', 40)->default('NOT_IMPLEMENTED_SANDBOX')->change();
            });
        }
    }
};
