<?php

namespace App\Jobs;

use App\Models\JobRequest;
use App\Services\MatchingService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class RunMatchingJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $timeout = 120;

    public function __construct(public JobRequest $jobRequest) {}

    public function handle(MatchingService $matchingService): void
    {
        $count = $matchingService->runAndNotify($this->jobRequest);

        if ($count > 0) {
            $this->jobRequest->update(['status' => 'active']);
        }

        Log::info("[Matching] JobRequest #{$this->jobRequest->id} ({$this->jobRequest->position}): {$count} matches found.");
    }

    public function failed(\Throwable $e): void
    {
        Log::error("[Matching] Failed for JobRequest #{$this->jobRequest->id}: " . $e->getMessage());
    }
}
