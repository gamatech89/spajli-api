<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Jobs\RunMatchingJob;
use App\Models\Candidate;
use App\Models\CandidateAssignment;
use App\Models\Employer;
use App\Models\Invoice;
use App\Models\JobRequest;
use App\Models\Offer;
use App\Services\MatchingService;
use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminController extends Controller
{
    /**
     * Dashboard with analytics.
     */
    public function dashboard(): JsonResponse
    {
        // JobRequest stats
        $jobStats = DB::table('job_requests')
            ->selectRaw('count(*) as total')
            ->selectRaw("SUM(status = 'pending') as pending")
            ->selectRaw("SUM(status = 'candidates_ready') as ready")
            ->selectRaw("SUM(status != 'pending') as assigned")
            ->selectRaw("SUM(status IN ('unlocked', 'candidate_selected', 'closed')) as unlocked")
            ->first() ?? (object)['total' => 0, 'pending' => 0, 'ready' => 0, 'assigned' => 0, 'unlocked' => 0];

        // Candidate stats
        $candidateStats = DB::table('candidates')
            ->selectRaw('count(*) as total')
            ->selectRaw("SUM(status = 'available') as available")
            ->first() ?? (object)['total' => 0, 'available' => 0];

        // Invoice stats — split by currency
        $invoiceStats = DB::table('invoices')
            ->selectRaw("SUM(CASE WHEN status = 'paid' AND currency = 'EUR' THEN amount ELSE 0 END) as revenue_eur")
            ->selectRaw("SUM(CASE WHEN status = 'paid' AND currency = 'RSD' THEN amount ELSE 0 END) as revenue_rsd")
            ->selectRaw("SUM(CASE WHEN status IN ('generated', 'sent') THEN amount ELSE 0 END) as pending")
            ->first() ?? (object)['revenue_eur' => 0, 'revenue_rsd' => 0, 'pending' => 0];

        $totalEmployers = Employer::count();
        $hired = CandidateAssignment::where('employer_feedback', 'hired')->count();

        // Revenue by month (last 12)
        $monthFmt = DB::connection()->getDriverName() === 'sqlite'
            ? "strftime('%Y-%m', paid_at)"
            : "DATE_FORMAT(paid_at, '%Y-%m')";
        $revenueByMonth = Invoice::where('status', 'paid')
            ->where('paid_at', '>=', now()->subYear())
            ->selectRaw("{$monthFmt} as month, SUM(amount) as total")
            ->groupBy('month')
            ->orderBy('month')
            ->pluck('total', 'month');

        // Top industries
        $topIndustries = JobRequest::select('industry_id', DB::raw('COUNT(*) as count'))
            ->with('industry:id,name_sr,name_en')
            ->groupBy('industry_id')
            ->orderByDesc('count')
            ->limit(5)
            ->get();

        // Avg time to hire (days from request creation to 'hired' feedback)
        $dateDiff = DB::connection()->getDriverName() === 'sqlite'
            ? 'AVG(CAST((julianday(candidate_assignments.updated_at) - julianday(job_requests.created_at)) AS INTEGER))'
            : 'AVG(DATEDIFF(candidate_assignments.updated_at, job_requests.created_at))';
        $avgTimeToHire = CandidateAssignment::where('employer_feedback', 'hired')
            ->join('job_requests', 'candidate_assignments.job_request_id', '=', 'job_requests.id')
            ->selectRaw("{$dateDiff} as avg_days")
            ->value('avg_days');

        // Top candidates by hire rate (min 3 presentations)
        $topCandidates = Candidate::where('times_presented', '>=', 3)
            ->orderByDesc('hire_rate')
            ->limit(5)
            ->get(['id', 'first_name', 'last_name', 'city', 'hire_rate', 'times_presented', 'times_hired']);

        return response()->json([
            'success' => true,
            'data' => [
                'total_requests' => (int) $jobStats->total,
                'pending_requests' => (int) $jobStats->pending,
                'candidates_ready' => (int) $jobStats->ready,
                'total_candidates' => (int) $candidateStats->total,
                'available_candidates' => (int) $candidateStats->available,
                'total_employers' => $totalEmployers,
                'revenue_eur' => (float) $invoiceStats->revenue_eur,
                'revenue_rsd' => (float) $invoiceStats->revenue_rsd,
                'pending_invoices' => (float) $invoiceStats->pending,
                'recent_requests' => JobRequest::with('employer:id,company_name', 'industry')
                    ->orderByDesc('created_at')->limit(5)->get(),
                // Analytics
                'funnel' => [
                    'totalRequests' => (int) $jobStats->total,
                    'assigned' => (int) $jobStats->assigned,
                    'unlocked' => (int) $jobStats->unlocked,
                    'hired' => $hired,
                ],
                'revenue_by_month' => $revenueByMonth,
                'top_industries' => $topIndustries,
                'avg_time_to_hire' => round($avgTimeToHire ?? 0, 1),
                'top_candidates' => $topCandidates,
            ],
        ]);
    }

    public function requests(Request $request): JsonResponse
    {
        $query = JobRequest::with([
            'employer:id,company_name,city',
            'industry',
            'invoice' => fn($q) => $q->select('invoices.id', 'invoices.job_request_id', 'invoices.status'),
        ])->withCount([
            'assignments',
            'offers as applicants_count' => fn($q) => $q->where('status', 'applied'),
        ]);

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }
        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('position', 'like', "%{$search}%")
                    ->orWhere('city', 'like', "%{$search}%");
            });
        }

        // Priority requests first, then by date
        $requests = $query->orderByDesc('is_priority')
            ->orderByDesc('created_at')
            ->paginate($request->input('per_page', 20));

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

    public function showRequest(int $id): JsonResponse
    {
        $jobRequest = JobRequest::with([
            'employer', 'industry',
            'assignments.candidate.industries',
            'assignments.candidate.photos',
            'assignments.voiceMessage',
            'invoice',
        ])->findOrFail($id);

        // Enrich each assignment with candidate stats
        $jobRequest->assignments->each(function ($assignment) {
            $c = $assignment->candidate;
            $assignment->setAttribute('candidate_stats', [
                'times_presented' => $c->times_presented,
                'times_hired' => $c->times_hired,
                'hire_rate' => $c->hire_rate,
                'activity_status' => $c->activity_status,
                'last_active_at' => $c->last_active_at,
            ]);
        });

        return response()->json(['success' => true, 'data' => $jobRequest]);
    }

    /**
     * Suggested candidates for a request (uses MatchingService scoring).
     */
    public function suggestions(int $id): JsonResponse
    {
        $jobRequest = JobRequest::findOrFail($id);
        $assignedIds = $jobRequest->assignments()->pluck('candidate_id')->toArray();

        $matchingService = app(MatchingService::class);
        $matches = $matchingService->findMatches($jobRequest);

        $scored = $matches
            ->filter(fn($m) => !in_array($m['candidate']->id, $assignedIds))
            ->take(10)
            ->map(fn($m) => [
                'id'                 => $m['candidate']->id,
                'first_name'         => $m['candidate']->first_name,
                'last_name'          => $m['candidate']->last_name,
                'phone'              => $m['candidate']->phone,
                'city'               => $m['candidate']->city,
                'years_of_experience' => $m['candidate']->years_of_experience,
                'hire_rate'          => $m['candidate']->hire_rate,
                'times_presented'    => $m['candidate']->times_presented,
                'activity_status'    => $m['candidate']->activity_status,
                'has_voice_intro'    => !empty($m['candidate']->voice_intro_path),
                'industries'         => $m['candidate']->industries->pluck('name_sr'),
                'match_score'        => $m['score'],
            ])
            ->values();

        return response()->json(['success' => true, 'data' => $scored]);
    }

    /**
     * Close a job request and notify all matched/applied candidates.
     */
    public function closeRequest(int $id): JsonResponse
    {
        $jobRequest = JobRequest::findOrFail($id);

        if ($jobRequest->status === 'closed') {
            return response()->json([
                'success' => false,
                'error' => ['code' => 'ALREADY_CLOSED', 'message' => 'Request is already closed.'],
            ], 422);
        }

        $jobRequest->update(['status' => 'closed']);
        NotificationService::jobClosed($jobRequest);

        return response()->json(['success' => true, 'data' => $jobRequest->fresh()]);
    }

    /**
     * Re-dispatch the matching job for a request.
     */
    public function rematch(int $id): JsonResponse
    {
        $jobRequest = JobRequest::findOrFail($id);
        RunMatchingJob::dispatch($jobRequest);

        return response()->json(['success' => true, 'data' => ['message' => 'Matching job dispatched.']]);
    }

    public function candidates(Request $request): JsonResponse
    {
        $query = Candidate::with('industries', 'user:id,email')
            ->withCount('assignments');

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }
        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('first_name', 'like', "%{$search}%")
                    ->orWhere('last_name', 'like', "%{$search}%")
                    ->orWhere('city', 'like', "%{$search}%");
            });
        }
        if ($industryId = $request->input('industry_id')) {
            $query->whereHas('industries', fn($q) => $q->where('industries.id', $industryId));
        }

        // Sort options
        $sort = $request->input('sort', 'recent');
        $query = match ($sort) {
            'hire_rate' => $query->orderByDesc('hire_rate'),
            'experience' => $query->orderByDesc('years_of_experience'),
            'active' => $query->orderByDesc('last_active_at'),
            default => $query->orderByDesc('created_at'),
        };

        $candidates = $query->paginate($request->input('per_page', 20));

        return response()->json([
            'success' => true,
            'data' => $candidates->items(),
            'meta' => [
                'current_page' => $candidates->currentPage(),
                'per_page' => $candidates->perPage(),
                'total' => $candidates->total(),
                'last_page' => $candidates->lastPage(),
            ],
        ]);
    }

    public function assignCandidate(Request $request, int $requestId): JsonResponse
    {
        $validated = $request->validate([
            'candidate_id' => 'required|exists:candidates,id',
            'admin_comment' => 'nullable|string|max:1000',
        ]);

        $jobRequest = JobRequest::findOrFail($requestId);

        if ($jobRequest->assignments()->count() >= 10) {
            return response()->json([
                'success' => false,
                'error' => ['code' => 'MAX_ASSIGNMENTS', 'message' => 'Maximum 10 candidates per request.'],
            ], 422);
        }

        if ($jobRequest->assignments()->where('candidate_id', $validated['candidate_id'])->exists()) {
            return response()->json([
                'success' => false,
                'error' => ['code' => 'ALREADY_ASSIGNED', 'message' => 'Candidate already assigned.'],
            ], 422);
        }

        $assignment = $jobRequest->assignments()->create($validated);

        // Create offer for the candidate
        Offer::create([
            'job_request_id' => $requestId,
            'candidate_id' => $validated['candidate_id'],
        ]);

        // Increment candidate's times_presented
        Candidate::where('id', $validated['candidate_id'])->increment('times_presented');

        // Update request status
        if ($jobRequest->status === 'pending' || $jobRequest->status === 're_unlock_requested') {
            $jobRequest->update(['status' => 'candidates_ready']);
        }

        // Notify candidate about new job offer
        $candidate = Candidate::find($validated['candidate_id']);
        NotificationService::newJobOffer($candidate, $jobRequest);

        return response()->json([
            'success' => true,
            'data' => $assignment->load('candidate'),
        ], 201);
    }

    public function removeAssignment(int $requestId, int $assignmentId): JsonResponse
    {
        $jobRequest = JobRequest::findOrFail($requestId);
        $assignment = $jobRequest->assignments()->findOrFail($assignmentId);

        if ($assignment->is_unlocked) {
            return response()->json([
                'success' => false,
                'error' => ['code' => 'already_unlocked', 'message' => 'Kandidat je već otključan od strane poslodavca i ne može se ukloniti.'],
            ], 422);
        }

        Offer::where('job_request_id', $requestId)
            ->where('candidate_id', $assignment->candidate_id)
            ->delete();

        // Decrement times_presented
        Candidate::where('id', $assignment->candidate_id)
            ->where('times_presented', '>', 0)
            ->decrement('times_presented');

        $assignment->delete();

        if ($jobRequest->assignments()->count() === 0 && $jobRequest->status === 'candidates_ready') {
            $jobRequest->update(['status' => 'pending']);
        }

        return response()->json(['success' => true, 'data' => null]);
    }

    /**
     * All offers for a request (applied + notified), admin curates from here.
     */
    public function requestApplicants(int $id): JsonResponse
    {
        $jobRequest = JobRequest::findOrFail($id);
        $assignments = $jobRequest->assignments()->get()->keyBy('candidate_id');
        $assignedCandidateIds = $assignments->keys()->toArray();

        $applicants = Offer::where('job_request_id', $id)
            ->whereNotIn('status', ['withdrawn'])
            ->with(['candidate.photos'])
            ->orderByRaw("CASE status WHEN 'applied' THEN 0 WHEN 'interested' THEN 1 WHEN 'matched' THEN 2 ELSE 3 END")
            ->orderByDesc('match_score')
            ->get()
            ->map(function ($offer) use ($assignments, $assignedCandidateIds) {
                $candidate = $offer->candidate;
                $photo = $candidate->photos->where('is_primary', true)->first();
                $assignment = $assignments->get($candidate->id);

                return [
                    'offer_id'           => $offer->id,
                    'offer_status'       => $offer->status,
                    'candidate_id'       => $candidate->id,
                    'assignment_id'      => $assignment?->id,
                    'candidate_code'     => 'SP-'.str_pad($candidate->id, 4, '0', STR_PAD_LEFT),
                    'first_name'         => $candidate->first_name,
                    'last_name'          => $candidate->last_name,
                    'phone'              => $candidate->phone,
                    'city'               => $candidate->city,
                    'years_of_experience'=> $candidate->years_of_experience,
                    'match_score'        => $offer->match_score,
                    'match_type'         => $offer->match_type,
                    'applied_at'         => $offer->applied_at,
                    'description'        => $offer->description,
                    'has_voice'          => !empty($offer->voice_path),
                    'voice_url'          => $offer->voice_path ? url('/api/v1/files?path='.urlencode($offer->voice_path)) : null,
                    'has_video'          => !empty($offer->video_path),
                    'video_url'          => $offer->video_path ? url('/api/v1/files?path='.urlencode($offer->video_path)) : null,
                    'thumbnail_url'      => $photo ? url('/api/v1/files?path='.urlencode($photo->path)) : null,
                    'already_assigned'   => in_array($candidate->id, $assignedCandidateIds),
                    'is_unlocked'        => (bool) ($assignment?->is_unlocked),
                ];
            });

        $assignedCount = $jobRequest->assignments()->count();

        return response()->json([
            'success' => true,
            'data' => [
                'applicants'      => $applicants,
                'assigned_count'  => $assignedCount,
                'max_assignments' => 10,
            ],
        ]);
    }

    /**
     * Add an applicant (applied offer) to the employer's candidate list.
     */
    public function assignApplicant(Request $request, int $requestId): JsonResponse
    {
        $validated = $request->validate([
            'offer_id'      => 'required|integer',
            'admin_comment' => 'nullable|string|max:1000',
        ]);

        $jobRequest = JobRequest::findOrFail($requestId);

        if ($jobRequest->assignments()->count() >= 10) {
            return response()->json([
                'success' => false,
                'error' => ['code' => 'MAX_ASSIGNMENTS', 'message' => 'Maximum 10 candidates per request.'],
            ], 422);
        }

        $offer = Offer::where('job_request_id', $requestId)
            ->where('status', 'applied')
            ->findOrFail($validated['offer_id']);

        if ($jobRequest->assignments()->where('candidate_id', $offer->candidate_id)->exists()) {
            return response()->json([
                'success' => false,
                'error' => ['code' => 'ALREADY_ASSIGNED', 'message' => 'Candidate already assigned.'],
            ], 422);
        }

        $assignment = $jobRequest->assignments()->create([
            'candidate_id'  => $offer->candidate_id,
            'admin_comment' => $validated['admin_comment'] ?? null,
        ]);

        if (in_array($jobRequest->status, ['pending', 're_unlock_requested'])) {
            $jobRequest->update(['status' => 'candidates_ready']);
        }

        return response()->json([
            'success' => true,
            'data' => $assignment->load('candidate'),
        ], 201);
    }

    /**
     * Manually notify an additional candidate about a job request.
     */
    public function notifyCandidate(Request $request, int $requestId): JsonResponse
    {
        $validated = $request->validate([
            'candidate_id' => 'required|exists:candidates,id',
        ]);

        $jobRequest = JobRequest::findOrFail($requestId);

        $existing = Offer::where('job_request_id', $requestId)
            ->where('candidate_id', $validated['candidate_id'])
            ->whereNotIn('status', ['withdrawn'])
            ->first();

        if ($existing) {
            return response()->json([
                'success' => false,
                'error' => ['code' => 'ALREADY_NOTIFIED', 'message' => 'Candidate already notified for this request.'],
            ], 422);
        }

        Offer::create([
            'job_request_id' => $requestId,
            'candidate_id'   => $validated['candidate_id'],
            'status'         => 'matched',
            'match_score'    => 0,
            'match_type'     => 'manual',
            'matched_at'     => now(),
        ]);

        $candidate = Candidate::findOrFail($validated['candidate_id']);
        $candidate->increment('times_presented');
        NotificationService::newJobOffer($candidate, $jobRequest);

        return response()->json(['success' => true, 'data' => null], 201);
    }

    /**
     * Verify an employer (manual PIB verification).
     */
    public function verifyEmployer(int $id): JsonResponse
    {
        $employer = Employer::findOrFail($id);
        $employer->update([
            'is_verified' => true,
            'verified_at' => now(),
        ]);

        return response()->json(['success' => true, 'data' => $employer->fresh()]);
    }

    public function invoices(Request $request): JsonResponse
    {
        $query = Invoice::with('employer:id,company_name', 'jobRequest:id,position');

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        $invoices = $query->orderByDesc('created_at')
            ->paginate($request->input('per_page', 20));

        return response()->json([
            'success' => true,
            'data' => $invoices->items(),
            'meta' => [
                'current_page' => $invoices->currentPage(),
                'per_page' => $invoices->perPage(),
                'total' => $invoices->total(),
                'last_page' => $invoices->lastPage(),
            ],
        ]);
    }

    public function updateInvoiceStatus(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'status' => 'required|in:sent,paid,overdue,cancelled',
        ]);

        $invoice = Invoice::findOrFail($id);

        $updates = ['status' => $validated['status']];
        if ($validated['status'] === 'sent')
            $updates['sent_at'] = now();
        if ($validated['status'] === 'paid')
            $updates['paid_at'] = now();

        $invoice->update($updates);

        // When marked as paid, unlock only the candidates the employer selected
        if ($validated['status'] === 'paid' && $invoice->jobRequest) {
            $jobRequest = $invoice->jobRequest;

            $selectedIds = json_decode($invoice->selected_assignment_ids ?? '[]', true) ?: [];
            if (!empty($selectedIds)) {
                $jobRequest->assignments()->whereIn('id', $selectedIds)->update(['is_unlocked' => true]);
            } else {
                // Fallback for invoices created before this fix: unlock all
                $jobRequest->assignments()->update(['is_unlocked' => true]);
            }

            NotificationService::candidatesUnlocked($jobRequest);
        }

        return response()->json([
            'success' => true,
            'data' => $invoice->fresh(),
        ]);
    }
}