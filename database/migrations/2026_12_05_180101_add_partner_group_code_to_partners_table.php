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
        Schema::table('partners', function (Blueprint $table) {
            if (! Schema::hasColumn('partners', 'partner_group_id')) {
                $table->foreignId('partner_group_id')->nullable()->constrained('partner_groups')->nullOnDelete();
            }
            if (! Schema::hasColumn('partners', 'partner_group_code')) {
                $table->string('partner_group_code', 100)->nullable();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('partners', function (Blueprint $table) {
            if (Schema::hasColumn('partners', 'partner_group_code')) {
                $table->dropColumn('partner_group_code');
            }
        });
    }
};
