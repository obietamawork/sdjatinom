@extends('layouts.admin')

@section('title', 'Guru dan Staf — Admin')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 fw-bold mb-0">Guru dan Staf</h1>
            <p class="text-muted small mb-0">Kelola profil guru dan tenaga kependidikan</p>
        </div>
        <a href="{{ route('admin.staff-members.create') }}" class="btn btn-primary">
            <i class="fas fa-plus me-1" aria-hidden="true"></i>
            Tambah Profil
        </a>
    </div>

    {{-- Search and Filter --}}
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('admin.staff-members.index') }}" class="row g-3">
                <div class="col-md-3">
                    <label for="search" class="form-label small fw-medium">Cari</label>
                    <input type="text" id="search" name="search" class="form-control"
                           placeholder="Cari nama, slug, jabatan, atau bidang tugas..."
                           value="{{ request('search') }}">
                </div>
                <div class="col-md-2">
                    <label for="type" class="form-label small fw-medium">Jenis</label>
                    <select id="type" name="type" class="form-select">
                        <option value="">Semua</option>
                        <option value="teacher" @selected(request('type') === 'teacher')>Guru</option>
                        <option value="staff" @selected(request('type') === 'staff')>Tenaga Kependidikan</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label for="is_active" class="form-label small fw-medium">Status Aktif</label>
                    <select id="is_active" name="is_active" class="form-select">
                        <option value="">Semua</option>
                        <option value="1" @selected(request('is_active') === '1')>Aktif</option>
                        <option value="0" @selected(request('is_active') === '0')>Nonaktif</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label for="is_public" class="form-label small fw-medium">Tampil Publik</label>
                    <select id="is_public" name="is_public" class="form-select">
                        <option value="">Semua</option>
                        <option value="1" @selected(request('is_public') === '1')>Ditampilkan</option>
                        <option value="0" @selected(request('is_public') === '0')>Disembunyikan</option>
                    </select>
                </div>
                <div class="col-md-3 d-flex align-items-end">
                    <button type="submit" class="btn btn-outline-secondary w-100">
                        <i class="fas fa-search me-1" aria-hidden="true"></i>
                        Cari
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- Staff Members Table --}}
    <div class="card shadow-sm border-0">
        <div class="card-body p-0">
            @if ($staffMembers->count() > 0)
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-3">Nama</th>
                                <th>Jenis</th>
                                <th>Jabatan</th>
                                <th>Bidang Tugas</th>
                                <th>Aktif</th>
                                <th>Publik</th>
                                <th>Urutan</th>
                                <th>Diperbarui</th>
                                <th class="text-end pe-3">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($staffMembers as $member)
                                <tr>
                                    <td class="ps-3 fw-medium">
                                        {{ $member->name }}
                                        <br>
                                        <small class="text-muted"><code>{{ $member->slug }}</code></small>
                                    </td>
                                    <td>
                                        <span class="badge {{ $member->type === \App\Enums\StaffMemberType::Teacher ? 'bg-primary' : 'bg-info' }}">
                                            {{ $member->type->label() }}
                                        </span>
                                    </td>
                                    <td class="small">{{ $member->position }}</td>
                                    <td class="small">{{ $member->subject_or_duty ?? '—' }}</td>
                                    <td>
                                        @if ($member->is_active)
                                            <i class="fas fa-check-circle text-success" aria-hidden="true" title="Aktif"></i>
                                        @else
                                            <i class="fas fa-times-circle text-danger" aria-hidden="true" title="Nonaktif"></i>
                                        @endif
                                    </td>
                                    <td>
                                        @if ($member->is_public)
                                            <i class="fas fa-eye text-success" aria-hidden="true" title="Ditampilkan"></i>
                                        @else
                                            <i class="fas fa-eye-slash text-muted" aria-hidden="true" title="Disembunyikan"></i>
                                        @endif
                                    </td>
                                    <td class="small text-muted">{{ $member->sort_order }}</td>
                                    <td class="small text-muted">
                                        {{ $member->updated_at->timezone('Asia/Jakarta')->isoFormat('D MMM YYYY, HH:mm') }}
                                    </td>
                                    <td class="text-end pe-3">
                                        <a href="{{ route('admin.staff-members.edit', $member) }}"
                                           class="btn btn-sm btn-outline-primary me-1"
                                           title="Edit profil">
                                            <i class="fas fa-edit" aria-hidden="true"></i>
                                            <span class="visually-hidden">Edit</span>
                                        </a>
                                        <form action="{{ route('admin.staff-members.destroy', $member) }}"
                                              method="POST" class="d-inline"
                                              onsubmit="return confirm('Apakah Anda yakin ingin menghapus profil «{{ $member->name }}»?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger"
                                                    title="Hapus profil">
                                                <i class="fas fa-trash" aria-hidden="true"></i>
                                                <span class="visually-hidden">Hapus</span>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="px-3 py-3 border-top">
                    {{ $staffMembers->links() }}
                </div>
            @else
                <div class="text-center py-5">
                    <i class="fas fa-users fa-3x text-muted mb-3" aria-hidden="true"></i>
                    <p class="text-muted mb-0">
                        @if (request('search') || request('type') || request('is_active') !== null || request('is_public') !== null)
                            Tidak ada profil yang sesuai dengan pencarian.
                        @else
                            Belum ada profil guru atau staf. Silakan tambah profil baru.
                        @endif
                    </p>
                </div>
            @endif
        </div>
    </div>
@endsection