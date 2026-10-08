@props([
    'action',
    'placeholder',
    'title' => 'Lacak status',
    'description' => 'Masukkan kode pelacakan yang diberikan setelah pengiriman.',
])

<section class="ppdb-form tracking-form" aria-labelledby="tracking-form-title">
    <div class="ppdb-form__section">
        <div class="ppdb-form__heading">
            <span aria-hidden="true"><i class="fas fa-magnifying-glass"></i></span>
            <div>
                <h2 id="tracking-form-title">{{ $title }}</h2>
                <p>{{ $description }}</p>
            </div>
        </div>

        <div class="tracking-form__notice">
            <i class="fas fa-shield-halved" aria-hidden="true"></i>
            <p>Cukup satu kode. Huruf besar/kecil, spasi, dan tanda hubung tidak berpengaruh. Kode tidak disimpan dalam bentuk asli oleh sistem.</p>
        </div>

        <form method="POST" action="{{ $action }}" novalidate>
            @csrf
            <div class="mb-3">
                <label for="tracking_token" class="form-label">Kode pelacakan <span aria-label="wajib">*</span></label>
                <input
                    id="tracking_token"
                    name="tracking_token"
                    type="text"
                    class="form-control form-control-lg text-uppercase @error('tracking_token') is-invalid @enderror"
                    placeholder="{{ $placeholder }}"
                    maxlength="40"
                    autocapitalize="characters"
                    autocomplete="off"
                    spellcheck="false"
                    aria-describedby="tracking_token_help"
                    required
                >
                @error('tracking_token')<div class="invalid-feedback">{{ $message }}</div>@enderror
                <div id="tracking_token_help" class="form-text">Kode tercetak di halaman bukti setelah pengiriman berhasil dan dikirim ke email jika Anda mengisinya.</div>
            </div>
            <button type="submit" class="btn-public-primary">
                <i class="fas fa-magnifying-glass me-1" aria-hidden="true"></i>
                Lihat status
            </button>
        </form>
    </div>
</section>
