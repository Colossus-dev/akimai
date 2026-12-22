<?php

namespace App\Http\Controllers;

use App\Models\ActionLog;
use Illuminate\Http\Request;

class AuditController extends Controller
{
    public function __invoke(Request $request)
    {
        $f = $request->validate([
            'user_id' => 'nullable|integer', 'entity_type' => 'nullable|string|max:40', 'action' => 'nullable|string|max:40',
            'date_from' => 'nullable|date', 'date_to' => 'nullable|date',
        ]);

        $page = ActionLog::query()->with('user')
            ->when($f['user_id'] ?? null, fn ($b, $v) => $b->where('user_id', $v))
            ->when($f['entity_type'] ?? null, fn ($b, $v) => $b->where('entity_type', $v))
            ->when($f['action'] ?? null, fn ($b, $v) => $b->where('action', $v))
            ->when($f['date_from'] ?? null, fn ($b, $v) => $b->where('created_at', '>=', $v))
            ->when($f['date_to'] ?? null, fn ($b, $v) => $b->where('created_at', '<', now()->parse($v)->addDay()))
            ->orderByDesc('id')->cursorPaginate(50)->withQueryString();

        return response()->json([
            'data' => $page->getCollection()->map(fn ($l) => [
                'id' => $l->id, 'entity_type' => $l->entity_type, 'entity_id' => $l->entity_id, 'action' => $l->action,
                'meta' => $l->meta, 'ip' => $l->ip, 'created_at' => $l->created_at, 'user' => $l->user?->only(['id', 'name']),
            ]),
            'meta' => ['next_cursor' => $page->nextCursor()?->encode()],
        ]);
    }
}
