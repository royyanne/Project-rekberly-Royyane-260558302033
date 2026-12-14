<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payouts', function (Blueprint $table): void {
            $table->timestamp('recipient_confirmed_at')->nullable()->after('processed_at');
            $table->text('recipient_confirmation_notes')->nullable()->after('recipient_confirmed_at');
            $table->timestamp('recipient_reported_at')->nullable()->after('recipient_confirmation_notes');
            $table->text('recipient_report_reason')->nullable()->after('recipient_reported_at');
        });
    }

    public function down(): void
    {
        Schema::table('payouts', function (Blueprint $table): void {
            $table->dropColumn([
                'recipient_confirmed_at',
                'recipient_confirmation_notes',
                'recipient_reported_at',
                'recipient_report_reason',
            ]);
        });
    }
};
