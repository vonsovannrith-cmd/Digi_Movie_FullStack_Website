
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();

            $table->foreignId('booking_id')
                ->constrained('bookings')
                ->restrictOnDelete();

            // Payment provider
            $table->string('provider', 30)->default('BAKONG');

            // Payment amount
            $table->decimal('amount', 10, 2);
            $table->char('currency', 3)->default('USD');

            // Payment status
            $table->string('status', 20)->default('PENDING');

            // External payment references
            $table->string('transaction_reference', 150)
                ->nullable()
                ->unique();

            // KHQR verification reference
            $table->string('khqr_md5', 100)->nullable()->unique();

            // Payment timestamps
            $table->timestampTz('paid_at')->nullable();
            $table->timestampTz('expires_at')->nullable();

            // Additional provider response data
            $table->jsonb('metadata')->nullable();

            $table->timestamps();

            $table->index(['booking_id', 'status']);
            $table->index(['provider', 'status']);
            $table->index('expires_at');
        });

        DB::statement("
            CREATE UNIQUE INDEX payments_one_paid_per_booking
            ON payments (booking_id)
            WHERE status = 'PAID'
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
