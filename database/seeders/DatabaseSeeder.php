<?php

namespace Database\Seeders;

use App\Models\Candidate;
use App\Models\CandidatePhoto;
use App\Models\Employer;
use App\Models\Industry;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Abroad countries available for candidate preferences
        Setting::firstOrCreate(['key' => 'abroad_countries'], [
            'value' => json_encode([
                'Nemačka', 'Austrija', 'Švajcarska', 'Slovenija', 'Hrvatska',
                'Bosna i Hercegovina', 'Crna Gora', 'Severna Makedonija',
                'Mađarska', 'Češka', 'Slovačka', 'Francuska', 'Italija',
                'Španija', 'Holandija', 'Belgija', 'Švedska', 'Norveška',
                'Ujedinjeno Kraljevstvo', 'Irska',
            ]),
        ]);

        // Industries — must be seeded before PresetOptionSeeder which references them
        $industries = [
            ['name_sr' => 'Ugostiteljstvo', 'name_en' => 'Hospitality', 'slug' => 'hospitality'],
            ['name_sr' => 'Građevina', 'name_en' => 'Construction', 'slug' => 'construction'],
            ['name_sr' => 'Logistika', 'name_en' => 'Logistics', 'slug' => 'logistics'],
            ['name_sr' => 'Proizvodnja', 'name_en' => 'Manufacturing', 'slug' => 'manufacturing'],
            ['name_sr' => 'Održavanje / Tehničke usluge', 'name_en' => 'Maintenance / Technical Services', 'slug' => 'maintenance'],
        ];

        foreach ($industries as $industry) {
            Industry::firstOrCreate(['slug' => $industry['slug']], $industry);
        }

        $this->call([
            PresetOptionSeeder::class,
        ]);

        // Admin user
        User::firstOrCreate(
            ['email' => 'admin@spajli.rs'],
            [
                'password' => bcrypt('SpajliAdmin2025!'),
                'role' => 'admin',
                'locale' => 'sr',
                'email_verified_at' => now(),
            ]
        );

        // Test Employer
        $employerUser = User::firstOrCreate(
            ['email' => 'business@spajli.rs'],
            [
                'password' => bcrypt('password'),
                'role' => 'employer',
                'locale' => 'sr',
                'email_verified_at' => now(),
            ]
        );
        Employer::firstOrCreate(
            ['user_id' => $employerUser->id],
            [
                'company_name' => 'Spajli Test Corp',
                'pib' => '123456789',
                'maticni_broj' => '98765432',
                'city' => 'Beograd',
                'contact_person' => 'Test User',
                'phone' => '+38161111111',
                'is_verified' => true,
            ]
        );

        $ind = Industry::pluck('id', 'slug');

        // Test Candidate (Primary) — Petar: hospitality worker
        $candidateUser = User::firstOrCreate(
            ['email' => 'employee@spajli.rs'],
            [
                'password' => bcrypt('password'),
                'role' => 'candidate',
                'locale' => 'sr',
                'email_verified_at' => now(),
            ]
        );
        $sampleVoice = 'https://www.soundhelix.com/examples/mp3/SoundHelix-Song-1.mp3';
        $sampleVideo = 'https://commondatastorage.googleapis.com/gtv-videos-bucket/sample/ForBiggerBlazes.mp4';
        $sampleCv    = 'https://www.w3.org/WAI/WCAG21/Techniques/pdf/sample.pdf';

        $petar = Candidate::updateOrCreate(
            ['user_id' => $candidateUser->id],
            [
                'first_name' => 'Petar',
                'last_name' => 'Petrovic',
                'phone' => '+381601234567',
                'city' => 'Novi Sad',
                'years_of_experience' => 5,
                'positions' => ['Kuvar', 'Konobar'],
                'status' => 'available',
                'last_active_at' => now()->subHours(2),
                'voice_intro_path' => $sampleVoice,
                'video_intro_path' => $sampleVideo,
                'cv_path' => $sampleCv,
            ]
        );
        $petar->industries()->sync([$ind['hospitality']]);
        CandidatePhoto::updateOrCreate(
            ['candidate_id' => $petar->id, 'is_primary' => true],
            ['path' => 'https://i.pravatar.cc/400?img=57']
        );

        // Additional test workers
        $workerPhotos = [
            'https://i.pravatar.cc/400?img=11', // Marko
            'https://i.pravatar.cc/400?img=52', // Jovan
            'https://i.pravatar.cc/400?img=47', // Milica
            'https://i.pravatar.cc/400?img=22', // Dragan
            'https://i.pravatar.cc/400?img=16', // Ana
            'https://i.pravatar.cc/400?img=32', // Jovana
            'https://i.pravatar.cc/400?img=65', // Milan
            'https://i.pravatar.cc/400?img=26', // Tamara
            'https://i.pravatar.cc/400?img=68', // Stefan
        ];

        $workers = [
            [
                'email' => 'worker1@spajli.rs',
                'first' => 'Marko', 'last' => 'Markovic',
                'city' => 'Beograd', 'exp' => 3,
                'pos' => ['Konobar', 'Šanker', 'Magacioner'],
                'industries' => [$ind['hospitality'], $ind['logistics']],
                'active' => 5,
            ],
            [
                'email' => 'worker2@spajli.rs',
                'first' => 'Jovan', 'last' => 'Jovanovic',
                'city' => 'Novi Sad', 'exp' => 7,
                'pos' => ['Vozač', 'Magacioner'],
                'industries' => [$ind['logistics']],
                'active' => 12,
            ],
            [
                'email' => 'worker3@spajli.rs',
                'first' => 'Milica', 'last' => 'Ilic',
                'city' => 'Niš', 'exp' => 2,
                'pos' => ['Sobarica', 'Higijeničar', 'Kuvar'],
                'industries' => [$ind['hospitality']],
                'active' => 30,
            ],
            [
                'email' => 'worker4@spajli.rs',
                'first' => 'Dragan', 'last' => 'Stojanovic',
                'city' => 'Beograd', 'exp' => 10,
                'pos' => ['Vozač', 'Radnik na gradilištu', 'Električar', 'Mehaničar'],
                'industries' => [$ind['logistics'], $ind['construction'], $ind['maintenance']],
                'active' => 1,
            ],
            [
                'email' => 'worker5@spajli.rs',
                'first' => 'Ana', 'last' => 'Nikolic',
                'city' => 'Subotica', 'exp' => 1,
                'pos' => ['Pomoćni radnik', 'Sobarica'],
                'industries' => [$ind['construction'], $ind['hospitality']],
                'active' => 8,
            ],
            [
                'email' => 'worker6@spajli.rs',
                'first' => 'Jovana', 'last' => 'Jovanovic',
                'city' => 'Beograd', 'exp' => 4,
                'pos' => ['Konobar', 'Sobarica', 'Recepcioner'],
                'industries' => [$ind['hospitality']],
                'active' => 2,
            ],
            [
                'email' => 'worker7@spajli.rs',
                'first' => 'Milan', 'last' => 'Milanovic',
                'city' => 'Beograd', 'exp' => 6,
                'pos' => ['Vozač'],
                'industries' => [$ind['logistics']],
                'active' => 3,
            ],
            [
                'email' => 'worker8@spajli.rs',
                'first' => 'Tamara', 'last' => 'Nikolic',
                'city' => 'Novi Sad', 'exp' => 2,
                'pos' => ['Vozač', 'Magacioner'],
                'industries' => [$ind['logistics']],
                'active' => 1,
            ],
            [
                'email' => 'worker9@spajli.rs',
                'first' => 'Stefan', 'last' => 'Stefanovic',
                'city' => 'Beograd', 'exp' => 8,
                'pos' => ['Vozač'],
                'industries' => [$ind['logistics']],
                'active' => 4,
            ],
        ];

        foreach ($workers as $index => $data) {
            $user = User::firstOrCreate(
                ['email' => $data['email']],
                [
                    'password' => bcrypt('password'),
                    'role' => 'candidate',
                    'locale' => 'sr',
                    'email_verified_at' => now(),
                ]
            );
            $candidate = Candidate::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'first_name'          => $data['first'],
                    'last_name'           => $data['last'],
                    'phone'               => '+3816000000' . ($index + 10),
                    'city'                => $data['city'],
                    'years_of_experience' => $data['exp'],
                    'positions'           => $data['pos'],
                    'status'              => 'available',
                    'last_active_at'      => now()->subHours($data['active']),
                    'voice_intro_path'    => $sampleVoice,
                    'video_intro_path'    => $sampleVideo,
                    'cv_path'             => $sampleCv,
                ]
            );
            $candidate->industries()->sync($data['industries']);
            if (isset($workerPhotos[$index])) {
                CandidatePhoto::updateOrCreate(
                    ['candidate_id' => $candidate->id, 'is_primary' => true],
                    ['path' => $workerPhotos[$index]]
                );
            }
        }

        $this->call([JobRequestSeeder::class]);
    }
}