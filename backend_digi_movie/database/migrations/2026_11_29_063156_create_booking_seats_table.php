
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('booking_seats', function (Blueprint $table) {
            $table->id();

            $table->foreignId('booking_id')
                ->constrained('bookings')
                ->restrictOnDelete();

            $table->foreignId('showtime_id')
                ->constrained('showtimes')
                ->restrictOnDelete();

            $table->foreignId('seat_id')
                ->constrained('seats')
                ->restrictOnDelete();

            // Snapshot of seat information at booking time
            $table->string('seat_type', 20);

            $table->decimal('unit_price', 10, 2);

            $table->char('currency', 3)->default('USD');

            $table->string('status', 20)->default('RESERVED');

            $table->timestamps();

            // Prevent duplicate seat entries in one booking
            $table->unique(
                ['booking_id', 'seat_id'],
                'booking_seats_booking_seat_unique'
            );

            $table->index(['showtime_id', 'status']);
            $table->index('seat_id');
        });

        // A seat can have only one active reservation per showtime.
        DB::statement("
            CREATE UNIQUE INDEX booking_seats_one_reserved_seat
            ON booking_seats (showtime_id, seat_id)
            WHERE status IN ('RESERVED', 'CONFIRMED')
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_seats');
    }
};
