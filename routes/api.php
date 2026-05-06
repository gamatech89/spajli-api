<?php

use App\Http\Controllers\Api\AdminController;
use App\Http\Controllers\Api\AdminSettingsController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CandidateController;
use App\Http\Controllers\Api\EmployerInvoiceController;
use App\Http\Controllers\Api\EmployerProfileController;
use App\Http\Controllers\Api\EmployerRequestController;
use App\Http\Controllers\Api\FileController;
use App\Http\Controllers\Api\InvoicePdfController;
use App\Http\Controllers\Api\NewPasswordController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\PresetOptionController;
use App\Http\Controllers\Api\PublicJobController;
use App\Http\Controllers\Api\VerifyEmailController;
use App\Models\Industry;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    // Public
    Route::get('/industries', fn () => response()->json(['success' => true, 'data' => Industry::all()]));
    Route::get('/presets', [PresetOptionController::class, 'index']);
    Route::get('/settings/public', [AdminSettingsController::class, 'publicSettings']);

    // Public job board (no auth, anonymized)
    Route::get('/jobs', [PublicJobController::class, 'index']);
    Route::get('/jobs/{id}', [PublicJobController::class, 'show']);

    // Mobile token auth (no CSRF, no session)
    Route::middleware('throttle:5,1')->group(function () {
        Route::post('/auth/mobile-login', [AuthController::class, 'mobileLogin']);
    });
    Route::middleware('auth:sanctum')->post('/auth/mobile-logout', [AuthController::class, 'mobileLogout']);

    // Auth (rate limited: 5 attempts per minute)
    Route::middleware('throttle:5,1')->group(function () {
        Route::post('/auth/login', [AuthController::class, 'login']);
        Route::post('/auth/employer/register', [AuthController::class, 'registerEmployer']);
        Route::post('/auth/candidate/register', [AuthController::class, 'registerCandidate']);

        // Password Reset
        Route::post('/auth/forgot-password', [NewPasswordController::class, 'forgotPassword'])->name('password.email');
        Route::post('/auth/reset-password', [NewPasswordController::class, 'resetPassword'])->name('password.store');
    });

    // Protected
    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/auth/me', [AuthController::class, 'me']);
        Route::post('/auth/logout', [AuthController::class, 'logout']);

        // Email Verification
        Route::get('/email/verify/{id}/{hash}', [VerifyEmailController::class, 'verify'])
            ->middleware(['signed', 'throttle:6,1'])
            ->name('verification.verify');
        Route::post('/email/verification-notification', [VerifyEmailController::class, 'resend'])
            ->middleware('throttle:6,1')
            ->name('verification.send');

        // Secure File Access
        Route::get('/files', [FileController::class, 'show']);

        // Notifications (all roles)
        Route::get('/notifications', [NotificationController::class, 'index']);
        Route::get('/notifications/unread-count', [NotificationController::class, 'unreadCount']);
        Route::post('/notifications/{id}/read', [NotificationController::class, 'markAsRead']);
        Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead']);

        // Employer
        Route::middleware('role:employer')->prefix('employer')->group(function () {
            Route::get('/requests', [EmployerRequestController::class, 'index']);
            Route::post('/requests', [EmployerRequestController::class, 'store']);
            Route::get('/requests/{id}', [EmployerRequestController::class, 'show']);
            Route::get('/requests/{id}/preview', [EmployerRequestController::class, 'preview']);
            Route::get('/requests/{id}/applicants', [EmployerRequestController::class, 'applicants']);
            Route::post('/requests/{id}/unlock', [EmployerRequestController::class, 'unlock']);
            Route::post('/requests/{id}/re-unlock', [EmployerRequestController::class, 'requestReUnlock']);
            Route::post('/requests/{id}/assignments/{assignmentId}/feedback', [EmployerRequestController::class, 'feedback']);
            Route::get('/invoices', [EmployerInvoiceController::class, 'index']);
            Route::post('/invoices/{id}/confirm-payment', [EmployerInvoiceController::class, 'confirmPayment']);
            Route::get('/profile', [EmployerProfileController::class, 'show']);
            Route::put('/profile', [EmployerProfileController::class, 'update']);
        });

        // Candidate
        Route::middleware('role:candidate')->prefix('candidate')->group(function () {
            Route::get('/profile', [CandidateController::class, 'profile']);
            Route::put('/profile', [CandidateController::class, 'updateProfile']);
            Route::post('/profile/toggle-availability', [CandidateController::class, 'toggleAvailability']);
            Route::post('/profile/cv', [CandidateController::class, 'uploadCv']);
            Route::post('/profile/photos', [CandidateController::class, 'uploadPhotos']);
Route::post('/profile/video-intro', [CandidateController::class, 'uploadVideoIntro']);
            Route::get('/offers', [CandidateController::class, 'offers']);
            Route::post('/offers/{offerId}/apply', [CandidateController::class, 'applyToOffer']);
            Route::post('/offers/{offerId}/withdraw', [CandidateController::class, 'withdrawOffer']);
            Route::post('/offers/{offerId}/respond', [CandidateController::class, 'respondToOffer']);
        });

        // Admin
        Route::middleware('role:admin')->prefix('admin')->group(function () {
            Route::get('/dashboard', [AdminController::class, 'dashboard']);
            Route::get('/requests', [AdminController::class, 'requests']);
            Route::get('/requests/{id}', [AdminController::class, 'showRequest']);
            Route::get('/requests/{id}/suggestions', [AdminController::class, 'suggestions']);
            Route::get('/requests/{id}/applicants', [AdminController::class, 'requestApplicants']);
            Route::post('/requests/{id}/assign', [AdminController::class, 'assignCandidate']);
            Route::post('/requests/{id}/assign-applicant', [AdminController::class, 'assignApplicant']);
            Route::post('/requests/{id}/notify-candidate', [AdminController::class, 'notifyCandidate']);
            Route::post('/requests/{id}/close', [AdminController::class, 'closeRequest']);
            Route::post('/requests/{id}/rematch', [AdminController::class, 'rematch']);
            Route::delete('/requests/{id}/assignments/{assignmentId}', [AdminController::class, 'removeAssignment']);
            Route::get('/candidates', [AdminController::class, 'candidates']);
            Route::post('/employers/{id}/verify', [AdminController::class, 'verifyEmployer']);
            Route::get('/invoices', [AdminController::class, 'invoices']);
            Route::patch('/invoices/{id}/status', [AdminController::class, 'updateInvoiceStatus']);

            // Settings
            Route::get('/settings', [AdminSettingsController::class, 'index']);
            Route::put('/settings', [AdminSettingsController::class, 'update']);

            // Presets
            Route::post('/presets', [PresetOptionController::class, 'store']);
            Route::put('/presets/{presetOption}', [PresetOptionController::class, 'update']);
            Route::delete('/presets/{presetOption}', [PresetOptionController::class, 'destroy']);

            // Industries
            Route::post('/industries', function (\Illuminate\Http\Request $request) {
                $data = $request->validate([
                    'name_sr' => 'required|string|max:100|unique:industries,name_sr',
                    'name_en' => 'nullable|string|max:100',
                ]);
                $data['slug'] = \Illuminate\Support\Str::slug($data['name_sr'], '_');
                return response()->json(['success' => true, 'data' => Industry::create($data)], 201);
            });
            Route::delete('/industries/{id}', function (int $id) {
                $industry = Industry::findOrFail($id);
                if ($industry->positions()->count() > 0) {
                    return response()->json(['success' => false, 'error' => ['message' => 'Kategorija ima pozicije.']], 422);
                }
                $industry->delete();
                return response()->json(['success' => true]);
            });

            // Invoice PDF (admin)
            Route::post('/invoices/{id}/generate-pdf', [InvoicePdfController::class, 'generate']);
        });

        // Invoice PDF download/preview (ownership-checked)
        Route::middleware('invoice.owner')->group(function () {
            Route::get('/invoices/{id}/download', [InvoicePdfController::class, 'download']);
            Route::get('/invoices/{id}/preview-pdf', [InvoicePdfController::class, 'preview']);
        });
    });
});
