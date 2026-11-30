
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();

            // Customer who makes the booking
            $table->foreignId('customer_id')
                ->constrained('users')
                ->restrictOnDelete();

            // Showtime selected by customer
            $table->foreignId('showtime_id')
                ->constrained('showtimes')
                ->restrictOnDelete();

            // Unique booking reference
            $table->string('booking_code', 30)->unique();

            // Booking status
            $table->string('status', 20)->default('PENDING');

            // Booking price summary
            $table->decimal('subtotal', 10, 2);
            $table->decimal('discount_amount', 10, 2)->default(0);
            $table->decimal('total_amount', 10, 2);

            // Payment currency
            $table->char('currency', 3)->default('USD');

            // Booking expiration and payment time
            $table->timestampTz('expires_at');
            $table->timestampTz('paid_at')->nullable();

            $table->timestamps();

            // Indexes
            $table->index(['customer_id', 'created_at']);
            $table->index(['showtime_id', 'status']);
            $table->index('status');
            $table->index('expires_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};
