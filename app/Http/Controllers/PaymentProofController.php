<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\ManualTransferProof;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PaymentProofController extends Controller
{
    public function show(ManualTransferProof $proof): BinaryFileResponse
    {
        $proof->loadMissing('invoice');

        if (! $proof->invoice instanceof Invoice) {
            abort(404);
        }

        Gate::authorize('view', $proof->invoice);

        $disk = Storage::disk('local');

        if ($proof->proof_path === '' || str_contains($proof->proof_path, '..') || ! $disk->exists($proof->proof_path)) {
            abort(404);
        }

        return response()->file($disk->path($proof->proof_path), [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
