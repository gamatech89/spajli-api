<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\JobRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PublicJobController extends Controller
{
    /**
     * List active job requests (anonymized, no auth required).
     */
    public function index(Request $request): JsonResponse
    {
        $query = JobRequest::with('industry:id,name_sr,name_en')
            ->whereIn('status', ['pending', 'candidates_ready'])
            ->where(function ($q) {
                $q->whereNull('expires_at')
                    ->orWhere('expires_at', '>=', now());
            });

        if ($industry = $request->input('industry_id')) {
            $query->where('industry_id', $industry);
        }
        if ($city = $request->input('city')) {
            $query->where('city', 'like', "%{$city}%");
        }
        if ($type = $request->input('engagement_type')) {
            $query->where('engagement_type', $type);
        }

        $jobs = $query->select([
                'id', 'position', 'industry_id', 'city',
                'engagement_type',
                'salary_min', 'salary_max', 'salary_exact', 'payment_frequency',
                'accommodation', 'food', 'created_at',
            ])
            ->orderByDesc('is_priority')
            ->orderByDesc('created_at')
            ->paginate($request->input('per_page', 20));

        return response()->json([
            'success' => true,
            'data' => $jobs->items(),
            'meta' => [
                'current_page' => $jobs->currentPage(),
                'per_page' => $jobs->perPage(),
                'total' => $jobs->total(),
                'last_page' => $jobs->lastPage(),
            ],
        ]);
    }

    /**
     * Single job detail (anonymized).
     */
    public function show(int $id): JsonResponse
    {
        $job = JobRequest::with('industry:id,name_sr,name_en')
            ->whereIn('status', ['pending', 'candidates_ready'])
            ->select([
                'id', 'position', 'industry_id', 'city',
                'engagement_type', 'start_date', 'working_hours',
                'salary_min', 'salary_max', 'salary_exact', 'payment_frequency',
                'accommodation', 'food', 'additional_benefits', 'description',
                'created_at',
            ])
            ->findOrFail($id);

        return response()->json(['success' => true, 'data' => $job]);
    }
}
