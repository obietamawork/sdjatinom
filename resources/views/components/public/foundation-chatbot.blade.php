@props([
    'type',
    'title',
    'description',
    'endpoint',
    'welcome',
    'notice' => 'Chat ini hanya memberi panduan. Pengiriman data tetap melalui formulir standar dan memerlukan tindakan eksplisit Anda.',
    'inputLabel' => 'Tanyakan hal lain',
    'placeholder' => 'Tulis pertanyaan singkat...',
])

<section class="foundation-chatbot" data-foundation-chatbot data-endpoint="{{ $endpoint }}" aria-labelledby="{{ $type }}-chatbot-title">
    <header class="foundation-chatbot__header">
        <span class="foundation-chatbot__icon" aria-hidden="true"><i class="fas fa-comments"></i></span>
        <div>
            <span class="ppdb-kicker">Asisten Tahap Awal</span>
            <h2 id="{{ $type }}-chatbot-title">{{ $title }}</h2>
            <p>{{ $description }}</p>
        </div>
    </header>

    <div class="foundation-chatbot__body">
        <div class="foundation-chatbot__messages" data-foundation-messages aria-live="polite">
            <div class="foundation-chatbot__message foundation-chatbot__message--assistant">
                {{ $welcome->answer }}
            </div>
        </div>

        <div class="foundation-chatbot__redirect" data-foundation-redirect hidden></div>

        <div class="foundation-chatbot__actions" data-foundation-actions aria-label="Pilihan jawaban">
            @foreach ($welcome->suggestedActions as $action)
                <button type="button" data-foundation-action="{{ $action->action }}">{{ $action->label }}</button>
            @endforeach
        </div>

        <form class="foundation-chatbot__form" data-foundation-form>
            @csrf
            <label for="{{ $type }}-chatbot-message">{{ $inputLabel }}</label>
            <div>
                <input type="text" id="{{ $type }}-chatbot-message" name="message" minlength="3" maxlength="500"
                       placeholder="{{ $placeholder }}" required data-foundation-input>
                <button type="submit" class="btn-public-secondary">
                    <i class="fas fa-paper-plane" aria-hidden="true"></i>
                    Kirim
                </button>
            </div>
        </form>
    </div>

    <p class="foundation-chatbot__notice">
        <i class="fas fa-circle-info" aria-hidden="true"></i>
        {{ $notice }}
    </p>
</section>
