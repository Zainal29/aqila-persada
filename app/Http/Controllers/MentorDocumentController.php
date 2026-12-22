<?php

namespace App\Http\Controllers;

use App\Models\MentorProfile;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MentorDocumentController extends Controller
{
    public function show(Request $request, MentorProfile $mentorProfile, string $type): StreamedResponse
    {
        $user = $request->user();

        if (! $user instanceof User || $user->isBlocked()) {
            abort(403);
        }

        $isOwnerOrStaff = $user->hasAnyRole(['pemilik', 'staf_jaga']);
        $isSelf = $mentorProfile->user_id === $user->id;

        if (! $isOwnerOrStaff && ! $isSelf) {
            abort(403);
        }

        $path = match ($type) {
            'cv' => $mentorProfile->cv_path,
            'certificate' => $mentorProfile->certificate_path,
            default => null,
        };

        if (! is_string($path) || $path === '' || str_contains($path, '..') || ! Storage::disk('local')->exists($path)) {
            abort(404);
        }

        return Storage::disk('local')->response($path, null, [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
