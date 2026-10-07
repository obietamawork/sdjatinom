<?php

namespace App\Console\Commands;

use App\Enums\ComplaintStatus;
use App\Enums\PpdbApplicantStatus;
use App\Models\AiUsageLog;
use App\Models\ComplaintTicket;
use App\Models\PpdbApplicant;
use App\Services\Complaints\ComplaintAttachmentStorage;
use App\Services\Ppdb\PpdbDocumentStorage;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Throwable;

class DataRetentionCommand extends Command
{
    protected $signature = 'data:retention
                            {--execute : Permanently delete eligible records}
                            {--confirm= : Required exact phrase HAPUS-PERMANEN when executing}';

    protected $description = 'Audit or execute the approved data-retention policy';

    public function handle(
        PpdbDocumentStorage $ppdbStorage,
        ComplaintAttachmentStorage $complaintStorage,
    ): int {
        $periods = $this->periods();
        $configured = array_filter($periods, fn (?int $days): bool => $days !== null);

        if ($configured === []) {
            $this->warn('Belum ada durasi retensi yang disetujui. Tidak ada data yang diproses.');

            return self::SUCCESS;
        }

        $queries = $this->eligibleQueries($periods);
        $rows = collect($queries)->map(fn (array $item, string $key): array => [
            $item['label'],
            $periods[$key].' hari',
            number_format($item['query']->count(), 0, ',', '.'),
        ])->values()->all();

        $this->table(['Data', 'Durasi', 'Kandidat terminal'], $rows);

        if (! $this->option('execute')) {
            $this->info('Mode audit: tidak ada data yang dihapus.');

            return self::SUCCESS;
        }

        if ($this->option('confirm') !== 'HAPUS-PERMANEN') {
            $this->error('Penghapusan dibatalkan. Gunakan --confirm=HAPUS-PERMANEN setelah backup terverifikasi.');

            return self::FAILURE;
        }

        try {
            $deleted = [
                'ppdb' => isset($queries['ppdb'])
                    ? $this->deletePpdb($queries['ppdb']['query'], $ppdbStorage)
                    : 0,
                'complaint' => isset($queries['complaint'])
                    ? $this->deleteComplaints($queries['complaint']['query'], $complaintStorage)
                    : 0,
                'ai_usage' => isset($queries['ai_usage'])
                    ? $queries['ai_usage']['query']->delete()
                    : 0,
            ];
        } catch (Throwable $exception) {
            report($exception);
            $this->error('Retensi berhenti karena terjadi kegagalan. Periksa log aplikasi sebelum mencoba lagi.');

            return self::FAILURE;
        }

        $this->info(sprintf(
            'Retensi selesai: %d PPDB, %d pengaduan, dan %d log AI dihapus.',
            $deleted['ppdb'],
            $deleted['complaint'],
            $deleted['ai_usage'],
        ));

        return self::SUCCESS;
    }

    /** @return array{ppdb: ?int, complaint: ?int, ai_usage: ?int} */
    private function periods(): array
    {
        return [
            'ppdb' => $this->validDays(config('retention.ppdb_days')),
            'complaint' => $this->validDays(config('retention.complaint_days')),
            'ai_usage' => $this->validDays(config('retention.ai_usage_days')),
        ];
    }

    /** @param array{ppdb: ?int, complaint: ?int, ai_usage: ?int} $periods
     * @return array<string, array{label: string, query: Builder}>
     */
    private function eligibleQueries(array $periods): array
    {
        $queries = [];

        if ($periods['ppdb'] !== null) {
            $queries['ppdb'] = [
                'label' => 'Pendaftar PPDB',
                'query' => PpdbApplicant::query()
                    ->whereIn('status', [PpdbApplicantStatus::Accepted->value, PpdbApplicantStatus::Rejected->value])
                    ->where('submitted_at', '<=', Carbon::now()->subDays($periods['ppdb'])),
            ];
        }

        if ($periods['complaint'] !== null) {
            $queries['complaint'] = [
                'label' => 'Pengaduan',
                'query' => ComplaintTicket::query()
                    ->whereIn('status', [ComplaintStatus::Resolved->value, ComplaintStatus::Rejected->value])
                    ->where('submitted_at', '<=', Carbon::now()->subDays($periods['complaint'])),
            ];
        }

        if ($periods['ai_usage'] !== null) {
            $queries['ai_usage'] = [
                'label' => 'Log penggunaan AI',
                'query' => AiUsageLog::query()
                    ->where('created_at', '<=', Carbon::now()->subDays($periods['ai_usage'])),
            ];
        }

        return $queries;
    }

    private function deletePpdb(Builder $query, PpdbDocumentStorage $storage): int
    {
        $deleted = 0;

        $query->with('documents')->eachById(function (PpdbApplicant $applicant) use (&$deleted, $storage): void {
            $paths = $applicant->documents->pluck('stored_path')->filter()->all();

            DB::transaction(fn () => $applicant->delete());

            foreach ($paths as $path) {
                $storage->delete($path);
            }

            $deleted++;
        });

        return $deleted;
    }

    private function deleteComplaints(Builder $query, ComplaintAttachmentStorage $storage): int
    {
        $deleted = 0;

        $query->eachById(function (ComplaintTicket $ticket) use (&$deleted, $storage): void {
            $path = $ticket->attachment_stored_path;

            DB::transaction(fn () => $ticket->delete());
            $storage->delete($path);
            $deleted++;
        });

        return $deleted;
    }

    private function validDays(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        $days = filter_var($value, FILTER_VALIDATE_INT);

        return is_int($days) && $days > 0 ? $days : null;
    }
}
