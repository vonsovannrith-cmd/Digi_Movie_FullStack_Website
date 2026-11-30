
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('seats', function (Blueprint $table) {
            $table->id();

            // Relationship with Hall
            $table->foreignId('hall_id')
                ->constrained('halls')
                ->restrictOnDelete();

            // Seat information
            $table->string('seat_number', 10);
            $table->string('row_label', 5);
            $table->unsignedInteger('seat_position');

            // Seat type
            $table->string('seat_type', 20)->default('STANDARD');

            // Seat status
            $table->string('status', 20)->default('ACTIVE');

            $table->timestamps();

            // A seat number must be unique inside one hall
            $table->unique(['hall_id', 'seat_number']);

            $table->index(['hall_id', 'status']);
        });

        DB::statement("
            ALTER TABLE seats
            ADD CONSTRAINT seats_type_check
            CHECK (seat_type IN ('STANDARD', 'VIP', 'COUPLE'))
        ");

        DB::statement("
            ALTER TABLE seats
            ADD CONSTRAINT seats_status_check
            CHECK (status IN ('ACTIVE', 'INACTIVE', 'MAINTENANCE'))
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('seats');
    }
};
