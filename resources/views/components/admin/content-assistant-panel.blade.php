@props(['target' => 'content'])

@if (config('ai.features.content_assistant'))
    <section class="admin-ai-panel" data-content-assistant data-target="{{ $target }}" data-endpoint="{{ route('admin.ai.content-assistant') }}">
        <div class="admin-ai-panel__header">
            <div>
                <h2>Asisten Konten AI</h2>
                <p>Saran tidak otomatis disimpan. Admin tetap meninjau dan mengedit sebelum publikasi.</p>
            </div>
        </div>

        <div class="admin-ai-panel__controls">
            <label for="ai_action_{{ $target }}" class="form-label">Jenis bantuan</label>
            <select id="ai_action_{{ $target }}" class="form-select" data-assistant-action>
                @foreach (\App\Services\Ai\Features\ContentAssistantService::actionLabels() as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </select>
            <button type="button" class="btn btn-primary" data-assistant-submit>
                <i class="fas fa-wand-magic-sparkles me-1" aria-hidden="true"></i>
                Buat Saran
            </button>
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
            </div>
        </div>

        <div class="admin-ai-panel__warnings" data-assistant-warnings hidden></div>
    </section>
@endif
