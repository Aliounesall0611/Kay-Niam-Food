<?php

namespace App\Notifications;

use App\Enums\OrderStatus;
use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class OrderStatusChangedNotification extends Notification
{
    use Queueable;

    public function __construct(private readonly Order $order, private readonly OrderStatus $status) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        [$title, $message] = $this->content();

        return [
            'order_id' => $this->order->id,
            'reference' => $this->order->reference,
            'status' => $this->status->value,
            'title' => $title,
            'message' => $message,
        ];
    }

    public function databaseType(object $notifiable): string
    {
        return 'order_status_changed';
    }

    private function content(): array
    {
        return match ($this->status) {
            OrderStatus::Validated => ['Commande validée', "Votre commande {$this->order->reference} a été confirmée par le fast-food."],
            OrderStatus::CustomerUnreachable => ['Nous n’avons pas pu vous joindre', "Veuillez contacter Kaay Niam Food pour confirmer la commande {$this->order->reference}."],
            OrderStatus::Preparing => ['Préparation en cours', "L’équipe prépare maintenant votre commande {$this->order->reference}."],
            OrderStatus::Ready => ['Votre commande est prête', "La commande {$this->order->reference} peut être retirée au fast-food."],
            OrderStatus::HandedOver => ['Commande remise', "La commande {$this->order->reference} a bien été remise. Bon appétit !"],
            OrderStatus::Delivered => ['Commande livrée', "La commande {$this->order->reference} a bien été livrée. Bon appétit !"],
            OrderStatus::Rejected => ['Commande non validée', "La commande {$this->order->reference} n’a pas pu être validée. Consultez son suivi."],
            OrderStatus::Cancelled => ['Commande annulée', "La commande {$this->order->reference} a été annulée."],
            default => ['Mise à jour de commande', "Le suivi de la commande {$this->order->reference} a été mis à jour."],
        };
    }
}
