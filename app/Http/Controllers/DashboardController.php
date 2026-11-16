<?php

namespace App\Http\Controllers;

use App\Services\DashboardService;
use Illuminate\Support\Facades\Log;

class DashboardController extends Controller
{
    public function index(DashboardService $service)
    {
        $user = auth()->user();

        if ($user->farm_id === null) {
            Log::warning('Accès refusé : utilisateur sans exploitation', ['user_id' => $user->id]);
            abort(403, "Votre compte n'est rattaché à aucune exploitation.");
        }

        return view('dashboard', [
            'farm' => $user->farm,
            'stats' => $service->stats($user->farm_id),
            'alerts' => $user->unreadNotifications()->latest()->take(5)->get(),
        ]);
    }
}
