<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreJobRequestRequest;
use App\Http\Requests\UnlockCandidatesRequest;
use App\Models\Candidate;
use App\Models\Invoice;
use App\Models\Offer;
use App\Services\JobRequestService;
use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class EmployerRequestController extends Controller
{
    protected JobRequestService $jobRequestService;

    public function __construct(JobRequestService $jobRequestService)
    {
        $this->jobRequestService = $jobRequestService;
    }

    public function index(Request $request): JsonResponse
    {
        $employer = $request->user()->employer;

        $requests = $employer->jobRequests()
            ->with('industry')
            ->withCount(['assignments as candidates_count'])
            ->orderByDesc('created_at')
            ->paginate($request->input('per_page', 15));

        return response()->json([
            'success' => true,
            'data' => $requests->items(),
            'meta' => [
                'current_page' => $requests->currentPage(),
                'per_page' => $requests->perPage(),
                'total' => $requests->total(),
                'last_page' => $requests->lastPage(),
            ],
        ]);
    }

    public function store(StoreJobRequestRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $employer = $request->user()->employer;

        $result = $this->jobRequestService->createRequest($employer, $validated);

        $response = [
            'success' => true,
            'data' => $result['request'],
        ];

        if ($result['duplicate']) {
            $response['warning'] = [
                'code' => 'DUPLICATE_DETECTED',
                'message' => "You already have an active request for '{$result['duplicate']->position}' in {$result['duplicate']->city}.",
                'existing_id' => $result['duplicate']->id,
            ];
        }

        return response()->json($response, 201);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $employer = $request->user()->employer;
        $jobRequest = $employer->jobRequests()
            ->with(['industry', 'assignments.candidate', 'assignments.voiceMessage', 'invoice'])
            ->withCount(['assignments as candidates_count'])
            ->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => $jobRequest,
        ]);
    }

    /**
     * Preview assigned candidates with limited info + pricing.
     */
    public function preview(Request $request, int $id): JsonResponse
    {
        $employer = $request->user()->employer;
        $jobRequest = $employer->jobRequests()->with('invoice')->findOrFail($id);

        $offerMap = Offer::where('job_request_id', $id)
            ->whereNotIn('status', ['withdrawn'])
            ->pluck('id', 'candidate_id');

        $assignments = $jobRequest->assignments()
            ->with(['candidate.photos', 'candidate.user', 'voiceMessage'])
            ->get()
            ->map(function ($assignment) use ($offerMap) {
                $candidate = $assignment->candidate;

                $data = [
                    'offer_id'           => $offerMap[$candidate->id] ?? null,
                    'assignment_id'      => $assignment->id,
                    'candidate_id'       => $candidate->id,
                    'candidate_code'     => 'SP-'.str_pad($candidate->id, 4, '0', STR_PAD_LEFT),
                    'first_name'         => $candidate->first_name,
                    'city'               => $candidate->city,
                    'years_of_experience' => $candidate->years_of_experience,
                    'description'        => $assignment->admin_comment,
                    'has_voice'          => $assignment->voiceMessage !== null || !empty($candidate->voice_intro_path),
                    'voice_url'          => $assignment->voiceMessage ? self::fileUrl($assignment->voiceMessage->file_path) : ($candidate->voice_intro_path ? self::fileUrl($candidate->voice_intro_path) : null),
                    'has_video'          => false,
                    'video_url'          => null,
                    'has_video_intro'    => ! empty($candidate->video_intro_path),
                    'video_intro_url'    => $candidate->video_intro_path ? url('/api/v1/files?path='.urlencode($candidate->video_intro_path)) : null,
                    'match_score'        => 0,
                    'thumbnail_url'      => $candidate->photos->where('is_primary', true)->first() ? self::photoUrl($candidate->photos->where('is_primary', true)->first()->path) : null,
                    'is_unlocked'        => $assignment->is_unlocked,
                    'employer_feedback'  => $assignment->employer_feedback,
                ];

                if ($assignment->is_unlocked) {
                    $data['last_name'] = $candidate->last_name;
                    $data['phone'] = $candidate->phone;
                    $data['email'] = $candidate->user->email;
                    $data['cv_url'] = $candidate->cv_path ? url('/api/v1/files?path='.urlencode($candidate->cv_path)) : null;
                    $data['photos'] = $candidate->photos->pluck('path')->map(fn ($p) => url('/api/v1/files?path='.urlencode($p)));
                }

                return $data;
            });

        // Dynamic pricing — only show tiers with enough assigned candidates
        $assignedCount = $assignments->count();
        $pricing = [];
        $discount = $employer->getDiscountPercentage();
        $currency = $employer->invoice_currency ?? 'RSD';

        foreach (['basic' => 1, 'standard' => 3, 'premium' => 6] as $tier => $count) {
            if ($count <= $assignedCount) {
                $basePrice = Invoice::getPriceForTier($tier, $currency);
                $pricing[$tier] = [
                    'candidates' => $count,
                    'price' => $discount > 0 ? round($basePrice * (1 - $discount / 100), 2) : $basePrice,
                    'base_price' => $basePrice,
                    'discount' => $discount,
                ];
            }
        }

        return response()->json([
            'success' => true,
            'data' => [
                'request' => $jobRequest->only('id', 'position', 'status', 'is_priority', 'priority_fee', 're_unlock_count'),
                'candidates' => $assignments,
                'pricing' => $pricing,
                'has_invoice' => $jobRequest->invoice !== null,
                'invoice' => $jobRequest->invoice,
                'can_re_unlock' => $jobRequest->canReUnlock(),
                'credit_balance' => $employer->credit_balance,
                'discount_percentage' => $discount,
                'invoice_currency' => $currency,
            ],
        ]);
    }

    /**
     * Applicants feed for a job request (candidates who applied).
     */
    public function applicants(Request $request, int $id): JsonResponse
    {
        $employer = $request->user()->employer;
        $jobRequest = $employer->jobRequests()
            ->with('invoice')
            ->findOrFail($id);

        $offers = $jobRequest->offers()
            ->where('status', 'applied')
            ->with(['candidate.photos', 'candidate.user'])
            ->orderByDesc('match_score')
            ->get()
            ->map(function ($offer) use ($jobRequest) {
                $candidate = $offer->candidate;
                $assignment = $jobRequest->assignments()
                    ->where('candidate_id', $candidate->id)
                    ->first();

                $data = [
                    'offer_id' => $offer->id,
                    'candidate_code' => 'SP-'.str_pad($candidate->id, 4, '0', STR_PAD_LEFT),
                    'first_name' => $candidate->first_name,
                    'city' => $candidate->city,
                    'years_of_experience' => $candidate->years_of_experience,
                    'description' => $offer->description,
                    'has_voice' => ! empty($offer->voice_path) || ! empty($candidate->voice_intro_path),
                    'voice_url' => $offer->voice_path ? url('/api/v1/files?path='.urlencode($offer->voice_path)) : ($candidate->voice_intro_path ? url('/api/v1/files?path='.urlencode($candidate->voice_intro_path)) : null),
                    'has_video' => ! empty($offer->video_path),
                    'video_url' => $offer->video_path ? url('/api/v1/files?path='.urlencode($offer->video_path)) : null,
                    'has_video_intro' => ! empty($candidate->video_intro_path),
                    'video_intro_url' => $candidate->video_intro_path ? url('/api/v1/files?path='.urlencode($candidate->video_intro_path)) : null,
                    'match_score' => $offer->match_score,
                    'applied_at' => $offer->applied_at,
                    'thumbnail_url' => $candidate->photos->where('is_primary', true)->first()
                        ? self::photoUrl($candidate->photos->where('is_primary', true)->first()->path)
                        : null,
                    'is_unlocked' => $assignment && $assignment->is_unlocked,
                ];

                if ($assignment && $assignment->is_unlocked) {
                    $data['assignment_id'] = $assignment->id;
                    $data['last_name'] = $candidate->last_name;
                    $data['phone'] = $candidate->phone;
                    $data['email'] = $candidate->user->email;
                    $data['cv_url'] = $candidate->cv_path
                        ? url('/api/v1/files?path='.urlencode($candidate->cv_path))
                        : null;
                    $data['photos'] = $candidate->photos->pluck('path')
                        ->map(fn ($p) => url('/api/v1/files?path='.urlencode($p)));
                    $data['employer_feedback'] = $assignment->employer_feedback;
                }

                return $data;
            });

        $applicantCount = $offers->count();
        $pricing = [];
        $discount = $employer->getDiscountPercentage();
        $currency = $employer->invoice_currency ?? 'RSD';

        foreach (['basic' => 1, 'standard' => 3, 'premium' => 6] as $tier => $count) {
            if ($count <= $applicantCount) {
                $basePrice = Invoice::getPriceForTier($tier, $currency);
                $pricing[$tier] = [
                    'candidates' => $count,
                    'price' => $discount > 0 ? round($basePrice * (1 - $discount / 100), 2) : $basePrice,
                    'base_price' => $basePrice,
                    'discount' => $discount,
                ];
            }
        }

        return response()->json([
            'success' => true,
            'data' => [
                'request' => $jobRequest->only('id', 'position', 'status', 'is_priority', 'priority_fee'),
                'candidates' => $offers,
                'pricing' => $pricing,
                'has_invoice' => $jobRequest->invoice !== null,
                'invoice' => $jobRequest->invoice,
                'can_re_unlock' => $jobRequest->canReUnlock(),
                'credit_balance' => $employer->credit_balance,
                'discount_percentage' => $discount,
                'invoice_currency' => $currency,
            ],
        ]);
    }

    /**
     * Unlock selected candidates using a pricing tier.
     */
    public function unlock(UnlockCandidatesRequest $request, int $id): JsonResponse
    {
        $validated = $request->validated();

        $employer = $request->user()->employer;
        $jobRequest = $employer->jobRequests()->findOrFail($id);

        $result = $this->jobRequestService->unlockCandidates($jobRequest, $employer, $validated['tier'], $validated['assignment_ids']);

        if (isset($result['error'])) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => $result['error']['code'],
                    'message' => $result['error']['message'],
                ],
            ], $result['error']['status_code']);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'message' => "Successfully unlocked {$result['expectedCount']} candidate(s).",
                'tier' => $validated['tier'],
                'amount' => $result['invoice']->amount,
                'invoice' => $result['invoice'],
            ],
        ]);
    }

    /**
     * Request re-unlock (satisfaction guarantee).
     */
    public function requestReUnlock(Request $request, int $id): JsonResponse
    {
        $employer = $request->user()->employer;
        $jobRequest = $employer->jobRequests()->findOrFail($id);

        if (! $jobRequest->canReUnlock()) {
            return response()->json([
                'success' => false,
                'error' => ['code' => 'CANNOT_RE_UNLOCK', 'message' => 'Re-unlock is not available. Either not all candidates have been reviewed, or re-unlock has already been used.'],
            ], 422);
        }

        DB::transaction(function () use ($jobRequest) {
            // Reset unlocked assignments (clear unlock, keep feedback)
            $jobRequest->assignments()
                ->where('is_unlocked', true)
                ->update(['is_unlocked' => false]);

            // Remove old assignments so admin can assign fresh candidates
            $jobRequest->assignments()->delete();

            $jobRequest->update([
                'status' => 're_unlock_requested',
                're_unlock_count' => $jobRequest->re_unlock_count + 1,
                'expires_at' => now()->addDays(30), // Reset expiry
            ]);
        });

        return response()->json([
            'success' => true,
            'data' => [
                'message' => 'Re-assignment requested. Our team will assign new candidates shortly.',
                'request' => $jobRequest->fresh(),
            ],
        ]);
    }

    public function feedback(Request $request, int $id, int $assignmentId): JsonResponse
    {
        $validated = $request->validate([
            'feedback' => 'required|in:contacted,hired,rejected,no_response',
        ]);

        $employer = $request->user()->employer;
        $jobRequest = $employer->jobRequests()->findOrFail($id);
        $assignment = $jobRequest->assignments()->findOrFail($assignmentId);

        $assignment->update(['employer_feedback' => $validated['feedback']]);

        if ($validated['feedback'] === 'hired') {
            $jobRequest->update(['status' => 'candidate_selected']);
            $candidate = $assignment->candidate;
            $candidate->update(['status' => 'employed']);
            $candidate->increment('times_hired');
            $candidate->recomputeHireRate();
            // Notify candidate + admins about hire
            NotificationService::candidateHired($assignment);
        }

        return response()->json([
            'success' => true,
            'data' => $assignment->fresh(),
        ]);
    }

    private static function fileUrl(string $path): string
    {
        if (str_starts_with($path, 'https://') || str_starts_with($path, 'http://')) {
            return $path;
        }
        return url('/api/v1/files?path=' . urlencode($path));
    }

    private static function photoUrl(string $path): string
    {
        return self::fileUrl($path);
    }
}
