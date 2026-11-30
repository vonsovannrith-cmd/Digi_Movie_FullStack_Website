
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('movies', function (Blueprint $table) {
            $table->id();

            // TMDB Integration
            $table->unsignedBigInteger('tmdb_id')
                ->nullable()
                ->unique();

            // Movie Information
            $table->string('title');
            $table->text('description')->nullable();
            $table->unsignedSmallInteger('duration_minutes');

            $table->string('language', 50)->nullable();
            $table->string('original_language', 10)->nullable();
            $table->string('age_rating', 20)->nullable();

            // Media
            $table->string('poster_url')->nullable();
            $table->string('backdrop_url')->nullable();
            $table->string('trailer_url')->nullable();

            // Movie Statistics
            $table->date('release_date')->nullable();
            $table->decimal('vote_average', 3, 1)
                ->default(0);
            $table->unsignedInteger('vote_count')
                ->default(0);

            // Movie Status
            $table->string('status', 20)
                ->default('DRAFT');

            // Admin who created the movie
            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();

            $table->index('title');
            $table->index('status');
            $table->index('release_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('movies');
    }
};
