<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Throwable;

class DeploymentAuditCommand extends Command
{
    protected $signature = 'deployment:audit
                            {--production : Enforce every production-only requirement}';

    protected $description = 'Audit shared-hosting, privacy, email, and AI deployment readiness';

    /** @var array<int, array{string, string, string}> */
    private array $results = [];

    public function handle(): int
    {
        $production = (bool) $this->option('production');

        $this->checkCoreRuntime();
        $this->checkPrivateStorage();
        $this->checkDatabase();
        $this->checkProductionConfiguration($production);

        $this->table(['Status', 'Pemeriksaan', 'Keterangan'], $this->results);

        $failures = collect($this->results)->where(fn (array $result) => $result[0] === 'GAGAL')->count();
        $warnings = collect($this->results)->where(fn (array $result) => $result[0] === 'PERINGATAN')->count();

        $this->newLine();
        $this->line("Hasil: {$failures} gagal, {$warnings} peringatan.");

        return $failures === 0 ? self::SUCCESS : self::FAILURE;
    }

    private function checkCoreRuntime(): void
    {
        $this->result(PHP_VERSION_ID >= 80300, 'PHP 8.3+', PHP_VERSION);
        $this->result(basename(public_path()) === 'public_html', 'Web root public_html', public_path());
        $this->result(is_file(public_path('index.php')), 'Front controller publik', 'public_html/index.php');
        $this->result(is_writable(storage_path()), 'Storage dapat ditulis', storage_path());
        $this->result(is_writable(base_path('bootstrap/cache')), 'Bootstrap cache dapat ditulis', base_path('bootstrap/cache'));
        $this->result(extension_loaded('gd') && function_exists('imagewebp'), 'GD dengan WebP', 'Wajib untuk optimasi gambar');
        $this->result(! extension_loaded('xdebug'), 'Xdebug nonaktif', 'Wajib pada produksi');
        $this->result(! filter_var(ini_get('expose_php'), FILTER_VALIDATE_BOOL), 'Versi PHP tidak diekspos', 'expose_php=Off');
        $this->warningOrPass(is_file(public_path('build/manifest.json')), 'Aset Vite tersedia', 'Jalankan npm run build sebelum rilis');
        $this->result(! is_file(public_path('.env')), '.env tidak publik', 'Rahasia harus berada di luar public_html');
        $favicon = public_path('favicon.ico');
        $faviconHeader = is_file($favicon) ? file_get_contents($favicon, false, null, 0, 4) : false;
        $this->result(
            is_string($faviconHeader) && strlen($faviconHeader) === 4 && unpack('vreserved/vtype', $faviconHeader) === ['reserved' => 0, 'type' => 1],
            'Favicon ICO valid',
            'public_html/favicon.ico',
        );
        $this->result(Route::has('sitemap') && Route::has('robots') && Route::has('privacy.index'), 'SEO dan privasi publik', 'sitemap, robots, kebijakan privasi');
    }

    private function checkPrivateStorage(): void
    {
        foreach (['PPDB' => config('ppdb.disk', 'local'), 'Pengaduan' => config('complaints.disk', 'local')] as $label => $disk) {
            $root = (string) config("filesystems.disks.{$disk}.root", '');
            $private = $root !== '' && ! $this->pathIsInside($root, public_path());
            $this->result($private, "Penyimpanan privat {$label}", $root !== '' ? $root : "Disk {$disk} tidak memiliki root");
        }
    }

    private function checkDatabase(): void
    {
        try {
            DB::connection()->getPdo();
            $this->result(true, 'Koneksi database', (string) config('database.default'));
        } catch (Throwable $exception) {
            $this->result(false, 'Koneksi database', $exception::class);
        }
    }

    private function checkProductionConfiguration(bool $production): void
    {
        $url = (string) config('app.url');
        $isHttps = parse_url($url, PHP_URL_SCHEME) === 'https';
        $host = (string) parse_url($url, PHP_URL_HOST);
        $validProductionUrl = $isHttps
            && $host !== ''
            && ! in_array($host, ['localhost', '127.0.0.1'], true)
            && ! str_ends_with($host, '.example')
            && ! str_ends_with($host, '.test');
        $appKey = (string) config('app.key');
        $fromAddress = (string) config('mail.from.address');
        $validFromAddress = filter_var($fromAddress, FILTER_VALIDATE_EMAIL) !== false
            && ! str_ends_with($fromAddress, '@example.com')
            && ! str_ends_with($fromAddress, '@example.test');

        $this->productionResult($production, app()->environment('production'), 'APP_ENV production', app()->environment());
        $this->productionResult($production, ! config('app.debug'), 'APP_DEBUG nonaktif', config('app.debug') ? 'true' : 'false');
        $this->productionResult($production, $validProductionUrl, 'APP_URL HTTPS', $url);
        $this->productionResult($production, (bool) config('security.force_https'), 'Pengalihan HTTPS aktif', 'SECURITY_FORCE_HTTPS');
        $this->productionResult($production, $this->configuredSecret($appKey), 'APP_KEY valid', $appKey !== '' ? 'terkonfigurasi' : 'kosong');
        $this->productionResult($production, config('queue.default') === 'sync', 'Queue tanpa worker permanen', (string) config('queue.default'));
        $this->productionResult($production, config('mail.default') === 'smtp', 'Mailer Resend via SMTP', (string) config('mail.default'));
        $this->productionResult($production, config('mail.mailers.smtp.host') === 'smtp.resend.com', 'Host SMTP Resend', (string) config('mail.mailers.smtp.host'));
        $this->productionResult($production, config('mail.mailers.smtp.username') === 'resend', 'Username SMTP Resend', (string) config('mail.mailers.smtp.username'));
        $this->productionResult($production, $this->configuredSecret((string) config('mail.mailers.smtp.password')), 'API key Resend', filled(config('mail.mailers.smtp.password')) ? 'terkonfigurasi' : 'kosong');
        $this->productionResult($production, $validFromAddress, 'Alamat pengirim terverifikasi', $fromAddress);

        $aiEnabled = (bool) config('ai.enabled');
        $this->productionResult($production, ! $aiEnabled || $this->configuredSecret((string) config('services.openrouter.api_key')), 'API key OpenRouter', $aiEnabled ? 'AI aktif' : 'AI nonaktif');
        $this->productionResult($production, (bool) config('ai.features.ppdb_chatbot_foundation'), 'Chatbot PPDB aktif', 'feature flag');
        $this->productionResult($production, (bool) config('ai.features.complaint_chatbot_foundation'), 'Chatbot pengaduan aktif', 'feature flag');

        // Free OpenRouter endpoints typically require allowing prompt logging/training,
        // which is unsuitable for PPDB and complaint conversations.
        foreach (['ppdb_chatbot_foundation' => 'PPDB', 'complaint_chatbot_foundation' => 'pengaduan'] as $feature => $label) {
            $model = (string) (config("ai.models.{$feature}") ?: config('ai.default_model'));
            $this->warningOrPass(
                ! $aiEnabled || ! str_ends_with($model, ':free'),
                "Model AI berbayar untuk chatbot {$label}",
                $model,
            );
        }

        foreach ([
            'PPDB' => config('retention.ppdb_days'),
            'pengaduan' => config('retention.complaint_days'),
            'log AI' => config('retention.ai_usage_days'),
        ] as $label => $days) {
            $validDays = filter_var($days, FILTER_VALIDATE_INT);
            $this->productionResult(
                $production,
                is_int($validDays) && $validDays > 0,
                "Durasi retensi {$label}",
                is_int($validDays) && $validDays > 0 ? "{$validDays} hari" : 'belum disetujui',
            );
        }
    }

    private function result(bool $passed, string $check, string $detail): void
    {
        $this->results[] = [$passed ? 'LULUS' : 'GAGAL', $check, $detail];
    }

    private function warningOrPass(bool $passed, string $check, string $detail): void
    {
        $this->results[] = [$passed ? 'LULUS' : 'PERINGATAN', $check, $detail];
    }

    private function productionResult(bool $production, bool $passed, string $check, string $detail): void
    {
        if ($production) {
            $this->result($passed, $check, $detail);

            return;
        }

        $this->results[] = [$passed ? 'LULUS' : 'PERINGATAN', $check, $detail];
    }

    private function pathIsInside(string $path, string $parent): bool
    {
        $normalizedPath = str_replace('\\', '/', rtrim($path, '/\\')).'/';
        $normalizedParent = str_replace('\\', '/', rtrim($parent, '/\\')).'/';

        return str_starts_with(strtolower($normalizedPath), strtolower($normalizedParent));
    }

    private function configuredSecret(string $value): bool
    {
        if (trim($value) === '') {
            return false;
        }

        foreach (['GANTI_', 'GENERATE_', 'YOUR_', 'CHANGE_ME', 'example'] as $placeholder) {
            if (str_contains(strtolower($value), strtolower($placeholder))) {
                return false;
            }
        }

        return true;
    }
}
