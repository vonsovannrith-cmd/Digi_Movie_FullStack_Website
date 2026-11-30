
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('halls', function (Blueprint $table) {
            $table->id();

            // Relationship with Cinema
            $table->foreignId('cinema_id')
                ->constrained('cinemas')
                ->restrictOnDelete();

            // Hall information
            $table->string('name', 100);
            $table->string('hall_type', 30)->default('STANDARD');

            // Capacity
            $table->unsignedInteger('total_seats')->default(0);

            // Hall status
            $table->string('status', 20)->default('ACTIVE');

            $table->timestamps();

            // Unique hall name per cinema
            $table->unique(['cinema_id', 'name']);

            // Index
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('halls');
    }
};
