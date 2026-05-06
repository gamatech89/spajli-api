<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Candidate;
use App\Models\Employer;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use App\Jobs\RunCandidateMatchingJob;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        $user = User::where('email', $request->email)->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['Invalid email or password.'],
            ]);
        }

        Auth::guard('web')->login($user);
        $profile = $user->isEmployer() ? $user->employer : ($user->isCandidate() ? $user->candidate : null);

        return response()->json([
            'success' => true,
            'data' => [
                'user' => $user->only('id', 'email', 'role', 'locale'),
                'employer' => $user->isEmployer() ? $profile : null,
                'candidate' => $user->isCandidate() ? $profile : null,
            ],
        ]);
    }

    public function registerEmployer(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:8|confirmed',
            'company_name' => 'required|string|max:255',
            'contact_person' => 'required|string|max:255',
            'phone' => 'required|string|max:30',
            'city' => 'required|string|max:100',
            'country' => 'nullable|string|max:100',
            'pib' => 'nullable|string|max:20',
            'maticni_broj' => 'nullable|string|max:20',
        ]);

        $result = DB::transaction(function () use ($validated) {
            $user = User::create([
                'email' => $validated['email'],
                'password' => $validated['password'],
                'role' => 'employer',
                'locale' => 'sr',
            ]);

            $employer = Employer::create([
                'user_id' => $user->id,
                'company_name' => $validated['company_name'],
                'contact_person' => $validated['contact_person'],
                'phone' => $validated['phone'],
                'city' => $validated['city'],
                'country' => $validated['country'] ?? 'Srbija',
                'pib' => $validated['pib'] ?? null,
                'maticni_broj' => $validated['maticni_broj'] ?? null,
            ]);

            Auth::guard('web')->login($user);

            return compact('user', 'employer');
        });

        return response()->json([
            'success' => true,
            'data' => [
                'user' => $result['user']->only('id', 'email', 'role', 'locale'),
                'employer' => $result['employer'],
            ],
        ], 201);
    }

    public function registerCandidate(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:8|confirmed',
            'first_name' => 'required|string|max:100',
            'last_name' => 'required|string|max:100',
            'phone' => 'required|string|max:30',
            'city' => 'required|string|max:100',
            'country' => 'nullable|string|max:100',
            'industry_ids' => 'required|array|min:1',
            'industry_ids.*' => 'exists:industries,id',
            'positions' => 'nullable|array',
            'positions.*' => 'string|max:100',
            'years_of_experience' => 'nullable|integer|min:0|max:50',
        ]);

        $result = DB::transaction(function () use ($validated) {
            $user = User::create([
                'email' => $validated['email'],
                'password' => $validated['password'],
                'role' => 'candidate',
                'locale' => 'sr',
            ]);

            $candidate = Candidate::create([
                'user_id' => $user->id,
                'first_name' => $validated['first_name'],
                'last_name' => $validated['last_name'],
                'phone' => $validated['phone'],
                'city' => $validated['city'],
                'country' => $validated['country'] ?? 'Srbija',
                'years_of_experience' => $validated['years_of_experience'] ?? 0,
                'positions' => $validated['positions'] ?? [],
            ]);

            $candidate->industries()->sync($validated['industry_ids']);

            Auth::guard('web')->login($user);

            return compact('user', 'candidate');
        });

        RunCandidateMatchingJob::dispatch($result['candidate']);

        return response()->json([
            'success' => true,
            'data' => [
                'user' => $result['user']->only('id', 'email', 'role', 'locale'),
                'candidate' => $result['candidate']->load('industries'),
            ],
        ], 201);
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user();
        $profile = $user->isEmployer()
            ? $user->employer
            : ($user->isCandidate() ? $user->candidate?->load('industries') : null);

        return response()->json([
            'success' => true,
            'data' => [
                'user' => $user->only('id', 'email', 'role', 'locale'),
                'profile' => $profile,
            ],
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json(['success' => true, 'data' => null]);
    }

    public function mobileLogin(Request $request): JsonResponse
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        $user = User::where('email', $request->email)->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['Invalid email or password.'],
            ]);
        }

        $token = $user->createToken('mobile')->plainTextToken;
        $profile = $user->isEmployer() ? $user->employer : ($user->isCandidate() ? $user->candidate?->load('industries') : null);

        return response()->json([
            'success' => true,
            'data' => [
                'token' => $token,
                'user' => $user->only('id', 'email', 'role', 'locale'),
                'employer' => $user->isEmployer() ? $profile : null,
                'candidate' => $user->isCandidate() ? $profile : null,
            ],
        ]);
    }

    public function mobileLogout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['success' => true, 'data' => null]);
    }
}