<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\NotificationTemplate;
use App\Models\Package;
use App\Models\Setting;

class LaunchReadinessService
{
    public const STATUS_PASSED = 'passed';

    public const STATUS_WARNING = 'warning';

    public const STATUS_FAILED = 'failed';

    /**
     * @return array{
     *     is_ready: bool,
     *     passed_count: int,
     *     warning_count: int,
     *     failed_count: int,
     *     sections: array{
     *         settings: list<array{key: string, label: string, status: string, status_label: string, detail: string}>,
     *         catalog: list<array{key: string, label: string, status: string, status_label: string, detail: string}>,
     *         integrations: list<array{key: string, label: string, status: string, status_label: string, detail: string}>,
     *         notifications: list<array{key: string, label: string, status: string, status_label: string, detail: string}>
     *     }
     * }
     */
    public function evaluate(): array
    {
        $settings = $this->checkRequiredSettings();
        $catalog = $this->checkCatalogAndCentralBranch();
        $integrations = $this->checkIntegrations();
        $notifications = $this->checkNotificationsAndEnvironment();

        $allItems = [...$settings, ...$catalog, ...$integrations, ...$notifications];
        $passed = 0;
        $warning = 0;
        $failed = 0;

        foreach ($allItems as $item) {
            if ($item['status'] === self::STATUS_PASSED) {
                $passed++;
            } elseif ($item['status'] === self::STATUS_WARNING) {
                $warning++;
            } else {
                $failed++;
            }
        }

        return [
            'is_ready' => $failed === 0,
            'passed_count' => $passed,
            'warning_count' => $warning,
            'failed_count' => $failed,
            'sections' => [
                'settings' => $settings,
                'catalog' => $catalog,
                'integrations' => $integrations,
                'notifications' => $notifications,
            ],
        ];
    }

    /**
     * @return list<array{key: string, label: string, status: string, status_label: string, detail: string}>
     */
    private function checkRequiredSettings(): array
    {
        $rows = Setting::query()
            ->where('is_required_before_launch', true)
            ->orderBy('group')
            ->orderBy('key')
            ->get();

        if ($rows->isEmpty()) {
            return [
                $this->item(
                    'setting_empty',
                    'Parameter Wajib Sebelum Buka',
                    self::STATUS_FAILED,
                    'Belum ada baris settings dengan tanda wajib sebelum buka. Jalankan BimbelFoundationSeeder.',
                ),
            ];
        }

        $items = [];

        foreach ($rows as $row) {
            $rawKey = $row->getAttribute('key');
            $rawValue = $row->getAttribute('value');
            $rawType = $row->getAttribute('value_type');

            $key = is_string($rawKey) ? $rawKey : '';
            $value = is_string($rawValue) ? trim($rawValue) : '';
            $type = is_string($rawType) ? $rawType : 'string';

            $items[] = $this->evaluateSetting($key, $value, $type);
        }

        return $items;
    }

    /**
     * @return array{key: string, label: string, status: string, status_label: string, detail: string}
     */
    private function evaluateSetting(string $key, string $value, string $type): array
    {
        $label = $this->settingLabel($key);
        $itemKey = 'setting_'.preg_replace('/[^a-zA-Z0-9_]+/', '_', $key);

        if ($value === '') {
            return $this->item($itemKey, $label, self::STATUS_FAILED, "Nilai {$key} masih kosong.");
        }

        if ($type === 'int' && filter_var($value, FILTER_VALIDATE_INT) === false) {
            return $this->item($itemKey, $label, self::STATUS_FAILED, "Nilai {$key} harus berupa bilangan bulat.");
        }

        if ($type === 'float' && ! is_numeric($value)) {
            return $this->item($itemKey, $label, self::STATUS_FAILED, "Nilai {$key} harus berupa angka.");
        }

        if ($type === 'bool' && ! in_array(strtolower($value), ['1', '0', 'true', 'false', 'yes', 'no'], true)) {
            return $this->item($itemKey, $label, self::STATUS_FAILED, "Nilai {$key} harus berupa boolean.");
        }

        if ($type === 'json' && ! json_validate($value)) {
            return $this->item($itemKey, $label, self::STATUS_FAILED, "Nilai {$key} bukan JSON yang valid.");
        }

        if ($type === 'int' || $type === 'float') {
            $numeric = (float) $value;

            if ($numeric < 0) {
                return $this->item($itemKey, $label, self::STATUS_FAILED, "Nilai {$key} tidak boleh negatif.");
            }

            if (in_array($key, ['distance_correction_factor', 'payment_deadline_hours', 'max_open_invoices_per_account'], true) && $numeric <= 0) {
                return $this->item($itemKey, $label, self::STATUS_FAILED, "Nilai {$key} harus lebih besar dari 0.");
            }

            if ($key === 'duration_warning_percent' && ($numeric < 1 || $numeric > 100)) {
                return $this->item($itemKey, $label, self::STATUS_FAILED, 'Persentase peringatan durasi harus antara 1 sampai 100.');
            }

            if (str_ends_with($key, '_percent') && $numeric > 100) {
                return $this->item($itemKey, $label, self::STATUS_FAILED, "Nilai {$key} tidak boleh melebihi 100%.");
            }

            if (in_array($key, ['distance_rate_per_km', 'tax_percent', 'affiliate_commission_percent', 'branch_commission_percent'], true) && $numeric == 0.0) {
                return $this->item($itemKey, $label, self::STATUS_WARNING, "Saat ini bernilai {$value}. Pastikan memang sengaja 0 sebelum buka.");
            }
        }

        return $this->item($itemKey, $label, self::STATUS_PASSED, "Terisi ({$key}: {$value}).");
    }

    /**
     * @return list<array{key: string, label: string, status: string, status_label: string, detail: string}>
     */
    private function checkCatalogAndCentralBranch(): array
    {
        $centralBranches = Branch::query()
            ->where('is_central', true)
            ->where('status', 'approved')
            ->get(['name']);

        $centralItem = $centralBranches->isNotEmpty()
            ? $this->item(
                'catalog_central_branch',
                'Cabang Pusat Aktif',
                self::STATUS_PASSED,
                'Tersedia: '.$centralBranches->pluck('name')->implode(', ').'.',
            )
            : $this->item(
                'catalog_central_branch',
                'Cabang Pusat Aktif',
                self::STATUS_FAILED,
                'Belum ada cabang dengan status approved dan tanda cabang pusat.',
            );

        $activePackages = Package::query()
            ->where('is_active', true)
            ->count();

        $packageItem = $activePackages > 0
            ? $this->item(
                'catalog_active_packages',
                'Paket Belajar Aktif',
                self::STATUS_PASSED,
                "Tersedia {$activePackages} paket aktif.",
            )
            : $this->item(
                'catalog_active_packages',
                'Paket Belajar Aktif',
                self::STATUS_FAILED,
                'Belum ada paket belajar aktif yang dapat dipesan siswa.',
            );

        return [$centralItem, $packageItem];
    }

    /**
     * @return list<array{key: string, label: string, status: string, status_label: string, detail: string}>
     */
    private function checkIntegrations(): array
    {
        $secretKey = trim((string) config('services.xendit.secret_key', ''));
        $callbackToken = trim((string) config('services.xendit.callback_token', ''));
        $baseUrl = trim((string) config('services.xendit.base_url', ''));

        $items = [
            $secretKey !== ''
                ? $this->item('xendit_secret_key', 'Xendit Secret Key', self::STATUS_PASSED, 'Sudah dikonfigurasi (disembunyikan).')
                : $this->item('xendit_secret_key', 'Xendit Secret Key', self::STATUS_FAILED, 'XENDIT_SECRET_KEY belum diisi.'),
            $callbackToken !== ''
                ? $this->item('xendit_callback_token', 'Xendit Callback Token', self::STATUS_PASSED, 'Sudah dikonfigurasi (disembunyikan).')
                : $this->item('xendit_callback_token', 'Xendit Callback Token', self::STATUS_FAILED, 'XENDIT_CALLBACK_TOKEN belum diisi.'),
        ];

        if ($baseUrl === '' || filter_var($baseUrl, FILTER_VALIDATE_URL) === false) {
            $items[] = $this->item('xendit_base_url', 'Xendit Base URL', self::STATUS_FAILED, 'XENDIT_BASE_URL kosong atau tidak valid.');
        } elseif (! str_starts_with(strtolower($baseUrl), 'https://')) {
            $items[] = $this->item('xendit_base_url', 'Xendit Base URL', self::STATUS_WARNING, "Saat ini {$baseUrl}; gunakan HTTPS untuk produksi.");
        } else {
            $items[] = $this->item('xendit_base_url', 'Xendit Base URL', self::STATUS_PASSED, "Menggunakan {$baseUrl}.");
        }

        return $items;
    }

    /**
     * @return list<array{key: string, label: string, status: string, status_label: string, detail: string}>
     */
    private function checkNotificationsAndEnvironment(): array
    {
        $timezone = trim((string) config('app.timezone', ''));
        $mailer = trim((string) config('mail.default', ''));
        $fromAddress = trim((string) config('mail.from.address', ''));

        $items = [
            $timezone === 'Asia/Jakarta'
                ? $this->item('env_timezone', 'Zona Waktu Aplikasi', self::STATUS_PASSED, 'Menggunakan Asia/Jakarta (WIB).')
                : $this->item('env_timezone', 'Zona Waktu Aplikasi', self::STATUS_WARNING, "Saat ini {$timezone}; disarankan Asia/Jakarta (WIB)."),
            in_array($mailer, ['', 'log', 'array'], true)
                ? $this->item('env_mailer', 'Driver Email', self::STATUS_WARNING, "Driver saat ini '{$mailer}'; email belum terkirim ke penerima nyata.")
                : $this->item('env_mailer', 'Driver Email', self::STATUS_PASSED, "Menggunakan driver '{$mailer}'."),
            ($fromAddress === '' || $fromAddress === 'hello@example.com')
                ? $this->item('env_mail_from', 'Alamat Pengirim Email', self::STATUS_WARNING, "Masih menggunakan '{$fromAddress}'; ganti ke alamat resmi domain.")
                : $this->item('env_mail_from', 'Alamat Pengirim Email', self::STATUS_PASSED, "Menggunakan '{$fromAddress}'."),
        ];

        $requiredCodes = [
            NotificationTemplateService::INVOICE_CREATED_EMAIL => 'Email Tagihan Dibuat',
            NotificationTemplateService::INVOICE_CREATED_WA => 'WA Tagihan Dibuat',
            NotificationTemplateService::INVOICE_PAID_EMAIL => 'Email Tagihan Lunas',
            NotificationTemplateService::INVOICE_PAID_WA => 'WA Tagihan Lunas',
            NotificationTemplateService::INVOICE_EXPIRED_EMAIL => 'Email Tagihan Kedaluwarsa',
            NotificationTemplateService::INVOICE_EXPIRED_WA => 'WA Tagihan Kedaluwarsa',
            NotificationTemplateService::MANUAL_PROOF_UNDERPAID_EMAIL => 'Email Bukti Kurang Bayar',
            NotificationTemplateService::MANUAL_PROOF_UNDERPAID_WA => 'WA Bukti Kurang Bayar',
            NotificationTemplateService::MANUAL_PROOF_REJECTED_EMAIL => 'Email Bukti Ditolak',
            NotificationTemplateService::MANUAL_PROOF_REJECTED_WA => 'WA Bukti Ditolak',
        ];

        $templates = NotificationTemplate::query()
            ->whereIn('code', array_keys($requiredCodes))
            ->get()
            ->keyBy('code');

        foreach ($requiredCodes as $code => $label) {
            $template = $templates->get($code);

            if (! $template instanceof NotificationTemplate) {
                $items[] = $this->item("tpl_{$code}", "Template: {$label}", self::STATUS_WARNING, "Kode {$code} belum dibuat.");

                continue;
            }

            if (! $template->is_active) {
                $items[] = $this->item("tpl_{$code}", "Template: {$label}", self::STATUS_WARNING, "Kode {$code} belum aktif.");

                continue;
            }

            if ($template->channel === 'email' && trim((string) $template->subject) === '') {
                $items[] = $this->item("tpl_{$code}", "Template: {$label}", self::STATUS_WARNING, "Subjek email {$code} masih kosong.");

                continue;
            }

            if (trim($template->body) === '') {
                $items[] = $this->item("tpl_{$code}", "Template: {$label}", self::STATUS_WARNING, "Isi pesan {$code} masih kosong.");

                continue;
            }

            $items[] = $this->item("tpl_{$code}", "Template: {$label}", self::STATUS_PASSED, "Kode {$code} aktif dan terisi.");
        }

        return $items;
    }

    private function settingLabel(string $key): string
    {
        return match ($key) {
            'distance_correction_factor' => 'Faktor Koreksi Jarak',
            'distance_rate_per_km' => 'Tarif Jarak per km',
            'distance_free_radius_km' => 'Radius Gratis Jarak (km)',
            'payment_deadline_hours' => 'Batas Waktu Bayar (jam)',
            'max_open_invoices_per_account' => 'Maks. Tagihan Terbuka per Akun',
            'duration_warning_percent' => 'Peringatan Durasi Sesi (%)',
            'central_bank_account' => 'Rekening Bank Pusat',
            'tax_percent' => 'Persentase Pajak (%)',
            'affiliate_commission_percent' => 'Komisi Afiliator (%)',
            'branch_commission_percent' => 'Komisi Cabang (%)',
            default => $key,
        };
    }

    /**
     * @return array{key: string, label: string, status: string, status_label: string, detail: string}
     */
    private function item(string $key, string $label, string $status, string $detail): array
    {
        $statusLabel = match ($status) {
            self::STATUS_PASSED => 'Siap',
            self::STATUS_WARNING => 'Perlu Tinjauan',
            default => 'Wajib Dilengkapi',
        };

        return [
            'key' => $key,
            'label' => $label,
            'status' => $status,
            'status_label' => $statusLabel,
            'detail' => $detail,
        ];
    }
}
