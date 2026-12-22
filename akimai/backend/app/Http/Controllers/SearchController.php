<?php

namespace App\Http\Controllers;

use App\Services\AuditLogger;
use App\Services\SearchService;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    public function __invoke(Request $request, SearchService $search)
    {
        $f = $request->validate([
            'q' => 'required|string|min:2|max:200',
            'department_id' => 'nullable|integer', 'direction' => 'nullable|in:incoming,outgoing,internal',
            'date_from' => 'nullable|date', 'date_to' => 'nullable|date',
        ]);
        AuditLogger::log('search', null, 'query', ['q' => $f['q']], $request->user(), deferred: true);

        return response()->json($search->search($request->user(), $f['q'], $f));
    }
}
