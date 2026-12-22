<?php

namespace App\Notifications;

use App\Models\OrderItem;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ReturnReminderNotification extends Notification
{
    use Queueable;
    protected $item;

    /**
     * Create a new notification instance.
     */
    public function __construct(OrderItem $item)
    {
        $this->item=$item;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->line('The introduction to the notification.')
            ->action('Notification Action', url('/'))
            ->line('Thank you for using our application!');
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
   public function toArray(object $notifiable): array
   {
    $days = (int) today()->diffInDays($this->item->return_date);
    $title = $this->item->book->title;

    $when = match ($days) {
        0 => 'today',
        1 => 'tomorrow',
        default => "in {$days} days",
     };

    return [
        'type' => 'return_reminder',
        'order_item_id' => $this->item->id,
        'order_id' => $this->item->order_id,
        'book_title' => $title,
        'return_date' => $this->item->return_date->toDateString(),
        'days_remaining' => $days,
        'message' => "Reminder: \"{$title}\" is due {$when}.",
      ];
   }
}
