<?php

namespace App\Console\Commands;

use App\Enums\PageStatus;
use App\Models\Page;
use Illuminate\Console\Command;

class SchoolEnsureCorePages extends Command
{
    protected $signature = 'school:ensure-core-pages';

    protected $description = 'Create missing core school profile pages as drafts';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $corePages = [
            'profil-sekolah' => [
                'title' => 'Profil Sekolah',
                'excerpt' => 'Profil lengkap SD Negeri 1 Jatinom, Kecamatan Jatinom, Kabupaten Wonogiri.',
                'content' => 'Profil sekolah akan segera diisi.',
            ],
            'sejarah-sekolah' => [
                'title' => 'Sejarah Sekolah',
                'excerpt' => 'Sejarah berdirinya SD Negeri 1 Jatinom.',
                'content' => 'Sejarah sekolah akan segera diisi.',
            ],
            'visi-misi' => [
                'title' => 'Visi dan Misi',
                'excerpt' => 'Visi dan misi SD Negeri 1 Jatinom.',
                'content' => 'Visi dan misi sekolah akan segera diisi.',
            ],
            'struktur-organisasi' => [
                'title' => 'Struktur Organisasi',
                'excerpt' => 'Struktur organisasi SD Negeri 1 Jatinom.',
                'content' => 'Struktur organisasi sekolah akan segera diisi.',
            ],
        ];

        $created = 0;
        $skipped = 0;

        foreach ($corePages as $slug => $data) {
            $existing = Page::where('slug', $slug)->first();

            if ($existing) {
                $this->warn(sprintf('  [%s] Already exists, skipped.', $slug));
                $skipped++;

                continue;
            }

            Page::create([
                'title' => $data['title'],
                'slug' => $slug,
                'excerpt' => $data['excerpt'],
                'content' => $data['content'],
                'status' => PageStatus::Draft,
                'show_in_navigation' => false,
                'sort_order' => 0,
            ]);

            $this->info(sprintf('  [%s] Created as draft.', $slug));
            $created++;
        }

        $this->newLine();
        $this->table(
            ['Status', 'Count'],
            [
                ['Created', $created],
                ['Skipped (exists)', $skipped],
                ['Total', count($corePages)],
            ]
        );

        return Command::SUCCESS;
    }
}
