
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('seat_holds', function (Blueprint $table) {
            $table->id();

            $table->foreignId('showtime_id')
                ->constrained('showtimes')
                ->restrictOnDelete();

            $table->foreignId('seat_id')
                ->constrained('seats')
                ->restrictOnDelete();

            $table->foreignId('user_id')
                ->constrained('users')
                ->restrictOnDelete();

            $table->string('status', 20)->default('ACTIVE');

            $table->timestampTz('expires_at');

            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index(['showtime_id', 'status']);
            $table->index('expires_at');
        });

        // A seat can have only one active hold per showtime.
        DB::statement("
            CREATE UNIQUE INDEX seat_holds_one_active_seat
            ON seat_holds (showtime_id, seat_id)
            WHERE status = 'ACTIVE'
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('seat_holds');
    }
};
