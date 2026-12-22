<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $u = $request->user();

        return response()->json([
            'unread' => $u->unreadNotifications()->count(),
            'data' => $u->notifications()->limit(20)->get(['id', 'data', 'read_at', 'created_at'])
                ->map(fn ($n) => ['id' => $n->id] + (array) $n->data + ['read_at' => $n->read_at, 'created_at' => $n->created_at]),
        ]);
    }

    public function markRead(Request $request)
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return response()->noContent();
    }
}
