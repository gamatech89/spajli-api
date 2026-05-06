<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class FileController extends Controller
{
    /**
     * Serve securely stored files to authenticated users.
     */
    public function show(Request $request)
    {
        $request->validate([
            'path' => 'required|string',
        ]);

        $path = $request->query('path');

        // Prevent directory traversal
        if (str_contains($path, '..')) {
            abort(403);
        }

        // Must be in one of the approved directories
        if (! preg_match('#^(cvs|photos|voice_intros|video_intros|offer_voices|offer_videos)/#', $path)) {
            abort(403);
        }

        if (! Storage::disk('local')->exists($path)) {
            abort(404);
        }

        $user = $request->user();

        // Candidates can only access their own media files and their own CV.
        if ($user->isCandidate()) {
            $candidateId = $user->candidate->id;
            $ownMedia = (bool) preg_match("#^(photos|voice_intros|video_intros)/{$candidateId}/#", $path);
            $ownCv    = str_starts_with($path, 'cvs/') && $user->candidate->cv_path === $path;

            if (! $ownMedia && ! $ownCv) {
                abort(403);
            }
        }

        return Storage::disk('local')->response($path);
    }
}
