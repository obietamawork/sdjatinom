@if (config('ai.features.school_chatbot'))
    <section class="school-chatbot" data-school-chatbot data-endpoint="{{ route('chatbot.school') }}" aria-label="Chatbot informasi sekolah">
        <button type="button" class="school-chatbot__toggle" data-chatbot-toggle aria-expanded="false">
            <i class="fas fa-comments" aria-hidden="true"></i>
            <span>Tanya Sekolah</span>
        </button>

        <div class="school-chatbot__panel" data-chatbot-panel hidden>
            <div class="school-chatbot__header">
                <div>
                    <h2>Asisten Informasi</h2>
                    <p>Jawaban bersumber dari konten resmi website.</p>
                </div>
                <button type="button" class="school-chatbot__close" data-chatbot-close aria-label="Tutup chatbot">
                    <i class="fas fa-times" aria-hidden="true"></i>
                </button>
            </div>

            <div class="school-chatbot__messages" data-chatbot-messages aria-live="polite">
                <div class="school-chatbot__message school-chatbot__message--bot">
                    Silakan tanyakan profil sekolah, berita, pengumuman, agenda, fasilitas, guru, prestasi, unduhan, atau kontak.
                </div>
            </div>

            <form class="school-chatbot__form" data-chatbot-form>
                @csrf
                <label for="school-chatbot-question" class="visually-hidden">Pertanyaan</label>
                <textarea id="school-chatbot-question" name="question" rows="2" maxlength="1000" required
                          placeholder="Tulis pertanyaan..." data-chatbot-input></textarea>
                <button type="submit" class="school-chatbot__send">
                    <i class="fas fa-paper-plane" aria-hidden="true"></i>
                    <span>Kirim</span>
                </button>
            </form>
        </div>
    </section>
@endif
