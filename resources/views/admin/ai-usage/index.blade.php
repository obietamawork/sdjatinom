@extends('layouts.admin')

@section('title', 'Audit Penggunaan AI')

@section('content')
    <div class="mb-4">
        <h1 class="h3 fw-bold mb-1">Audit Penggunaan AI</h1>
        <p class="text-muted mb-0">Metadata operasional tanpa prompt, respons mentah, alamat IP, atau token sesi.</p>
    </div>

    <x-admin.ai-status :health="$health" />

    <div class="admin-stats mb-4" style="grid-template-columns:repeat(3,minmax(0,1fr))">
        <div class="admin-stat-card"><span class="admin-stat-card__label">Permintaan</span><strong class="admin-stat-card__value">{{ number_format($metrics['total'], 0, ',', '.') }}</strong></div>
        <div class="admin-stat-card"><span class="admin-stat-card__label">Berhasil</span><strong class="admin-stat-card__value">{{ number_format($metrics['success'], 0, ',', '.') }}</strong></div>
        <div class="admin-stat-card"><span class="admin-stat-card__label">Error</span><strong class="admin-stat-card__value">{{ number_format($metrics['error'], 0, ',', '.') }}</strong></div>
        <div class="admin-stat-card"><span class="admin-stat-card__label">Fallback</span><strong class="admin-stat-card__value">{{ number_format($metrics['fallback'], 0, ',', '.') }}</strong></div>
        <div class="admin-stat-card"><span class="admin-stat-card__label">Total token</span><strong class="admin-stat-card__value">{{ number_format($metrics['total_tokens'], 0, ',', '.') }}</strong></div>
        <div class="admin-stat-card"><span class="admin-stat-card__label">Latensi rata-rata</span><strong class="admin-stat-card__value">{{ number_format($metrics['average_latency_ms'], 0, ',', '.') }} ms</strong></div>
    </div>

    <div class="card border-0 shadow-sm mb-4"><div class="card-body">
        <form method="GET" action="{{ route('admin.ai-usage.index') }}" class="row g-3">
            <div class="col-md-4 col-xl-2"><label for="feature" class="form-label">Fitur</label><select id="feature" name="feature" class="form-select"><option value="">Semua fitur</option>@foreach($features as $feature)<option value="{{ $feature->value }}" @selected(($filters['feature'] ?? '') === $feature->value)>{{ $feature->label() }}</option>@endforeach</select></div>
            <div class="col-md-4 col-xl-2"><label for="status" class="form-label">Status</label><select id="status" name="status" class="form-select"><option value="">Semua</option><option value="success" @selected(($filters['status'] ?? '') === 'success')>Berhasil</option><option value="error" @selected(($filters['status'] ?? '') === 'error')>Error</option></select></div>
            <div class="col-md-4 col-xl-2"><label for="error_category" class="form-label">Kategori error</label><select id="error_category" name="error_category" class="form-select"><option value="">Semua</option>@foreach($errorCategories as $category)<option value="{{ $category->value }}" @selected(($filters['error_category'] ?? '') === $category->value)>{{ $category->label() }}</option>@endforeach</select></div>
            <div class="col-md-6 col-xl-2"><label for="model" class="form-label">Model</label><input id="model" name="model" type="search" maxlength="180" class="form-control" value="{{ $filters['model'] ?? '' }}"></div>
            <div class="col-md-3 col-xl-2"><label for="fallback_used" class="form-label">Fallback</label><select id="fallback_used" name="fallback_used" class="form-select"><option value="">Semua</option><option value="1" @selected(($filters['fallback_used'] ?? '') === '1')>Ya</option><option value="0" @selected(($filters['fallback_used'] ?? '') === '0')>Tidak</option></select></div>
            <div class="col-md-3 col-xl-2 d-flex align-items-end gap-2"><button type="submit" class="btn btn-primary flex-grow-1">Terapkan</button><a href="{{ route('admin.ai-usage.index') }}" class="btn btn-outline-secondary" aria-label="Reset filter"><i class="fas fa-rotate-left" aria-hidden="true"></i></a></div>
            <div class="col-md-6 col-xl-3"><label for="date_from" class="form-label">Dari tanggal</label><input id="date_from" name="date_from" type="date" class="form-control" value="{{ $filters['date_from'] ?? '' }}"></div>
            <div class="col-md-6 col-xl-3"><label for="date_to" class="form-label">Sampai tanggal</label><input id="date_to" name="date_to" type="date" class="form-control" value="{{ $filters['date_to'] ?? '' }}"></div>
        </form>
    </div></div>

    <div class="card border-0 shadow-sm"><div class="card-body p-0">
        @if($logs->isNotEmpty())
            <div class="table-responsive"><table class="table table-hover align-middle mb-0">
                <thead class="table-light"><tr><th class="ps-3">Waktu</th><th>Fitur</th><th>Model</th><th>Status</th><th>Token</th><th>Latensi</th><th>Retry</th><th class="pe-3">Request ID</th></tr></thead>
                <tbody>@foreach($logs as $log)<tr>
                    <td class="ps-3 small">{{ $log->created_at->timezone('Asia/Jakarta')->isoFormat('D MMM YYYY, HH:mm:ss') }}</td>
                    <td>{{ $log->featureLabel() }}</td>
                    <td><code>{{ $log->resolved_model ?? $log->model ?? '—' }}</code></td>
                    <td>@if($log->status === 'success')<span class="badge bg-success">Berhasil</span>@else<span class="badge bg-danger">Error</span>@endif @if($log->fallback_used)<span class="badge bg-warning text-dark">Fallback</span>@endif @if($log->errorLabel())<div class="small text-muted mt-1">{{ $log->errorLabel() }}</div>@endif</td>
                    <td>{{ $log->total_tokens !== null ? number_format($log->total_tokens, 0, ',', '.') : '—' }}</td>
                    <td>{{ $log->latency_ms !== null ? number_format($log->latency_ms, 0, ',', '.').' ms' : '—' }}</td>
                    <td>{{ $log->retry_count }}</td>
                    <td class="pe-3"><code>{{ $log->request_uuid }}</code></td>
                </tr>@endforeach</tbody>
            </table></div>
            <div class="p-3">{{ $logs->links() }}</div>
        @else
            <div class="p-5 text-center"><i class="fas fa-chart-line fa-2x text-muted mb-3" aria-hidden="true"></i><h2 class="h5">Belum ada log yang sesuai</h2><p class="text-muted mb-0">Ubah filter atau jalankan salah satu fitur AI.</p></div>
        @endif
    </div></div>
@endsection
