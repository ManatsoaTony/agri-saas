<?php

namespace App\Listeners;

use App\Events\StockCritical;
use App\Models\User;
use App\Notifications\StockCriticalNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

// ShouldQueue : le listener s'exécute en différé via la queue (job asynchrone)
class NotifyManagersOfCriticalStock implements ShouldQueue
{
    public function handle(StockCritical $event): void
    {
        $managers = User::where('farm_id', $event->intrant->farm_id)
            ->whereIn('role', ['admin', 'manager'])
            ->get();

        Notification::send($managers, new StockCriticalNotification($event->intrant));

        Log::warning('Stock critique', [
            'farm_id' => $event->intrant->farm_id,
            'intrant' => $event->intrant->name,
            'quantity' => $event->intrant->quantity,
        ]);
    }
}
