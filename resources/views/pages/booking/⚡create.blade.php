<?php

use App\Enums\InvoiceStatus;
use App\Models\Affiliate;
use App\Models\Branch;
use App\Models\BranchClass;
use App\Models\Invoice;
use App\Models\MentorProfile;
use App\Models\Package;
use App\Models\Setting;
use App\Models\User;
use App\Services\BookingService;
use App\Services\DistanceService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Pesan Kelas')] #[Layout('layouts::public')] class extends Component
{
    public string $classType = 'reguler';

    public string $gradeLevel = 'SD';

    public ?int $packageId = null;

    public ?int $branchId = null;

    public ?int $branchClassId = null;

    public ?int $mentorId = null;

    public string $scheduledAt = '';

    public string $studentAddress = '';

    public ?string $studentLat = null;

    public ?string $studentLng = null;

    public string $googleMapsLink = '';

    public string $googleMapsStatus = '';

    public string $googleMapsError = '';

    public string $affiliateCode = '';

    public string $phoneWa = '';

    public bool $draftSaved = false;

    public function mount(): void
    {
        $draft = session('booking.draft');

        if (is_array($draft)) {
            $this->classType = in_array($draft['class_type'] ?? null, ['reguler', 'privat'], true)
                ? (string) $draft['class_type']
                : 'reguler';
            $this->gradeLevel = in_array($draft['grade_level'] ?? null, ['TK', 'SD', 'SMP', 'SMA'], true)
                ? (string) $draft['grade_level']
                : 'SD';
            $this->packageId = isset($draft['package_id']) && is_numeric($draft['package_id'])
                ? (int) $draft['package_id']
                : null;
            $this->branchId = isset($draft['branch_id']) && is_numeric($draft['branch_id'])
                ? (int) $draft['branch_id']
                : null;
            $this->branchClassId = isset($draft['branch_class_id']) && is_numeric($draft['branch_class_id'])
                ? (int) $draft['branch_class_id']
                : null;
            $this->mentorId = isset($draft['mentor_id']) && is_numeric($draft['mentor_id'])
                ? (int) $draft['mentor_id']
                : null;
            $this->scheduledAt = is_string($draft['scheduled_at'] ?? null)
                ? $draft['scheduled_at']
                : '';
            $this->studentAddress = is_string($draft['student_address'] ?? null)
                ? $draft['student_address']
                : '';
            $this->studentLat = isset($draft['student_lat']) && $draft['student_lat'] !== ''
                ? (string) $draft['student_lat']
                : null;
            $this->studentLng = isset($draft['student_lng']) && $draft['student_lng'] !== ''
                ? (string) $draft['student_lng']
                : null;
            $this->affiliateCode = is_string($draft['affiliate_code'] ?? null)
                ? $draft['affiliate_code']
                : '';
            $this->phoneWa = is_string($draft['phone_wa'] ?? null)
                ? $draft['phone_wa']
                : '';
            $this->draftSaved = true;
        }

        if ($this->phoneWa === '' && Auth::user() instanceof User && filled(Auth::user()->phone_wa)) {
            $this->phoneWa = (string) Auth::user()->phone_wa;
        }

        $refQuery = request()->query('ref');
        if ($this->affiliateCode === '' && is_string($refQuery) && trim($refQuery) !== '') {
            $this->affiliateCode = trim($refQuery);
        }

        $paketQuery = request()->query('paket');
        if ($paketQuery !== null && is_numeric($paketQuery) && (int) $paketQuery > 0) {
            $queriedPackage = Package::query()
                ->whereKey((int) $paketQuery)
                ->where('is_active', true)
                ->first();

            if ($queriedPackage instanceof Package) {
                $this->packageId = $queriedPackage->id;
                $this->classType = $queriedPackage->class_type;
                $this->gradeLevel = $queriedPackage->grade_level;
                $this->branchClassId = null;
            }
        }

        if ($this->packageId !== null) {
            $selected = Package::query()
                ->whereKey($this->packageId)
                ->where('is_active', true)
                ->first();

            if ($selected instanceof Package) {
                $this->classType = $selected->class_type;
                $this->gradeLevel = $selected->grade_level;
            } else {
                $this->packageId = null;
                $this->branchClassId = null;
            }
        }

        if ($this->classType === 'reguler') {
            if ($this->branchId === null || ! $this->activeBranches->contains('id', $this->branchId)) {
                $firstBranch = $this->activeBranches->first();
                $this->branchId = $firstBranch instanceof Branch ? $firstBranch->id : null;
                $this->branchClassId = null;
            }

            if ($this->branchClassId !== null && ! $this->availableBranchClasses->contains('id', $this->branchClassId)) {
                $this->branchClassId = null;
            }
        } elseif ($this->mentorId !== null && ! $this->activeMentors->contains('id', $this->mentorId)) {
            $this->mentorId = null;
        }
    }

    public function updated(string $property): void
    {
        if ($property !== 'draftSaved') {
            $this->draftSaved = false;
        }
    }

    public function updatedClassType(): void
    {
        $this->packageId = null;
        $this->branchClassId = null;

        if ($this->classType === 'reguler' && ($this->branchId === null || ! $this->activeBranches->contains('id', $this->branchId))) {
            $this->branchId = $this->activeBranches->first()?->id;
        }

        unset($this->packages, $this->selectedPackage, $this->availableBranchClasses, $this->distancePreview, $this->pricePreview);
        $this->resetErrorBag();
        $this->dispatchOriginUpdate();
    }

    public function updatedGradeLevel(): void
    {
        $this->packageId = null;
        $this->branchClassId = null;

        unset($this->packages, $this->selectedPackage, $this->availableBranchClasses, $this->distancePreview, $this->pricePreview);
        $this->resetErrorBag();
    }

    public function updatedPackageId(): void
    {
        $this->branchClassId = null;

        if ($this->packageId !== null) {
            $package = Package::query()
                ->whereKey($this->packageId)
                ->where('is_active', true)
                ->first();

            if ($package instanceof Package) {
                $this->classType = $package->class_type;
                $this->gradeLevel = $package->grade_level;

                if ($this->classType === 'reguler') {
                    $this->mentorId = null;
                    if ($this->branchId === null || ! $this->activeBranches->contains('id', $this->branchId)) {
                        $this->branchId = $this->activeBranches->first()?->id;
                    }
                }
            } else {
                $this->packageId = null;
            }
        }

        unset($this->packages, $this->selectedPackage, $this->availableBranchClasses, $this->distancePreview, $this->pricePreview);
        $this->resetErrorBag(['package_id', 'branch_class_id']);
        $this->dispatchOriginUpdate();
    }

    public function updatedBranchId(): void
    {
        $this->branchClassId = null;
        unset($this->availableBranchClasses);
        $this->resetErrorBag('branch_class_id');
    }

    public function updatedMentorId(): void
    {
        unset($this->originPoint, $this->distancePreview, $this->pricePreview);
        $this->resetErrorBag(['mentor_id', 'student_address']);
        $this->dispatchOriginUpdate();
    }

    public function updatedStudentLat(): void
    {
        unset($this->distancePreview, $this->pricePreview);
        $this->dispatchCoordinateUpdate();
    }

    public function updatedStudentLng(): void
    {
        unset($this->distancePreview, $this->pricePreview);
        $this->dispatchCoordinateUpdate();
    }

    public function selectPackage(int $packageId): void
    {
        $package = Package::query()
            ->whereKey($packageId)
            ->where('is_active', true)
            ->first();

        if (! $package instanceof Package) {
            return;
        }

        $this->classType = $package->class_type;
        $this->gradeLevel = $package->grade_level;
        $this->packageId = $package->id;
        $this->branchClassId = null;
        $this->draftSaved = false;

        if ($this->classType === 'reguler') {
            $this->mentorId = null;
            if ($this->branchId === null || ! $this->activeBranches->contains('id', $this->branchId)) {
                $this->branchId = $this->activeBranches->first()?->id;
            }
        }

        unset($this->packages, $this->selectedPackage, $this->availableBranchClasses, $this->distancePreview, $this->pricePreview);
        $this->resetErrorBag(['package_id', 'branch_class_id']);
        $this->dispatchOriginUpdate();
    }

    public function clearSelectedPackage(): void
    {
        $this->packageId = null;
        $this->branchClassId = null;
        $this->draftSaved = false;

        unset($this->packages, $this->selectedPackage, $this->availableBranchClasses, $this->distancePreview, $this->pricePreview);
        $this->resetErrorBag(['package_id', 'branch_class_id']);
    }

    public function setCoordinates(float $lat, float $lng): void
    
    {
        if (! is_finite($lat) || ! is_finite($lng) || $lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) {
            return;
        }

        $this->studentLat = number_format($lat, 7, '.', '');
        $this->studentLng = number_format($lng, 7, '.', '');
        $this->draftSaved = false;
        unset($this->distancePreview, $this->pricePreview);
        $this->resetErrorBag(['student_address', 'student_lat', 'student_lng']);
    }

    public function updatedGoogleMapsLink(): void
{
    $this->googleMapsStatus = '';
    $this->googleMapsError = '';
}

public function applyGoogleMapsLink(): void
{
    $this->googleMapsStatus = '';
    $this->googleMapsError = '';

    $raw = trim($this->googleMapsLink);

    if ($raw === '') {
        $this->googleMapsError = 'Tempel link Google Maps atau koordinat dulu ya.';

        return;
    }

    $coords = $this->extractCoordinatesFromText($raw);

    if ($coords === null) {
        $url = $this->extractFirstUrl($raw);

        if ($url === null) {
            $this->googleMapsError = 'Format belum kebaca. Tempel link Google Maps atau koordinat seperti -6.2088, 106.8456.';

            return;
        }

        if (! $this->isAllowedGoogleMapsUrl($url)) {
            $this->googleMapsError = 'Pakai link resmi Google Maps ya, misalnya maps.app.goo.gl atau google.com/maps.';

            return;
        }

        $coords = $this->resolveGoogleMapsShortLink($url);
    }

    if ($coords === null) {
        $this->googleMapsError = 'Titik koordinat nggak ketemu di link itu. Coba tekan lama titik rumah di Google Maps, salin koordinatnya, lalu tempel di sini.';

        return;
    }

    $this->studentLat = number_format($coords['lat'], 7, '.', '');
    $this->studentLng = number_format($coords['lng'], 7, '.', '');
    $this->draftSaved = false;

    unset($this->distancePreview, $this->pricePreview);
    $this->resetErrorBag(['student_address', 'student_lat', 'student_lng']);
    $this->dispatchCoordinateUpdate();

    $this->googleMapsStatus = "Titik ditemukan ({$this->studentLat}, {$this->studentLng}). Geser pin oranye kalau masih kurang pas.";
}

/**
 * @return array{lat: float, lng: float}|null
 */
private function extractCoordinatesFromText(string $input): ?array
{
    if (preg_match('/^\s*([+-]?\d{1,2}\.\d+)\s*[, ]\s*([+-]?\d{1,3}\.\d+)\s*$/', $input, $match) === 1) {
        return $this->normalizeCoordinatePair($match[1], $match[2]);
    }

    $url = $this->extractFirstUrl($input);

    if ($url !== null) {
        return $this->extractCoordinatesFromUrl($url);
    }

    return null;
}

private function extractFirstUrl(string $input): ?string
{
    if (preg_match('/https?:\/\/[^\s<>"\']+/i', $input, $match) !== 1) {
        return null;
    }

    return rtrim($match[0], '.,);]');
}

/**
 * @return array{lat: float, lng: float}|null
 */
private function extractCoordinatesFromUrl(string $url, int $depth = 0): ?array
{
    if ($depth > 1) {
        return null;
    }

    $decoded = rawurldecode($url);

    // Prioritasin !3d...!4d... karena itu koordinat pin asli, bukan titik tengah layar
    if (preg_match_all('/!3d([+-]?\d+(?:\.\d+)?)!4d([+-]?\d+(?:\.\d+)?)/i', $decoded, $matches, PREG_SET_ORDER) !== false && $matches !== []) {
        $last = end($matches);
        $pair = $this->normalizeCoordinatePair($last[1], $last[2]);

        if ($pair !== null) {
            return $pair;
        }
    }

    $parts = parse_url($url);

    if (is_array($parts) && isset($parts['query'])) {
        parse_str($parts['query'], $query);

        foreach (['q', 'query', 'll', 'destination', 'center', 'daddr'] as $param) {
            if (! isset($query[$param]) || ! is_string($query[$param])) {
                continue;
            }

            if (preg_match('/^(?:loc:)?\s*([+-]?\d+(?:\.\d+)?)\s*,\s*([+-]?\d+(?:\.\d+)?)/i', trim($query[$param]), $qMatch) === 1) {
                $pair = $this->normalizeCoordinatePair($qMatch[1], $qMatch[2]);

                if ($pair !== null) {
                    return $pair;
                }
            }
        }

        foreach (['continue', 'url'] as $redirectParam) {
            if (isset($query[$redirectParam]) && is_string($query[$redirectParam])) {
                $pair = $this->extractCoordinatesFromUrl($query[$redirectParam], $depth + 1);

                if ($pair !== null) {
                    return $pair;
                }
            }
        }
    }

    if (preg_match('/\/(?:search|place)\/([+-]?\d+\.\d+)\s*,\s*([+-]?\d+\.\d+)/i', $decoded, $pathMatch) === 1) {
        $pair = $this->normalizeCoordinatePair($pathMatch[1], $pathMatch[2]);

        if ($pair !== null) {
            return $pair;
        }
    }

    if (preg_match('/@([+-]?\d+\.\d+),([+-]?\d+\.\d+)/', $decoded, $atMatch) === 1) {
        return $this->normalizeCoordinatePair($atMatch[1], $atMatch[2]);
    }

    return null;
}

/**
 * @return array{lat: float, lng: float}|null
 */
private function resolveGoogleMapsShortLink(string $startUrl): ?array
{
    $currentUrl = $startUrl;

    for ($hop = 0; $hop < 5; $hop++) {
        if (! $this->isAllowedGoogleMapsUrl($currentUrl) || ! $this->isPublicHost($currentUrl)) {
            return null;
        }

        try {
            $response = Http::withoutRedirecting()
                ->connectTimeout(3)
                ->timeout(5)
                ->withHeaders(['User-Agent' => 'Mozilla/5.0'])
                ->get($currentUrl);
        } catch (\Throwable) {
            return null;
        }

        if (! in_array($response->status(), [301, 302, 303, 307, 308], true)) {
            break;
        }

        $location = trim((string) $response->header('Location'));

        if ($location === '') {
            break;
        }

        if (str_starts_with($location, '/')) {
            $parsed = parse_url($currentUrl);
            $scheme = is_array($parsed) ? ($parsed['scheme'] ?? 'https') : 'https';
            $host = is_array($parsed) ? ($parsed['host'] ?? '') : '';
            $location = $scheme.'://'.$host.$location;
        }

        $coords = $this->extractCoordinatesFromUrl($location);

        if ($coords !== null) {
            return $coords;
        }

        $currentUrl = $location;
    }

    return null;
}

private function isAllowedGoogleMapsUrl(string $url): bool
{
    $parts = parse_url($url);

    if (! is_array($parts)) {
        return false;
    }

    $scheme = strtolower((string) ($parts['scheme'] ?? ''));
    $host = strtolower(rtrim((string) ($parts['host'] ?? ''), '.'));
    $path = (string) ($parts['path'] ?? '');

    if (! in_array($scheme, ['http', 'https'], true)) {
        return false;
    }

    $allowedHosts = [
        'maps.app.goo.gl',
        'goo.gl',
        'google.com',
        'www.google.com',
        'maps.google.com',
        'google.co.id',
        'www.google.co.id',
        'maps.google.co.id',
        'consent.google.com',
        'consent.google.co.id',
    ];

    if (! in_array($host, $allowedHosts, true)) {
        return false;
    }

    if ($host === 'goo.gl' && ! str_starts_with($path, '/maps')) {
        return false;
    }

    return true;
}

private function isPublicHost(string $url): bool
{
    $host = parse_url($url, PHP_URL_HOST);

    if (! is_string($host) || $host === '') {
        return false;
    }

    $ips = gethostbynamel($host);

    if (! is_array($ips) || $ips === []) {
        return false;
    }

    foreach ($ips as $ip) {
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
            return false;
        }
    }

    return true;
}

/**
 * @return array{lat: float, lng: float}|null
 */
private function normalizeCoordinatePair(string|float $latRaw, string|float $lngRaw): ?array
{
    if (! is_numeric($latRaw) || ! is_numeric($lngRaw)) {
        return null;
    }

    $lat = (float) $latRaw;
    $lng = (float) $lngRaw;

    if (! is_finite($lat) || ! is_finite($lng) || $lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) {
        return null;
    }

    return [
        'lat' => $lat,
        'lng' => $lng,
    ];
}

    /**
     * @return Collection<int, Package>
     */
    #[Computed]
    public function catalogPackages(): Collection
    {
        return Package::query()
            ->where('is_active', true)
            ->orderBy('class_type')
            ->orderByRaw("CASE grade_level WHEN 'TK' THEN 1 WHEN 'SD' THEN 2 WHEN 'SMP' THEN 3 WHEN 'SMA' THEN 4 ELSE 5 END")
            ->orderBy('price')
            ->get();
    }

    /**
     * @return Collection<int, Package>
     */
    #[Computed]
    public function packages(): Collection
    {
        return Package::query()
            ->where('is_active', true)
            ->where('class_type', $this->classType)
            ->where('grade_level', $this->gradeLevel)
            ->orderBy('price')
            ->get();
    }

    #[Computed]
    public function selectedPackage(): ?Package
    {
        if ($this->packageId === null) {
            return null;
        }

        return Package::query()
            ->whereKey($this->packageId)
            ->where('is_active', true)
            ->first();
    }

    /**
     * @return Collection<int, Branch>
     */
    #[Computed]
    public function activeBranches(): Collection
    {
        return Branch::query()
            ->where('status', 'approved')
            ->orderByDesc('is_central')
            ->orderBy('name')
            ->get();
    }

    /**
     * @return Collection<int, BranchClass>
     */
    #[Computed]
    public function availableBranchClasses(): Collection
    {
        if ($this->packageId === null || $this->branchId === null) {
            return new Collection;
        }

        return BranchClass::query()
            ->where('branch_id', $this->branchId)
            ->where('package_id', $this->packageId)
            ->where('status', 'approved')
            ->whereColumn('seats_taken', '<', 'seat_capacity')
            ->orderBy('title')
            ->get();
    }

    /**
     * @return Collection<int, MentorProfile>
     */
    #[Computed]
    public function activeMentors(): Collection
    {
        return MentorProfile::query()
            ->with('user')
            ->where('status', 'approved')
            ->whereIn('service_type', ['privat', 'keduanya'])
            ->whereNotNull('home_lat')
            ->whereNotNull('home_lng')
            ->orderBy('id')
            ->get();
    }

    /**
     * @return array{lat: float, lng: float, label: string}|null
     */
    #[Computed]
    public function originPoint(): ?array
    {
        if ($this->mentorId !== null) {
            $mentor = MentorProfile::query()
                ->with('user')
                ->whereKey($this->mentorId)
                ->where('status', 'approved')
                ->whereIn('service_type', ['privat', 'keduanya'])
                ->first();

            if ($mentor instanceof MentorProfile && $mentor->home_lat !== null && $mentor->home_lng !== null) {
                $mentorUser = $mentor->user;

                return [
                    'lat' => (float) $mentor->home_lat,
                    'lng' => (float) $mentor->home_lng,
                    'label' => $mentorUser instanceof User ? 'Mentor: '.$mentorUser->name : 'Mentor #'.$mentor->id,
                    'maps_url' => null,
                ];
            }

            return null;
        }

        $centralBranch = Branch::query()
            ->where('is_central', true)
            ->where('status', 'approved')
            ->first();

        if (! $centralBranch instanceof Branch || $centralBranch->lat === null || $centralBranch->lng === null) {
            return null;
        }

        return [
            'lat' => (float) $centralBranch->lat,
            'lng' => (float) $centralBranch->lng,
            'label' => 'Cabang Pusat: '.$centralBranch->name,
                    'maps_url' => $centralBranch->googleMapsUrl(),
        ];
    }

    /**
     * @return array{distance_km: float, billable_km: int, distance_fee: float}|null
     */
    #[Computed]
    public function distancePreview(): ?array
    {
        if ($this->classType !== 'privat') {
            return null;
        }

        $origin = $this->originPoint;

        if ($origin === null || ! is_numeric($this->studentLat) || ! is_numeric($this->studentLng)) {
            return null;
        }

        $lat = (float) $this->studentLat;
        $lng = (float) $this->studentLng;

        if ($lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) {
            return null;
        }

        return app(DistanceService::class)->calculate(
            $origin['lat'],
            $origin['lng'],
            $lat,
            $lng,
        );
    }

    /**
     * @return array{valid: bool, message: string}|null
     */
    #[Computed]
    public function affiliateFeedback(): ?array
    {
        $code = Str::upper(trim($this->affiliateCode));

        if ($code === '') {
            return null;
        }

        $affiliate = Affiliate::query()
            ->where('referral_code', $code)
            ->first();

        if (! $affiliate instanceof Affiliate) {
            return [
                'valid' => false,
                'message' => 'Kode afiliator tidak ditemukan.',
            ];
        }

        if ($affiliate->status !== 'approved') {
            return [
                'valid' => false,
                'message' => 'Kode afiliator belum disetujui atau sedang tidak aktif.',
            ];
        }

        if (Auth::check() && $affiliate->user_id === Auth::id()) {
            return [
                'valid' => false,
                'message' => 'Anda tidak dapat menggunakan kode afiliator milik sendiri.',
            ];
        }

        return [
            'valid' => true,
            'message' => 'Kode afiliator valid dan siap digunakan.',
        ];
    }

    #[Computed]
    public function maxOpenInvoices(): int
    {
        $raw = Setting::query()->where('key', 'max_open_invoices_per_account')->value('value');

        if ($raw === null || $raw === '' || ! is_numeric($raw)) {
            return BookingService::DEFAULT_MAX_OPEN_INVOICES;
        }

        return max(1, (int) $raw);
    }

    #[Computed]
    public function taxPercent(): float
    {
        $raw = Setting::query()->where('key', 'tax_percent')->value('value');

        if ($raw === null || $raw === '' || ! is_numeric($raw)) {
            return 0.0;
        }

        return max(0.0, (float) $raw);
    }

    /**
     * @return Collection<int, Invoice>
     */
    #[Computed]
    public function openInvoices(): Collection
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            return new Collection;
        }

        return Invoice::query()
            ->with('order.package')
            ->where('student_id', $user->id)
            ->whereIn('status', [
                InvoiceStatus::Pending->value,
                InvoiceStatus::WaitingVerification->value,
            ])
            ->latest('id')
            ->get();
    }

    #[Computed]
    public function isAccountBlocked(): bool
    {
        $user = Auth::user();

        return $user instanceof User && $user->isBlocked();
    }

    #[Computed]
    public function isOnInvoiceLimitHold(): bool
    {
        return Auth::check() && $this->openInvoices->count() >= $this->maxOpenInvoices;
    }

    /**
     * @return array{base_price: float, distance_fee: float, tax_amount: float, total_amount: float}
     */
    #[Computed]
    public function pricePreview(): array
    {
        $basePrice = $this->selectedPackage instanceof Package
            ? round((float) $this->selectedPackage->price, 2)
            : 0.0;
        $distanceFee = $this->distancePreview['distance_fee'] ?? 0.0;
        $subtotal = round($basePrice + $distanceFee, 2);
        $taxAmount = round($subtotal * ($this->taxPercent / 100), 2);

        return [
            'base_price' => $basePrice,
            'distance_fee' => $distanceFee,
            'tax_amount' => $taxAmount,
            'total_amount' => round($subtotal + $taxAmount, 2),
        ];
    }

    public function saveDraft(): void
    {
        session()->put('booking.draft', [
            'class_type' => $this->classType,
            'grade_level' => $this->gradeLevel,
            'package_id' => $this->packageId,
            'branch_id' => $this->branchId,
            'branch_class_id' => $this->branchClassId,
            'mentor_id' => $this->mentorId,
            'scheduled_at' => $this->scheduledAt,
            'student_address' => $this->studentAddress,
            'student_lat' => $this->studentLat,
            'student_lng' => $this->studentLng,
            'affiliate_code' => $this->affiliateCode,
            'phone_wa' => $this->phoneWa,
        ]);

        session()->put('url.intended', route('booking.create'));
        $this->draftSaved = true;
    }

    public function redirectToGoogle(): void
    {
        $this->saveDraft();
        $this->redirectRoute('auth.google.redirect');
    }

    public function redirectToLogin(): void
    {
        $this->saveDraft();
        $this->redirectRoute('login', navigate: true);
    }

    public function redirectToRegister(): void
    {
        $this->saveDraft();
        $this->redirectRoute('register', navigate: true);
    }

    public function submitBooking(BookingService $bookingService): void
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            $this->saveDraft();

            return;
        }

        $this->resetErrorBag();

        $selected = $this->selectedPackage;
        if (! $selected instanceof Package) {
            $this->addError('package_id', 'Pilih paket belajar terlebih dahulu.');

            return;
        }

        $this->classType = $selected->class_type;
        $this->gradeLevel = $selected->grade_level;

        try {
            $invoice = $bookingService->createBooking($user, [
                'package_id' => $selected->id,
                'branch_class_id' => $selected->class_type === 'reguler' ? $this->branchClassId : null,
                'mentor_id' => $selected->class_type === 'privat' ? $this->mentorId : null,
                'affiliate_code' => trim($this->affiliateCode) !== '' ? trim($this->affiliateCode) : null,
                'phone_wa' => $this->phoneWa,
                'scheduled_at' => $this->scheduledAt,
                'student_address' => $selected->class_type === 'privat' ? $this->studentAddress : null,
                'student_lat' => $selected->class_type === 'privat' ? $this->studentLat : null,
                'student_lng' => $selected->class_type === 'privat' ? $this->studentLng : null,
            ]);
        } catch (ValidationException $exception) {
            foreach ($exception->errors() as $key => $messages) {
                foreach ($messages as $message) {
                    $this->addError($key, $message);
                }
            }

            return;
        }

        session()->forget(['booking.draft', 'url.intended']);

        $this->redirectRoute('payment.show', ['invoice' => $invoice->id], navigate: true);
    }

    private function dispatchOriginUpdate(): void
    {
        if ($this->classType !== 'privat') {
            return;
        }

        $origin = $this->originPoint;

        $this->dispatch(
            'booking-origin-updated',
            lat: $origin['lat'] ?? null,
            lng: $origin['lng'] ?? null,
            label: $origin['label'] ?? 'Titik asal belum tersedia',
            mapsUrl: $origin['maps_url'] ?? null,
        );
    }

    private function dispatchCoordinateUpdate(): void
    {
        if ($this->classType !== 'privat') {
            return;
        }

        if (! is_numeric($this->studentLat) || ! is_numeric($this->studentLng)) {
            $this->dispatch('booking-coordinates-updated', lat: null, lng: null);

            return;
        }

        $lat = (float) $this->studentLat;
        $lng = (float) $this->studentLng;

        if ($lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) {
            $this->dispatch('booking-coordinates-updated', lat: null, lng: null);

            return;
        }

        $this->dispatch(
            'booking-coordinates-updated',
            lat: $lat,
            lng: $lng,
        );
    }
};
?>

<div class="space-y-8">
    @push('meta')
        <meta name="description" content="Daftar dan pesan les privat atau reguler Bimbel Aqila Persada di Semarang. Pilih jenjang TK, SD, SMP, atau SMA dan cek estimasi biaya secara langsung.">
        <link rel="canonical" href="{{ route('booking.create') }}">
        <meta property="og:type" content="website">
        <meta property="og:title" content="Pesan Kelas - Bimbel Aqila Persada Semarang">
        <meta property="og:description" content="Daftar dan pesan les privat atau reguler Bimbel Aqila Persada di Semarang. Pilih jenjang TK, SD, SMP, atau SMA dan cek estimasi biaya secara langsung.">
        <meta property="og:url" content="{{ route('booking.create') }}">
    @endpush
    @push('head')
        @vite('resources/js/booking-map.js')
    @endpush

    @php
        $lockedPackage = $this->selectedPackage;
    @endphp

    <section class="aqila-enter hero-showcase-gradient relative overflow-hidden rounded-3xl px-6 py-9 text-white shadow-lg shadow-deep-violet/15 sm:px-10 sm:py-11">
        <div class="pointer-events-none absolute -top-20 -right-20 size-56 rounded-full bg-white/10 blur-3xl"></div>
        <div class="relative max-w-2xl space-y-3">
            <span class="inline-flex items-center rounded-full border border-white/25 bg-white/15 px-3 py-1 text-xs font-bold uppercase tracking-wider text-light-mint backdrop-blur-sm">
                Pendaftaran Kelas
            </span>
            <h1 class="text-3xl font-extrabold tracking-tight text-white sm:text-4xl">
                {{ __('Pemesanan Kelas Aqila Persada') }}
            </h1>
            <p class="text-sm leading-relaxed text-white/90 sm:text-base">
                {{ __('Pilih paket TK, SD, SMP, atau SMA untuk kelas Reguler maupun Privat. Untuk kelas Privat, tentukan titik rumah pada peta agar jarak dan ongkos dihitung otomatis oleh server.') }}
            </p>
        </div>
    </section>

    @if ($this->catalogPackages->isNotEmpty())
        <section aria-labelledby="daftar-paket-heading" class="space-y-4">
            <div style="--enter-i: 1" class="aqila-enter flex flex-wrap items-end justify-between gap-2">
                <div class="space-y-1">
                    <span class="inline-flex items-center rounded-full bg-soft-lavender px-3 py-0.5 text-xs font-bold uppercase tracking-wider text-deep-violet">
                        Katalog Program
                    </span>
                    <h2 id="daftar-paket-heading" class="text-2xl font-extrabold tracking-tight text-ink-slate">
                        {{ __('Daftar Paket & Tarif Aktif') }}
                    </h2>
                </div>
                <p class="text-sm text-ink-slate/70">
                    {{ __('Klik paket untuk langsung memilihnya.') }}
                </p>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($this->catalogPackages as $catalogPackage)
                    <button
                        type="button"
                        wire:key="catalog-package-{{ $catalogPackage->id }}"
                        wire:click="selectPackage({{ $catalogPackage->id }})"
                        style="--enter-i: {{ $loop->index + 1 }}"
                        @class([
                            'aqila-enter cursor-pointer rounded-2xl border p-5 text-left transition duration-200 active:scale-[0.99] focus:outline-hidden focus:ring-2 focus:ring-deep-violet/40',
                            'border-deep-violet bg-soft-lavender/45 shadow-sm ring-2 ring-deep-violet/15' => $packageId === $catalogPackage->id,
                            'aqila-card-lift border-muted-border bg-white shadow-xs hover:border-aqila-purple/45 hover:shadow-md' => $packageId !== $catalogPackage->id,
                        ])
                    >
                        <div class="flex items-start justify-between gap-2">
                            <span class="font-extrabold text-ink-slate">{{ $catalogPackage->name }}</span>
                            <div class="flex shrink-0 items-center gap-1.5">
                                @if ($packageId === $catalogPackage->id)
                                    <span class="rounded-full bg-deep-violet px-2.5 py-0.5 text-xs font-bold text-white">
                                        {{ __('Dipilih') }}
                                    </span>
                                @endif
                                <span @class([
                                    'rounded-full px-2.5 py-0.5 text-xs font-bold',
                                    'bg-soft-lavender text-deep-violet' => $catalogPackage->class_type === 'privat',
                                    'bg-light-mint text-[#2f6e1f]' => $catalogPackage->class_type !== 'privat',
                                ])>
                                    {{ \App\Support\StatusLabel::classType($catalogPackage->class_type) }}
                                </span>
                            </div>
                        </div>
                        <div class="mt-2.5 flex flex-wrap items-center gap-2 text-xs font-medium text-ink-slate/70">
                            <span>{{ __('Jenjang :grade', ['grade' => $catalogPackage->grade_level]) }}</span>
                            <span>&bull;</span>
                            <span>{{ __(':count sesi', ['count' => $catalogPackage->session_count]) }}</span>
                            <span>&bull;</span>
                            <span>{{ __(':minutes mnt/sesi', ['minutes' => $catalogPackage->duration_minutes]) }}</span>
                        </div>
                        <div class="mt-4 text-xl font-extrabold tabular-nums text-deep-violet">
                            Rp {{ number_format((float) $catalogPackage->price, 0, ',', '.') }}
                        </div>
                    </button>
                @endforeach
            </div>
        </section>
    @else
        <flux:callout variant="warning" icon="exclamation-triangle">
            <flux:callout.heading>{{ __('Belum ada paket aktif') }}</flux:callout.heading>
            <flux:callout.text>
                {{ __('Paket belajar belum tersedia saat ini. Silakan hubungi admin atau kembali beberapa saat lagi.') }}
            </flux:callout.text>
        </flux:callout>
    @endif

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3 lg:items-start">
        <div class="space-y-6 lg:col-span-2">
            <section style="--enter-i: 2" class="aqila-enter overflow-hidden rounded-2xl border border-deep-violet/25 bg-white shadow-md shadow-deep-violet/10 dark:border-muted-border dark:shadow-black/30">
                <div class="h-1.5 w-full bg-gradient-to-r from-deep-violet via-aqila-purple to-persada-green"></div>
                <div class="space-y-5 p-6 sm:p-8">
                    <h2 class="text-xl font-extrabold text-ink-slate">{{ __('Detail Pemesanan') }}</h2>

                    @if ($lockedPackage !== null)
                        <div
                            wire:key="locked-package-{{ $lockedPackage->id }}"
                            class="aqila-enter flex flex-wrap items-start justify-between gap-4 rounded-2xl border border-aqila-purple/30 bg-soft-lavender/35 p-4 sm:p-5"
                        >
                            <div class="space-y-2">
                                <div class="text-xs font-bold uppercase tracking-wider text-deep-violet">
                                    {{ __('Paket Terpilih') }}
                                </div>
                                <div class="text-lg font-extrabold text-ink-slate">
                                    {{ $lockedPackage->name }}
                                </div>
                                <div class="flex flex-wrap items-center gap-2 text-xs font-bold">
                                    <span @class([
                                        'rounded-full px-2.5 py-0.5',
                                        'bg-soft-lavender text-deep-violet' => $lockedPackage->class_type === 'privat',
                                        'bg-light-mint text-[#2f6e1f]' => $lockedPackage->class_type !== 'privat',
                                    ])>
                                        {{ $lockedPackage->class_type === 'privat' ? __('Privat (Mentor ke Rumah)') : __('Reguler (di Cabang)') }}
                                    </span>
                                    <span class="rounded-full border border-muted-border bg-white px-2.5 py-0.5 text-ink-slate">
                                        {{ __('Jenjang :grade', ['grade' => $lockedPackage->grade_level]) }}
                                    </span>
                                    <span class="text-ink-slate/70">
                                        {{ __(':count sesi', ['count' => $lockedPackage->session_count]) }} &bull; {{ __(':minutes mnt/sesi', ['minutes' => $lockedPackage->duration_minutes]) }}
                                    </span>
                                </div>
                                <div class="text-base font-extrabold tabular-nums text-deep-violet">
                                    Rp {{ number_format((float) $lockedPackage->price, 0, ',', '.') }}
                                </div>
                            </div>

                            <flux:button
                                type="button"
                                wire:click="clearSelectedPackage"
                                variant="outline"
                                size="sm"
                                class="min-h-10 cursor-pointer"
                            >
                                {{ __('Ganti Paket') }}
                            </flux:button>
                        </div>
                        @error('package_id')
                            <p class="text-sm font-medium text-rose-600">{{ $message }}</p>
                        @enderror
                    @else
                        <div wire:key="package-filter-controls" class="aqila-enter space-y-5">
                            <p class="text-sm text-ink-slate/70">
                                {{ __('Pilih salah satu kartu paket di atas, atau gunakan filter di bawah untuk memilih paket.') }}
                            </p>

                            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <flux:select wire:model.live="classType" label="{{ __('Jenis Kelas') }}" name="class_type">
                                    <option value="reguler">{{ __('Reguler (di Cabang)') }}</option>
                                    <option value="privat">{{ __('Privat (Mentor ke Rumah)') }}</option>
                                </flux:select>

                                <flux:select wire:model.live="gradeLevel" label="{{ __('Jenjang') }}" name="grade_level">
                                    <option value="TK">TK</option>
                                    <option value="SD">SD</option>
                                    <option value="SMP">SMP</option>
                                    <option value="SMA">SMA</option>
                                </flux:select>
                            </div>

                            <div>
                                <flux:select wire:model.live="packageId" label="{{ __('Paket Belajar') }}" name="package_id">
                                    <option value="">{{ __('Pilih paket...') }}</option>
                                    @foreach ($this->packages as $pkg)
                                        <option value="{{ $pkg->id }}" wire:key="package-opt-{{ $pkg->id }}">
                                            {{ $pkg->name }} - Rp {{ number_format((float) $pkg->price, 0, ',', '.') }} ({{ $pkg->session_count }} sesi)
                                        </option>
                                    @endforeach
                                </flux:select>
                                @error('package_id')
                                    <p class="mt-1 text-sm font-medium text-rose-600">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                    @endif

                    @if ($lockedPackage === null)
                        <div class="rounded-xl border border-muted-border bg-lavender-gray px-4 py-3 text-sm text-ink-slate/75">
                            {{ __('Pilih paket belajar terlebih dahulu untuk mengatur jadwal kelas reguler atau lokasi kelas privat.') }}
                        </div>
                    @elseif ($classType === 'reguler')
                        <div wire:key="reguler-section" class="aqila-enter space-y-4 border-t border-muted-border pt-5">
                            <flux:select wire:model.live="branchId" label="{{ __('Cabang Aktif') }}" name="branch_id">
                                <option value="">{{ __('Pilih cabang...') }}</option>
                                @foreach ($this->activeBranches as $branch)
                                    <option value="{{ $branch->id }}" wire:key="branch-opt-{{ $branch->id }}">
                                        {{ $branch->name }}{{ $branch->is_central ? ' (Pusat)' : '' }}
                                    </option>
                                @endforeach
                            </flux:select>

                            @if ($this->activeBranches->isEmpty())
                                <p class="text-sm font-medium text-amber-700">
                                    {{ __('Belum ada cabang aktif yang disetujui.') }}
                                </p>
                            @endif

                            <div>
                                <flux:select wire:model.live="branchClassId" label="{{ __('Jadwal Kelas Tersedia') }}" name="branch_class_id">
                                    <option value="">{{ __('Pilih jadwal kelas...') }}</option>
                                    @foreach ($this->availableBranchClasses as $branchClass)
                                        <option value="{{ $branchClass->id }}" wire:key="branch-class-opt-{{ $branchClass->id }}">
                                            {{ $branchClass->title }} ({{ $branchClass->day_schedule }}) - sisa {{ $branchClass->seat_capacity - $branchClass->seats_taken }} kursi
                                        </option>
                                    @endforeach
                                </flux:select>
                                @if ($branchId !== null && $packageId !== null && $this->availableBranchClasses->isEmpty())
                                    <p class="mt-1 text-sm text-ink-slate/65">
                                        {{ __('Belum ada jadwal kelas reguler yang tersedia atau semua kuota telah penuh.') }}
                                    </p>
                                @endif
                                @error('branch_class_id')
                                    <p class="mt-1 text-sm font-medium text-rose-600">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                    @else
                        <div wire:key="private-section" class="aqila-enter space-y-4 border-t border-muted-border pt-5">
                            <div>
                                <flux:select wire:model.live="mentorId" label="{{ __('Mentor Privat (Opsional)') }}" name="mentor_id">
                                    <option value="">{{ __('Otomatis (hitung jarak dari Cabang Pusat)') }}</option>
                                    @foreach ($this->activeMentors as $mentor)
                                        <option value="{{ $mentor->id }}" wire:key="mentor-opt-{{ $mentor->id }}">
                                            {{ $mentor->user?->name ?? 'Mentor #'.$mentor->id }} (radius {{ $mentor->service_radius_km }} km)
                                        </option>
                                    @endforeach
                                </flux:select>
                                @error('mentor_id')
                                    <p class="mt-1 text-sm font-medium text-rose-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <flux:textarea
                                    wire:model.blur="studentAddress"
                                    label="{{ __('Alamat Lengkap Lokasi Belajar') }}"
                                    name="student_address"
                                    rows="3"
                                    placeholder="{{ __('Nama jalan, nomor rumah, RT/RW, kelurahan, patokan...') }}"
                                />
                                @error('student_address')
                                    <p class="mt-1 text-sm font-medium text-rose-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="space-y-2.5">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <span class="text-sm font-bold text-ink-slate">
                                        {{ __('Tentukan Titik Rumah di Peta') }}
                                    </span>
                                    @if ($this->originPoint !== null)
                                        @php
                                            $originCoordsHeader = number_format((float) $this->originPoint['lat'], 7, '.', '').','.number_format((float) $this->originPoint['lng'], 7, '.', '');
                                            $originMapsUrlHeader = $this->originPoint['maps_url']
                                                ?? 'https://www.google.com/maps/search/?api=1&query='.rawurlencode($originCoordsHeader);
                                        @endphp
                                        <a
                                            href="{{ $originMapsUrlHeader }}"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            title="{{ __('Buka titik asal di Google Maps') }}"
                                            class="inline-flex items-center gap-1 rounded-full bg-soft-lavender px-2.5 py-0.5 text-xs font-semibold text-deep-violet transition hover:underline"
                                        >
                                            <span>{{ __('Titik asal: :label', ['label' => $this->originPoint['label']]) }}</span>
                                            <span aria-hidden="true">↗</span>
                                        </a>
                                    @endif
                                </div>
                                
                                <div class="space-y-2 rounded-xl border border-muted-border bg-lavender-gray/60 p-3.5">
                                    <label for="google_maps_link" class="block text-xs font-bold text-ink-slate">
                                        {{ __('Punya titik dari Google Maps? Tempel link atau koordinatnya di sini') }}
                                    </label>
                                    <div class="flex flex-col gap-2 sm:flex-row">
                                        <input
                                            id="google_maps_link"
                                            type="text"
                                            wire:model.live.debounce.200ms="googleMapsLink"
                                            wire:keydown.enter.prevent="applyGoogleMapsLink"
                                            placeholder="https://maps.app.goo.gl/... atau -6.2088, 106.8456"
                                            class="min-h-10 flex-1 rounded-xl border border-muted-border bg-white px-3 text-sm text-ink-slate placeholder:text-ink-slate/45 focus:border-deep-violet focus:ring-2 focus:ring-deep-violet/20 focus:outline-hidden"
                                        />
                                        <button
                                            type="button"
                                            wire:click="applyGoogleMapsLink"
                                            wire:loading.attr="disabled"
                                            wire:target="applyGoogleMapsLink"
                                            class="aqila-morph-btn min-h-10 shrink-0 cursor-pointer rounded-xl bg-deep-violet px-4 text-xs font-bold text-white transition duration-200 hover:bg-aqila-purple active:scale-[0.98] disabled:cursor-wait disabled:opacity-80"
                                        >
                                            <span class="aqila-morph-idle">
                                                <flux:icon.map-pin class="size-3.5" />
                                                <span>{{ __('Ambil Titik') }}</span>
                                            </span>
                                            <span class="aqila-morph-busy" aria-hidden="true">
                                                <svg class="size-3.5 animate-spin" viewBox="0 0 24 24" fill="none">
                                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" />
                                                    <path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 0 1 8-8V0C5.373 0 0 5.373 0 12h4Z" />
                                                </svg>
                                                <span>{{ __('Mencari...') }}</span>
                                            </span>
                                        </button>
                                    </div>
                                    <p class="text-[11px] leading-relaxed text-ink-slate/65">
                                        {{ __('Di aplikasi Google Maps, cari rumah/warung patokan → tekan Bagikan → Salin link, lalu tempel di sini. Pin bakal pindah otomatis.') }}
                                    </p>
                                    @if ($googleMapsStatus !== '')
                                        <p class="aqila-enter rounded-lg border border-persada-green/35 bg-light-mint/70 px-3 py-1.5 text-xs font-semibold text-[#2f6e1f]">
                                            {{ $googleMapsStatus }}
                                        </p>
                                    @endif
                                    @if ($googleMapsError !== '')
                                        <p class="aqila-enter rounded-lg border border-amber-300 bg-amber-50 px-3 py-1.5 text-xs font-semibold text-amber-900">
                                            {{ $googleMapsError }}
                                        </p>
                                    @endif
                                </div>

                                @if ($this->originPoint === null)
                                    <flux:callout variant="warning" icon="map-pin">
                                        <flux:callout.heading>{{ __('Referensi lokasi belum tersedia') }}</flux:callout.heading>
                                        <flux:callout.text>
                                            {{ __('Cabang pusat aktif atau koordinat mentor belum tersedia di sistem. Peta dan perhitungan jarak tidak dapat dijalankan sebelum referensi lokasi ditambahkan.') }}
                                        </flux:callout.text>
                                    </flux:callout>
                                @else
                                   <div
                                        wire:ignore
                                        wire:key="private-map-wrapper"
                                        x-data="bookingDistanceMap({ defaultStyle: 'street',
                                            originLat: @js($this->originPoint['lat']),
                                            originLng: @js($this->originPoint['lng']),
                                            originLabel: @js($this->originPoint['label']),
                                            originMapsUrl: @js($this->originPoint['maps_url'] ?? null),
                                            studentLat: @js($studentLat),
                                            studentLng: @js($studentLng),
                                        })"
                                        class="space-y-2.5"
                                    >
                                        <div class="flex flex-wrap items-center justify-between gap-2">
                                            <div class="inline-flex rounded-xl border border-muted-border bg-lavender-gray p-0.5">
                                                <button
                                                    type="button"
                                                    @click="setMapStyle('satellite')"
                                                    :class="mapStyle === 'satellite'
                                                        ? 'bg-deep-violet text-white shadow-xs'
                                                        : 'text-ink-slate/75 hover:text-ink-slate'"
                                                    class="cursor-pointer rounded-lg px-3 py-1.5 text-xs font-bold transition duration-200 active:scale-[0.97]"
                                                >
                                                    {{ __('Satelit') }}
                                                </button>
                                                <button
                                                    type="button"
                                                    @click="setMapStyle('street')"
                                                    :class="mapStyle === 'street'
                                                        ? 'bg-deep-violet text-white shadow-xs'
                                                        : 'text-ink-slate/75 hover:text-ink-slate'"
                                                    class="cursor-pointer rounded-lg px-3 py-1.5 text-xs font-bold transition duration-200 active:scale-[0.97]"
                                                >
                                                    {{ __('Peta Jalan') }}
                                                </button>
                                            </div>

                                            <button
                                                type="button"
                                                @click="useCurrentLocation()"
                                                :disabled="locating"
                                                class="inline-flex cursor-pointer items-center gap-1.5 rounded-xl border border-aqila-purple/35 bg-soft-lavender px-3 py-1.5 text-xs font-bold text-deep-violet transition duration-200 hover:bg-deep-violet hover:text-white active:scale-[0.98] disabled:cursor-wait disabled:opacity-60"
                                            >
                                                <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v3m0 12v3m9-9h-3M6 12H3m15.364 0a6.364 6.364 0 1 1-12.728 0 6.364 6.364 0 0 1 12.728 0Z" />
                                                    <circle cx="12" cy="12" r="2.2" fill="currentColor" stroke="none" />
                                                </svg>
                                                <span x-text="locating ? 'Mencari lokasi...' : 'Gunakan Lokasi Saya'"></span>
                                            </button>
                                        </div>

                                        <div
                                            x-ref="mapContainer"
                                            class="h-80 w-full overflow-hidden rounded-xl border border-muted-border bg-lavender-gray"
                                            role="region"
                                            aria-label="{{ __('Peta pemilihan titik lokasi belajar privat') }}"
                                        ></div>

                                        <p class="text-xs leading-relaxed text-ink-slate/70">
                                            {{ __('Klik peta atau tekan Gunakan Lokasi Saya untuk menaruh pin rumah (oranye), lalu geser pin oranye agar pas di titik rumah. Titik biru menandakan lokasi perangkat saat ini dan pin gelap adalah titik asal.') }}
                                        </p>

                                        <div
                                            x-show="locationStatus && !locationError"
                                            x-cloak
                                            x-text="locationStatus"
                                            class="rounded-xl border border-persada-green/35 bg-light-mint/70 px-3 py-2 text-xs font-semibold text-[#2f6e1f]"
                                        ></div>

                                        <div
                                            x-show="locationError"
                                            x-cloak
                                            x-text="locationError"
                                            class="rounded-xl border border-amber-300 bg-amber-50 px-3 py-2 text-xs font-semibold text-amber-900"
                                        ></div>

                                        <div
                                            x-show="mapError"
                                            x-cloak
                                            class="rounded-xl border border-amber-300 bg-amber-50 p-3 text-sm text-amber-900"
                                        >
                                            {{ __('Peta tidak dapat dimuat di browser ini. Anda tetap dapat memasukkan koordinat Latitude dan Longitude secara manual di bawah.') }}
                                        </div>
                                    </div>

                                    @php
                                        $syncOriginCoords = number_format((float) $this->originPoint['lat'], 7, '.', '').','.number_format((float) $this->originPoint['lng'], 7, '.', '');
                                        $syncOriginMapsUrl = $this->originPoint['maps_url']
                                            ?? 'https://www.google.com/maps/search/?api=1&query='.rawurlencode($syncOriginCoords);
                                        $syncStudentCoords = (is_numeric($studentLat) && is_numeric($studentLng))
                                            ? number_format((float) $studentLat, 7, '.', '').','.number_format((float) $studentLng, 7, '.', '')
                                            : null;
                                    @endphp
                                    <div class="flex flex-wrap items-center gap-x-4 gap-y-2 rounded-xl border border-muted-border bg-lavender-gray/50 px-3.5 py-2.5 text-xs font-semibold">
                                        <a
                                            href="{{ $syncOriginMapsUrl }}"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="text-deep-violet hover:underline"
                                        >
                                            {{ __('Buka :label di Google Maps ↗', ['label' => $this->originPoint['label']]) }}
                                        </a>
                                        @if ($syncStudentCoords !== null)
                                            <a
                                                href="https://www.google.com/maps/search/?api=1&query={{ rawurlencode($syncStudentCoords) }}"
                                                target="_blank"
                                                rel="noopener noreferrer"
                                                class="text-deep-violet hover:underline"
                                            >
                                                {{ __('Lihat titik rumah di Google Maps ↗') }}
                                            </a>
                                            <a
                                                href="https://www.google.com/maps/dir/?api=1&origin={{ rawurlencode($syncOriginCoords) }}&destination={{ rawurlencode($syncStudentCoords) }}&travelmode=two-wheeler"
                                                target="_blank"
                                                rel="noopener noreferrer"
                                                class="text-ink-slate/75 hover:text-deep-violet hover:underline"
                                            >
                                                {{ __('Cek rute motor di Google Maps ↗') }}
                                            </a>
                                        @endif
                                    </div>
                                @endif

                                <div class="grid grid-cols-1 gap-4 pt-1 sm:grid-cols-2">
                                    <flux:input
                                        wire:model.live.debounce.400ms="studentLat"
                                        type="number"
                                        step="0.0000001"
                                        min="-90"
                                        max="90"
                                        label="{{ __('Garis Lintang Rumah (Isi Manual)') }}"
                                        name="student_lat"
                                        placeholder="-6.2000000"
                                    />
                                    <flux:input
                                        wire:model.live.debounce.400ms="studentLng"
                                        type="number"
                                        step="0.0000001"
                                        min="-180"
                                        max="180"
                                        label="{{ __('Garis Bujur Rumah (Isi Manual)') }}"
                                        name="student_lng"
                                        placeholder="106.8166667"
                                    />
                                </div>
                                @error('student_lat')
                                    <p class="text-sm font-medium text-rose-600">{{ $message }}</p>
                                @enderror
                                @error('student_lng')
                                    <p class="text-sm font-medium text-rose-600">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                    @endif

                    <div class="grid grid-cols-1 gap-4 border-t border-muted-border pt-5 sm:grid-cols-2">
                        <div>
                            <flux:input
                                wire:model.blur="scheduledAt"
                                type="datetime-local"
                                label="{{ __('Jadwal Sesi Pertama') }}"
                                name="scheduled_at"
                            />
                            @error('scheduled_at')
                                <p class="mt-1 text-sm font-medium text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <flux:input
                                wire:model.live.debounce.300ms="affiliateCode"
                                type="text"
                                label="{{ __('Kode Afiliator (Opsional)') }}"
                                name="affiliate_code"
                                placeholder="{{ __('Contoh: AQILA01') }}"
                            />
                            @if ($this->affiliateFeedback !== null)
                                <p @class([
                                    'mt-1 text-sm font-medium',
                                    'text-[#2f6e1f]' => $this->affiliateFeedback['valid'],
                                    'text-rose-600' => ! $this->affiliateFeedback['valid'],
                                ])>
                                    {{ $this->affiliateFeedback['message'] }}
                                </p>
                            @endif
                            @error('affiliate_code')
                                <p class="mt-1 text-sm font-medium text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    @auth
                        <div class="border-t border-muted-border pt-5">
                            <flux:input
                                wire:model.blur="phoneWa"
                                type="tel"
                                label="{{ __('Nomor WhatsApp Aktif') }}"
                                name="phone_wa"
                                placeholder="081234567890"
                            />
                            @error('phone_wa')
                                <p class="mt-1 text-sm font-medium text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>
                    @endauth
                </div>
            </section>
        </div>

        <aside style="--enter-i: 3" class="aqila-enter space-y-4 lg:sticky lg:top-24">
            <div class="overflow-hidden rounded-2xl border border-deep-violet/25 bg-white shadow-md shadow-deep-violet/10 dark:border-muted-border dark:shadow-black/30">
                <div class="h-1.5 w-full bg-gradient-to-r from-deep-violet to-persada-green"></div>
                <div class="space-y-4 p-6">
                    <h2 class="text-lg font-extrabold text-ink-slate">{{ __('Ringkasan Biaya') }}</h2>

                    <dl class="space-y-2.5 text-sm">
                        <div class="flex justify-between gap-2">
                            <dt class="text-ink-slate/70">{{ __('Harga Paket') }}</dt>
                            <dd class="font-bold tabular-nums text-ink-slate">Rp {{ number_format($this->pricePreview['base_price'], 0, ',', '.') }}</dd>
                        </div>

                        @if ($classType === 'privat')
                            <div class="flex justify-between gap-2">
                                <dt class="text-ink-slate/70">{{ __('Jarak Terhitung') }}</dt>
                                <dd class="font-bold tabular-nums text-ink-slate">
                                    @if ($this->distancePreview !== null)
                                        {{ number_format($this->distancePreview['distance_km'], 2, ',', '.') }} km ({{ $this->distancePreview['billable_km'] }} km ditagih)
                                    @else
                                        <span class="text-ink-slate/55">{{ __('Pilih titik peta') }}</span>
                                    @endif
                                </dd>
                            </div>

                            <div class="flex justify-between gap-2">
                                <dt class="text-ink-slate/70">{{ __('Ongkos Jarak') }}</dt>
                                <dd class="font-bold tabular-nums text-ink-slate">Rp {{ number_format($this->pricePreview['distance_fee'], 0, ',', '.') }}</dd>
                            </div>
                        @endif

                        @if ($this->taxPercent > 0)
                            <div class="flex justify-between gap-2">
                                <dt class="text-ink-slate/70">{{ __('Pajak (:percent%)', ['percent' => $this->taxPercent]) }}</dt>
                                <dd class="font-bold tabular-nums text-ink-slate">Rp {{ number_format($this->pricePreview['tax_amount'], 0, ',', '.') }}</dd>
                            </div>
                        @endif

                        <div class="flex items-center justify-between gap-2 rounded-xl border border-aqila-purple/25 bg-soft-lavender/40 px-4 py-3">
                            <dt class="text-sm font-bold text-deep-violet">{{ __('Estimasi Total') }}</dt>
                            <dd
                                data-roll-currency="{{ (int) round($this->pricePreview['total_amount']) }}"
                                wire:loading.class="opacity-50"
                                wire:target="selectPackage,clearSelectedPackage,classType,gradeLevel,packageId,mentorId,studentLat,studentLng,setCoordinates,applyGoogleMapsLink"
                                class="font-display text-xl font-extrabold tabular-nums text-deep-violet transition-opacity duration-150"
                            >
                                <span wire:ignore>Rp {{ number_format($this->pricePreview['total_amount'], 0, ',', '.') }}</span>
                            </dd>
                        </div>
                    </dl>

                    <p class="text-xs leading-relaxed text-ink-slate/65">
                        {{ __('Nominal final dihitung ulang di server saat tagihan diterbitkan.') }}
                    </p>

                    @guest
                        <div class="space-y-3 border-t border-muted-border pt-4">
                            @if ($draftSaved)
                                <flux:callout variant="success" icon="check-circle">
                                    <flux:callout.text>
                                        {{ __('Draft pemesanan tersimpan. Masuk atau daftar untuk menerbitkan tagihan.') }}
                                    </flux:callout.text>
                                </flux:callout>
                            @endif

                            <flux:button
                                wire:click="saveDraft"
                                variant="primary"
                                class="min-h-11 w-full cursor-pointer data-loading:cursor-wait data-loading:opacity-90"
                                :loading="false"
                                wire:loading.attr="disabled"
                                wire:target="saveDraft"
                            >
                                <span class="aqila-morph-btn">
                                    <span class="aqila-morph-idle">{{ __('Simpan Draft & Lanjutkan') }}</span>
                                    <span class="aqila-morph-busy" aria-hidden="true">
                                        <svg class="size-4 animate-spin" viewBox="0 0 24 24" fill="none">
                                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" />
                                            <path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 0 1 8-8V0C5.373 0 0 5.373 0 12h4Z" />
                                        </svg>
                                        <span>{{ __('Menyimpan Draft...') }}</span>
                                    </span>
                                </span>
                            </flux:button>

                            <flux:button
                                wire:click="redirectToGoogle"
                                variant="outline"
                                class="min-h-11 w-full cursor-pointer"
                            >
                                {{ __('Login Google') }}
                            </flux:button>

                            <div class="grid grid-cols-2 gap-2">
                                <flux:button
                                    wire:click="redirectToLogin"
                                    variant="ghost"
                                    class="min-h-11 w-full cursor-pointer"
                                >
                                    {{ __('Login Email') }}
                                </flux:button>
                                <flux:button
                                    wire:click="redirectToRegister"
                                    variant="ghost"
                                    class="min-h-11 w-full cursor-pointer"
                                >
                                    {{ __('Daftar Email') }}
                                </flux:button>
                            </div>
                        </div>
                    @else
                        <div class="space-y-3 border-t border-muted-border pt-4">
                            @if ($this->isAccountBlocked)
                                <flux:callout variant="danger" icon="no-symbol">
                                    <flux:callout.heading>{{ __('Akun Ditahan Sementara') }}</flux:callout.heading>
                                    <flux:callout.text>
                                        {{ __('Akun Anda sedang diblokir sehingga tidak dapat menerbitkan tagihan baru. Hubungi admin untuk bantuan.') }}
                                    </flux:callout.text>
                                </flux:callout>
                            @elseif ($this->isOnInvoiceLimitHold)
                                <flux:callout variant="warning" icon="clock">
                                    <flux:callout.heading>{{ __('Tahan Sementara: Batas Tagihan Tercapai') }}</flux:callout.heading>
                                    <flux:callout.text>
                                        {{ __('Anda memiliki :count tagihan aktif (maksimal :max). Selesaikan tagihan berikut terlebih dahulu.', ['count' => $this->openInvoices->count(), 'max' => $this->maxOpenInvoices]) }}
                                    </flux:callout.text>
                                </flux:callout>
                            @endif

                            @if ($this->openInvoices->isNotEmpty())
                                <div class="space-y-1.5 rounded-xl border border-amber-200 bg-amber-50/75 p-3.5">
                                    <div class="text-xs font-bold uppercase tracking-wider text-amber-800">
                                        {{ __('Tagihan Aktif Anda') }}
                                    </div>
                                    <ul class="space-y-1.5">
                                        @foreach ($this->openInvoices as $openInvoice)
                                            <li wire:key="open-invoice-{{ $openInvoice->id }}">
                                                <a
                                                    href="{{ route('payment.show', $openInvoice) }}"
                                                    wire:navigate
                                                    class="flex items-center justify-between gap-2 text-xs font-semibold text-amber-800 underline-offset-2 transition-colors duration-150 hover:text-deep-violet hover:underline"
                                                >
                                                    <span class="font-mono">{{ $openInvoice->invoice_number }}</span>
                                                    <span class="tabular-nums">Rp {{ number_format((float) $openInvoice->amount, 0, ',', '.') }}</span>
                                                </a>
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif

                            @error('user')
                                <p class="text-sm font-medium text-rose-600">{{ $message }}</p>
                            @enderror
                            @error('invoice_limit')
                                <p class="text-sm font-medium text-rose-600">{{ $message }}</p>
                            @enderror

                            <flux:button
                                wire:click="submitBooking"
                                variant="primary"
                                class="min-h-11 w-full cursor-pointer data-loading:cursor-wait data-loading:opacity-90"
                                :loading="false"
                                :disabled="$this->isAccountBlocked || $this->isOnInvoiceLimitHold"
                                wire:loading.attr="disabled"
                                wire:target="submitBooking"
                            >
                                <span class="aqila-morph-btn">
                                    <span class="aqila-morph-idle">{{ __('Terbitkan Tagihan') }}</span>
                                    <span class="aqila-morph-busy" aria-hidden="true">
                                        <svg class="size-4 animate-spin" viewBox="0 0 24 24" fill="none">
                                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" />
                                            <path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 0 1 8-8V0C5.373 0 0 5.373 0 12h4Z" />
                                        </svg>
                                        <span>{{ __('Menerbitkan Tagihan...') }}</span>
                                    </span>
                                </span>
                            </flux:button>
                        </div>
                    @endguest
                </div>
            </div>
        </aside>
    </div>
</div>