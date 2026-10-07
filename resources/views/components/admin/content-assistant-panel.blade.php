@props([
    'target' => 'content',
    'titleTarget' => null,
    'metaTarget' => null,
    'altTarget' => null,
])

@if (config('ai.features.content_assistant'))
    <section class="admin-ai-panel" data-content-assistant data-target="{{ $target }}" data-endpoint="{{ route('admin.ai.content-assistant') }}">
        <div class="admin-ai-panel__header">
            <div>
                <h2>Asisten Konten AI</h2>
                <p>Saran tidak otomatis disimpan. Admin tetap meninjau dan mengedit sebelum digunakan.</p>
            </div>
        </div>

        <div class="admin-ai-panel__controls">
            <button type="button" class="btn btn-primary" data-assistant-submit data-assistant-action="improve" data-apply-target="{{ $target }}">
                <i class="fas fa-wand-magic-sparkles me-1" aria-hidden="true"></i>
                Rekomendasi AI
            </button>

            @if ($titleTarget)
                <button type="button" class="btn btn-outline-secondary btn-sm" data-assistant-submit data-assistant-action="suggest_titles">
                    Sarankan judul
                </button>
            @endif
            @if ($metaTarget)
                <button type="button" class="btn btn-outline-secondary btn-sm" data-assistant-submit data-assistant-action="meta_description" data-apply-target="{{ $metaTarget }}">
                    Buat meta description
                </button>
            @endif
            @if ($altTarget)
                <button type="button" class="btn btn-outline-secondary btn-sm" data-assistant-submit data-assistant-action="suggest_alt_text" data-apply-target="{{ $altTarget }}">
                    Sarankan alt text
                </button>
            @endif
        </div>

        <div class="admin-ai-panel__status" data-assistant-status role="status" aria-live="polite"></div>

        <div class="admin-ai-panel__comparison" data-assistant-result hidden>
            <div>
                <h3>Teks Asli</h3>
                <pre data-assistant-original></pre>
            </div>
            <div>
                <h3>Saran AI</h3>
                <textarea rows="8" data-assistant-suggestion></textarea>
                <button type="button" class="btn btn-outline-primary btn-sm mt-2" data-assistant-apply hidden>
                    <i class="fas fa-check me-1" aria-hidden="true"></i>
                    Gunakan saran ini
                </button>
            </div>
        </div>

        <div class="admin-ai-panel__warnings" data-assistant-warnings hidden></div>
    </section>
@endif
