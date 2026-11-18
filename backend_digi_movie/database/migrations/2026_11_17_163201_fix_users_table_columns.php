
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Rename default Laravel column
        Schema::table('users', function (Blueprint $table) {
            $table->renameColumn('name', 'full_name');
        });

        // Add Digi_Movie user fields
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone', 20)->nullable()->unique();

            $table->string('role', 20)->default('CUSTOMER');

            $table->string('status', 20)->default('ACTIVE');

            $table->boolean('is_super_admin')->default(false);

            $table->boolean('must_change_password')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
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
