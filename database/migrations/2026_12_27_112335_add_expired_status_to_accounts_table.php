<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('accounts', function (Blueprint $table) {
            $table->enum('status', ['unused', 'used', 'expired'])
                ->default('unused')
                ->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('accounts')->where('status', 'expired')->update(['status' => 'used']);

        Schema::table('accounts', function (Blueprint $table) {
            $table->enum('status', ['unused', 'used'])
                ->default('unused')
                ->change();
        });
    }
};
