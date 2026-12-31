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
        $this->dispatch('catalog-filter-updated', type: $this->classType, grade: $this->gradeLevel);
    }

    public function updatedGradeLevel(): void
    {
        $this->packageId = null;
        $this->branchClassId = null;

        unset($this->packages, $this->selectedPackage, $this->availableBranchClasses, $this->distancePreview, $this->pricePreview);
        $this->resetErrorBag();
        $this->dispatch('catalog-filter-updated', type: $this->classType, grade: $this->gradeLevel);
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

    public function selectMentor(?int $mentorId = null): void
    {
        if ($mentorId !== null && ! $this->activeMentors->contains('id', $mentorId)) {
            return;
        }

        $this->mentorId = $mentorId;
        $this->draftSaved = false;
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

    public function syncCatalogFilter(string $type, string $grade): void
    {
        if ($this->packageId !== null) {
            return;
        }

        $changed = false;

        if (in_array($type, ['reguler', 'privat'], true) && $this->classType !== $type) {
            $this->classType = $type;
            $this->branchClassId = null;

            if ($this->classType === 'reguler' && ($this->branchId === null || ! $this->activeBranches->contains('id', $this->branchId))) {
                $this->branchId = $this->activeBranches->first()?->id;
            }

            $changed = true;
        }

        if (in_array($grade, ['TK', 'SD', 'SMP', 'SMA'], true) && $this->gradeLevel !== $grade) {
            $this->gradeLevel = $grade;
            $this->branchClassId = null;
            $changed = true;
        }

        if ($changed) {
            unset($this->packages, $this->selectedPackage, $this->availableBranchClasses, $this->distancePreview, $this->pricePreview);
            $this->resetErrorBag(['package_id', 'branch_class_id']);
            $this->dispatchOriginUpdate();
        }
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
            ->whereHas('user', fn ($query) => $query->whereNull('blocked_at'))
            ->orderBy('id')
            ->get();
    }

    /**
     * Titik asal publik untuk peta browser.
     * Koordinat rumah mentor tidak dikirim presisi ke browser demi privasi.
     *
     * @return array{lat: float, lng: float, label: string, maps_url: ?string, is_masked: bool}|null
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
                ->whereHas('user', fn ($query) => $query->whereNull('blocked_at'))
                ->first();

            if ($mentor instanceof MentorProfile && $mentor->home_lat !== null && $mentor->home_lng !== null) {
                $mentorUser = $mentor->user;

                return [
                    'lat' => round((float) $mentor->home_lat, 2),
                    'lng' => round((float) $mentor->home_lng, 2),
                    'label' => $mentorUser instanceof User ? 'Area Mentor: '.$mentorUser->name : 'Area Mentor #'.$mentor->id,
                    'maps_url' => null,
                    'is_masked' => true,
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
            'is_masked' => false,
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

        $originLat = null;
        $originLng = null;

        if ($this->mentorId !== null) {
            $mentor = MentorProfile::query()
                ->whereKey($this->mentorId)
                ->where('status', 'approved')
                ->whereIn('service_type', ['privat', 'keduanya'])
                ->whereHas('user', fn ($query) => $query->whereNull('blocked_at'))
                ->first();

            if ($mentor instanceof MentorProfile && $mentor->home_lat !== null && $mentor->home_lng !== null) {
                $originLat = (float) $mentor->home_lat;
                $originLng = (float) $mentor->home_lng;
            }
        } else {
            $origin = $this->originPoint;
            if ($origin !== null) {
                $originLat = $origin['lat'];
                $originLng = $origin['lng'];
            }
        }

        if ($originLat === null || $originLng === null || ! is_numeric($this->studentLat) || ! is_numeric($this->studentLng)) {
            return null;
        }

        $lat = (float) $this->studentLat;
        $lng = (float) $this->studentLng;

        if ($lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) {
            return null;
        }

        return app(DistanceService::class)->calculate(
            $originLat,
            $originLng,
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

    <style>
        :root {
            --apb-ease: cubic-bezier(0.22, 1, 0.36, 1);
            --apb-ease-out: cubic-bezier(0.16, 1, 0.3, 1);
            --apb-spring: cubic-bezier(0.34, 1.38, 0.64, 1);
        }

        #detail-pemesanan {
            scroll-margin-top: 6rem;
        }

        /* Filter katalog paket */
        .apb-filter-bar {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
            padding: 0.75rem;
            border-radius: 1rem;
            border: 1px solid var(--color-muted-border);
            background: #ffffff;
            box-shadow: 0 6px 20px -16px rgba(43, 19, 53, 0.25);
        }

        .apb-filter-controls {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 0.625rem;
        }

        .apb-type-tabs {
            position: relative;
            display: inline-grid;
            grid-template-columns: repeat(3, minmax(0, auto));
            gap: 0.125rem;
            padding: 0.2rem;
            border-radius: 0.75rem;
            background: var(--color-lavender-gray);
            border: 1px solid var(--color-muted-border);
        }

        .apb-type-pill {
            position: absolute;
            top: 0.2rem;
            bottom: 0.2rem;
            left: 0;
            border-radius: 0.56rem;
            background: var(--color-deep-violet);
            box-shadow: 0 6px 14px -8px rgba(107, 35, 128, 0.65);
            transition:
                transform 360ms var(--apb-spring),
                width 360ms var(--apb-spring);
            pointer-events: none;
        }

        .apb-type-btn {
            position: relative;
            z-index: 1;
            padding: 0.42rem 0.8rem;
            border-radius: 0.56rem;
            font-size: 0.75rem;
            font-weight: 700;
            color: rgba(30, 27, 36, 0.68);
            white-space: nowrap;
            cursor: pointer;
            transition: color 220ms var(--apb-ease);
        }

        .apb-type-btn:hover {
            color: var(--color-deep-violet);
        }

        .apb-type-btn.is-active {
            color: #ffffff;
        }

        .apb-type-btn.is-active-fallback {
            background: var(--color-deep-violet);
            color: #ffffff;
        }

        .apb-filter-divider {
            display: none;
            width: 1px;
            height: 1.5rem;
            background: var(--color-muted-border);
        }

        @media (min-width: 640px) {
            .apb-filter-divider {
                display: block;
            }
        }

        .apb-grade-chips {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 0.35rem;
        }

        .apb-grade-chip {
            padding: 0.38rem 0.8rem;
            border-radius: 9999px;
            border: 1px solid var(--color-muted-border);
            background: #ffffff;
            font-size: 0.75rem;
            font-weight: 700;
            color: rgba(30, 27, 36, 0.7);
            cursor: pointer;
            transition:
                background-color 220ms var(--apb-ease),
                color 220ms var(--apb-ease),
                border-color 220ms var(--apb-ease),
                transform 280ms var(--apb-spring);
        }

        .apb-grade-chip:hover {
            border-color: rgba(107, 35, 128, 0.4);
            color: var(--color-deep-violet);
            transform: translate3d(0, -1px, 0);
        }

        .apb-grade-chip:active {
            transform: scale(0.95);
        }

        .apb-grade-chip.is-active {
            border-color: var(--color-deep-violet);
            background: var(--color-soft-lavender);
            color: var(--color-deep-violet);
            box-shadow: 0 4px 10px -8px rgba(107, 35, 128, 0.55);
        }

        .apb-filter-meta {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 0.625rem;
            font-size: 0.75rem;
            font-weight: 600;
            color: rgba(30, 27, 36, 0.62);
        }

        .apb-reset-btn {
            font-size: 0.75rem;
            font-weight: 700;
            color: var(--color-deep-violet);
            cursor: pointer;
            text-decoration: underline;
            text-underline-offset: 2px;
        }

        /* Grid & kartu paket seragam */
        .apb-pkg-grid {
            display: grid;
            grid-template-columns: minmax(0, 1fr);
            gap: 0.875rem;
        }

        @media (min-width: 640px) {
            .apb-pkg-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (min-width: 1024px) {
            .apb-pkg-grid {
                grid-template-columns: repeat(3, minmax(0, 1fr));
            }
        }

        .apb-pkg-card {
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            width: 100%;
            height: 100%;
            padding: 1rem 1.125rem;
            border-radius: 1rem;
            border: 1.5px solid var(--color-muted-border);
            background: #ffffff;
            text-align: left;
            cursor: pointer;
            box-shadow: 0 4px 16px -14px rgba(43, 19, 53, 0.25);
            transition:
                transform 320ms var(--apb-ease-out),
                border-color 220ms var(--apb-ease),
                box-shadow 300ms var(--apb-ease),
                background-color 220ms var(--apb-ease);
        }

        .apb-pkg-card:hover {
            transform: translate3d(0, -3px, 0);
            border-color: rgba(107, 35, 128, 0.42);
            box-shadow: 0 14px 28px -18px rgba(107, 35, 128, 0.35);
        }

        .apb-pkg-card:active {
            transform: scale(0.985);
        }

        .apb-pkg-card:focus-visible {
            outline: 2px solid var(--color-deep-violet);
            outline-offset: 2px;
        }

        .apb-pkg-card.is-selected {
            border-color: var(--color-deep-violet);
            background: linear-gradient(180deg, rgba(244, 233, 247, 0.52) 0%, #ffffff 100%);
            box-shadow:
                0 0 0 3px rgba(107, 35, 128, 0.12),
                0 14px 28px -16px rgba(107, 35, 128, 0.3);
        }

        .apb-pkg-top {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 0.75rem;
        }

        .apb-pkg-info {
            min-width: 0;
            flex: 1;
            display: flex;
            flex-direction: column;
            gap: 0.4rem;
        }

        .apb-pkg-badges {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 0.35rem;
        }

        .apb-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.2rem;
            padding: 0.18rem 0.55rem;
            border-radius: 9999px;
            font-size: 0.68rem;
            font-weight: 700;
            line-height: 1.25;
        }

        .apb-badge-privat {
            background: var(--color-soft-lavender);
            color: var(--color-deep-violet);
        }

        .apb-badge-reguler {
            background: var(--color-light-mint);
            color: var(--color-persada-green-ink);
        }

        .apb-badge-picked {
            background: var(--color-deep-violet);
            color: #ffffff;
            animation: apb-pop 280ms var(--apb-spring);
        }

        .apb-pkg-title {
            font-family: var(--font-display);
            font-size: 1rem;
            font-weight: 800;
            line-height: 1.25;
            color: var(--color-ink-slate);
        }

        .apb-pkg-specs {
            font-size: 0.72rem;
            font-weight: 600;
            line-height: 1.4;
            color: rgba(30, 27, 36, 0.64);
        }

        .apb-pkg-thumb {
            width: 5.75rem;
            height: 3.75rem;
            flex-shrink: 0;
            border-radius: 0.75rem;
            overflow: hidden;
            border: 1px solid var(--color-muted-border);
        }

        .apb-pkg-thumb img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            object-position: center 30%;
            transition: transform 420ms var(--apb-ease-out);
        }

        .apb-pkg-card:hover .apb-pkg-thumb img {
            transform: scale(1.06);
        }

        .apb-pkg-thumb-placeholder {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 0.05rem;
            width: 100%;
            height: 100%;
        }

        .apb-pkg-thumb-privat {
            background: linear-gradient(135deg, var(--color-soft-lavender) 0%, #e7d1ef 100%);
            color: var(--color-deep-violet);
        }

        .apb-pkg-thumb-reguler {
            background: linear-gradient(135deg, #edf9e8 0%, #d4efc9 100%);
            color: var(--color-persada-green-ink);
        }

        .apb-pkg-grade-code {
            font-family: var(--font-display);
            font-size: 1.05rem;
            font-weight: 800;
            line-height: 1;
            letter-spacing: -0.02em;
        }

        .apb-pkg-grade-sub {
            font-size: 0.6rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            opacity: 0.78;
        }

        .apb-pkg-foot {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.5rem;
            margin-top: 0.9rem;
            padding-top: 0.75rem;
            border-top: 1px dashed var(--color-muted-border);
        }

        .apb-pkg-price {
            font-family: var(--font-display);
            font-size: 1.125rem;
            font-weight: 800;
            font-variant-numeric: tabular-nums;
            color: var(--color-deep-violet);
        }

        .apb-pkg-cta {
            display: inline-flex;
            align-items: center;
            gap: 0.25rem;
            padding: 0.3rem 0.7rem;
            border-radius: 9999px;
            border: 1px solid var(--color-muted-border);
            background: var(--color-lavender-gray);
            font-size: 0.7rem;
            font-weight: 700;
            color: var(--color-ink-slate);
            transition:
                background-color 220ms var(--apb-ease),
                color 220ms var(--apb-ease),
                border-color 220ms var(--apb-ease);
        }

        .apb-pkg-card:hover .apb-pkg-cta {
            border-color: rgba(107, 35, 128, 0.35);
            background: var(--color-soft-lavender);
            color: var(--color-deep-violet);
        }

        .apb-pkg-card.is-selected .apb-pkg-cta {
            border-color: var(--color-deep-violet);
            background: var(--color-deep-violet);
            color: #ffffff;
        }

        .apb-card-enter {
            transition: opacity 280ms var(--apb-ease-out), transform 340ms var(--apb-ease-out);
        }

        .apb-card-leave {
            transition: opacity 150ms ease-in, transform 150ms ease-in;
        }

        .apb-card-from {
            opacity: 0;
            transform: translate3d(0, 10px, 0) scale(0.96);
        }

        .apb-card-to {
            opacity: 1;
            transform: translate3d(0, 0, 0) scale(1);
        }

        /* Pemilih Mentor (Kartu Tanpa Dropdown) */
        .apb-mentor-grid {
            display: grid;
            grid-template-columns: minmax(0, 1fr);
            gap: 0.6rem;
        }

        @media (min-width: 640px) {
            .apb-mentor-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        .apb-mentor-grid.is-scroll {
            max-height: 18rem;
            overflow-y: auto;
            padding-right: 0.25rem;
            scrollbar-width: thin;
            scrollbar-color: #d6c8e4 transparent;
        }

        .apb-mentor-card {
            position: relative;
            display: flex;
            align-items: center;
            gap: 0.72rem;
            width: 100%;
            min-width: 0;
            padding: 0.75rem 0.85rem;
            border-radius: 0.9rem;
            border: 1.5px solid #e4dceb;
            background: #ffffff;
            text-align: left;
            cursor: pointer;
            transition:
                transform 240ms var(--apb-spring),
                border-color 180ms var(--apb-ease),
                background-color 180ms var(--apb-ease),
                box-shadow 220ms var(--apb-ease);
        }

        .apb-mentor-card:hover {
            border-color: rgba(107, 35, 128, 0.42);
            background: #faf6fd;
            transform: translate3d(0, -1px, 0);
        }

        .apb-mentor-card:active {
            transform: scale(0.985);
        }

        .apb-mentor-card:focus-visible {
            outline: 2px solid var(--color-deep-violet);
            outline-offset: 2px;
        }

        .apb-mentor-card.is-selected {
            border-color: var(--color-deep-violet);
            background: linear-gradient(135deg, rgba(244, 233, 247, 0.65) 0%, #ffffff 100%);
            box-shadow:
                0 0 0 3px rgba(107, 35, 128, 0.1),
                0 10px 22px -18px rgba(107, 35, 128, 0.45);
        }

        .apb-mentor-avatar {
            overflow: hidden;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 2.55rem;
            height: 2.55rem;
            flex-shrink: 0;
            border-radius: 0.8rem;
            font-family: var(--font-display);
            font-size: 0.85rem;
            font-weight: 800;
            letter-spacing: -0.02em;
            background: var(--color-soft-lavender);
            color: var(--color-deep-violet);
            transition: background-color 200ms var(--apb-ease), color 200ms var(--apb-ease);
        }

        .apb-mentor-avatar.is-auto {
            background: var(--color-light-mint);
            color: var(--color-persada-green-ink);
        }

        .apb-mentor-card.is-selected .apb-mentor-avatar {
            background: var(--color-deep-violet);
            color: #ffffff;
        }

        .apb-mentor-body {
            min-width: 0;
            flex: 1;
            display: flex;
            flex-direction: column;
            gap: 0.18rem;
        }

        .apb-mentor-name {
            font-size: 0.84rem;
            font-weight: 800;
            line-height: 1.25;
            color: var(--color-ink-slate);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .apb-mentor-meta {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 0.3rem;
            font-size: 0.69rem;
            font-weight: 600;
            color: rgba(30, 27, 36, 0.62);
        }

        .apb-mentor-pill {
            display: inline-flex;
            align-items: center;
            padding: 0.1rem 0.42rem;
            border-radius: 9999px;
            background: var(--color-surface-subtle);
            color: var(--color-deep-violet);
            font-size: 0.64rem;
            font-weight: 700;
            line-height: 1.25;
        }

        .apb-mentor-pill.is-green {
            background: var(--color-light-mint);
            color: var(--color-persada-green-ink);
        }

        .apb-mentor-radio {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 1.2rem;
            height: 1.2rem;
            flex-shrink: 0;
            border-radius: 9999px;
            border: 1.8px solid #cec3da;
            background: #ffffff;
            color: #ffffff;
            transition: border-color 180ms var(--apb-ease), background-color 180ms var(--apb-ease), transform 220ms var(--apb-spring);
        }

        .apb-mentor-card.is-selected .apb-mentor-radio {
            border-color: var(--color-deep-violet);
            background: var(--color-deep-violet);
            transform: scale(1.06);
        }

        /* Pemilih Jadwal Belajar (Kalender + Jam Analog + Timeline Vertikal) */
        .apb-schedule-shell {
            border-radius: 1.125rem;
            border: 1.5px solid #e4dceb;
            background: var(--color-lavender-gray);
            padding: 0.9rem;
            transition: border-color 240ms var(--apb-ease), box-shadow 240ms var(--apb-ease);
        }

        .apb-schedule-shell.is-complete {
            border-color: rgba(107, 35, 128, 0.28);
            box-shadow: 0 10px 26px -22px rgba(107, 35, 128, 0.45);
        }

        .apb-schedule-shell.has-error {
            border-color: rgba(225, 29, 72, 0.55);
        }

        .apb-schedule-summary {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 0.625rem;
            padding: 0.72rem 0.9rem;
            border-radius: 0.85rem;
            border: 1px solid #e7e0ee;
            background: #ffffff;
            margin-bottom: 0.8rem;
            box-shadow: 0 2px 10px -8px rgba(43, 19, 53, 0.14);
        }

        .apb-summary-left {
            display: flex;
            align-items: center;
            gap: 0.65rem;
            min-width: 0;
        }

        .apb-summary-icon {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 2.15rem;
            height: 2.15rem;
            flex-shrink: 0;
            border-radius: 0.65rem;
            background: var(--color-soft-lavender);
            color: var(--color-deep-violet);
            transition: background-color 220ms var(--apb-ease), color 220ms var(--apb-ease);
        }

        .apb-schedule-shell.is-complete .apb-summary-icon {
            background: var(--color-light-mint);
            color: var(--color-persada-green-ink);
        }

        .apb-summary-kicker {
            font-size: 0.66rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: rgba(30, 27, 36, 0.5);
            line-height: 1.2;
        }

        .apb-summary-main {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 0.4rem;
            margin-top: 0.15rem;
        }

        .apb-summary-text {
            font-size: 0.84rem;
            font-weight: 800;
            color: var(--color-ink-slate);
            line-height: 1.25;
        }

        .apb-summary-text.is-empty {
            font-weight: 600;
            color: rgba(30, 27, 36, 0.55);
        }

        .apb-summary-range {
            display: inline-flex;
            align-items: center;
            padding: 0.14rem 0.52rem;
            border-radius: 9999px;
            background: var(--color-soft-lavender);
            color: var(--color-deep-violet);
            font-size: 0.72rem;
            font-weight: 800;
            font-variant-numeric: tabular-nums;
        }

        .apb-summary-sub {
            font-size: 0.69rem;
            font-weight: 600;
            color: #b45309;
            margin-top: 0.12rem;
        }

        .apb-clear-sched {
            padding: 0.3rem 0.68rem;
            border-radius: 0.55rem;
            border: 1px solid #e4dceb;
            background: var(--color-lavender-gray);
            font-size: 0.7rem;
            font-weight: 700;
            color: rgba(30, 27, 36, 0.7);
            cursor: pointer;
            transition: background-color 180ms var(--apb-ease), color 180ms var(--apb-ease), border-color 180ms var(--apb-ease);
        }

        .apb-clear-sched:hover {
            background: #fee2e2;
            color: #be123c;
            border-color: #fecdd3;
        }

        .apb-schedule-grid {
            display: grid;
            grid-template-columns: minmax(0, 1fr);
            gap: 0.8rem;
        }

        @media (min-width: 768px) {
            .apb-schedule-grid {
                grid-template-columns: minmax(0, 1.02fr) minmax(0, 1fr);
                align-items: stretch;
            }
        }

        .apb-cal-panel,
        .apb-time-panel {
            display: flex;
            flex-direction: column;
            min-width: 0;
            border-radius: 0.9rem;
            border: 1px solid #e7e0ee;
            background: #ffffff;
            padding: 0.9rem;
            box-shadow: 0 2px 12px -10px rgba(43, 19, 53, 0.18);
        }

        .apb-panel-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.5rem;
            margin-bottom: 0.62rem;
        }

        .apb-panel-title {
            font-family: var(--font-display);
            font-size: 0.875rem;
            font-weight: 800;
            color: var(--color-ink-slate);
        }

        .apb-duration-badge {
            font-size: 0.66rem;
            font-weight: 700;
            color: var(--color-persada-green-ink);
            background: var(--color-light-mint);
            padding: 0.18rem 0.52rem;
            border-radius: 9999px;
            white-space: nowrap;
        }

        .apb-quick-row {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 0.3rem;
            margin-bottom: 0.7rem;
        }

        .apb-quick-btn {
            padding: 0.26rem 0.6rem;
            border-radius: 9999px;
            border: 1px solid #e4dceb;
            background: var(--color-lavender-gray);
            font-size: 0.7rem;
            font-weight: 700;
            color: rgba(30, 27, 36, 0.78);
            cursor: pointer;
            transition:
                transform 240ms var(--apb-spring),
                background-color 180ms var(--apb-ease),
                border-color 180ms var(--apb-ease),
                color 180ms var(--apb-ease);
        }

        .apb-quick-btn:hover {
            border-color: rgba(107, 35, 128, 0.38);
            background: var(--color-soft-lavender);
            color: var(--color-deep-violet);
            transform: translate3d(0, -1px, 0);
        }

        .apb-quick-btn:active {
            transform: scale(0.95);
        }

        .apb-quick-btn.is-active {
            border-color: var(--color-deep-violet);
            background: var(--color-deep-violet);
            color: #ffffff;
        }

        .apb-cal-nav {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.5rem;
            margin-bottom: 0.5rem;
        }

        .apb-cal-month {
            font-family: var(--font-display);
            font-size: 0.85rem;
            font-weight: 800;
            color: var(--color-ink-slate);
            animation: apb-cal-in 240ms var(--apb-ease-out);
        }

        .apb-cal-arrow {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 1.85rem;
            height: 1.85rem;
            border-radius: 0.55rem;
            border: 1px solid #e4dceb;
            background: var(--color-lavender-gray);
            color: var(--color-ink-slate);
            cursor: pointer;
            transition:
                transform 220ms var(--apb-spring),
                background-color 180ms var(--apb-ease),
                color 180ms var(--apb-ease);
        }

        .apb-cal-arrow:hover:not(:disabled) {
            background: var(--color-soft-lavender);
            color: var(--color-deep-violet);
            border-color: rgba(107, 35, 128, 0.35);
            transform: scale(1.06);
        }

        .apb-cal-arrow:disabled {
            opacity: 0.3;
            cursor: not-allowed;
        }

        .apb-cal-weekdays,
        .apb-cal-days {
            display: grid;
            grid-template-columns: repeat(7, minmax(0, 1fr));
            gap: 0.2rem;
        }

        .apb-cal-weekdays {
            margin-bottom: 0.25rem;
        }

        .apb-cal-wd {
            text-align: center;
            font-size: 0.65rem;
            font-weight: 700;
            text-transform: uppercase;
            color: rgba(30, 27, 36, 0.44);
            padding-block: 0.15rem;
        }

        .apb-cal-cell {
            position: relative;
            aspect-ratio: 1 / 1;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 0.6rem;
            border: 0;
            background: transparent;
            font-size: 0.78rem;
            font-weight: 600;
            font-variant-numeric: tabular-nums;
            color: var(--color-ink-slate);
            cursor: pointer;
            transition:
                transform 220ms var(--apb-spring),
                background-color 180ms var(--apb-ease),
                color 180ms var(--apb-ease);
        }

        .apb-cal-cell:hover:not(:disabled):not(.is-selected) {
            background: var(--color-soft-lavender);
            color: var(--color-deep-violet);
            transform: scale(1.06);
        }

        .apb-cal-cell:active:not(:disabled) {
            transform: scale(0.92);
        }

        .apb-cal-cell.is-today:not(.is-selected) {
            color: var(--color-deep-violet);
            font-weight: 800;
        }

        .apb-cal-cell.is-today:not(.is-selected)::after {
            content: '';
            position: absolute;
            bottom: 0.22rem;
            left: 50%;
            width: 0.26rem;
            height: 0.26rem;
            border-radius: 9999px;
            background: var(--color-deep-violet);
            transform: translateX(-50%);
        }

        .apb-cal-cell.is-selected {
            background: var(--color-deep-violet);
            color: #ffffff;
            font-weight: 800;
            box-shadow: 0 6px 14px -8px rgba(107, 35, 128, 0.78);
            animation: apb-pop 280ms var(--apb-spring);
        }

        .apb-cal-cell.is-disabled {
            color: rgba(30, 27, 36, 0.24);
            cursor: not-allowed;
        }

        .apb-cal-blank {
            aspect-ratio: 1 / 1;
        }

        /* Kartu Live Jam Analog + Mistar 08.00-20.00 WIB */
        .apb-clock-card {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 0.65rem 0.78rem;
            border-radius: 0.8rem;
            border: 1px solid #dfd3ec;
            background: linear-gradient(135deg, #f6f0fb 0%, #fbf9fd 100%);
            margin-bottom: 0.65rem;
        }

        .apb-clock-face {
            width: 3.6rem;
            height: 3.6rem;
            flex-shrink: 0;
        }

        .apb-clock-hand {
            transition: transform 280ms var(--apb-spring);
        }

        .apb-clock-info {
            min-width: 0;
            flex: 1;
            display: flex;
            flex-direction: column;
            gap: 0.32rem;
        }

        .apb-clock-top {
            display: flex;
            flex-wrap: wrap;
            align-items: baseline;
            justify-content: space-between;
            gap: 0.25rem 0.5rem;
        }

        .apb-clock-range {
            font-family: var(--font-display);
            font-size: 0.98rem;
            font-weight: 800;
            font-variant-numeric: tabular-nums;
            line-height: 1.15;
            color: var(--color-deep-violet);
        }

        .apb-clock-range.is-empty {
            font-size: 0.82rem;
            font-weight: 700;
            color: rgba(30, 27, 36, 0.52);
        }

        .apb-clock-period-tag {
            font-size: 0.62rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            padding: 0.1rem 0.42rem;
            border-radius: 9999px;
            background: #ffffff;
            color: var(--color-deep-violet);
            border: 1px solid #e1d5ed;
        }

        .apb-ruler-wrap {
            display: flex;
            flex-direction: column;
            gap: 0.18rem;
        }

        .apb-ruler-track {
            position: relative;
            height: 0.42rem;
            border-radius: 9999px;
            background: #e5dceee6;
            overflow: hidden;
        }

        .apb-ruler-fill {
            position: absolute;
            top: 0;
            bottom: 0;
            border-radius: 9999px;
            background: linear-gradient(90deg, var(--color-deep-violet) 0%, #8f3aa8 100%);
            transition: left 280ms var(--apb-spring), width 240ms var(--apb-ease), opacity 200ms var(--apb-ease);
        }

        .apb-ruler-labels {
            display: flex;
            justify-content: space-between;
            font-size: 0.58rem;
            font-weight: 700;
            font-variant-numeric: tabular-nums;
            color: rgba(30, 27, 36, 0.45);
        }

        /* Daftar Timeline Vertikal Ringkas */
        .apb-timeline-list {
            flex: 1 1 0;
            min-height: 9.25rem;
            max-height: 12.25rem;
            overflow-y: auto;
            display: flex;
            flex-direction: column;
            gap: 0.24rem;
            padding: 0.25rem 0.3rem 0.25rem 0.1rem;
            border-top: 1px solid #efeaf5;
            border-bottom: 1px solid #efeaf5;
            scrollbar-width: thin;
            scrollbar-color: #d6c8e4 transparent;
        }

        .apb-timeline-list::-webkit-scrollbar {
            width: 5px;
        }

        .apb-timeline-list::-webkit-scrollbar-thumb {
            background: #d6c8e4;
            border-radius: 9999px;
        }

        .apb-tl-row {
            position: relative;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.5rem;
            width: 100%;
            padding: 0.44rem 0.65rem;
            border-radius: 0.62rem;
            border: 1px solid transparent;
            background: transparent;
            text-align: left;
            cursor: pointer;
            transition:
                background-color 160ms var(--apb-ease),
                border-color 160ms var(--apb-ease),
                transform 200ms var(--apb-spring);
        }

        .apb-tl-row:hover:not(:disabled):not(.is-selected) {
            background: #f5effa;
            border-color: #e3d5ef;
        }

        .apb-tl-row:active:not(:disabled) {
            transform: scale(0.985);
        }

        .apb-tl-row.is-selected {
            background: var(--color-deep-violet);
            border-color: var(--color-deep-violet);
            box-shadow: 0 8px 16px -12px rgba(107, 35, 128, 0.78);
        }

        .apb-tl-row.is-disabled {
            opacity: 0.36;
            cursor: not-allowed;
        }

        .apb-tl-left {
            display: flex;
            align-items: center;
            gap: 0.52rem;
            min-width: 0;
        }

        .apb-tl-dot {
            width: 0.46rem;
            height: 0.46rem;
            border-radius: 9999px;
            flex-shrink: 0;
            background: #c8bad6;
            transition: background-color 160ms var(--apb-ease), transform 200ms var(--apb-spring);
        }

        .apb-tl-row:hover:not(:disabled):not(.is-selected) .apb-tl-dot {
            background: var(--color-deep-violet);
        }

        .apb-tl-row.is-selected .apb-tl-dot {
            background: #9ef083;
            transform: scale(1.22);
        }

        .apb-tl-start {
            font-family: var(--font-display);
            font-size: 0.84rem;
            font-weight: 800;
            font-variant-numeric: tabular-nums;
            color: var(--color-ink-slate);
        }

        .apb-tl-row.is-selected .apb-tl-start {
            color: #ffffff;
        }

        .apb-tl-row.is-disabled .apb-tl-start {
            text-decoration: line-through;
        }

        .apb-tl-end {
            font-size: 0.7rem;
            font-weight: 600;
            font-variant-numeric: tabular-nums;
            color: rgba(30, 27, 36, 0.56);
        }

        .apb-tl-row.is-selected .apb-tl-end {
            color: rgba(255, 255, 255, 0.84);
        }

        .apb-tl-tag {
            font-size: 0.62rem;
            font-weight: 700;
            padding: 0.12rem 0.44rem;
            border-radius: 9999px;
            background: var(--color-surface-subtle);
            color: rgba(30, 27, 36, 0.62);
            white-space: nowrap;
        }

        .apb-tl-row.is-selected .apb-tl-tag {
            background: rgba(255, 255, 255, 0.2);
            color: #ffffff;
        }

        /* Fine Slider Stepper Tanpa Dropdown */
        .apb-slider-box {
            margin-top: 0.62rem;
            display: flex;
            flex-direction: column;
            gap: 0.34rem;
        }

        .apb-slider-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.4rem;
        }

        .apb-slider-label {
            font-size: 0.67rem;
            font-weight: 700;
            color: rgba(30, 27, 36, 0.62);
        }

        .apb-slider-badge {
            font-size: 0.62rem;
            font-weight: 700;
            padding: 0.08rem 0.42rem;
            border-radius: 9999px;
            background: var(--color-soft-lavender);
            color: var(--color-deep-violet);
        }

        .apb-slider-row {
            display: flex;
            align-items: center;
            gap: 0.45rem;
        }

        .apb-step-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 1.7rem;
            height: 1.7rem;
            flex-shrink: 0;
            border-radius: 0.5rem;
            border: 1px solid #dfd6e8;
            background: var(--color-lavender-gray);
            font-size: 0.9rem;
            font-weight: 800;
            line-height: 1;
            color: var(--color-deep-violet);
            cursor: pointer;
            transition: background-color 160ms var(--apb-ease), transform 180ms var(--apb-spring);
        }

        .apb-step-btn:hover:not(:disabled) {
            background: var(--color-soft-lavender);
            transform: scale(1.06);
        }

        .apb-step-btn:active:not(:disabled) {
            transform: scale(0.92);
        }

        .apb-step-btn:disabled {
            opacity: 0.35;
            cursor: not-allowed;
        }

        .apb-range {
            -webkit-appearance: none;
            appearance: none;
            width: 100%;
            height: 6px;
            border-radius: 9999px;
            background: #e4dceb;
            outline: none;
            cursor: pointer;
        }

        .apb-range::-webkit-slider-thumb {
            -webkit-appearance: none;
            appearance: none;
            width: 17px;
            height: 17px;
            border-radius: 9999px;
            background: var(--color-deep-violet);
            border: 2.5px solid #ffffff;
            box-shadow: 0 2px 8px rgba(107, 35, 128, 0.45);
            cursor: grab;
            transition: transform 180ms var(--apb-spring);
        }

        .apb-range::-webkit-slider-thumb:hover {
            transform: scale(1.12);
        }

        .apb-range::-moz-range-thumb {
            width: 17px;
            height: 17px;
            border-radius: 9999px;
            background: var(--color-deep-violet);
            border: 2.5px solid #ffffff;
            box-shadow: 0 2px 8px rgba(107, 35, 128, 0.45);
            cursor: grab;
        }

        .apb-sched-hint {
            margin-top: 0.48rem;
            font-size: 0.67rem;
            line-height: 1.38;
            color: rgba(30, 27, 36, 0.56);
        }

        .apb-sched-warn {
            margin-top: 0.46rem;
            padding: 0.42rem 0.6rem;
            border-radius: 0.58rem;
            border: 1px solid #fcd34d;
            background: #fffbeb;
            font-size: 0.7rem;
            font-weight: 600;
            color: #92400e;
        }

        @media (prefers-reduced-motion: reduce) {
            .apb-mentor-card,
            .apb-mentor-avatar,
            .apb-mentor-radio,
            .apb-clock-hand,
            .apb-ruler-fill,
            .apb-tl-row,
            .apb-tl-dot,
            .apb-step-btn {
                transition: none !important;
                animation: none !important;
            }
        }

        @keyframes apb-pop {
            0% { transform: scale(0.92); }
            65% { transform: scale(1.04); }
            100% { transform: scale(1); }
        }

        @keyframes apb-cal-in {
            from { opacity: 0.2; transform: translate3d(0, 4px, 0); }
            to { opacity: 1; transform: translate3d(0, 0, 0); }
        }

        @media (prefers-reduced-motion: reduce) {
            .apb-type-pill,
            .apb-grade-chip,
            .apb-pkg-card,
            .apb-pkg-thumb img,
            .apb-card-enter,
            .apb-card-leave,
            .apb-quick-btn,
            .apb-cal-arrow,
            .apb-cal-cell,
            .apb-slot-btn,
            .apb-schedule-shell {
                transition: none !important;
            }
            .apb-badge-picked,
            .apb-cal-month,
            .apb-cal-cell.is-selected,
            .apb-slot-btn.is-selected {
                animation: none !important;
            }
        }
    </style>

    @php
        $lockedPackage = $this->selectedPackage;
        $publicContent = app(\App\Services\PublicContentService::class);
        $gradeOrder = ['TK' => 1, 'SD' => 2, 'SMP' => 3, 'SMA' => 4];
        $availableGrades = $this->catalogPackages
            ->pluck('grade_level')
            ->filter(fn ($g): bool => is_string($g) && trim($g) !== '')
            ->map(fn (string $g): string => strtoupper(trim($g)))
            ->unique()
            ->sortBy(fn (string $g): int => $gradeOrder[$g] ?? 99)
            ->values()
            ->all();
        $catalogMeta = $this->catalogPackages
            ->map(fn (Package $p): array => [
                't' => $p->class_type === 'privat' ? 'privat' : 'reguler',
                'g' => strtoupper(trim((string) $p->grade_level)),
            ])
            ->values()
            ->all();
        $initialFilterType = 'semua';
        $initialFilterGrade = $lockedPackage instanceof Package
            ? strtoupper(trim((string) $lockedPackage->grade_level))
            : 'semua';
    @endphp

    <section class="aqila-enter hero-showcase-gradient relative overflow-hidden rounded-3xl px-6 py-9 text-white shadow-lg shadow-deep-violet/15 sm:px-10 sm:py-11">
        <div class="pointer-events-none absolute -top-20 -right-20 size-56 rounded-full bg-white/10 blur-3xl"></div>
        <div class="relative max-w-2xl space-y-3">
            <span class="inline-flex items-center rounded-full border border-white/25 bg-white/15 px-3 py-1 text-xs font-bold uppercase tracking-wide text-light-mint">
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
        <section
            aria-labelledby="daftar-paket-heading"
            class="space-y-4"
            data-catalog="{{ json_encode($catalogMeta) }}"
            x-data="{
                filterType: @js($initialFilterType),
                filterGrade: @js($initialFilterGrade),
                meta: [],
                pillLeft: 0,
                pillWidth: 0,
                init() {
                    try {
                        this.meta = JSON.parse(this.$el.dataset.catalog || '[]');
                    } catch (e) {
                        this.meta = [];
                    }
                    this.$nextTick(() => this.movePill());
                    if (document.fonts && document.fonts.ready) {
                        document.fonts.ready.then(() => this.movePill());
                    }
                },
                movePill() {
                    const btn = this.$refs['tp_' + this.filterType];
                    if (!btn) return;
                    this.pillLeft = btn.offsetLeft;
                    this.pillWidth = btn.offsetWidth;
                },
                setType(t) {
                    this.filterType = t;
                    this.$nextTick(() => this.movePill());
                    this.$wire.syncCatalogFilter(this.filterType, this.filterGrade);
                },
                setGrade(g) {
                    this.filterGrade = g;
                    this.$wire.syncCatalogFilter(this.filterType, this.filterGrade);
                },
                resetFilters() {
                    this.filterType = 'semua';
                    this.filterGrade = 'semua';
                    this.$nextTick(() => this.movePill());
                },
                applyExternal(detail) {
                    if (!detail) return;
                    this.filterType = detail.type || 'semua';
                    this.filterGrade = detail.grade || 'semua';
                    this.$nextTick(() => this.movePill());
                },
                matchedCount() {
                    return this.meta.filter((i) =>
                        (this.filterType === 'semua' || i.t === this.filterType) &&
                        (this.filterGrade === 'semua' || i.g === this.filterGrade)
                    ).length;
                },
                hasActiveFilter() {
                    return this.filterType !== 'semua' || this.filterGrade !== 'semua';
                }
            }"
            @resize.window.passive="movePill()"
            @catalog-filter-updated.window="applyExternal($event.detail)"
        >
            <div style="--enter-i: 1" class="aqila-enter flex flex-wrap items-end justify-between gap-2">
                <div class="space-y-1">
                    <span class="inline-flex items-center rounded-full bg-soft-lavender px-3 py-0.5 text-xs font-bold uppercase tracking-wide text-deep-violet">
                        Katalog Program
                    </span>
                    <h2 id="daftar-paket-heading" class="text-2xl font-extrabold tracking-tight text-ink-slate">
                        {{ __('Daftar Paket & Tarif Aktif') }}
                    </h2>
                </div>
                <div class="flex items-center gap-3 text-sm text-ink-slate/70">
                    <span>{{ __('Klik paket untuk langsung memilihnya.') }}</span>
                    @if ($lockedPackage !== null)
                        <a href="#detail-pemesanan" class="font-bold text-deep-violet hover:underline">
                            Lanjut jadwal &darr;
                        </a>
                    @endif
                </div>
            </div>

            <div class="apb-filter-bar">
                <div class="apb-filter-controls">
                    <div class="apb-type-tabs" role="tablist" aria-label="Filter jenis kelas">
                        <span
                            class="apb-type-pill"
                            aria-hidden="true"
                            x-show="pillWidth > 0"
                            :style="'width:' + pillWidth + 'px;transform:translateX(' + pillLeft + 'px)'"
                        ></span>
                        <button
                            type="button"
                            role="tab"
                            x-ref="tp_semua"
                            :aria-selected="(filterType === 'semua').toString()"
                            @click="setType('semua')"
                            :class="filterType === 'semua' ? (pillWidth > 0 ? 'is-active' : 'is-active-fallback') : ''"
                            class="apb-type-btn"
                        >
                            Semua
                        </button>
                        <button
                            type="button"
                            role="tab"
                            x-ref="tp_reguler"
                            :aria-selected="(filterType === 'reguler').toString()"
                            @click="setType('reguler')"
                            :class="filterType === 'reguler' ? (pillWidth > 0 ? 'is-active' : 'is-active-fallback') : ''"
                            class="apb-type-btn"
                        >
                            Reguler
                        </button>
                        <button
                            type="button"
                            role="tab"
                            x-ref="tp_privat"
                            :aria-selected="(filterType === 'privat').toString()"
                            @click="setType('privat')"
                            :class="filterType === 'privat' ? (pillWidth > 0 ? 'is-active' : 'is-active-fallback') : ''"
                            class="apb-type-btn"
                        >
                            Privat
                        </button>
                    </div>

                    @if (count($availableGrades) >= 2)
                        <span class="apb-filter-divider" aria-hidden="true"></span>
                        <div class="apb-grade-chips" role="group" aria-label="Filter jenjang paket">
                            <button
                                type="button"
                                @click="setGrade('semua')"
                                :class="filterGrade === 'semua' ? 'is-active' : ''"
                                class="apb-grade-chip"
                            >
                                Semua
                            </button>
                            @foreach ($availableGrades as $g)
                                <button
                                    type="button"
                                    @click="setGrade('{{ $g }}')"
                                    :class="filterGrade === '{{ $g }}' ? 'is-active' : ''"
                                    class="apb-grade-chip"
                                >
                                    {{ $g }}
                                </button>
                            @endforeach
                        </div>
                    @endif
                </div>

                <div class="apb-filter-meta">
                    <span class="tabular-nums">
                        <span x-text="matchedCount()">{{ $this->catalogPackages->count() }}</span> / {{ $this->catalogPackages->count() }} paket
                    </span>
                    <button
                        type="button"
                        x-cloak
                        x-show="hasActiveFilter()"
                        @click="resetFilters()"
                        class="apb-reset-btn"
                    >
                        Tampilkan semua
                    </button>
                </div>
            </div>

            <div class="apb-pkg-grid">
                @foreach ($this->catalogPackages as $catalogPackage)
                    @php
                        $isPrivatePkg = $catalogPackage->class_type === 'privat';
                        $pkgGrade = strtoupper(trim((string) $catalogPackage->grade_level));
                        $catalogCoverUrl = $publicContent->resolvePublicImageUrl($catalogPackage->image_path);
                        $isSelectedPkg = $packageId === $catalogPackage->id;
                    @endphp
                    <button
                        type="button"
                        wire:key="catalog-package-{{ $catalogPackage->id }}"
                        wire:click="selectPackage({{ $catalogPackage->id }})"
                        x-show="(filterType === 'semua' || filterType === '{{ $isPrivatePkg ? 'privat' : 'reguler' }}') && (filterGrade === 'semua' || filterGrade === '{{ $pkgGrade }}')"
                        x-transition:enter="apb-card-enter"
                        x-transition:enter-start="apb-card-from"
                        x-transition:enter-end="apb-card-to"
                        x-transition:leave="apb-card-leave"
                        x-transition:leave-start="apb-card-to"
                        x-transition:leave-end="apb-card-from"
                        @class([
                            'apb-pkg-card',
                            'is-selected' => $isSelectedPkg,
                        ])
                    >
                        <div class="apb-pkg-top">
                            <div class="apb-pkg-info">
                                <div class="apb-pkg-badges">
                                    <span @class([
                                        'apb-badge',
                                        'apb-badge-privat' => $isPrivatePkg,
                                        'apb-badge-reguler' => ! $isPrivatePkg,
                                    ])>
                                        {{ \App\Support\StatusLabel::classType($catalogPackage->class_type) }}
                                    </span>
                                    @if ($isSelectedPkg)
                                        <span class="apb-badge apb-badge-picked">
                                            &#10003; {{ __('Dipilih') }}
                                        </span>
                                    @endif
                                </div>

                                <span class="apb-pkg-title">{{ $catalogPackage->name }}</span>

                                <span class="apb-pkg-specs">
                                    {{ __('Jenjang :grade', ['grade' => $catalogPackage->grade_level]) }} &bull; {{ __(':count sesi', ['count' => $catalogPackage->session_count]) }} &bull; {{ __(':minutes mnt/sesi', ['minutes' => $catalogPackage->duration_minutes]) }}
                                </span>
                            </div>

                            <div class="apb-pkg-thumb" aria-hidden="{{ $catalogCoverUrl === null ? 'true' : 'false' }}">
                                @if ($catalogCoverUrl !== null)
                                    <img
                                        src="{{ $catalogCoverUrl }}"
                                        alt="{{ __('Sampul paket :name', ['name' => $catalogPackage->name]) }}"
                                        loading="lazy"
                                    />
                                @else
                                    <div @class([
                                        'apb-pkg-thumb-placeholder',
                                        'apb-pkg-thumb-privat' => $isPrivatePkg,
                                        'apb-pkg-thumb-reguler' => ! $isPrivatePkg,
                                    ])>
                                        <span class="apb-pkg-grade-code">{{ $pkgGrade }}</span>
                                        <span class="apb-pkg-grade-sub">{{ $isPrivatePkg ? '1-on-1' : 'Kelas' }}</span>
                                    </div>
                                @endif
                            </div>
                        </div>

                        <div class="apb-pkg-foot">
                            <span class="apb-pkg-price">
                                Rp {{ number_format((float) $catalogPackage->price, 0, ',', '.') }}
                            </span>
                            <span class="apb-pkg-cta">
                                @if ($isSelectedPkg)
                                    &#10003; Dipilih
                                @else
                                    Pilih Paket
                                @endif
                            </span>
                        </div>
                    </button>
                @endforeach
            </div>

            <div
                x-cloak
                x-show="matchedCount() === 0"
                class="rounded-2xl border border-dashed border-muted-border bg-white p-8 text-center text-sm text-ink-slate/70"
            >
                Belum ada paket aktif untuk kombinasi filter ini.
                <button type="button" @click="resetFilters()" class="apb-reset-btn ml-1">
                    Tampilkan semua paket
                </button>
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
            <section id="detail-pemesanan" style="--enter-i: 2" class="aqila-enter overflow-hidden rounded-2xl border border-deep-violet/25 bg-white shadow-md shadow-deep-violet/10">
                <div class="h-1.5 w-full bg-deep-violet"></div>
                <div class="space-y-5 p-6 sm:p-8">
                    <h2 class="text-xl font-extrabold text-ink-slate">{{ __('Detail Pemesanan') }}</h2>

                    @if ($lockedPackage !== null)
                        <div
                            wire:key="locked-package-{{ $lockedPackage->id }}"
                            class="aqila-enter flex flex-wrap items-start justify-between gap-4 rounded-2xl border border-aqila-purple/30 bg-soft-lavender/35 p-4 sm:p-5"
                        >
                            <div class="space-y-2">
                                <div class="text-xs font-bold uppercase tracking-wide text-deep-violet">
                                    {{ __('Paket Terpilih') }}
                                </div>
                                <div class="text-lg font-extrabold text-ink-slate">
                                    {{ $lockedPackage->name }}
                                </div>
                                <div class="flex flex-wrap items-center gap-2 text-xs font-bold">
                                    <span @class([
                                        'rounded-full px-2.5 py-0.5',
                                        'bg-soft-lavender text-deep-violet' => $lockedPackage->class_type === 'privat',
                                        'bg-light-mint text-persada-green-ink' => $lockedPackage->class_type !== 'privat',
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
                            <div class="space-y-2.5">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <span class="text-sm font-bold text-ink-slate">{{ __('Mentor Privat (Opsional)') }}</span>
                                    <span class="text-xs font-medium text-ink-slate/55">Klik kartu untuk memilih titik asal</span>
                                </div>

                                <input type="hidden" name="mentor_id" value="{{ $mentorId ?? '' }}">

                                <div
                                    role="radiogroup"
                                    aria-label="{{ __('Pilih mentor privat') }}"
                                    wire:loading.class="opacity-70"
                                    wire:target="selectMentor"
                                    @class([
                                        'apb-mentor-grid transition-opacity duration-150',
                                        'is-scroll' => $this->activeMentors->count() > 5,
                                    ])
                                >
                                    <button
                                        type="button"
                                        role="radio"
                                        aria-checked="{{ $mentorId === null ? 'true' : 'false' }}"
                                        wire:key="mentor-card-auto"
                                        wire:click="selectMentor(null)"
                                        @class([
                                            'apb-mentor-card',
                                            'is-selected' => $mentorId === null,
                                        ])
                                    >
                                        <span class="apb-mentor-avatar is-auto" aria-hidden="true">
                                            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                <path d="M12 22s7-6.2 7-12a7 7 0 1 0-14 0c0 5.8 7 12 7 12Z" />
                                                <circle cx="12" cy="10" r="2.5" />
                                            </svg>
                                        </span>
                                        <span class="apb-mentor-body">
                                            <span class="apb-mentor-name">{{ __('Otomatis') }}</span>
                                            <span class="apb-mentor-meta">
                                                <span class="apb-mentor-pill is-green">Pusat</span>
                                                <span>Hitung dari Cabang Pusat</span>
                                            </span>
                                        </span>
                                        <span class="apb-mentor-radio" aria-hidden="true">
                                            @if ($mentorId === null)
                                                <svg class="size-3" viewBox="0 0 20 20" fill="currentColor">
                                                    <path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 0 1 .143 1.052l-8 10.5a.75.75 0 0 1-1.127.075l-4.5-4.5a.75.75 0 0 1 1.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 0 1 1.05-.143Z" clip-rule="evenodd" />
                                                </svg>
                                            @endif
                                        </span>
                                    </button>

                                    @foreach ($this->activeMentors as $mentor)
                                        @php
                                            $mName = $mentor->user?->name ?? 'Mentor #'.$mentor->id;
                                            $mClean = trim((string) preg_replace('/^(kak|bu|pak|mas|mbak|ustadz|ustadzah)\s+/iu', '', $mName));
                                            $mWords = preg_split('/\s+/', $mClean !== '' ? $mClean : $mName, -1, PREG_SPLIT_NO_EMPTY) ?: [];
                                            if (count($mWords) >= 2) {
                                                $mInitials = mb_strtoupper(mb_substr($mWords[0], 0, 1).mb_substr($mWords[1], 0, 1));
                                            } else {
                                                $mInitials = mb_strtoupper(mb_substr($mWords[0] ?? 'M', 0, 2));
                                            }
                                            $isMentorPicked = $mentorId === $mentor->id;
                                            $mServiceLabel = $mentor->service_type === 'keduanya' ? 'Privat & Reguler' : 'Khusus Privat';
                                        @endphp
                                        <button
                                            type="button"
                                            role="radio"
                                            aria-checked="{{ $isMentorPicked ? 'true' : 'false' }}"
                                            wire:key="mentor-card-{{ $mentor->id }}"
                                            wire:click="selectMentor({{ $mentor->id }})"
                                            @class([
                                                'apb-mentor-card',
                                                'is-selected' => $isMentorPicked,
                                            ])
                                        >
                                            @php $mAvatarUrl = $mentor->user?->avatarUrl(); @endphp
                                            <span class="apb-mentor-avatar" aria-hidden="true">
                                                @if ($mAvatarUrl !== null)
                                                    <img src="{{ $mAvatarUrl }}" alt="" class="size-full object-cover">
                                                @else
                                                    {{ $mInitials }}
                                                @endif
                                            </span>
                                            <span class="apb-mentor-body">
                                                <span class="apb-mentor-name">{{ $mName }}</span>
                                                <span class="apb-mentor-meta">
                                                    <span class="apb-mentor-pill">Radius {{ $mentor->service_radius_km }} km</span>
                                                    <span>{{ $mServiceLabel }}</span>
                                                </span>
                                            </span>
                                            <span class="apb-mentor-radio" aria-hidden="true">
                                                @if ($isMentorPicked)
                                                    <svg class="size-3" viewBox="0 0 20 20" fill="currentColor">
                                                        <path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 0 1 .143 1.052l-8 10.5a.75.75 0 0 1-1.127.075l-4.5-4.5a.75.75 0 0 1 1.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 0 1 1.05-.143Z" clip-rule="evenodd" />
                                                    </svg>
                                                @endif
                                            </span>
                                        </button>
                                    @endforeach
                                </div>

                                @if ($this->activeMentors->isEmpty())
                                    <p class="text-xs text-ink-slate/60">
                                        Belum ada mentor privat lain yang terdaftar; perhitungan jarak otomatis memakai Cabang Pusat.
                                    </p>
                                @endif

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
                                    @if ($this->originPoint !== null && ! ($this->originPoint['is_masked'] ?? false))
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
                                    @elseif ($this->originPoint !== null)
                                        <span class="inline-flex items-center gap-1 rounded-full bg-soft-lavender px-2.5 py-0.5 text-xs font-semibold text-deep-violet">
                                            {{ __('Titik asal: :label (perkiraan area)', ['label' => $this->originPoint['label']]) }}
                                        </span>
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
                                        <p class="aqila-enter rounded-lg border border-persada-green/35 bg-light-mint/70 px-3 py-1.5 text-xs font-semibold text-persada-green-ink">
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
                                            class="rounded-xl border border-persada-green/35 bg-light-mint/70 px-3 py-2 text-xs font-semibold text-persada-green-ink"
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
                                        @if (! ($this->originPoint['is_masked'] ?? false))
                                            <a
                                                href="{{ $syncOriginMapsUrl }}"
                                                target="_blank"
                                                rel="noopener noreferrer"
                                                class="text-deep-violet hover:underline"
                                            >
                                                {{ __('Buka :label di Google Maps ↗', ['label' => $this->originPoint['label']]) }}
                                            </a>
                                        @endif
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

                    {{-- Jadwal Mengajar Sesi Pertama (Kalender + Jam Analog + Timeline + Slider) --}}
                    @php
                        $sessionDuration = $lockedPackage instanceof Package
                            ? max(30, (int) $lockedPackage->duration_minutes)
                            : 90;
                        $isRegulerMode = $classType === 'reguler';
                        $scheduleLabel = $isRegulerMode
                            ? 'Tanggal & Jam Mulai Sesi Pertama'
                            : 'Jadwal Mengajar Sesi Pertama';
                    @endphp
                    <div
                        wire:key="schedule-picker-{{ $sessionDuration }}-{{ $classType }}"
                        class="space-y-2.5 border-t border-muted-border pt-5"
                        x-data="{
                            rawInitial: @js($scheduledAt),
                            duration: @js($sessionDuration),
                            isReguler: @js($isRegulerMode),
                            combined: '',
                            selectedDate: '',
                            selectedTime: '',
                            sliderMinutes: 840,
                            viewYear: 2026,
                            viewMonth: 0,
                            todayYear: 2026,
                            todayMonth: 0,
                            todayStr: '',
                            monthKey: 1,
                            months: ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'],
                            daysFull: ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'],
                            timeSlots: [
                                { t: '08:00', period: 'Pagi' },
                                { t: '09:00', period: 'Pagi' },
                                { t: '10:00', period: 'Pagi' },
                                { t: '11:00', period: 'Pagi' },
                                { t: '13:00', period: 'Siang' },
                                { t: '14:00', period: 'Siang' },
                                { t: '15:00', period: 'Siang' },
                                { t: '15:30', period: 'Siang' },
                                { t: '16:00', period: 'Sore' },
                                { t: '16:30', period: 'Sore' },
                                { t: '17:00', period: 'Sore' },
                                { t: '18:30', period: 'Malam' }
                            ],
                            pad(n) { return String(n).padStart(2, '0'); },
                            toStr(y, m, d) { return y + '-' + this.pad(m + 1) + '-' + this.pad(d); },
                            toTimeStr(mins) {
                                const clamped = Math.max(0, Math.min(1439, Math.round(mins)));
                                return this.pad(Math.floor(clamped / 60)) + ':' + this.pad(clamped % 60);
                            },
                            toMinutes(t) {
                                const p = String(t || '14:00').split(':');
                                return parseInt(p[0], 10) * 60 + parseInt(p[1], 10);
                            },
                            fmtTime(t) { return String(t || '').replace(':', '.'); },
                            calcEnd(t) {
                                if (!t) return '';
                                const total = (this.toMinutes(t) + this.duration) % 1440;
                                return this.pad(Math.floor(total / 60)) + ':' + this.pad(total % 60);
                            },
                            activeMinutes() {
                                return this.selectedTime ? this.toMinutes(this.selectedTime) : Number(this.sliderMinutes);
                            },
                            periodLabel(mins) {
                                if (mins < 720) return 'Pagi';
                                if (mins < 960) return 'Siang';
                                if (mins < 1080) return 'Sore';
                                return 'Malam';
                            },
                            startDeg() {
                                const mins = this.activeMinutes();
                                const h = Math.floor(mins / 60) % 12;
                                const m = mins % 60;
                                return ((h + m / 60) * 30).toFixed(2);
                            },
                            endDeg() {
                                const start = parseFloat(this.startDeg());
                                const sweep = Math.min(359, (this.duration / 720) * 360);
                                return (start + sweep).toFixed(2);
                            },
                            minHandDeg() {
                                const m = this.activeMinutes() % 60;
                                return (m * 6).toFixed(2);
                            },
                            clockArcPath() {
                                const startDeg = parseFloat(this.startDeg());
                                const sweepDeg = Math.min(359, (this.duration / 720) * 360);
                                const endDeg = startDeg + sweepDeg;
                                const toRad = (deg) => (deg - 90) * Math.PI / 180;
                                const r = 20;
                                const x1 = 32 + r * Math.cos(toRad(startDeg));
                                const y1 = 32 + r * Math.sin(toRad(startDeg));
                                const x2 = 32 + r * Math.cos(toRad(endDeg));
                                const y2 = 32 + r * Math.sin(toRad(endDeg));
                                const large = sweepDeg > 180 ? 1 : 0;
                                return 'M 32 32 L ' + x1.toFixed(2) + ' ' + y1.toFixed(2) + ' A ' + r + ' ' + r + ' 0 ' + large + ' 1 ' + x2.toFixed(2) + ' ' + y2.toFixed(2) + ' Z';
                            },
                            rulerLeft() {
                                const s = Math.max(480, Math.min(1170, this.activeMinutes()));
                                return (((s - 480) / 720) * 100).toFixed(2) + '%';
                            },
                            rulerWidth() {
                                const s = Math.max(480, Math.min(1170, this.activeMinutes()));
                                const end = Math.min(1200, s + this.duration);
                                return Math.max(4, ((end - s) / 720) * 100).toFixed(2) + '%';
                            },
                            sliderTrackStyle() {
                                const pct = Math.max(0, Math.min(100, ((Number(this.sliderMinutes) - 480) / (1170 - 480)) * 100)).toFixed(1);
                                return 'background:linear-gradient(90deg,var(--color-deep-violet) ' + pct + '%,#e4dceb ' + pct + '%);';
                            },
                            isCustomTime() {
                                return Boolean(this.selectedTime && !this.timeSlots.some((s) => s.t === this.selectedTime));
                            },
                            offsetDate(days) {
                                const d = new Date();
                                d.setHours(0, 0, 0, 0);
                                d.setDate(d.getDate() + days);
                                return this.toStr(d.getFullYear(), d.getMonth(), d.getDate());
                            },
                            isSlotPastForDate(t, dateStr) {
                                if (!dateStr || dateStr !== this.todayStr) return false;
                                const slotMin = this.toMinutes(t);
                                const now = new Date();
                                return slotMin <= (now.getHours() * 60 + now.getMinutes());
                            },
                            isSlotPast(t) {
                                return this.isSlotPastForDate(t, this.selectedDate);
                            },
                            init() {
                                const now = new Date();
                                this.todayYear = now.getFullYear();
                                this.todayMonth = now.getMonth();
                                this.todayStr = this.toStr(now.getFullYear(), now.getMonth(), now.getDate());
                                this.viewYear = this.todayYear;
                                this.viewMonth = this.todayMonth;

                                const match = String(this.rawInitial || '').trim().match(/^(\d{4})-(\d{2})-(\d{2})[T\s](\d{2}):(\d{2})/);
                                if (match) {
                                    const y = parseInt(match[1], 10);
                                    const m = parseInt(match[2], 10) - 1;
                                    this.selectedDate = match[1] + '-' + match[2] + '-' + match[3];
                                    this.selectedTime = match[4] + ':' + match[5];
                                    this.sliderMinutes = Math.max(480, Math.min(1170, this.toMinutes(this.selectedTime)));
                                    this.combined = this.selectedDate + 'T' + this.selectedTime;
                                    this.viewYear = y;
                                    this.viewMonth = m;
                                    this.$nextTick(() => this.centerSlotInBox(this.selectedTime));
                                } else {
                                    const nextSlot = this.timeSlots.find((s) => !this.isSlotPastForDate(s.t, this.todayStr));
                                    if (nextSlot) {
                                        this.sliderMinutes = this.toMinutes(nextSlot.t);
                                    }
                                }
                            },
                            centerSlotInBox(slotTime) {
                                const box = this.$refs.timelineBox;
                                if (!box || !slotTime) return;
                                const btn = box.querySelector('[data-slot=\'' + slotTime + '\']');
                                if (!btn) return;
                                const top = btn.offsetTop - box.clientHeight / 2 + btn.clientHeight / 2;
                                box.scrollTop = Math.max(0, top);
                            },
                            canPickToday() {
                                return this.timeSlots.some((s) => !this.isSlotPastForDate(s.t, this.todayStr));
                            },
                            quickOptions() {
                                const opts = [];
                                if (this.canPickToday()) opts.push({ label: 'Hari ini', offset: 0 });
                                opts.push({ label: 'Besok', offset: 1 });
                                opts.push({ label: 'Lusa', offset: 2 });
                                opts.push({ label: '3 hari lagi', offset: 3 });
                                return opts;
                            },
                            canPrevMonth() {
                                return this.viewYear > this.todayYear || (this.viewYear === this.todayYear && this.viewMonth > this.todayMonth);
                            },
                            canNextMonth() {
                                const diff = (this.viewYear - this.todayYear) * 12 + (this.viewMonth - this.todayMonth);
                                return diff < 12;
                            },
                            prevMonth() {
                                if (!this.canPrevMonth()) return;
                                if (this.viewMonth === 0) { this.viewMonth = 11; this.viewYear -= 1; }
                                else { this.viewMonth -= 1; }
                                this.monthKey += 1;
                            },
                            nextMonth() {
                                if (!this.canNextMonth()) return;
                                if (this.viewMonth === 11) { this.viewMonth = 0; this.viewYear += 1; }
                                else { this.viewMonth += 1; }
                                this.monthKey += 1;
                            },
                            leadingBlanks() {
                                const dow = new Date(this.viewYear, this.viewMonth, 1).getDay();
                                return (dow + 6) % 7;
                            },
                            daysInView() {
                                const total = new Date(this.viewYear, this.viewMonth + 1, 0).getDate();
                                const list = [];
                                for (let d = 1; d <= total; d++) {
                                    const str = this.toStr(this.viewYear, this.viewMonth, d);
                                    list.push({
                                        d: d,
                                        str: str,
                                        disabled: str < this.todayStr,
                                        today: str === this.todayStr
                                    });
                                }
                                return list;
                            },
                            ensureDate() {
                                if (this.selectedDate) return;
                                const fallback = this.offsetDate(1);
                                this.selectedDate = fallback;
                                const p = fallback.split('-');
                                this.viewYear = parseInt(p[0], 10);
                                this.viewMonth = parseInt(p[1], 10) - 1;
                            },
                            pickDate(dateStr) {
                                if (!dateStr || dateStr < this.todayStr) return;
                                this.selectedDate = dateStr;
                                const p = dateStr.split('-');
                                this.viewYear = parseInt(p[0], 10);
                                this.viewMonth = parseInt(p[1], 10) - 1;
                                if (this.selectedTime && this.isSlotPast(this.selectedTime)) {
                                    this.selectedTime = '';
                                }
                                this.syncToWire();
                            },
                            pickSlot(t) {
                                this.ensureDate();
                                if (this.isSlotPast(t)) return;
                                this.selectedTime = t;
                                this.sliderMinutes = this.toMinutes(t);
                                this.syncToWire();
                            },
                            onSliderChange() {
                                this.ensureDate();
                                const mins = Math.max(480, Math.min(1170, Number(this.sliderMinutes)));
                                this.sliderMinutes = mins;
                                this.selectedTime = this.toTimeStr(mins);
                                this.syncToWire();
                                this.$nextTick(() => this.centerSlotInBox(this.selectedTime));
                            },
                            stepMinutes(delta) {
                                const cur = Number(this.sliderMinutes);
                                const snapped = Math.round((cur + delta) / 15) * 15;
                                this.sliderMinutes = Math.max(480, Math.min(1170, snapped));
                                this.onSliderChange();
                            },
                            clearSchedule() {
                                this.selectedDate = '';
                                this.selectedTime = '';
                                this.combined = '';
                                this.$wire.set('scheduledAt', '', false);
                            },
                            isSelectedTimePast() {
                                return Boolean(this.selectedDate && this.selectedTime && this.isSlotPast(this.selectedTime));
                            },
                            isOverClosing() {
                                if (!this.isReguler || !this.selectedTime) return false;
                                return (this.toMinutes(this.selectedTime) + this.duration) > 1200;
                            },
                            syncToWire() {
                                if (this.selectedDate && this.selectedTime && !this.isSlotPast(this.selectedTime)) {
                                    const val = this.selectedDate + 'T' + this.selectedTime;
                                    this.combined = val;
                                    this.$wire.set('scheduledAt', val, false);
                                } else {
                                    this.combined = '';
                                    this.$wire.set('scheduledAt', '', false);
                                }
                            },
                            formatDateId(dateStr) {
                                if (!dateStr) return '';
                                const p = dateStr.split('-');
                                const y = parseInt(p[0], 10);
                                const m = parseInt(p[1], 10) - 1;
                                const d = parseInt(p[2], 10);
                                const dt = new Date(y, m, d);
                                return this.daysFull[dt.getDay()] + ', ' + d + ' ' + this.months[m] + ' ' + y;
                            },
                            summaryDateText() {
                                return this.selectedDate ? this.formatDateId(this.selectedDate) : 'Belum ada jadwal dipilih';
                            },
                            summaryRangeText() {
                                if (!this.selectedTime) return '';
                                return this.fmtTime(this.selectedTime) + ' – ' + this.fmtTime(this.calcEnd(this.selectedTime)) + ' WIB';
                            }
                        }"
                    >
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="text-sm font-bold text-ink-slate">{{ $scheduleLabel }}</span>
                            <span class="text-xs font-medium text-ink-slate/55">Waktu belajar mulai &ndash; selesai (WIB)</span>
                        </div>

                        <input type="hidden" name="scheduled_at" :value="combined">

                        <div
                            class="apb-schedule-shell"
                            :class="{ 'is-complete': combined !== '', 'has-error': {{ $errors->has('scheduled_at') ? 'true' : 'false' }} }"
                        >
                            <div class="apb-schedule-summary">
                                <div class="apb-summary-left">
                                    <span class="apb-summary-icon" aria-hidden="true">
                                        <svg x-show="combined === ''" class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <rect width="18" height="18" x="3" y="4" rx="2" />
                                            <path d="M16 2v4M8 2v4M3 10h18" />
                                        </svg>
                                        <svg x-show="combined !== ''" x-cloak class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M20 6 9 17l-5-5" />
                                        </svg>
                                    </span>
                                    <div class="min-w-0">
                                        <div class="apb-summary-kicker">Sesi Belajar Pertama</div>
                                        <div class="apb-summary-main">
                                            <span class="apb-summary-text" :class="!selectedDate ? 'is-empty' : ''" x-text="summaryDateText()">
                                                Belum ada jadwal dipilih
                                            </span>
                                            <span x-show="selectedTime !== ''" x-cloak class="apb-summary-range" x-text="summaryRangeText()"></span>
                                        </div>
                                        <p x-show="selectedDate && !selectedTime" x-cloak class="apb-summary-sub">
                                            Tinggal pilih jam mulai di panel kanan.
                                        </p>
                                    </div>
                                </div>

                                <button
                                    type="button"
                                    x-show="selectedDate !== '' || selectedTime !== ''"
                                    x-cloak
                                    @click="clearSchedule()"
                                    class="apb-clear-sched"
                                >
                                    Reset
                                </button>
                            </div>

                            <div class="apb-schedule-grid">
                                {{-- Panel Tanggal --}}
                                <div class="apb-cal-panel">
                                    <div class="apb-panel-head">
                                        <span class="apb-panel-title">1. Pilih Tanggal</span>
                                    </div>

                                    <div class="apb-quick-row">
                                        <template x-for="opt in quickOptions()" :key="opt.offset">
                                            <button
                                                type="button"
                                                @click="pickDate(offsetDate(opt.offset))"
                                                :class="selectedDate === offsetDate(opt.offset) ? 'is-active' : ''"
                                                class="apb-quick-btn"
                                                x-text="opt.label"
                                            ></button>
                                        </template>
                                    </div>

                                    <div class="apb-cal-nav">
                                        <button
                                            type="button"
                                            @click="prevMonth()"
                                            :disabled="!canPrevMonth()"
                                            aria-label="Bulan sebelumnya"
                                            class="apb-cal-arrow"
                                        >
                                            <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                                <path fill-rule="evenodd" d="M12.79 5.23a.75.75 0 0 1-.02 1.06L8.832 10l3.938 3.71a.75.75 0 1 1-1.04 1.08l-4.5-4.25a.75.75 0 0 1 0-1.08l4.5-4.25a.75.75 0 0 1 1.06.02Z" clip-rule="evenodd" />
                                            </svg>
                                        </button>
                                        <span :key="monthKey" class="apb-cal-month" x-text="months[viewMonth] + ' ' + viewYear"></span>
                                        <button
                                            type="button"
                                            @click="nextMonth()"
                                            :disabled="!canNextMonth()"
                                            aria-label="Bulan berikutnya"
                                            class="apb-cal-arrow"
                                        >
                                            <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                                <path fill-rule="evenodd" d="M7.21 14.77a.75.75 0 0 1 .02-1.06L11.168 10 7.23 6.29a.75.75 0 1 1 1.04-1.08l4.5 4.25a.75.75 0 0 1 0 1.08l-4.5 4.25a.75.75 0 0 1-1.06-.02Z" clip-rule="evenodd" />
                                            </svg>
                                        </button>
                                    </div>

                                    <div class="apb-cal-weekdays" aria-hidden="true">
                                        <span class="apb-cal-wd">Sen</span>
                                        <span class="apb-cal-wd">Sel</span>
                                        <span class="apb-cal-wd">Rab</span>
                                        <span class="apb-cal-wd">Kam</span>
                                        <span class="apb-cal-wd">Jum</span>
                                        <span class="apb-cal-wd">Sab</span>
                                        <span class="apb-cal-wd">Min</span>
                                    </div>

                                    <div class="apb-cal-days" role="grid" aria-label="Pilih tanggal sesi pertama">
                                        <template x-for="b in leadingBlanks()" :key="'blank-' + b">
                                            <span class="apb-cal-blank" aria-hidden="true"></span>
                                        </template>
                                        <template x-for="item in daysInView()" :key="item.str">
                                            <button
                                                type="button"
                                                :disabled="item.disabled"
                                                :aria-label="formatDateId(item.str)"
                                                :aria-pressed="(selectedDate === item.str).toString()"
                                                @click="pickDate(item.str)"
                                                :class="{
                                                    'is-selected': selectedDate === item.str,
                                                    'is-today': item.today,
                                                    'is-disabled': item.disabled
                                                }"
                                                class="apb-cal-cell"
                                                x-text="item.d"
                                            ></button>
                                        </template>
                                    </div>
                                </div>

                                {{-- Panel Jam Analog + Timeline + Slider --}}
                                <div class="apb-time-panel">
                                    <div class="apb-panel-head">
                                        <span class="apb-panel-title">2. Pilih Jam Belajar</span>
                                        <span class="apb-duration-badge" x-text="'Durasi ' + duration + ' mnt'">Durasi {{ $sessionDuration }} mnt</span>
                                    </div>

                                    <div class="apb-clock-card">
                                        <svg class="apb-clock-face" viewBox="0 0 64 64" aria-hidden="true">
                                            <circle cx="32" cy="32" r="28" fill="#ffffff" stroke="#dfd3ec" stroke-width="2" />
                                            <line x1="32" y1="8" x2="32" y2="12" stroke="#b9a8ca" stroke-width="2" stroke-linecap="round" />
                                            <line x1="32" y1="52" x2="32" y2="56" stroke="#b9a8ca" stroke-width="2" stroke-linecap="round" />
                                            <line x1="8" y1="32" x2="12" y2="32" stroke="#b9a8ca" stroke-width="2" stroke-linecap="round" />
                                            <line x1="52" y1="32" x2="56" y2="32" stroke="#b9a8ca" stroke-width="2" stroke-linecap="round" />
                                            <circle cx="44" cy="11.2" r="1.2" fill="#d3c6e0" />
                                            <circle cx="52.8" cy="20" r="1.2" fill="#d3c6e0" />
                                            <circle cx="52.8" cy="44" r="1.2" fill="#d3c6e0" />
                                            <circle cx="44" cy="52.8" r="1.2" fill="#d3c6e0" />
                                            <circle cx="20" cy="52.8" r="1.2" fill="#d3c6e0" />
                                            <circle cx="11.2" cy="44" r="1.2" fill="#d3c6e0" />
                                            <circle cx="11.2" cy="20" r="1.2" fill="#d3c6e0" />
                                            <circle cx="20" cy="11.2" r="1.2" fill="#d3c6e0" />
                                            <path :d="clockArcPath()" fill="rgba(107, 35, 128, 0.22)" :opacity="selectedTime ? 1 : 0.45" />
                                            <g class="apb-clock-hand" :transform="'rotate(' + endDeg() + ' 32 32)'">
                                                <line x1="32" y1="32" x2="32" y2="14" stroke="#459d2d" stroke-width="2" stroke-linecap="round" stroke-dasharray="2.5 2.5" :opacity="selectedTime ? 0.9 : 0.35" />
                                            </g>
                                            <g class="apb-clock-hand" :transform="'rotate(' + minHandDeg() + ' 32 32)'">
                                                <line x1="32" y1="32" x2="32" y2="12" stroke="#8f3aa8" stroke-width="2" stroke-linecap="round" :opacity="selectedTime ? 0.85 : 0.35" />
                                            </g>
                                            <g class="apb-clock-hand" :transform="'rotate(' + startDeg() + ' 32 32)'">
                                                <line x1="32" y1="32" x2="32" y2="18" stroke="#6b2380" stroke-width="3" stroke-linecap="round" :opacity="selectedTime ? 1 : 0.5" />
                                            </g>
                                            <circle cx="32" cy="32" r="3" fill="#6b2380" />
                                        </svg>

                                        <div class="apb-clock-info">
                                            <div class="apb-clock-top">
                                                <span class="apb-clock-range" :class="!selectedTime ? 'is-empty' : ''" x-text="selectedTime ? (fmtTime(selectedTime) + ' – ' + fmtTime(calcEnd(selectedTime)) + ' WIB') : 'Pilih atau geser jam'"></span>
                                                <span class="apb-clock-period-tag" x-text="periodLabel(activeMinutes())"></span>
                                            </div>

                                            <div class="apb-ruler-wrap" aria-hidden="true">
                                                <div class="apb-ruler-track">
                                                    <span
                                                        class="apb-ruler-fill"
                                                        :style="'left:' + rulerLeft() + ';width:' + rulerWidth() + ';opacity:' + (selectedTime ? '1' : '0.35')"
                                                    ></span>
                                                </div>
                                                <div class="apb-ruler-labels">
                                                    <span>08.00</span>
                                                    <span>12.00</span>
                                                    <span>16.00</span>
                                                    <span>20.00</span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <div x-ref="timelineBox" class="apb-timeline-list" role="listbox" aria-label="Daftar jam belajar">
                                        <template x-for="slot in timeSlots" :key="slot.t">
                                            <button
                                                type="button"
                                                role="option"
                                                :data-slot="slot.t"
                                                :disabled="isSlotPast(slot.t)"
                                                :aria-selected="(selectedTime === slot.t).toString()"
                                                @click="pickSlot(slot.t)"
                                                :class="{
                                                    'is-selected': selectedTime === slot.t,
                                                    'is-disabled': isSlotPast(slot.t)
                                                }"
                                                class="apb-tl-row"
                                            >
                                                <span class="apb-tl-left">
                                                    <span class="apb-tl-dot" aria-hidden="true"></span>
                                                    <span class="apb-tl-start" x-text="fmtTime(slot.t)"></span>
                                                    <span class="apb-tl-end" x-text="'→ ' + fmtTime(calcEnd(slot.t)) + ' WIB'"></span>
                                                </span>
                                                <span class="apb-tl-tag" x-text="selectedTime === slot.t ? 'Dipilih ✓' : (isSlotPast(slot.t) ? 'Lewat' : slot.period)"></span>
                                            </button>
                                        </template>
                                    </div>

                                    <div class="apb-slider-box">
                                        <div class="apb-slider-head">
                                            <span class="apb-slider-label">Geser jam per 15 menit</span>
                                            <span x-show="isCustomTime()" x-cloak class="apb-slider-badge">Jam khusus</span>
                                        </div>
                                        <div class="apb-slider-row">
                                            <button
                                                type="button"
                                                aria-label="Kurangi 15 menit"
                                                :disabled="Number(sliderMinutes) <= 480"
                                                @click="stepMinutes(-15)"
                                                class="apb-step-btn"
                                            >
                                                &minus;
                                            </button>
                                            <input
                                                type="range"
                                                min="480"
                                                max="1170"
                                                step="15"
                                                aria-label="Geser jam mulai belajar"
                                                x-model="sliderMinutes"
                                                @input="onSliderChange()"
                                                @change="onSliderChange()"
                                                :style="sliderTrackStyle()"
                                                class="apb-range"
                                            >
                                            <button
                                                type="button"
                                                aria-label="Tambah 15 menit"
                                                :disabled="Number(sliderMinutes) >= 1170"
                                                @click="stepMinutes(15)"
                                                class="apb-step-btn"
                                            >
                                                +
                                            </button>
                                        </div>
                                    </div>

                                    <div x-show="isSelectedTimePast()" x-cloak class="apb-sched-warn">
                                        Jam itu udah lewat buat hari ini. Geser ke jam berikutnya atau pilih tanggal besok.
                                    </div>

                                    <div x-show="isOverClosing()" x-cloak class="apb-sched-warn">
                                        Sesi reguler ini selesai lewat jam tutup cabang 20.00 WIB. Pilih jam lebih awal biar aman.
                                    </div>

                                    <p class="apb-sched-hint">
                                        @if ($isRegulerMode)
                                            Layanan cabang Senin&ndash;Sabtu, 08.00&ndash;20.00 WIB. Jadwal mingguan ngikut kelas reguler di atas.
                                        @else
                                            Jarum ungu nunjukin jam mulai mentor ngajar, garis hijau putus-putus jam selesai.
                                        @endif
                                    </p>
                                </div>
                            </div>
                        </div>

                        @error('scheduled_at')
                            <p class="text-sm font-medium text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="grid grid-cols-1 gap-4 border-t border-muted-border pt-5 @auth sm:grid-cols-2 @endauth">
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
                                    'text-persada-green-ink' => $this->affiliateFeedback['valid'],
                                    'text-rose-600' => ! $this->affiliateFeedback['valid'],
                                ])>
                                    {{ $this->affiliateFeedback['message'] }}
                                </p>
                            @endif
                            @error('affiliate_code')
                                <p class="mt-1 text-sm font-medium text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        @auth
                            <div>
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
                </div>
            </section>
        </div>

        <aside style="--enter-i: 3" class="aqila-enter space-y-4 lg:sticky lg:top-24">
            <div class="overflow-hidden rounded-2xl border border-deep-violet/25 bg-white shadow-md shadow-deep-violet/10">
                <div class="h-1.5 w-full bg-deep-violet"></div>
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
                                wire:target="selectPackage,clearSelectedPackage,syncCatalogFilter,classType,gradeLevel,packageId,mentorId,studentLat,studentLng,setCoordinates,applyGoogleMapsLink"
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
                                    <div class="text-xs font-bold uppercase tracking-wide text-amber-800">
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