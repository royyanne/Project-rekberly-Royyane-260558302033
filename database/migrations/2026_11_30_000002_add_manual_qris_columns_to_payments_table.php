<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table): void {
            if (! Schema::hasColumn('payments', 'proof_path')) {
                $table->string('proof_path')->nullable()->after('gateway_payload');
            }

            if (! Schema::hasColumn('payments', 'sender_notes')) {
                $table->text('sender_notes')->nullable()->after('proof_path');
            }

            if (! Schema::hasColumn('payments', 'uploaded_at')) {
                $table->timestamp('uploaded_at')->nullable()->after('sender_notes');
            }

            if (! Schema::hasColumn('payments', 'verified_by')) {
                $table->foreignId('verified_by')->nullable()->after('verified_at')->constrained('users')->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table): void {
            if (Schema::hasColumn('payments', 'verified_by')) {
                $table->dropConstrainedForeignId('verified_by');
            }

            $columnsToDrop = array_values(array_filter(
                ['proof_path', 'sender_notes', 'uploaded_at'],
                static fn (string $column): bool => Schema::hasColumn('payments', $column),
            ));

            if ($columnsToDrop !== []) {
                $table->dropColumn($columnsToDrop);
            }
        });
    }
};
