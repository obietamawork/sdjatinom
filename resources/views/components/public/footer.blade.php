<footer class="site-footer">
    @php
        $footerSettings = app(\App\Services\Settings\SiteSettingService::class)->get();
        $schoolName = $footerSettings->school_name ?? 'SD Negeri 1 Jatinom';
        $hasSocial = $footerSettings->facebook_url || $footerSettings->instagram_url || $footerSettings->youtube_url;
        $hasContact = $footerSettings->phone || $footerSettings->email || $footerSettings->office_hours;
        // Same grouping as the navbar so visitors find links where they expect them.
        $linkGroups = [
            'Layanan' => [
                'ppdb.index' => 'PPDB',
                'complaints.index' => 'Kritik & Pengaduan',
                'contact.index' => 'Kontak',
            ],
            'Informasi' => [
                'posts.index' => 'Berita',
                'announcements.index' => 'Pengumuman',
                'agendas.index' => 'Agenda',
                'pages.index' => 'Halaman Sekolah',
            ],
            'Direktori' => [
                'staff-members.index' => 'Guru dan Staf',
                'facilities.index' => 'Fasilitas',
                'achievements.index' => 'Prestasi',
                'downloads.index' => 'Unduhan',
            ],
            'Galeri' => [
                'photo-gallery.index' => 'Galeri Foto',
                'video-gallery.index' => 'Galeri Video',
            ],
        ];
    @endphp
    <div class="container">
        <div class="site-footer__grid">
            {{-- School identity, address, contact, and social --}}
            <div class="site-footer__brand">
                <a href="{{ route('home') }}" class="site-footer__identity">
                    <x-brand-logo alt="" class="site-footer__logo" />
                    <span class="site-footer__name">{{ $schoolName }}</span>
                </a>
                @if ($footerSettings->tagline)
                    <p class="site-footer__tagline">{{ $footerSettings->tagline }}</p>
                @endif
                @if ($footerSettings->address)
                    <address>
                        {!! nl2br(e($footerSettings->address)) !!}
                    </address>
                @endif
                @if ($hasContact)
                    <ul class="site-footer__contact">
                        @if ($footerSettings->phone)
                            <li><i class="fas fa-phone" aria-hidden="true"></i>{{ $footerSettings->phone }}</li>
                        @endif
                        @if ($footerSettings->email)
                            <li><i class="fas fa-envelope" aria-hidden="true"></i>{{ $footerSettings->email }}</li>
                        @endif
                        @if ($footerSettings->office_hours)
                            <li><i class="fas fa-clock" aria-hidden="true"></i>{{ $footerSettings->office_hours }}</li>
                        @endif
                    </ul>
                @endif
                @if ($hasSocial)
                    <div class="site-footer__social">
                        <h2>Ikuti Kami</h2>
                        <div class="footer-social-links">
                            @if ($footerSettings->facebook_url)
                                <a href="{{ $footerSettings->facebook_url }}" target="_blank" rel="noopener noreferrer" aria-label="Facebook">
                                    <i class="fab fa-facebook-f" aria-hidden="true"></i>
                                </a>
                            @endif
                            @if ($footerSettings->instagram_url)
                                <a href="{{ $footerSettings->instagram_url }}" target="_blank" rel="noopener noreferrer" aria-label="Instagram">
                                    <i class="fab fa-instagram" aria-hidden="true"></i>
                                </a>
                            @endif
                            @if ($footerSettings->youtube_url)
                                <a href="{{ $footerSettings->youtube_url }}" target="_blank" rel="noopener noreferrer" aria-label="YouTube">
                                    <i class="fab fa-youtube" aria-hidden="true"></i>
                                </a>
                            @endif
                        </div>
                    </div>
                @endif
            </div>

            {{-- Grouped site links --}}
            <nav class="site-footer__nav" aria-label="Tautan footer">
                @foreach ($linkGroups as $heading => $links)
                    <div>
                        <h2>{{ $heading }}</h2>
                        <ul class="footer-links">
                            @foreach ($links as $routeName => $label)
                                <li><a href="{{ route($routeName) }}">{{ $label }}</a></li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            </nav>
        </div>

        <div class="footer-bottom">
            <p class="mb-0">
                @if ($footerSettings->footer_text)
                    {!! nl2br(e($footerSettings->footer_text)) !!}
                @else
                    &copy; {{ date('Y') }} {{ $schoolName }}. Hak cipta dilindungi undang-undang.
                @endif
            </p>
            <ul class="footer-bottom__links">
                <li><a href="{{ route('search.index') }}">Pencarian</a></li>
                <li><a href="{{ route('privacy.index') }}">Kebijakan Privasi</a></li>
            </ul>
        </div>
    </div>
</footer>
