<?php

namespace App\Http\Controllers;

use App\Models\ClassSession;
use App\Models\MentorProfile;
use App\Models\Order;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SessionNoShowPhotoController extends Controller
{
    public function show(Request $request, ClassSession $classSession): StreamedResponse
    {
        $user = $request->user();

        if (! $user instanceof User || $user->isBlocked()) {
            abort(403);
        }

        $classSession->loadMissing('order');
        $order = $classSession->order;

        $isAdmin = $user->hasAnyRole(['pemilik', 'staf_jaga']);
        $isStudent = $order instanceof Order && $order->student_id === $user->id;
        $mentorProfile = MentorProfile::query()->where('user_id', $user->id)->first();
        $assignedMentorId = $classSession->mentor_id ?? ($order instanceof Order ? $order->mentor_id : null);
        $isMentor = $mentorProfile instanceof MentorProfile
            && $mentorProfile->status === 'approved'
            && $assignedMentorId === $mentorProfile->id;

        if (! $isAdmin && ! $isStudent && ! $isMentor) {
            abort(403);
        }

        $path = $classSession->no_show_photo_path;

        if (! is_string($path) || $path === '' || str_contains($path, '..') || ! Storage::disk('local')->exists($path)) {
            abort(404);
        }

        return Storage::disk('local')->response($path, null, [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
