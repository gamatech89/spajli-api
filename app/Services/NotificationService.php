<?php

namespace App\Services;

use App\Models\Notification;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class NotificationService
{
    public static function send(User $user, string $type, string $title, string $body, array $data = [], string $channel = 'in_app'): Notification
    {
        $notification = Notification::create([
            'user_id' => $user->id,
            'type'    => $type,
            'title'   => $title,
            'body'    => $body,
            'data'    => $data,
            'channel' => $channel,
        ]);

        if ($channel === 'email') {
            static::sendEmail($user, $title, $body);
            $notification->update(['sent_at' => now()]);
        }

        if ($channel === 'sms') {
            Log::info("[SMS Placeholder] To: {$user->email}, Title: {$title}, Body: {$body}");
            $notification->update(['sent_at' => now()]);
        }

        return $notification;
    }

    public static function sendWithEmail(User $user, string $type, string $title, string $body, array $data = []): void
    {
        static::send($user, $type, $title, $body, $data, 'in_app');
        static::send($user, $type, $title, $body, $data, 'email');
    }

    public static function notifyAdmins(string $type, string $title, string $body, array $data = []): void
    {
        User::where('role', 'admin')->each(function ($admin) use ($type, $title, $body, $data) {
            static::send($admin, $type, $title, $body, $data);
        });
    }

    private static function t(User $user, string $key, array $replace = []): string
    {
        return trans('notifications.' . $key, $replace, $user->locale ?? 'sr');
    }

    private static function tAdmins(string $key, array $replace = []): array
    {
        return User::where('role', 'admin')->get()->mapWithKeys(function ($admin) use ($key, $replace) {
            $locale = $admin->locale ?? 'sr';
            return [$admin->id => trans('notifications.' . $key, $replace, $locale)];
        })->all();
    }

    private static function sendEmail(User $user, string $title, string $body): void
    {
        try {
            Mail::raw($body, fn($m) => $m->to($user->email)->subject("[Spajli] {$title}"));
        } catch (\Exception $e) {
            Log::error("Failed to send email to {$user->email}: " . $e->getMessage());
        }
    }

    // ─── Event helpers ─────────────────────────────────────────────────────────

    public static function newJobOffer(\App\Models\Candidate $candidate, \App\Models\JobRequest $request): void
    {
        $user   = $candidate->user;
        $params = ['position' => $request->position, 'city' => $request->city];
        static::sendWithEmail(
            $user,
            'offer.new',
            static::t($user, 'offer_new_title'),
            static::t($user, 'offer_new_body', $params),
            ['request_id' => $request->id]
        );
    }

    public static function candidatesUnlocked(\App\Models\JobRequest $request): void
    {
        $user   = $request->employer->user;
        $params = ['position' => $request->position];
        static::sendWithEmail(
            $user,
            'candidates.unlocked',
            static::t($user, 'candidates_unlocked_title'),
            static::t($user, 'candidates_unlocked_body', $params),
            ['request_id' => $request->id]
        );
    }

    public static function candidateHired(\App\Models\CandidateAssignment $assignment): void
    {
        $candidate = $assignment->candidate;
        $request   = $assignment->jobRequest;
        $params    = ['position' => $request->position];

        static::sendWithEmail(
            $candidate->user,
            'feedback.hired',
            static::t($candidate->user, 'candidate_hired_title'),
            static::t($candidate->user, 'candidate_hired_body', $params),
            ['request_id' => $request->id]
        );

        $adminParams = [
            'name'     => $candidate->full_name,
            'position' => $request->position,
            'company'  => $request->employer->company_name,
        ];
        User::where('role', 'admin')->each(function ($admin) use ($assignment, $adminParams, $request, $candidate) {
            static::send(
                $admin,
                'feedback.hired',
                static::t($admin, 'candidate_hired_admin_title', ['name' => $adminParams['name']]),
                static::t($admin, 'candidate_hired_admin_body', $adminParams),
                ['request_id' => $request->id, 'candidate_id' => $candidate->id]
            );
        });
    }

    public static function invoiceDueSoon(\App\Models\Invoice $invoice): void
    {
        $user   = $invoice->employer->user;
        $params = [
            'number' => $invoice->invoice_number,
            'amount' => $invoice->amount . ' ' . $invoice->currency,
            'date'   => $invoice->due_date->format('d.m.Y'),
        ];
        static::sendWithEmail(
            $user,
            'invoice.due_soon',
            static::t($user, 'invoice_due_soon_title', ['number' => $invoice->invoice_number]),
            static::t($user, 'invoice_due_soon_body', $params),
            ['invoice_id' => $invoice->id]
        );
    }

    public static function candidateApplied(\App\Models\Offer $offer): void
    {
        $candidate = $offer->candidate;
        $request   = $offer->jobRequest;
        $user      = $request->employer->user;
        $params    = [
            'name'     => $candidate->first_name,
            'city'     => $candidate->city,
            'position' => $request->position,
        ];
        static::send(
            $user,
            'candidate.applied',
            static::t($user, 'candidate_applied_title', ['position' => $request->position]),
            static::t($user, 'candidate_applied_body', $params),
            ['request_id' => $request->id, 'offer_id' => $offer->id]
        );
    }

    public static function jobClosed(\App\Models\JobRequest $request): void
    {
        $params = ['position' => $request->position, 'city' => $request->city];

        \App\Models\Offer::where('job_request_id', $request->id)
            ->whereNotIn('status', ['withdrawn'])
            ->with('candidate.user')
            ->get()
            ->each(function ($offer) use ($request, $params) {
                if (!$offer->candidate?->user) return;
                $user = $offer->candidate->user;
                static::sendWithEmail(
                    $user,
                    'job.closed',
                    static::t($user, 'job_closed_title'),
                    static::t($user, 'job_closed_body', $params),
                    ['request_id' => $request->id]
                );
            });
    }

    public static function requestCreated(\App\Models\JobRequest $request): void
    {
        $priority = $request->is_priority ? ' 🔥 PRIORITY' : '';
        $params   = ['position' => $request->position, 'city' => $request->city];

        User::where('role', 'admin')->each(function ($admin) use ($request, $params, $priority) {
            static::send(
                $admin,
                'request.created',
                static::t($admin, 'request_created_title', ['priority' => $priority, 'position' => $request->position]),
                static::t($admin, 'request_created_body', $params),
                ['request_id' => $request->id]
            );
        });
    }

    public static function matchingCompleted(\App\Models\JobRequest $request, int $matchCount): void
    {
        $params = ['position' => $request->position, 'city' => $request->city, 'count' => $matchCount];

        User::where('role', 'admin')->each(function ($admin) use ($params, $request) {
            static::send(
                $admin,
                'matching.completed',
                static::t($admin, 'matching_completed_title', ['position' => $params['position'], 'count' => $params['count']]),
                static::t($admin, 'matching_completed_body', $params),
                ['request_id' => $request->id, 'match_count' => $params['count']]
            );
        });
    }

    public static function reUnlockRequested(\App\Models\JobRequest $request): void
    {
        $params = [
            'company'  => $request->employer->company_name,
            'position' => $request->position,
            'city'     => $request->city,
        ];

        User::where('role', 'admin')->each(function ($admin) use ($params, $request) {
            static::send(
                $admin,
                'request.re_unlock',
                static::t($admin, 'reunlock_requested_title', ['position' => $params['position']]),
                static::t($admin, 'reunlock_requested_body', $params),
                ['request_id' => $request->id]
            );
        });
    }
}
