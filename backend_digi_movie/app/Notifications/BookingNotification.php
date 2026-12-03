<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class BookingNotification extends Notification
{
    use Queueable;

    public function __construct(
        public int $bookingId,
        public string $bookingCode,
        public string $status,
        public string $message,
    ) {
    }

    /**
     * Store notification in the database.
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * Notification data stored as JSON.
     */
    public function toArray(object $notifiable): array
    {
        return [
            'title' => 'Booking Update',
            'message' => $this->message,
            'booking_id' => $this->bookingId,
            'booking_code' => $this->bookingCode,
            'status' => $this->status,
            'type' => 'BOOKING',
        ];
    }
}
