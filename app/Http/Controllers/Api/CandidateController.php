<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateCandidateProfileRequest;
use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class CandidateController extends Controller
{
    public function profile(Request $request): JsonResponse
    {
        $candidate = $request->user()->candidate->load('industries', 'photos');

        return response()->json([
            'success' => true,
            'data' => $candidate,
        ]);
    }

    public function updateProfile(UpdateCandidateProfileRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $candidate = $request->user()->candidate;

        $candidate->update(collect($validated)->except('industry_ids')->toArray());

        if (isset($validated['industry_ids'])) {
            $candidate->industries()->sync($validated['industry_ids']);
        }

        return response()->json([
            'success' => true,
            'data' => $candidate->fresh()->load('industries', 'photos'),
        ]);
    }

    public function toggleAvailability(Request $request): JsonResponse
    {
        $candidate = $request->user()->candidate;
        $newStatus = $candidate->status === 'available' ? 'inactive' : 'available';
        $candidate->update(['status' => $newStatus]);

        return response()->json([
            'success' => true,
            'data' => ['status' => $newStatus],
        ]);
    }

    public function uploadCv(Request $request): JsonResponse
    {
        $request->validate(['cv' => 'required|file|mimes:pdf,doc,docx|max:5120']);

        $candidate = $request->user()->candidate;

        // Delete old CV if exists
        if ($candidate->cv_path) {
            Storage::disk('local')->delete($candidate->cv_path);
        }

        $path = $request->file('cv')->store('cvs', 'local');
        $candidate->update(['cv_path' => $path]);

        return response()->json([
            'success' => true,
            'data' => ['cv_path' => $path],
        ]);
    }

    public function uploadPhotos(Request $request): JsonResponse
    {
        $request->validate([
            'photos' => 'required|array|min:1|max:5',
            'photos.*' => 'image|mimes:jpg,jpeg,png,webp|max:10240',
        ]);

        $candidate = $request->user()->candidate;
        $uploaded = [];

        foreach ($request->file('photos') as $photo) {
            $path = $photo->store('photos/'.$candidate->id, 'local');
            $isPrimary = $candidate->photos()->count() === 0;
            $candidatePhoto = $candidate->photos()->create([
                'path' => $path,
                'is_primary' => $isPrimary,
            ]);
            $uploaded[] = $candidatePhoto;
        }

        return response()->json([
            'success' => true,
            'data' => $uploaded,
        ]);
    }

    public function uploadVideoIntro(Request $request): JsonResponse
    {
        $request->validate([
            'video' => 'required|file|mimes:mp4,mov,webm,avi,m4v|max:51200',
        ]);

        $candidate = $request->user()->candidate;

        if ($candidate->video_intro_path) {
            Storage::disk('local')->delete($candidate->video_intro_path);
        }

        $path = $request->file('video')->store('video_intros/'.$candidate->id, 'local');
        $candidate->update(['video_intro_path' => $path]);

        return response()->json([
            'success' => true,
            'data' => ['video_intro_path' => $path],
        ]);
    }

    public function offers(Request $request): JsonResponse
    {
        $candidate = $request->user()->candidate;
        $offers = $candidate->offers()
            ->with(['jobRequest' => function ($q) {
                $q->select('id', 'position', 'city', 'salary_min', 'salary_max',
                    'engagement_type', 'accommodation', 'food', 'working_hours');
            }])
            ->orderByDesc('created_at')
            ->get()
            ->map(function ($offer) {
                $jr = $offer->jobRequest;

                return [
                    'id' => $offer->id,
                    'job_request_id' => $jr->id,
                    'position' => $jr->position,
                    'city' => $jr->city,
                    'salary_min' => $jr->salary_min,
                    'salary_max' => $jr->salary_max,
                    'engagement_type' => $jr->engagement_type,
                    'accommodation' => $jr->accommodation,
                    'food' => $jr->food,
                    'working_hours' => $jr->working_hours,
                    'status' => $offer->status,
                    'description' => $offer->description,
                    'has_voice' => ! empty($offer->voice_path),
                    'has_video' => ! empty($offer->video_path),
                    'match_score' => $offer->match_score,
                    'match_type' => $offer->match_type ?? 'direct',
                    'matched_at' => $offer->matched_at,
                    'applied_at' => $offer->applied_at,
                    'created_at' => $offer->created_at,
                ];
            });

        return response()->json([
            'success' => true,
            'data' => $offers,
        ]);
    }

    public function applyToOffer(Request $request, int $offerId): JsonResponse
    {
        $request->validate([
            'description' => 'nullable|string|max:2000',
            'voice' => 'nullable|file|mimes:mp3,mp4,m4a,wav,ogg,webm|max:10240',
            'video' => 'nullable|file|mimes:mp4,mov,webm|max:51200',
        ]);

        $candidate = $request->user()->candidate;
        $offer = $candidate->offers()->where('status', 'matched')->findOrFail($offerId);

        $voicePath = null;
        $videoPath = null;

        if ($request->hasFile('voice')) {
            $voicePath = $request->file('voice')->store("offer_voices/{$offerId}", 'local');
        }
        if ($request->hasFile('video')) {
            $videoPath = $request->file('video')->store("offer_videos/{$offerId}", 'local');
        }

        $offer->update([
            'status' => 'applied',
            'applied_at' => now(),
            'description' => $request->input('description'),
            'voice_path' => $voicePath,
            'video_path' => $videoPath,
        ]);

        return response()->json([
            'success' => true,
            'data' => $offer->fresh(),
        ]);
    }

    public function withdrawOffer(Request $request, int $offerId): JsonResponse
    {
        $candidate = $request->user()->candidate;
        $offer = $candidate->offers()->whereIn('status', ['matched', 'applied'])->findOrFail($offerId);

        $offer->update(['status' => 'withdrawn']);

        return response()->json([
            'success' => true,
            'data' => null,
        ]);
    }

    public function respondToOffer(Request $request, int $offerId): JsonResponse
    {
        $validated = $request->validate([
            'status' => 'required|in:interested,not_interested',
        ]);

        $candidate = $request->user()->candidate;
        $offer = $candidate->offers()->findOrFail($offerId);

        $offer->update([
            'status' => $validated['status'],
            'responded_at' => now(),
        ]);

        if ($validated['status'] === 'interested') {
            $candidate->update(['status' => 'in_process']);
        }

        NotificationService::candidateApplied($offer);

        return response()->json([
            'success' => true,
            'data' => $offer->fresh(),
        ]);
    }
}
