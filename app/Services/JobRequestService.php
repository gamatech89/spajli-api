<?php

namespace App\Services;

use App\Jobs\RunMatchingJob;
use App\Models\CandidateAssignment;
use App\Models\CreditTransaction;
use App\Models\Employer;
use App\Models\Invoice;
use App\Models\JobRequest;
use App\Models\Offer;
use App\Models\Setting;
use Illuminate\Support\Facades\DB;

class JobRequestService
{
    /**
     * Create a new job request and dispatch automatic matching.
     */
    public function createRequest(Employer $employer, array $data): array
    {
        // Duplicate warning
        $duplicate = $employer->jobRequests()
            ->where('position', $data['position'])
            ->where('city', $data['city'])
            ->where('status', '!=', 'closed')
            ->where('created_at', '>=', now()->subDays(30))
            ->first();

        // Priority fee — use currency-appropriate price
        if (!empty($data['is_priority'])) {
            $currency = $employer->invoice_currency ?? 'RSD';
            $key      = $currency === 'EUR' ? 'price_priority_eur' : 'price_priority';
            $default  = $currency === 'EUR' ? 20 : 2000;
            $data['priority_fee'] = (float) Setting::getValue($key, $default);
        }

        // Set expiry: 30 days from now
        $data['expires_at'] = now()->addDays(30);

        $jobRequest = $employer->jobRequests()->create($data);
        $jobRequest->load('industry');

        // Notify admins about new request
        NotificationService::requestCreated($jobRequest);

        // Dispatch automatic matching in background
        RunMatchingJob::dispatch($jobRequest);

        return [
            'request' => $jobRequest,
            'duplicate' => $duplicate,
        ];
    }

    /**
     * Unlock candidates for a request using offer IDs (applicants who have applied).
     * Creates CandidateAssignment records and generates invoice.
     */
    public function unlockCandidates(JobRequest $jobRequest, Employer $employer, string $tier, array $assignmentIds): array
    {
        if (!in_array($jobRequest->status, ['candidates_ready', 'active', 'unlocked'])) {
            return ['error' => ['code' => 'INVALID_STATUS', 'message' => 'No candidates are ready for unlock.', 'status_code' => 422]];
        }

        if ($jobRequest->invoice && $jobRequest->invoice->status !== 'paid') {
            return ['error' => ['code' => 'ALREADY_UNLOCKED', 'message' => 'This request has an unpaid invoice.', 'status_code' => 422]];
        }

        $expectedCount = Invoice::getCandidateCountForTier($tier);

        $assignments = CandidateAssignment::where('job_request_id', $jobRequest->id)
            ->whereIn('id', $assignmentIds)
            ->get();

        if ($assignments->count() !== $expectedCount) {
            return ['error' => [
                'code' => 'INVALID_SELECTION',
                'message' => "Tier '{$tier}' requires exactly {$expectedCount} candidate(s), got " . count($assignmentIds) . ".",
                'status_code' => 422,
            ]];
        }

        $currency = $employer->invoice_currency ?? 'RSD';
        $basePrice = Invoice::getPriceForTier($tier, $currency);
        $discount = $employer->getDiscountPercentage();
        $discountedPrice = $discount > 0 ? round($basePrice * (1 - $discount / 100), 2) : $basePrice;
        $priorityFee = (float) ($jobRequest->priority_fee ?? 0);
        $totalBeforeCredits = $discountedPrice + $priorityFee;

        $invoice = DB::transaction(function () use ($jobRequest, $assignments, $tier, $expectedCount, $employer, $totalBeforeCredits, $discount, $currency, $priorityFee) {
            $creditUsed = $employer->useCredit($totalBeforeCredits);
            $finalAmount = round($totalBeforeCredits - $creditUsed, 2);

            if ($creditUsed > 0) {
                CreditTransaction::create([
                    'employer_id' => $employer->id,
                    'amount'      => -$creditUsed,
                    'type'        => 'spent',
                    'description' => "Applied to unlock #{$jobRequest->id}",
                ]);
            }

            $jobRequest->update(['status' => 'unlocked']);
            $employer->increment('total_unlocks');

            return $jobRequest->invoice()->create([
                'invoice_number'           => Invoice::generateNumber(),
                'employer_id'              => $employer->id,
                'amount'                   => $finalAmount,
                'priority_fee'             => $priorityFee > 0 ? $priorityFee : null,
                'currency'                 => $currency,
                'status'                   => 'generated',
                'unlock_tier'              => $tier,
                'candidates_unlocked'      => $expectedCount,
                'selected_assignment_ids'  => json_encode($assignments->pluck('id')->toArray()),
                'due_date'                 => now()->addDays(15),
                'notes'                    => $discount > 0 ? "Loyalty discount: {$discount}%" : null,
            ]);
        });

        return [
            'success'       => true,
            'invoice'       => $invoice,
            'expectedCount' => $expectedCount,
        ];
    }
}
