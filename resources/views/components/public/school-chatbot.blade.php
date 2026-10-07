@if (config('ai.features.school_chatbot'))
    <section class="school-chatbot" data-school-chatbot data-endpoint="{{ route('chatbot.school') }}" aria-label="Asisten layanan sekolah">
        <button type="button" class="school-chatbot__toggle" data-chatbot-toggle aria-expanded="false">
            <i class="fas fa-comments" aria-hidden="true"></i>
            <span>Tanya Sekolah</span>
        </button>

        <div class="school-chatbot__panel" data-chatbot-panel hidden>
            <div class="school-chatbot__header">
                <div>
                    <h2>Asisten Sekolah</h2>
                    <p data-chatbot-mode-label>Menu layanan</p>
                </div>
                <button type="button" class="school-chatbot__close" data-chatbot-close aria-label="Tutup chatbot">
                    <i class="fas fa-times" aria-hidden="true"></i>
                </button>
            </div>

            <nav class="school-chatbot__menu" aria-label="Pilih layanan chatbot">
                <p>Pilih layanan <span>diproses aman oleh server</span></p>
                <div class="school-chatbot__menu-grid">
                    <button type="button"
                            data-chatbot-tool="{{ \App\Enums\PublicChatbotTool::SchoolInformation->value }}"
                            data-endpoint="{{ route('chatbot.school') }}"
                            data-label="Informasi Sekolah"
                            data-placeholder="Tanyakan informasi sekolah...">
                        <i class="fas fa-school" aria-hidden="true"></i>
                        <span>Informasi Sekolah</span>
                    </button>
                    @if (config('ai.features.ppdb_chatbot_foundation'))
                        <button type="button"
                                data-chatbot-tool="{{ \App\Enums\PublicChatbotTool::PpdbRegistration->value }}"
                                data-endpoint="{{ route('chatbot.ppdb.entry') }}"
                                data-start-action="{{ \App\Enums\PpdbChatEntryAction::Start->value }}"
                                data-label="Pendaftaran PPDB"
                                data-placeholder="Ketik jawaban sesuai pertanyaan PPDB...">
                            <i class="fas fa-user-plus" aria-hidden="true"></i>
                            <span>Pendaftaran PPDB</span>
                        </button>
                    @endif
                    @if (config('ai.features.complaint_chatbot_foundation'))
                        <button type="button"
                                data-chatbot-tool="{{ \App\Enums\PublicChatbotTool::ComplaintSubmission->value }}"
                                data-endpoint="{{ route('chatbot.complaint.entry') }}"
                                data-start-action="{{ \App\Enums\ComplaintChatEntryAction::Start->value }}"
                                data-label="Pengaduan"
                                data-placeholder="Ketik jawaban sesuai pertanyaan pengaduan...">
                            <i class="fas fa-comment-dots" aria-hidden="true"></i>
                            <span>Pengaduan</span>
                        </button>
                    @endif
                </div>
            </nav>

            <div class="school-chatbot__messages" data-chatbot-messages aria-live="polite">
                <div class="school-chatbot__message school-chatbot__message--bot">
                    Halo! Pilih Informasi Sekolah, Pendaftaran PPDB, atau Pengaduan. Semua proses penting divalidasi oleh server dan memerlukan konfirmasi Anda.
                </div>
            </div>

            <div class="school-chatbot__redirect" data-chatbot-redirect hidden></div>

            <div class="school-chatbot__actions" data-chatbot-actions aria-label="Pilihan jawaban"></div>

            <form class="school-chatbot__form" data-chatbot-form>
                @csrf
                <label for="school-chatbot-question" class="visually-hidden" data-chatbot-input-label>Pertanyaan atau jawaban</label>
                <textarea id="school-chatbot-question" name="question" rows="2" maxlength="1000" required
                          placeholder="Pilih layanan atau tulis pertanyaan..." data-chatbot-input></textarea>
                <div class="school-chatbot__file" data-chatbot-file-field hidden>
                    <label for="school-chatbot-document" data-chatbot-file-label>Dokumen PPDB</label>
                    <input id="school-chatbot-document" type="file" data-chatbot-file>
                    <small>PDF, JPG, JPEG, PNG, atau WebP. Maksimal {{ round(config('ppdb.documents.max_size_kb', 8192) / 1024) }} MB.</small>
                </div>
                <button type="submit" class="school-chatbot__send">
                    <i class="fas fa-paper-plane" aria-hidden="true"></i>
                    <span>Kirim</span>
                </button>
            </form>

            <p class="school-chatbot__privacy">
                <i class="fas fa-shield-halved" aria-hidden="true"></i>
                AI tidak dapat mengirim data, membuat keputusan PPDB, atau mengubah status. Aksi hanya dijalankan melalui workflow server yang diizinkan.
            </p>
        </div>
    </section>
@endif
