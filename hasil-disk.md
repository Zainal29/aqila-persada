## PaymentProofController  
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

        if ($proof->proof_path === '' || ! $disk->exists($proof->proof_path)) {
            abort(404);
        }

        return response()->file($disk->path($proof->proof_path), [
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
  
## PayoutProofController  
<?php

namespace App\Http\Controllers;

use App\Models\Affiliate;
use App\Models\AffiliateCommission;
use App\Models\MentorPayout;
use App\Models\MentorProfile;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PayoutProofController extends Controller
{
    public function showAffiliateProof(Request $request, AffiliateCommission $commission): StreamedResponse
    {
        $user = $request->user();

        if (! $user instanceof User || $user->isBlocked()) {
            abort(403);
        }

        $commission->loadMissing('affiliate');
        $isAdmin = $user->hasAnyRole(['pemilik', 'staf_jaga']);
        $isOwner = $commission->affiliate instanceof Affiliate && $commission->affiliate->user_id === $user->id;

        if (! $isAdmin && ! $isOwner) {
            abort(403);
        }

        return $this->servePrivateProof($commission->transfer_proof_path);
    }

    public function showMentorProof(Request $request, MentorPayout $payout): StreamedResponse
    {
        $user = $request->user();

        if (! $user instanceof User || $user->isBlocked()) {
            abort(403);
        }

        $payout->loadMissing('mentor');
        $isAdmin = $user->hasAnyRole(['pemilik', 'staf_jaga']);
        $isOwner = $payout->mentor instanceof MentorProfile && $payout->mentor->user_id === $user->id;

        if (! $isAdmin && ! $isOwner) {
            abort(403);
        }

        return $this->servePrivateProof($payout->transfer_proof_path);
    }

    private function servePrivateProof(?string $path): StreamedResponse
    {
        if (! is_string($path) || $path === '' || str_contains($path, '..') || ! Storage::disk('local')->exists($path)) {
            abort(404);
        }

        return Storage::disk('local')->response($path, null, [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
  
## FinancePayoutService disk  
app/Services/FinancePayoutService.php:116:            Storage::disk('local')->delete($proofPath);
app/Services/FinancePayoutService.php:351:            Storage::disk('local')->delete($proofPath);
"resources/views/pages/payment/\342\232\241show.blade.php":250:            Storage::disk('local')->delete($storedPath);
"resources/views/pages/payment/\342\232\241show.blade.php":255:            Storage::disk('local')->delete($storedPath);
