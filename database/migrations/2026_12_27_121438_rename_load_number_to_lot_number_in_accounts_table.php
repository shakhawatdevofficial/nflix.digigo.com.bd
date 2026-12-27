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
        Schema::table('accounts', function (Blueprint $table) {
            $table->renameColumn('load_number', 'lot_number');
            $table->renameIndex('accounts_load_number_index', 'accounts_lot_number_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('accounts', function (Blueprint $table) {
            $table->renameIndex('accounts_lot_number_index', 'accounts_load_number_index');
            $table->renameColumn('lot_number', 'load_number');
        });
    }
};
