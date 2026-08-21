<?php

namespace App\Notifications;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class NewOrderNotification extends Notification
{
    use Queueable;

    public function __construct(private readonly Order $order) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'order_id' => $this->order->id,
            'reference' => $this->order->reference,
            'customer_name' => $this->order->customer_name,
            'customer_phone' => $this->order->customer_phone,
            'total_xof' => $this->order->total_xof,
            'title' => 'Nouvelle commande à valider',
            'message' => "La commande {$this->order->reference} attend votre appel de confirmation.",
        ];
    }

    public function databaseType(object $notifiable): string
    {
        return 'new_order';
    }
}
