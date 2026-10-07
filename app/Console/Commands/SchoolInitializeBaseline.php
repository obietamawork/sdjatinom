<?php

namespace App\Console\Commands;

use App\Models\SiteSetting;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

class SchoolInitializeBaseline extends Command
{
    protected $signature = 'school:initialize-baseline';

    protected $description = 'Create verified baseline settings and missing core page drafts';

    public function handle(): int
    {
        $settings = SiteSetting::query()->firstOrNew(['setting_key' => 'main']);
        $defaults = [
            'school_name' => 'SD Negeri 1 Jatinom',
            'school_short_name' => 'SDN 1 Jatinom',
            'meta_description' => 'Website resmi SD Negeri 1 Jatinom untuk informasi sekolah, PPDB, dan layanan pengaduan.',
            'footer_text' => 'Website resmi SD Negeri 1 Jatinom.',
        ];

        foreach ($defaults as $field => $value) {
            if (! filled($settings->{$field})) {
                $settings->{$field} = $value;
            }
        }

        $settings->save();
        Cache::forget('site_settings_main');

        $this->info('Baseline pengaturan situs tersedia tanpa menimpa data yang sudah diisi.');
        $this->call('school:ensure-core-pages');

        return self::SUCCESS;
    }
}
