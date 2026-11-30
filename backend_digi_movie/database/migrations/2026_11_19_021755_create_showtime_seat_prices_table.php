
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('showtime_seat_prices', function (Blueprint $table) {
            $table->id();

            $table->foreignId('showtime_id')
                ->constrained('showtimes')
                ->cascadeOnDelete();

            // STANDARD, VIP, COUPLE
            $table->string('seat_type', 20);

            // Ticket price
            $table->decimal('price', 10, 2);

            // USD or KHR
            $table->char('currency', 3)->default('USD');

            $table->timestamps();

            // One price per seat type for each showtime
            $table->unique(
                ['showtime_id', 'seat_type'],
                'showtime_seat_prices_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('showtime_seat_prices');
    }
};
