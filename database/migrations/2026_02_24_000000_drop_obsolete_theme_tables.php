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
        // Drop foreign key and column from virtual_stores
        Schema::table('virtual_stores', function (Blueprint $table) {
            // First drop foreign key if it exists (might not be explicitly defined as foreign depending on your schema)
            // But if it's uuid, we just drop the column
            if (Schema::hasColumn('virtual_stores', 'theme_id')) {
                $table->dropColumn('theme_id');
            }
            if (Schema::hasColumn('virtual_stores', 'theme_type')) {
                $table->dropColumn('theme_type');
            }
            if (Schema::hasColumn('virtual_stores', 'accent_color')) {
                $table->dropColumn('accent_color');
            }
            if (Schema::hasColumn('virtual_stores', 'surface_color')) {
                $table->dropColumn('surface_color');
            }
            if (Schema::hasColumn('virtual_stores', 'text_muted_color')) {
                $table->dropColumn('text_muted_color');
            }
        });

        // Drop tables
        Schema::dropIfExists('store_theme_assets');
        Schema::dropIfExists('store_theme_sections');
        Schema::dropIfExists('store_themes');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // No need to reverse as we are deleting obsolete tables
    }
};
