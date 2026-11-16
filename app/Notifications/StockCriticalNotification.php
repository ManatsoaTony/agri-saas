<?php

namespace App\Notifications;

use App\Models\Intrant;
use Illuminate\Notifications\Notification;

class StockCriticalNotification extends Notification
{
    public function __construct(public Intrant $intrant)
    {
    }

    // Canal "database" : l'alerte reste visible dans l'application (tableau de bord)
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'intrant_id' => $this->intrant->id,
            'message' => "Alerte : le stock de {$this->intrant->name} est à {$this->intrant->quantity} {$this->intrant->unit}, sous le seuil minimum ({$this->intrant->min_threshold}).",
        ];
    }
}
