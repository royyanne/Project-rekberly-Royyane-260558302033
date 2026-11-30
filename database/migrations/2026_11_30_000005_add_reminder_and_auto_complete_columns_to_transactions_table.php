<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $table): void {
            $table->timestamp('auto_complete_at')->nullable()->after('shipped_at');
            $table->timestamp('payment_reminder_sent_at')->nullable()->after('payment_deadline');
            $table->timestamp('auto_complete_reminder_sent_at')->nullable()->after('auto_complete_at');
        });
    }

    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table): void {
            $table->dropColumn([
                'auto_complete_at',
                'payment_reminder_sent_at',
                'auto_complete_reminder_sent_at',
            ]);
        });
    }
};
