<?php

namespace App\Console\Commands;

use App\Models\Achievement;
use App\Models\Agenda;
use App\Models\Announcement;
use App\Models\Facility;
use App\Models\GalleryAlbum;
use App\Models\Post;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\App;

class DemoClearPublicVisuals extends Command
{
    protected $signature = 'demo:clear-public-visuals';

    protected $description = 'Remove all demo seed data for visual review';

    public function handle(): int
    {
        if (! App::environment('local', 'testing')) {
            $this->error('This command can only run in local or testing environment.');

            return Command::FAILURE;
        }

        if (! $this->confirm('This will remove all demo data. Are you sure?')) {
            $this->info('Cancelled.');

            return Command::SUCCESS;
        }

        $this->info('Clearing demo public visual data...');

        $counts = [];

        // Delete demo posts
        $demoPostTitles = [
            'Kegiatan Masa Pengenalan Lingkungan Sekolah 2026',
            'Kunjungan Edukatif ke Museum Jawa Tengah',
            'Lomba Kebersihan Kelas Antar Tingkat',
            'Siswa SD Negeri 1 Jatinom Juara Olimpiade Sains',
        ];
        $counts['posts'] = Post::whereIn('title', $demoPostTitles)->delete();

        // Delete demo announcements
        $demoAnnouncementTitles = [
            'Pengumuman Pembagian Raport Semester Genap',
            'Libur Semester Genap Tahun Ajaran 2025/2026',
        ];
        $counts['announcements'] = Announcement::whereIn('title', $demoAnnouncementTitles)->delete();

        // Delete demo agendas
        $demoAgendaTitles = [
            'Rapat Orang Tua Murid',
            'Lomba Peringatan Hari Kemerdekaan',
            'Ujian Tengah Semester Ganjil',
        ];
        $counts['agendas'] = Agenda::whereIn('title', $demoAgendaTitles)->delete();

        // Delete demo facilities
        $demoFacilityNames = [
            'Ruang Kelas', 'Perpustakaan', 'Lapangan Olahraga', 'Laboratorium Komputer (Demo)',
        ];
        $counts['facilities'] = Facility::whereIn('name', $demoFacilityNames)->delete();

        // Delete demo achievements
        $demoAchievementTitles = [
            'Juara 1 Olimpiade Sains Tingkat Kabupaten',
            'Juara 2 Lomba Puisi Tingkat Kecamatan',
            'Juara 3 Lomba Kebersihan Sekolah',
        ];
        $counts['achievements'] = Achievement::whereIn('title', $demoAchievementTitles)->delete();

        // Delete demo gallery album (cascades to photos)
        $album = GalleryAlbum::where('slug', 'demo-kegiatan-sekolah')->first();
        if ($album) {
            $album->photos()->delete();
            $album->delete();
            $counts['gallery_album'] = 1;
        }

        // Delete demo admin
        $demoAdmin = User::where('email', 'admin@demo.test')->first();
        if ($demoAdmin) {
            $demoAdmin->delete();
            $counts['user'] = 1;
        }

        $this->table(
            ['Item', 'Deleted'],
            [
                ['Posts', $counts['posts'] ?? 0],
                ['Announcements', $counts['announcements'] ?? 0],
                ['Agendas', $counts['agendas'] ?? 0],
                ['Facilities', $counts['facilities'] ?? 0],
                ['Achievements', $counts['achievements'] ?? 0],
                ['Gallery Album', $counts['gallery_album'] ?? 0],
                ['Demo User', $counts['user'] ?? 0],
            ]
        );

        $this->info('Demo data cleared successfully.');

        return Command::SUCCESS;
    }
}
