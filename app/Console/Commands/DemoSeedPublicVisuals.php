<?php

namespace App\Console\Commands;

use App\Enums\AchievementCategory;
use App\Enums\AchievementLevel;
use App\Enums\AchievementRecipientType;
use App\Enums\AchievementStatus;
use App\Enums\FacilityCondition;
use App\Enums\FacilityType;
use App\Enums\PageStatus;
use App\Models\Achievement;
use App\Models\Agenda;
use App\Models\Announcement;
use App\Models\Category;
use App\Models\Facility;
use App\Models\GalleryAlbum;
use App\Models\Page;
use App\Models\Post;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\App;

class DemoSeedPublicVisuals extends Command
{
    protected $signature = 'demo:seed-public-visuals';

    protected $description = 'Seed development-only demo data for visual browser review';

    public function handle(): int
    {
        if (! App::environment('local', 'testing')) {
            $this->error('This command can only run in local or testing environment.');

            return Command::FAILURE;
        }

        $this->info('Seeding demo public visual data...');

        // Ensure admin exists
        $admin = User::firstOrCreate(
            ['email' => 'admin@demo.test'],
            [
                'name' => 'Admin Demo',
                'password' => bcrypt('password'),
                'is_active' => true,
            ]
        );

        // Ensure published core pages
        $corePages = [
            'profil-sekolah' => [
                'title' => 'Profil Sekolah',
                'excerpt' => 'Profil lengkap SD Negeri 1 Jatinom.',
                'content' => '<p>SD Negeri 1 Jatinom adalah sekolah dasar yang berlokasi di Kecamatan Jatinom, Kabupaten Wonogiri. Sekolah kami berkomitmen untuk memberikan pendidikan berkualitas dengan mengedepankan nilai-nilai karakter, akademik, dan budaya.</p><p>Visi kami adalah mewujudkan generasi yang cerdas, berkarakter, dan berbudaya. Misi kami meliputi pengembangan kurikulum yang adaptif, peningkatan kompetensi pendidik, dan penguatan peran serta masyarakat.</p>',
            ],
            'sejarah-sekolah' => [
                'title' => 'Sejarah Sekolah',
                'excerpt' => 'Sejarah berdirinya SD Negeri 1 Jatinom.',
                'content' => '<p>SD Negeri 1 Jatinom didirikan pada tahun..... Sejak awal berdirinya, sekolah ini telah mengalami berbagai perkembangan dan pembangunan untuk meningkatkan kualitas pendidikan.</p>',
            ],
            'visi-misi' => [
                'title' => 'Visi dan Misi',
                'excerpt' => 'Visi dan misi SD Negeri 1 Jatinom.',
                'content' => '<h3>Visi</h3><p>Terwujudnya generasi yang cerdas, berkarakter, dan berbudaya.</p><h3>Misi</h3><ul><li>Mengembangkan kurikulum yang adaptif dan relevan</li><li>Meningkatkan kompetensi tenaga pendidik</li><li>Membangun budaya sekolah yang positif</li><li>Memperkuat peran serta masyarakat</li></ul>',
            ],
            'struktur-organisasi' => [
                'title' => 'Struktur Organisasi',
                'excerpt' => 'Struktur organisasi SD Negeri 1 Jatinom.',
                'content' => '<p>Struktur organisasi SD Negeri 1 Jatinom terdiri dari Kepala Sekolah, Wakil Kepala Sekolah, Guru Kelas, Guru Mata Pelajaran, dan Tenaga Kependidikan.</p>',
            ],
        ];

        foreach ($corePages as $slug => $data) {
            Page::withoutEvents(function () use ($slug, $data) {
                $existing = Page::where('slug', $slug)->first();
                if (! $existing) {
                    Page::create([
                        'title' => $data['title'],
                        'slug' => $slug,
                        'excerpt' => $data['excerpt'],
                        'content' => $data['content'],
                        'status' => PageStatus::Published,
                        'show_in_navigation' => true,
                        'published_at' => Carbon::now()->subDays(1),
                        'sort_order' => 0,
                    ]);
                }
            });
        }

        // Create a category for posts
        $category = Category::firstOrCreate(
            ['slug' => 'kegiatan-sekolah'],
            [
                'name' => 'Kegiatan Sekolah',
                'is_active' => true,
            ]
        );
        $category2 = Category::firstOrCreate(
            ['slug' => 'prestasi'],
            [
                'name' => 'Prestasi',
                'is_active' => true,
            ]
        );

        // Published posts (4)
        $postData = [
            [
                'title' => 'Kegiatan Masa Pengenalan Lingkungan Sekolah 2026',
                'slug' => 'kegiatan-mpls-2026',
                'excerpt' => 'Masa Pengenalan Lingkungan Sekolah (MPLS) tahun ajaran 2026/2027 berlangsung meriah.',
                'content' => '<p>Masa Pengenalan Lingkungan Sekolah (MPLS) tahun ajaran 2026/2027 di SD Negeri 1 Jatinom berlangsung selama tiga hari. Kegiatan ini diikuti oleh seluruh siswa baru dengan penuh semangat.</p><p>Berbagai aktivitas menarik diadakan untuk membantu siswa baru beradaptasi dengan lingkungan sekolah.</p>',
                'category_id' => $category->id,
            ],
            [
                'title' => 'Kunjungan Edukatif ke Museum Jawa Tengah',
                'slug' => 'kunjungan-edukatif-museum-jateng',
                'excerpt' => 'Siswa SD Negeri 1 Jatinom mengikuti kunjungan edukatif ke Museum Jawa Tengah.',
                'content' => '<p>Sebanyak 120 siswa SD Negeri 1 Jatinom mengikuti kunjungan edukatif ke Museum Jawa Tengah. Kegiatan ini bertujuan untuk memperkenalkan sejarah dan budaya kepada siswa.</p>',
                'category_id' => $category->id,
            ],
            [
                'title' => 'Lomba Kebersihan Kelas Antar Tingkat',
                'slug' => 'lomba-kebersihan-kelas',
                'excerpt' => 'Dalam rangka membudayakan hidup bersih, SD Negeri 1 Jatinom mengadakan lomba kebersihan kelas.',
                'content' => '<p>Lomba kebersihan kelas diadakan untuk menumbuhkan kesadaran siswa akan pentingnya kebersihan lingkungan. Setiap kelas berlomba-lomba menampilkan kelas terbersih dan terindah.</p>',
                'category_id' => $category->id,
            ],
            [
                'title' => 'Siswa SD Negeri 1 Jatinom Juara Olimpiade Sains',
                'slug' => 'siswa-juara-olimpiade-sains',
                'excerpt' => 'Prestasi membanggakan diraih siswa SD Negeri 1 Jatinom dalam Olimpiade Sains Tingkat Kabupaten.',
                'content' => '<p>Dua siswa SD Negeri 1 Jatinom berhasil meraih medali emas dalam Olimpiade Sains tingkat Kabupaten Wonogiri. Prestasi ini membuktikan kualitas pendidikan sains di sekolah kami.</p>',
                'category_id' => $category2->id,
            ],
        ];

        foreach ($postData as $pd) {
            Post::withoutEvents(function () use ($pd, $admin) {
                $existing = Post::where('title', $pd['title'])->first();
                if (! $existing) {
                    Post::create(array_merge($pd, [
                        'author_id' => $admin->id,
                        'status' => 'published',
                        'published_at' => Carbon::now()->subDays(rand(1, 30)),
                    ]));
                }
            });
        }

        // Announcements (2)
        Announcement::withoutEvents(function () use ($admin) {
            if (Announcement::count() === 0) {
                Announcement::create([
                    'author_id' => $admin->id,
                    'title' => 'Pengumuman Pembagian Raport Semester Genap',
                    'slug' => 'pengumuman-pembagian-raport',
                    'summary' => 'Pembagian raport semester genap tahun ajaran 2025/2026 akan dilaksanakan pada tanggal 20 Juni 2026.',
                    'content' => '<p>Diberitahukan kepada seluruh orang tua/wali murid bahwa pembagian raport semester genap tahun ajaran 2025/2026 akan dilaksanakan pada:</p><p>Hari: Sabtu, 20 Juni 2026<br>Waktu: 08.00 WIB - selesai<br>Tempat: Ruang kelas masing-masing</p>',
                    'is_pinned' => true,
                    'starts_at' => Carbon::now()->subDays(5),
                    'ends_at' => Carbon::now()->addDays(30),
                    'published_at' => Carbon::now()->subDays(5),
                    'status' => 'published',
                ]);

                Announcement::create([
                    'author_id' => $admin->id,
                    'title' => 'Libur Semester Genap Tahun Ajaran 2025/2026',
                    'slug' => 'libur-semester-genap',
                    'summary' => 'Libur semester genap dimulai pada 21 Juni 2026 hingga 12 Juli 2026.',
                    'content' => '<p>Berdasarkan kalender pendidikan, libur semester genap tahun ajaran 2025/2026 dimulai pada tanggal 21 Juni 2026 sampai dengan 12 Juli 2026.</p><p>Kegiatan belajar mengajar akan dimulai kembali pada tanggal 13 Juli 2026.</p>',
                    'is_pinned' => false,
                    'starts_at' => Carbon::now()->subDays(3),
                    'ends_at' => Carbon::now()->addDays(60),
                    'published_at' => Carbon::now()->subDays(3),
                    'status' => 'published',
                ]);
            }
        });

        // Agendas (3)
        Agenda::withoutEvents(function () use ($admin) {
            if (Agenda::count() === 0) {
                Agenda::create([
                    'author_id' => $admin->id,
                    'title' => 'Rapat Orang Tua Murid',
                    'slug' => 'rapat-orang-tua-murid',
                    'summary' => 'Rapat koordinasi orang tua murid kelas 1-6.',
                    'description' => '<p>Rapat orang tua murid akan membahas perkembangan belajar siswa dan program sekolah ke depan.</p>',
                    'location' => 'Aula Sekolah',
                    'starts_at' => Carbon::now()->addDays(3)->setHour(8)->setMinute(0),
                    'ends_at' => Carbon::now()->addDays(3)->setHour(11)->setMinute(0),
                    'published_at' => Carbon::now()->subDays(1),
                    'status' => 'published',
                ]);

                Agenda::create([
                    'author_id' => $admin->id,
                    'title' => 'Lomba Peringatan Hari Kemerdekaan',
                    'slug' => 'lomba-hari-kemerdekaan',
                    'summary' => 'Lomba dalam rangka memperingati Hari Kemerdekaan RI.',
                    'description' => '<p>Berbagai lomba akan diadakan untuk memperingati Hari Kemerdekaan RI, termasuk lomba balap karung, makan kerupuk, dan tarik tambang.</p>',
                    'location' => 'Lapangan Sekolah',
                    'starts_at' => Carbon::now()->addDays(14)->setHour(7)->setMinute(0),
                    'ends_at' => Carbon::now()->addDays(14)->setHour(12)->setMinute(0),
                    'published_at' => Carbon::now()->subDays(1),
                    'status' => 'published',
                ]);

                Agenda::create([
                    'author_id' => $admin->id,
                    'title' => 'Ujian Tengah Semester Ganjil',
                    'slug' => 'ujian-tengah-semester',
                    'summary' => 'Pelaksanaan ujian tengah semester ganjil tahun ajaran 2026/2027.',
                    'description' => '<p>Ujian tengah semester ganjil akan dilaksanakan untuk seluruh kelas. Jadwal ujian akan menyusul.</p>',
                    'location' => 'Ruang Kelas',
                    'starts_at' => Carbon::now()->addDays(30)->setHour(7)->setMinute(0),
                    'ends_at' => Carbon::now()->addDays(34)->setHour(12)->setMinute(0),
                    'published_at' => Carbon::now()->subDays(1),
                    'status' => 'published',
                ]);
            }
        });

        // Facilities (4)
        Facility::withoutEvents(function () {
            if (Facility::count() === 0) {
                Facility::create(['name' => 'Ruang Kelas', 'slug' => 'ruang-kelas', 'type' => FacilityType::Classroom, 'condition' => FacilityCondition::Good, 'quantity' => 12, 'location' => 'Gedung A & B', 'summary' => 'Ruang kelas yang nyaman untuk kegiatan belajar mengajar.', 'is_public' => true, 'sort_order' => 1]);
                Facility::create(['name' => 'Perpustakaan', 'slug' => 'perpustakaan', 'type' => FacilityType::Library, 'condition' => FacilityCondition::Good, 'quantity' => 1, 'location' => 'Gedung A Lantai 2', 'summary' => 'Perpustakaan dengan koleksi buku bacaan dan pelajaran.', 'is_public' => true, 'sort_order' => 2]);
                Facility::create(['name' => 'Lapangan Olahraga', 'slug' => 'lapangan-olahraga', 'type' => FacilityType::Sports, 'condition' => FacilityCondition::Good, 'quantity' => 1, 'location' => 'Area Timur Sekolah', 'summary' => 'Lapangan serbaguna untuk olahraga dan upacara.', 'is_public' => true, 'sort_order' => 3]);
                Facility::create(['name' => 'Laboratorium Komputer', 'slug' => 'laboratorium-komputer', 'type' => FacilityType::Laboratory, 'condition' => FacilityCondition::Fair, 'quantity' => 1, 'location' => 'Gedung B Lantai 1', 'summary' => 'Lab komputer untuk pembelajaran TIK.', 'is_public' => true, 'sort_order' => 4]);
            }
        });

        // Achievements (3)
        Achievement::withoutEvents(function () {
            if (Achievement::count() === 0) {
                Achievement::create(['title' => 'Juara 1 Olimpiade Sains Tingkat Kabupaten', 'slug' => 'juara-1-olimpiade-sains', 'category' => AchievementCategory::Academic, 'level' => AchievementLevel::District, 'recipient_type' => AchievementRecipientType::Student, 'recipient_name' => 'Ani Susanti', 'achievement_date' => Carbon::now()->subMonths(2), 'description' => 'Meraih medali emas bidang Matematika.', 'organizer' => 'Dinas Pendidikan Kabupaten Wonogiri', 'is_featured' => true, 'status' => AchievementStatus::Published]);
                Achievement::create(['title' => 'Juara 2 Lomba Puisi Tingkat Kecamatan', 'slug' => 'juara-2-lomba-puisi', 'category' => AchievementCategory::NonAcademic, 'level' => AchievementLevel::Subdistrict, 'recipient_type' => AchievementRecipientType::Student, 'recipient_name' => 'Budi Prasetyo', 'achievement_date' => Carbon::now()->subMonths(1), 'description' => 'Meraih juara harapan 1 lomba baca puisi.', 'organizer' => 'Kecamatan Jatinom', 'is_featured' => true, 'status' => AchievementStatus::Published]);
                Achievement::create(['title' => 'Juara 3 Lomba Kebersihan Sekolah', 'slug' => 'juara-3-lomba-kebersihan', 'category' => AchievementCategory::Institutional, 'level' => AchievementLevel::Subdistrict, 'recipient_type' => AchievementRecipientType::School, 'recipient_name' => 'SD Negeri 1 Jatinom', 'achievement_date' => Carbon::now()->subMonths(3), 'description' => 'Penghargaan atas kebersihan dan kerapian lingkungan sekolah.', 'organizer' => 'Kecamatan Jatinom', 'is_featured' => false, 'status' => AchievementStatus::Published]);
            }
        });

        // Gallery album with photos
        $this->info('Creating gallery album...');
        $album = GalleryAlbum::withoutEvents(function () {
            $existing = GalleryAlbum::where('slug', 'demo-kegiatan-sekolah')->first();
            if ($existing) {
                return $existing;
            }

            return GalleryAlbum::create([
                'title' => 'Kegiatan Sekolah',
                'slug' => 'demo-kegiatan-sekolah',
                'description' => 'Dokumentasi kegiatan dan momen di SD Negeri 1 Jatinom.',
                'is_published' => true,
                'sort_order' => 1,
            ]);
        });

        // Try to generate fixture photos using GD, or skip with a message
        $this->info('Note: Photos require actual image files. Use demo:clear-public-visuals to clean up.');
        $this->newLine();

        $this->table(
            ['Item', 'Status'],
            [
                ['Core Pages', 'Published (4)'],
                ['Posts', 'Created (4)'],
                ['Announcements', 'Created (2)'],
                ['Agendas', 'Created (3)'],
                ['Facilities', 'Created (4)'],
                ['Achievements', 'Created (3)'],
                ['Gallery Album', 'Created (1)'],
            ]
        );

        $this->info('Demo visual data seeded successfully.');

        return Command::SUCCESS;
    }
}
