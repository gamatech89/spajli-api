<?php

namespace App\Services;

use App\Models\Candidate;
use App\Models\Industry;
use App\Models\JobRequest;
use App\Models\Offer;
use Illuminate\Support\Collection;

class MatchingService
{
    /**
     * Industries that share overlapping skill sets.
     * Candidates from a related industry are shown as approximate matches.
     */
    private const INDUSTRY_GROUPS = [
        ['construction', 'maintenance'],
        ['logistics', 'manufacturing'],
    ];

    // ─── Public API ────────────────────────────────────────────────────────────

    /**
     * Score a single candidate against a job request (0–100).
     * Pure function — no DB writes.
     */
    public function score(Candidate $candidate, JobRequest $jobRequest): int
    {
        $score = 0;

        // +20  Position match (most important signal)
        $score += $this->scorePosition($candidate, $jobRequest);

        // +15  Exact city match
        if (mb_strtolower(trim($candidate->city)) === mb_strtolower(trim($jobRequest->city))) {
            $score += 15;
        }

        // +8   Engagement type preference
        $prefTypes = $candidate->preferred_engagement_types ?? [];
        if (empty($prefTypes) || in_array($jobRequest->engagement_type, $prefTypes)) {
            $score += 8;
        }

        // +12  Experience tier
        $exp = (int) $candidate->years_of_experience;
        if ($exp >= 10)      $score += 12;
        elseif ($exp >= 5)   $score += 8;
        elseif ($exp >= 2)   $score += 4;

        // +8   Salary expectation vs. offer
        $salaryMin = $candidate->salary_expectation_min;
        if ($salaryMin === null) {
            $score += 4; // No expectation → mild positive signal
        } elseif ($jobRequest->salary_max && (float) $salaryMin <= (float) $jobRequest->salary_max) {
            $score += 8;
        }

        // +12  Hire rate (past performance)
        $hireRate = (float) $candidate->hire_rate;
        if ($hireRate > 50)      $score += 12;
        elseif ($hireRate > 25)  $score += 6;
        elseif ($hireRate > 0)   $score += 2;

        // +8   Recent activity
        if ($candidate->last_active_at) {
            $daysAgo = $candidate->last_active_at->diffInDays(now());
            if ($daysAgo <= 7)  $score += 8;
            elseif ($daysAgo <= 30) $score += 4;
        }

        // +8   Has voice intro (profile quality)
        if (!empty($candidate->voice_intro_path)) $score += 8;

        // +5   Has CV
        if (!empty($candidate->cv_path)) $score += 5;

        // +4   Has primary photo
        if ($candidate->relationLoaded('photos') && $candidate->photos->where('is_primary', true)->isNotEmpty()) {
            $score += 4;
        }

        return min(100, $score);
    }

    /**
     * Check if a candidate passes all mandatory matching criteria.
     */
    public function passesHardFilters(Candidate $candidate, JobRequest $jobRequest): bool
    {
        if ($candidate->status !== 'available') return false;
        if (!$candidate->isProfileComplete()) return false;

        // Must share the job's industry
        $industryIds = $candidate->industries->pluck('id')->toArray();
        if (!in_array($jobRequest->industry_id, $industryIds)) return false;

        return $this->passesLocationFilter($candidate, $jobRequest);
    }

    /**
     * Find all matching candidates for a job request, sorted by score descending.
     * Returns a Collection of ['candidate' => Candidate, 'score' => int].
     */
    public function findMatches(JobRequest $jobRequest): Collection
    {
        $query = Candidate::where('status', 'available')
            ->whereHas('industries', fn($q) => $q->where('industries.id', $jobRequest->industry_id))
            ->with(['industries', 'photos']);

        if ($jobRequest->is_abroad) {
            $query->whereIn('location_preference', ['abroad', 'both']);
        } else {
            $query->whereNotIn('location_preference', ['abroad']);
        }

        $candidates = $query->get();

        return $candidates
            ->filter(fn($c) => $this->passesHardFilters($c, $jobRequest))
            ->map(fn($c) => ['candidate' => $c, 'score' => $this->score($c, $jobRequest)])
            ->sortByDesc('score')
            ->values();
    }

    /**
     * Find candidates from related industries who have matching positions.
     * These are lower-confidence "you might also be a fit" suggestions.
     *
     * @param  int[]  $excludeCandidateIds  IDs already matched directly
     */
    public function findApproximateMatches(JobRequest $jobRequest, array $excludeCandidateIds = []): Collection
    {
        $relatedIndustryIds = $this->getRelatedIndustryIds($jobRequest->industry_id);

        if (empty($relatedIndustryIds)) return collect();

        $candidates = Candidate::where('status', 'available')
            ->whereHas('industries', fn($q) => $q->whereIn('industries.id', $relatedIndustryIds))
            ->whereNotIn('id', $excludeCandidateIds)
            ->whereNotIn('location_preference', ['abroad'])
            ->with(['industries', 'photos'])
            ->get();

        return $candidates
            ->filter(fn($c) => $c->isProfileComplete())
            ->filter(fn($c) => $this->passesLocationFilter($c, $jobRequest))
            ->filter(fn($c) => $this->scorePosition($c, $jobRequest) > 0) // must have some position match
            ->map(fn($c) => [
                'candidate' => $c,
                'score'     => min(65, $this->score($c, $jobRequest)), // cap at 65 to stay below direct matches
            ])
            ->filter(fn($m) => $m['score'] >= 30)
            ->sortByDesc('score')
            ->values();
    }

    /**
     * Match a newly registered candidate against all open job requests in their industries.
     * Creates Offer records and fires notifications. Returns count of new offers created.
     */
    public function runForCandidate(Candidate $candidate): int
    {
        $candidate->load('industries', 'photos');

        $industryIds = $candidate->industries->pluck('id')->toArray();
        if (empty($industryIds)) return 0;

        $jobRequests = JobRequest::whereIn('industry_id', $industryIds)
            ->whereIn('status', ['pending', 'candidates_ready'])
            ->where(fn($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->get();

        $created = 0;

        foreach ($jobRequests as $jobRequest) {
            $alreadyExists = Offer::where('job_request_id', $jobRequest->id)
                ->where('candidate_id', $candidate->id)
                ->whereNotIn('status', ['withdrawn'])
                ->exists();

            if ($alreadyExists) continue;

            if (!$this->passesHardFilters($candidate, $jobRequest)) continue;

            $score = $this->score($candidate, $jobRequest);

            Offer::create([
                'job_request_id' => $jobRequest->id,
                'candidate_id'   => $candidate->id,
                'status'         => 'matched',
                'match_score'    => $score,
                'match_type'     => 'direct',
                'matched_at'     => now(),
            ]);

            $candidate->increment('times_presented');
            NotificationService::newJobOffer($candidate, $jobRequest);
            $created++;
        }

        return $created;
    }

    /**
     * Run matching (both direct + approximate), create Offer records, fire notifications.
     * Returns total count of new offers created.
     */
    public function runAndNotify(JobRequest $jobRequest): int
    {
        $existingIds = Offer::where('job_request_id', $jobRequest->id)
            ->whereNotIn('status', ['withdrawn'])
            ->pluck('candidate_id')
            ->toArray();

        $created       = 0;
        $directIds     = [];

        // ── Pass 1: direct matches (same industry) ──
        foreach ($this->findMatches($jobRequest) as $match) {
            /** @var Candidate $candidate */
            $candidate = $match['candidate'];
            if (in_array($candidate->id, $existingIds)) continue;

            Offer::create([
                'job_request_id' => $jobRequest->id,
                'candidate_id'   => $candidate->id,
                'status'         => 'matched',
                'match_score'    => $match['score'],
                'match_type'     => 'direct',
                'matched_at'     => now(),
            ]);

            $directIds[] = $candidate->id;
            $candidate->increment('times_presented');
            NotificationService::newJobOffer($candidate, $jobRequest);
            $created++;
        }

        // ── Pass 2: approximate matches (related industries) ──
        $excludeIds = array_merge($existingIds, $directIds);
        foreach ($this->findApproximateMatches($jobRequest, $excludeIds) as $match) {
            /** @var Candidate $candidate */
            $candidate = $match['candidate'];

            Offer::create([
                'job_request_id' => $jobRequest->id,
                'candidate_id'   => $candidate->id,
                'status'         => 'matched',
                'match_score'    => $match['score'],
                'match_type'     => 'approximate',
                'matched_at'     => now(),
            ]);

            $candidate->increment('times_presented');
            NotificationService::newJobOffer($candidate, $jobRequest);
            $created++;
        }

        NotificationService::matchingCompleted($jobRequest, $created);

        return $created;
    }

    // ─── Private helpers ───────────────────────────────────────────────────────

    /**
     * Score how well the candidate's positions match the job's required position.
     * Returns 0–20.
     */
    private function scorePosition(Candidate $candidate, JobRequest $jobRequest): int
    {
        $positions   = array_map('mb_strtolower', array_map('trim', (array) ($candidate->positions ?? [])));
        $jobPosition = mb_strtolower(trim($jobRequest->position));

        if (empty($positions) || $jobPosition === '') return 0;

        $best = 0;
        foreach ($positions as $pos) {
            if ($pos === '') continue;

            if ($pos === $jobPosition) return 20; // exact match — no need to check further

            similar_text($pos, $jobPosition, $pct);

            if ($pct >= 70) {
                $best = max($best, 14); // fuzzy — e.g. "Konobar" vs "Konobarica"
            } elseif (str_contains($jobPosition, $pos) || str_contains($pos, $jobPosition)) {
                $best = max($best, 8);  // substring — e.g. "Kuvar" within "Kuvar pastry"
            }
        }

        return $best;
    }

    /**
     * Check location preferences for non-industry hard filters.
     */
    private function passesLocationFilter(Candidate $candidate, JobRequest $jobRequest): bool
    {
        $pref = $candidate->location_preference ?? 'anywhere_serbia';

        if ($jobRequest->is_abroad) {
            if ($pref !== 'abroad') return false;
            $preferredCountries = array_map(
                fn($c) => mb_strtolower(trim($c)),
                $candidate->preferred_countries ?? []
            );
            $cityParts = explode(',', $jobRequest->city);
            $country   = mb_strtolower(trim(end($cityParts)));
            if (!empty($preferredCountries) && !in_array($country, $preferredCountries)) {
                return false;
            }
        } else {
            if ($pref === 'abroad') return false;

            if ($pref === 'specific_cities') {
                $cities = array_map(
                    fn($c) => mb_strtolower(trim($c)),
                    $candidate->preferred_cities ?? []
                );
                if (empty($cities) || !in_array(mb_strtolower(trim($jobRequest->city)), $cities)) {
                    return false;
                }
            }
        }

        return true;
    }

    /**
     * Returns industry IDs that are in the same group as the given industry,
     * excluding the industry itself.
     */
    private function getRelatedIndustryIds(int $industryId): array
    {
        $slug = Industry::find($industryId)?->slug;
        if (!$slug) return [];

        foreach (self::INDUSTRY_GROUPS as $group) {
            if (in_array($slug, $group)) {
                $relatedSlugs = array_diff($group, [$slug]);
                return Industry::whereIn('slug', $relatedSlugs)->pluck('id')->toArray();
            }
        }

        return [];
    }
}
