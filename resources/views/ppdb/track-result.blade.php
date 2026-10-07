@extends('layouts.public')

@section('title', 'Status PPDB')
@section('meta_description', 'Status pendaftaran PPDB SD Negeri 1 Jatinom.')
@section('robots', 'noindex,nofollow')

@section('content')
    <section class="ppdb-success tracking-result" aria-labelledby="ppdb-tracking-title">
        <span class="ppdb-success__icon" aria-hidden="true"><i class="fas fa-route"></i></span>
        <span class="ppdb-kicker">Status Pendaftaran</span>
        <h1 id="ppdb-tracking-title">{{ $applicant->status->label() }}</h1>
        <p>Berikut status terbaru untuk nomor pendaftaran yang Anda masukkan.</p>

        <div class="ppdb-registration-number">
            <span>Nomor Pendaftaran</span>
            <strong>{{ $applicant->registration_number }}</strong>
        </div>

        <dl class="tracking-result__meta">
            <div><dt>Periode</dt><dd>{{ $applicant->period->name }}</dd></div>
            <div><dt>Dikirim</dt><dd>{{ $applicant->submitted_at?->timezone('Asia/Jakarta')->isoFormat('D MMMM YYYY, HH:mm') }} WIB</dd></div>
        </dl>

        @if ($applicant->status === \App\Enums\PpdbApplicantStatus::NeedsRevision)
            <p class="tracking-result__notice">Pendaftaran memerlukan perbaikan. Silakan hubungi sekolah melalui <a href="{{ route('contact.index') }}">kontak resmi</a> untuk memperoleh arahan.</p>
        @elseif ($applicant->status === \App\Enums\PpdbApplicantStatus::Accepted)
            <p class="tracking-result__notice">Pendaftaran tercatat diterima. Silakan mengikuti arahan lanjutan dari sekolah.</p>
        @elseif ($applicant->status === \App\Enums\PpdbApplicantStatus::Rejected)
            <p class="tracking-result__notice">Pendaftaran tercatat belum dapat diterima. Silakan hubungi sekolah melalui <a href="{{ route('contact.index') }}">kontak resmi</a> bila memerlukan penjelasan.</p>
        @else
            <p class="tracking-result__notice">Status dapat berubah setelah pemeriksaan administrasi selesai.</p>
        @endif

        <div class="tracking-result__timeline" aria-labelledby="ppdb-history-title">
            <h2 id="ppdb-history-title">Riwayat status</h2>
            <ol class="ppdb-history">
                @forelse ($applicant->statusHistories as $history)
                    <li>
                        <strong>{{ $history->to_status->label() }}</strong>
                        <small>{{ $history->created_at->timezone('Asia/Jakarta')->isoFormat('D MMM YYYY, HH:mm') }} WIB</small>
                    </li>
                @empty
                    <li class="text-muted">Riwayat status belum tersedia.</li>
                @endforelse
            </ol>
        </div>

        <div class="ppdb-form__actions">
            <a href="{{ route('ppdb.tracking') }}" class="btn-public-ghost"><i class="fas fa-magnifying-glass" aria-hidden="true"></i> Lacak nomor lain</a>
            <a href="{{ route('contact.index') }}" class="btn-public-primary"><i class="fas fa-phone" aria-hidden="true"></i> Kontak sekolah</a>
        </div>
    </section>
@endsection
