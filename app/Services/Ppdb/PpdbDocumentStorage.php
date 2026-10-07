<?php

namespace App\Services\Ppdb;

use App\Enums\PpdbDocumentType;
use App\Models\PpdbApplicant;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class PpdbDocumentStorage
{
    public function store(UploadedFile $file, PpdbApplicant $applicant, PpdbDocumentType $type): array
    {
        $extension = strtolower($file->extension() ?: $file->getClientOriginalExtension());
        $filename = Str::uuid().'.'.$extension;
        $directory = 'ppdb/documents/'.$applicant->getKey();
        $path = $file->storeAs($directory, $filename, $this->disk());

        if (! is_string($path)) {
            throw new RuntimeException('Dokumen PPDB gagal disimpan.');
        }

        return [
            'type' => $type,
            'original_name' => Str::limit(basename($file->getClientOriginalName()), 255, ''),
            'stored_path' => $path,
            'mime_type' => (string) $file->getMimeType(),
            'size' => (int) $file->getSize(),
        ];
    }

    public function delete(?string $path): void
    {
        if ($path !== null && $path !== '') {
            Storage::disk($this->disk())->delete($path);
        }
    }

    public function disk(): string
    {
        return (string) config('ppdb.disk', 'local');
    }
}
