<footer class="site-footer">
    @php
        $footerSettings = app(\App\Services\Settings\SiteSettingService::class)->get();
        $hasSocial = $footerSettings->facebook_url || $footerSettings->instagram_url || $footerSettings->youtube_url;
        $hasContact = $footerSettings->phone || $footerSettings->email || $footerSettings->office_hours;
        $hasAddress = $footerSettings->address;
        $hasQuickLinks = true; // Always show quick links
        $showContactColumn = $hasContact || $hasSocial;
    @endphp
    <div class="container">
        <div class="row g-4">
            {{-- School Info --}}
            <div class="col-lg-4 col-md-12">
                <div class="site-footer__identity">
                    <x-brand-logo alt="" class="site-footer__logo" />
                    <h2>{{ $footerSettings->school_name ?? 'SD Negeri 1 Jatinom' }}</h2>
                </div>
                @if ($footerSettings->tagline)
                    <p class="mb-2 small site-footer__tagline">{{ $footerSettings->tagline }}</p>
                @endif
                @if ($hasAddress)
                    <address>
                        {!! nl2br(e($footerSettings->address)) !!}
                    </address>
                @endif
            </div>

            {{-- Quick Links --}}
            <div class="{{ $showContactColumn ? 'col-lg-5' : 'col-lg-8' }} col-md-7 col-sm-12">
                <h2>Menu</h2>
                <ul class="footer-quick-links">
                    <li><a href="{{ route('home') }}">Beranda</a></li>
                    <li><a href="{{ route('ppdb.index') }}">PPDB</a></li>
                    <li><a href="{{ route('complaints.index') }}">Kritik &amp; Pengaduan</a></li>
                    <li><a href="{{ route('pages.index') }}">Halaman Sekolah</a></li>
                    <li><a href="{{ route('posts.index') }}">Berita</a></li>
                    <li><a href="{{ route('announcements.index') }}">Pengumuman</a></li>
                    <li><a href="{{ route('agendas.index') }}">Agenda</a></li>
                    <li><a href="{{ route('staff-members.index') }}">Guru dan Staf</a></li>
                    <li><a href="{{ route('facilities.index') }}">Fasilitas</a></li>
                    <li><a href="{{ route('achievements.index') }}">Prestasi</a></li>
                    <li><a href="{{ route('downloads.index') }}">Unduhan</a></li>
                    <li><a href="{{ route('photo-gallery.index') }}">Galeri Foto</a></li>
                    <li><a href="{{ route('video-gallery.index') }}">Galeri Video</a></li>
                    <li><a href="{{ route('search.index') }}">Pencarian</a></li>
                    <li><a href="{{ route('contact.index') }}">Kontak</a></li>
                    <li><a href="{{ route('privacy.index') }}">Kebijakan Privasi</a></li>
                </ul>
            </div>

            {{-- Contact & Social --}}
            @if ($showContactColumn)
            <div class="col-lg-3 col-md-5 col-sm-12">
                @if ($hasContact)
                    <h2>Kontak</h2>
                    @if ($footerSettings->phone)
                        <p class="mb-1">
                            <i class="fas fa-phone me-1" aria-hidden="true"></i>
                            {{ $footerSettings->phone }}
                        </p>
                    @endif
                    @if ($footerSettings->email)
                        <p class="mb-1">
                            <i class="fas fa-envelope me-1" aria-hidden="true"></i>
                            {{ $footerSettings->email }}
                        </p>
                    @endif
                    @if ($footerSettings->office_hours)
                        <p class="mb-1 small">
                            <i class="fas fa-clock me-1" aria-hidden="true"></i>
                            {{ $footerSettings->office_hours }}
                        </p>
                    @endif
                @endif
                @if ($hasSocial)
                    <div class="mt-2">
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
            @endif
        </div>
        <div class="footer-bottom">
            <p class="mb-0">
                @if ($footerSettings->footer_text)
                    {!! nl2br(e($footerSettings->footer_text)) !!}
                @else
                    &copy; {{ date('Y') }} {{ $footerSettings->school_name ?? 'SD Negeri 1 Jatinom' }}. Hak cipta dilindungi undang-undang.
                @endif
            </p>
        </div>
    </div>
</footer>
