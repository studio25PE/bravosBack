<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Creates tables for Peru's geographic divisions (UBIGEO INEI)
     */
    public function up(): void
    {
        // Departments (25 departments)
        Schema::create('departments', function (Blueprint $table) {
            $table->string('id', 2)->primary(); // "01", "02", ..., "25"
            $table->string('name', 100);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Provinces (~196 provinces)
        Schema::create('provinces', function (Blueprint $table) {
            $table->string('id', 4)->primary(); // "0101", "0102", etc.
            $table->string('department_id', 2);
            $table->string('name', 100);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->foreign('department_id')
                ->references('id')
                ->on('departments')
                ->onDelete('cascade');
            
            $table->index('department_id');
        });

        // Districts (~1,874 districts)
        Schema::create('districts', function (Blueprint $table) {
            $table->string('id', 6)->primary(); // UBIGEO: "010101", "010102", etc.
            $table->string('province_id', 4);
            $table->string('department_id', 2);
            $table->string('name', 100);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->foreign('province_id')
                ->references('id')
                ->on('provinces')
                ->onDelete('cascade');
            
            $table->foreign('department_id')
                ->references('id')
                ->on('departments')
                ->onDelete('cascade');
            
            $table->index('province_id');
            $table->index('department_id');
            $table->index(['department_id', 'province_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('districts');
        Schema::dropIfExists('provinces');
        Schema::dropIfExists('departments');
    }
};
