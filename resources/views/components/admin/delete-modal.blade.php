@props([
    'id',
    'route',
    'label',
    'noun' => 'data ini',
    'note' => null,
])

<div class="modal fade" id="deleteModal-{{ $id }}" tabindex="-1" aria-labelledby="deleteModalLabel-{{ $id }}" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="deleteModalLabel-{{ $id }}">Konfirmasi Hapus</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <p class="{{ $note ? 'mb-1' : 'mb-0' }}">
                    Apakah Anda yakin ingin menghapus {{ $noun }} <strong>{{ $label }}</strong>?
                </p>
                @if ($note)
                    <p class="text-muted small mb-0">{{ $note }}</p>
                @endif
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <form method="POST" action="{{ $route }}" class="d-inline">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-danger">
                        <i class="fas fa-trash me-1" aria-hidden="true"></i>
                        Hapus
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
