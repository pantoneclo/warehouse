<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('sale_items', 'combo_code')) {
            Schema::table('sale_items', function (Blueprint $table) {
                $table->string('combo_code')->nullable()->index()->after('product_id');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('sale_items', 'combo_code')) {
            Schema::table('sale_items', function (Blueprint $table) {
                $table->dropIndex(['combo_code']);
                $table->dropColumn('combo_code');
            });
        }
    }
};
