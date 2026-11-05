@props(['health', 'compact' => false])

@php
    $problem = match (true) {
        ! $health['enabled'] => 'AI dimatikan (AI_ENABLED=false)',
        ! $health['key_configured'] => 'API key belum diisi',
        ! $health['healthy'] => 'Banyak permintaan gagal dalam 24 jam terakhir',
        default => null,
    };
@endphp

<section class="card border-0 shadow-sm mb-4" aria-labelledby="ai-status-title">
    <div class="card-body">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
            <h2 id="ai-status-title" class="h6 fw-bold small text-muted text-uppercase mb-0">
                <i class="fas fa-robot me-1" aria-hidden="true"></i>Status AI
            </h2>
            @if ($problem === null)
                <span class="badge bg-success"><i class="fas fa-circle-check me-1" aria-hidden="true"></i>Aktif</span>
            @else
                <span class="badge bg-danger"><i class="fas fa-triangle-exclamation me-1" aria-hidden="true"></i>Perlu perhatian</span>
            @endif
        </div>

        @if ($problem !== null)
            <p class="mb-2 text-danger fw-medium">{{ $problem }}</p>
        @endif

        <ul class="list-unstyled small mb-0">
            <li>{{ $health['key_configured'] ? 'API key terpasang' : 'API key belum diisi' }} · Model utama: <code>{{ $health['default_model'] }}</code></li>
            <li>Hari ini: {{ number_format($health['used_today'], 0, ',', '.') }} dari batas {{ $health['daily_limit'] > 0 ? number_format($health['daily_limit'], 0, ',', '.') : 'tanpa batas' }} permintaan</li>
            <li>24 jam terakhir: {{ $health['last_24h']['success'] }} berhasil, {{ $health['last_24h']['error'] }} gagal</li>
            @if ($health['last_error'])
                <li>Error terakhir: {{ $health['last_error']['label'] }} ({{ $health['last_error']['at'] }} WIB)</li>
            @endif
        </ul>

        @if ($compact)
            <a href="{{ route('admin.ai-usage.index') }}" class="small d-inline-block mt-2">Lihat detail dan tes koneksi</a>
        @else
            <details class="small mt-2">
                <summary>Model per fitur</summary>
                <ul class="mb-0 mt-1">
                    @foreach ($health['models'] as $feature => $model)
                        <li>{{ $feature }}: <code>{{ $model }}</code></li>
                    @endforeach
                </ul>
            </details>
            <form method="POST" action="{{ route('admin.ai-usage.test') }}" class="mt-3">
                @csrf
                <button type="submit" class="btn btn-sm btn-outline-primary">
                    <i class="fas fa-plug me-1" aria-hidden="true"></i>Tes Koneksi AI
                </button>
                <span class="small text-muted ms-2">Mengirim satu permintaan kecil ke model (memakai kuota).</span>
            </form>
        @endif
    </div>
</section>
