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
            $table->foreignId('partner_group_id')->nullable()->after('name')->constrained('partner_groups')->nullOnDelete();
            $table->string('partner_group_code', 100)->nullable()->after('partner_group_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('partners', function (Blueprint $table) {
            $table->dropConstrainedForeignId('partner_group_id');
            $table->dropColumn('partner_group_code');
        });
    }
};
