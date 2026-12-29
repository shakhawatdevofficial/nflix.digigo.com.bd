<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Orders that already exist may have been delivered by hand, so they are never delivered automatically.
     */
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('account_id')->nullable()->after('coupon_code')->constrained()->nullOnDelete();
            $table->boolean('auto_deliver')->default(true)->after('status');
            $table->timestamp('delivered_at')->nullable()->after('auto_deliver');
            $table->timestamp('delivery_failed_at')->nullable()->after('delivered_at');
        });

        DB::table('orders')->update(['auto_deliver' => false]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('account_id');
            $table->dropColumn(['auto_deliver', 'delivered_at', 'delivery_failed_at']);
        });
    }
};
