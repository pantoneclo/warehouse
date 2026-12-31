<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('sales', 'tax_type')) {
            Schema::table('sales', function (Blueprint $table) {
                $table->unsignedTinyInteger('tax_type')->default(1)->after('tax_amount');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('sales', 'tax_type')) {
            Schema::table('sales', function (Blueprint $table) {
                $table->dropColumn('tax_type');
            });
        }
    }
};
