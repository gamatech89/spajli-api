<?php

namespace App\Jobs;

use App\Models\Candidate;
use App\Services\MatchingService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class RunCandidateMatchingJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $timeout = 120;

    public function __construct(public Candidate $candidate) {}

    public function handle(MatchingService $matchingService): void
    {
        $count = $matchingService->runForCandidate($this->candidate);

        Log::info("[Matching] New candidate #{$this->candidate->id} ({$this->candidate->first_name}): {$count} offers created.");
    }

    public function failed(\Throwable $e): void
    {
        Log::error("[Matching] RunCandidateMatchingJob failed for candidate #{$this->candidate->id}: " . $e->getMessage());
    }
}
