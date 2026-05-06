<?php

namespace Database\Seeders;

use App\Models\Candidate;
use App\Models\CandidateAssignment;
use App\Models\Employer;
use App\Models\Industry;
use App\Models\JobRequest;
use App\Models\Offer;
use Illuminate\Database\Seeder;

class JobRequestSeeder extends Seeder
{
    public function run(): void
    {
        $employer = Employer::first();
        $ind      = Industry::pluck('id', 'slug');

        $requests = [
            [
                'position'         => 'Konobar',
                'industry_id'      => $ind['hospitality'],
                'city'             => 'Beograd',
                'engagement_type'  => 'permanent',

                'working_hours'    => 'Smenski rad',
                'salary_min'       => 60000,
                'salary_max'       => 75000,
                'payment_frequency'=> 'monthly',
                'accommodation'    => false,
                'food'             => true,
                'description'      => 'Tražimo iskusnog konobara za naš restoran u centru Beograda. Kandidat treba da ima najmanje 2 godine iskustva u ugostiteljstvu, da bude komunikativan i da poznaje standarde usluge. Nudimo stabilno zaposlenje, redovnu platu i prijatnu radnu atmosferu. Radno vreme je organizovano u dve smene. Prednost imaju kandidati koji govore engleski jezik.',
                'status'           => 'candidates_ready',
                'start_date'       => now()->addDays(14),
                'all_applied'      => true,
                'candidates'       => [2, 3, 4, 7], // Marko, Jovan, Milica, Jovana
            ],
            [
                'position'         => 'Kuvar',
                'industry_id'      => $ind['hospitality'],
                'city'             => 'Novi Sad',
                'engagement_type'  => 'permanent',

                'working_hours'    => 'Prva smena',
                'salary_min'       => 70000,
                'salary_max'       => 90000,
                'payment_frequency'=> 'monthly',
                'accommodation'    => true,
                'food'             => true,
                'description'      => 'Hotel u Novom Sadu traži kuvara za hotelsku kuhinju. Potrebno iskustvo na sličnoj poziciji minimum 3 godine. Kandidat treba da poznaje pripremu jela po standardnim receptima i da bude u mogućnosti da radi pod pritiskom tokom vršnih perioda. Obezbeđen je smeštaj i ishrana. Odlični uslovi rada i mogućnost napredovanja u roku od 6 meseci.',
                'status'           => 'candidates_ready',
                'start_date'       => now()->addDays(7),
                'candidates'       => [1, 4], // Petar, Milica
            ],
            [
                'position'         => 'Vozač',
                'industry_id'      => $ind['logistics'],
                'city'             => 'Beograd',
                'engagement_type'  => 'seasonal',

                'working_hours'    => '08:00 - 16:00',
                'salary_min'       => 65000,
                'salary_max'       => 80000,
                'payment_frequency'=> 'monthly',
                'accommodation'    => false,
                'food'             => false,
                'additional_benefits' => 'Plaćen prevoz, osiguranje vozila',
                'description'      => 'Logistička kompanija traži vozače kategorije C za sezonske poslove dostave u periodu april–oktobar. Kandidati moraju imati važeću vozačku dozvolu kategorije C, čist vozački dosije i minimum 2 godine iskustva u profesionalnoj vožnji. Radno vreme je od 8 do 16h, uz mogućnost plaćenog prekovremenog rada. Plaćen prevoz do posla i osiguranje su uključeni.',
                'status'           => 'candidates_ready',
                'start_date'       => now()->addDays(21),
                'all_applied'      => true,
                'candidates'       => [3, 5, 8, 9, 10, 6], // Jovan, Dragan, Milan, Tamara, Stefan, Ana
            ],
            [
                'position'         => 'Radnik na gradilištu',
                'industry_id'      => $ind['construction'],
                'city'             => 'Beograd',
                'engagement_type'  => 'seasonal',

                'working_hours'    => '07:00 - 15:00',
                'salary_min'       => 55000,
                'salary_max'       => 70000,
                'payment_frequency'=> 'monthly',
                'accommodation'    => true,
                'food'             => false,
                'description'      => 'Građevinska kompanija angažuje radnike za izgradnju stambenog kompleksa na Novom Beogradu. Posao podrazumeva fizički rad na gradilištu, rukovanje građevinskim materijalom i alatkama. Nije obavezno prethodno iskustvo — obuka na licu mesta je obezbeđena. Smeštaj u objektu u blizini gradilišta je besplatan. Posao traje od maja do kraja oktobra sa mogućnošću produženja.',
                'status'           => 'candidates_ready',
                'start_date'       => now()->addDays(10),
                'candidates'       => [5, 6, 7], // Dragan, Ana, Jovana
            ],
            [
                'position'         => 'Magacioner',
                'industry_id'      => $ind['logistics'],
                'city'             => 'Novi Sad',
                'engagement_type'  => 'permanent',

                'working_hours'    => 'Smenski rad',
                'salary_min'       => 58000,
                'salary_max'       => 72000,
                'payment_frequency'=> 'monthly',
                'accommodation'    => false,
                'food'             => true,
                'description'      => 'Distributivni centar u Novom Sadu traži magacionere za rad u dve smene. Posao uključuje prijem robe, kontrolu zaliha, komisioniranje i isporuku narudžbi unutar magacina. Potrebno je fizički biti spreman za rad i imati osnovno poznavanje rada sa viličarom (obuka obezbeđena za kandidate bez iskustva). Nudimo topli obrok, stabilan radni odnos i mogućnost stalnog zaposlenja.',
                'status'           => 'candidates_ready',
                'start_date'       => now()->addDays(5),
                'candidates'       => [2, 3, 4], // Marko, Jovan, Milica
            ],
            [
                'position'         => 'Sobarica',
                'industry_id'      => $ind['hospitality'],
                'city'             => 'Zlatibor',
                'engagement_type'  => 'seasonal',

                'working_hours'    => '08:00 - 16:00',
                'salary_min'       => 50000,
                'salary_max'       => 60000,
                'payment_frequency'=> 'monthly',
                'accommodation'    => true,
                'food'             => true,
                'description'      => 'Planinski hotel na Zlatiboru traži sobarice za predstojeću letnjo-jesensku sezonu. Kandidatkinje treba da budu uredne, marljive i da imaju smisao za detalje. Iskustvo u hotelskom domaćinstvu je prednost, ali nije uslov. Obezbeđeni su smeštaj i ishrana u hotelu. Posao traje od juna do novembra. Prijatna radna atmosfera u malom timu.',
                'status'           => 'candidates_ready',
                'start_date'       => now()->addDays(45),
                'candidates'       => [4, 6, 7], // Milica, Ana, Jovana
            ],
        ];

        $descriptions = [
            'Imam iskustvo na ovoj poziciji i zainteresovan sam za ponudu.',
            'Slobodan sam od odmah i mogu da počnem po dogovoru.',
            'Radim ovaj posao već nekoliko godina, spreman za novi izazov.',
        ];

        foreach ($requests as $idx => $data) {
            $candidateIds = $data['candidates'];
            $allApplied   = $data['all_applied'] ?? false;
            unset($data['candidates'], $data['all_applied']);

            $jobRequest = JobRequest::firstOrCreate(
                ['employer_id' => $employer->id, 'position' => $data['position'], 'city' => $data['city']],
                $data,
            );

            foreach ($candidateIds as $i => $candidateId) {
                $candidate = Candidate::find($candidateId);
                if (!$candidate) continue;

                // All apply if flagged; otherwise only the first candidate applied
                $applied = $allApplied || ($i === 0);

                Offer::firstOrCreate(
                    ['job_request_id' => $jobRequest->id, 'candidate_id' => $candidateId],
                    [
                        'status'      => $applied ? 'applied' : 'matched',
                        'match_score' => rand(70, 98),
                        'match_type'  => 'direct',
                        'matched_at'  => now()->subHours(rand(24, 72)),
                        'applied_at'  => $applied ? now()->subHours(rand(1, 23)) : null,
                        'description' => $applied ? $descriptions[array_rand($descriptions)] : null,
                    ]
                );

                if ($applied) {
                    CandidateAssignment::firstOrCreate(
                        ['job_request_id' => $jobRequest->id, 'candidate_id' => $candidateId],
                        ['is_unlocked' => false]
                    );
                }
            }
        }
    }
}
