<?php

namespace App\Console\Commands;

use App\Models\JobRequest;
use Illuminate\Console\Command;

class ExpireRequests extends Command
{
    protected $signature = 'app:expire-requests';
    protected $description = 'Close expired job requests (30 days old with no activity)';

    public function handle(): int
    {
        $count = JobRequest::whereIn('status', ['pending', 'candidates_ready'])
            ->whereNotNull('expires_at')
            ->where('expires_at', '<', now())
            ->update(['status' => 'closed']);

        $this->info("Expired {$count} request(s).");
        return self::SUCCESS;
    }
}
