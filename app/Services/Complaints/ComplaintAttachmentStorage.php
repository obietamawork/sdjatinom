<?php

namespace App\Services\Complaints;

use App\Models\ComplaintTicket;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class ComplaintAttachmentStorage
{
    /** @return array<string, int|string> */
    public function store(UploadedFile $file, ComplaintTicket $ticket): array
    {
        $extension = strtolower($file->extension() ?: $file->getClientOriginalExtension());
        $filename = Str::uuid().'.'.$extension;
        $path = $file->storeAs('complaints/attachments/'.$ticket->getKey(), $filename, $this->disk());

        if (! is_string($path)) {
            throw new RuntimeException('Lampiran pengaduan gagal disimpan.');
        }

        return [
            'attachment_original_name' => Str::limit(basename($file->getClientOriginalName()), 255, ''),
            'attachment_stored_path' => $path,
            'attachment_mime_type' => (string) $file->getMimeType(),
            'attachment_size' => (int) $file->getSize(),
        ];
    }

    public function delete(?string $path): void
    {
        if (filled($path)) {
            Storage::disk($this->disk())->delete($path);
        }
    }

    public function disk(): string
    {
        return (string) config('complaints.disk', 'local');
    }
}
