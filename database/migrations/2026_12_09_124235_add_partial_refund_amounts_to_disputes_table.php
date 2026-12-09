<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('disputes', function (Blueprint $table): void {
            $table->decimal('buyer_refund_amount', 15, 2)->nullable()->after('resolution_decision');
            $table->decimal('seller_payout_amount', 15, 2)->nullable()->after('buyer_refund_amount');
        });
    }

    public function down(): void
    {
        Schema::table('disputes', function (Blueprint $table): void {
            $table->dropColumn(['buyer_refund_amount', 'seller_payout_amount']);
        });
    }
};
