<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        return redirect()->route(match ($request->user()->role) {
            UserRole::Admin => 'admin.dashboard',
            UserRole::Secretary => 'secretary.dashboard',
            UserRole::Client => 'client.dashboard',
        });
    }
}
