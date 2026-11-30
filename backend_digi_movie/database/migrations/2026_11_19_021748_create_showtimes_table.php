
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('showtimes', function (Blueprint $table) {
            $table->id();

            // Movie being screened
            $table->foreignId('movie_id')
                ->constrained('movies')
                ->restrictOnDelete();

            // Cinema branch
            $table->foreignId('cinema_id')
                ->constrained('cinemas')
                ->restrictOnDelete();

            // Screening hall
            $table->foreignId('hall_id')
                ->constrained('halls')
                ->restrictOnDelete();

            // Screening schedule
            $table->dateTimeTz('start_time');
            $table->dateTimeTz('end_time');

            // SCHEDULED, CANCELLED, COMPLETED
            $table->string('status', 20)
                ->default('SCHEDULED');

            $table->timestamps();

            // Indexes for searching schedules
            $table->index(
                ['cinema_id', 'start_time'],
                'showtimes_cinema_start_index'
            );

            $table->index(
                ['hall_id', 'start_time'],
                'showtimes_hall_start_index'
            );

            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('showtimes');
    }
};
