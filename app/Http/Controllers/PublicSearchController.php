<?php

namespace App\Http\Controllers;

use App\Http\Requests\PublicSearchRequest;
use App\Services\Ai\Features\AiSearchService;
use Illuminate\Contracts\View\View;

class PublicSearchController extends Controller
{
    public function __invoke(PublicSearchRequest $request, AiSearchService $search): View
    {
        $query = trim((string) $request->validated('q', ''));
        $result = [
            'query' => $query,
            'summary' => null,
            'results' => [],
            'ai_used' => false,
            'fallback_used' => false,
            'fallback_reason' => null,
        ];

        if ($query !== '') {
            $result = $search->search($query, hash('sha256', $request->session()->getId()));
        }

        return view('search.index', [
            'query' => $query,
            'searchResult' => $result,
        ]);
    }
}
