<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $table): void {
            $table->text('shipping_address')->nullable()->after('terms');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->text('default_address')->nullable()->after('phone');
        });
    }

    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table): void {
            $table->dropColumn('shipping_address');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn('default_address');
        });
    }
};
