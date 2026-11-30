
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tickets', function (Blueprint $table) {
            $table->id();

            // One ticket belongs to one booked seat
            $table->foreignId('booking_seat_id')
                ->constrained('booking_seats')
                ->restrictOnDelete()
                ->unique();

            // Unique ticket reference
            $table->string('ticket_code', 50)->unique();

            // Store hashed QR token, never the raw token
            $table->string('qr_token_hash', 255)->unique();

            // Ticket status
            $table->string('status', 20)->default('VALID');

            // Ticket verification information
            $table->timestampTz('used_at')->nullable();

            $table->timestamps();

            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tickets');
    }
};
