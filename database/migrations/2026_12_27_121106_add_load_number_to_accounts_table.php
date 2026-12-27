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
     * Existing accounts are numbered by creation time, so accounts added together share a load.
     */
    public function up(): void
    {
        Schema::table('accounts', function (Blueprint $table) {
            $table->unsignedInteger('load_number')->default(1)->index()->after('id');
        });

        DB::table('accounts')
            ->distinct()
            ->orderBy('created_at')
            ->pluck('created_at')
            ->each(function (?string $createdAt, int $index) {
                DB::table('accounts')->where('created_at', $createdAt)->update(['load_number' => $index + 1]);
            });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('accounts', function (Blueprint $table) {
            $table->dropIndex(['load_number']);
            $table->dropColumn('load_number');
        });
    }
};
