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
        //
        Schema::table('users', function(Blueprint $table){
            // Rename defalut Laravel column
            $table->renameColumn('name', 'full_name');
        });

        Schema::table('users', function(Blueprint $table){
            // User contact information
            $table->string('phone', 20)->nullable()->unique();

            // User role
            $table->string('role', 20)->default('CUSTOMER');

            // Account status
            $table->string('status', 20)->default('ACTIVE');

            // Super admin permission
            $table->boolean('is_super_admin')->default(false);

            // Require password change for new staff
            $table->boolean('must_change_password')->default(false);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //
        Schema::table('users', function(BLueprint $table){

            $table->dropUnique(['phone']);

            $table->dropColumn([
                'phone',
                'role',
                'status',
                'is_super_admin',
                'must_change_password',
            ]);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->renameColumn('full_name', 'name');
        });
    }
};
