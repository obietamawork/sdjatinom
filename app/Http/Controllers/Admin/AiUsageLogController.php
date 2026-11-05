<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AiErrorCategory;
use App\Enums\AiFeature;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\FilterAiUsageLogRequest;
use App\Models\AiUsageLog;
use App\Services\Ai\AiHealthService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class AiUsageLogController extends Controller
{
    public function index(FilterAiUsageLogRequest $request, AiHealthService $health): View
    {
        $filters = $request->validated();
        $query = $this->filteredQuery($filters);

        $metrics = [
            'total' => (clone $query)->count(),
            'success' => (clone $query)->where('status', 'success')->count(),
            'error' => (clone $query)->where('status', 'error')->count(),
            'fallback' => (clone $query)->where('fallback_used', true)->count(),
            'total_tokens' => (int) ((clone $query)->sum('total_tokens') ?? 0),
            'average_latency_ms' => (int) round((float) ((clone $query)->avg('latency_ms') ?? 0)),
        ];

        return view('admin.ai-usage.index', [
            'logs' => $query->latest()->paginate(25)->withQueryString(),
            'filters' => $filters,
            'features' => AiFeature::cases(),
            'errorCategories' => AiErrorCategory::cases(),
            'metrics' => $metrics,
            'health' => $health->status(),
        ]);
    }

    /**
     * Send one real request through the AI pipeline and report the outcome.
     */
    public function test(AiHealthService $health): RedirectResponse
    {
        $result = $health->probe();

        return redirect()->route('admin.ai-usage.index')
            ->with($result['ok'] ? 'success' : 'error', $result['message']);
    }

    /** @param array<string, mixed> $filters */
    private function filteredQuery(array $filters): Builder
    {
        return AiUsageLog::query()
            ->when($filters['feature'] ?? null, fn (Builder $query, string $value) => $query->where('feature', $value))
            ->when($filters['status'] ?? null, fn (Builder $query, string $value) => $query->where('status', $value))
            ->when($filters['error_category'] ?? null, fn (Builder $query, string $value) => $query->where('error_category', $value))
            ->when($filters['model'] ?? null, fn (Builder $query, string $value) => $query->where(function (Builder $inner) use ($value): void {
                $inner->where('model', 'like', "%{$value}%")
                    ->orWhere('requested_model', 'like', "%{$value}%")
                    ->orWhere('resolved_model', 'like', "%{$value}%");
            }))
            ->when(isset($filters['fallback_used']), fn (Builder $query) => $query->where('fallback_used', $filters['fallback_used'] === '1'))
            ->when($filters['date_from'] ?? null, fn (Builder $query, string $value) => $query->whereDate('created_at', '>=', $value))
            ->when($filters['date_to'] ?? null, fn (Builder $query, string $value) => $query->whereDate('created_at', '<=', $value));
    }
}
