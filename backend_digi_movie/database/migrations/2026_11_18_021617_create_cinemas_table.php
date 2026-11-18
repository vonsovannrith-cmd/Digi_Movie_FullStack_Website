<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('cinemas', function (Blueprint $table) {
            $table->id();

            // Branch information
            $table->string('branch_code', 30)->unique();
            $table->string('name', 150);
            $table->string('phone', 30)->nullable();
            $table->string('email')->nullable();

            // Location information
            $table->text('address');
            $table->string('city', 100);
            $table->string('province', 100)->nullable();
            $table->string('country', 100)->default('Cambodia');

            // Branch status
            $table->string('status', 20)->default('ACTIVE');

            // Soft delete
            $table->softDeletes();

            // Index
            $table->index('status');
            $table->index('city');

        });

        DB::statement("
            ALTER TABLE cinemas
            ADD CONSTRAINT cinemas_status_check
            CHECK (status IN ('ACTIVE', 'INACTIVE'))
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cinemas');
    }
};
