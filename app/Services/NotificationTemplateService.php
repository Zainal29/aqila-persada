<?php

namespace App\Services;

use App\Enums\InvoiceStatus;
use App\Mail\TemplateNotificationMail;
use App\Models\Invoice;
use App\Models\ManualTransferProof;
use App\Models\NotificationTemplate;
use App\Models\Order;
use App\Models\Package;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Throwable;

class NotificationTemplateService
{
    public const INVOICE_CREATED_EMAIL = 'invoice_created_email';

    public const INVOICE_CREATED_WA = 'invoice_created_wa';

    public const INVOICE_PAID_EMAIL = 'invoice_paid_email';

    public const INVOICE_PAID_WA = 'invoice_paid_wa';

    public const INVOICE_EXPIRED_EMAIL = 'invoice_expired_email';

    public const INVOICE_EXPIRED_WA = 'invoice_expired_wa';

    public const MANUAL_PROOF_UNDERPAID_EMAIL = 'manual_proof_underpaid_email';

    public const MANUAL_PROOF_UNDERPAID_WA = 'manual_proof_underpaid_wa';

    public const MANUAL_PROOF_REJECTED_EMAIL = 'manual_proof_rejected_email';

    public const MANUAL_PROOF_REJECTED_WA = 'manual_proof_rejected_wa';

    /**
     * @param  array<string, scalar|\Stringable|null>  $variables
     * @return array{code: string, channel: string, subject: string|null, body: string}|null
     */
    public function render(string $code, array $variables = [], ?string $expectedChannel = null): ?array
    {
        $query = NotificationTemplate::query()
            ->where('code', $code)
            ->where('is_active', true);

        if ($expectedChannel !== null) {
            $query->where('channel', $expectedChannel);
        }

        $template = $query->first();

        if (! $template instanceof NotificationTemplate) {
            return null;
        }

        $subject = $template->subject !== null
            ? $this->replacePlaceholders($template->subject, $variables)
            : null;

        return [
            'code' => $template->code,
            'channel' => $template->channel,
            'subject' => $subject,
            'body' => $this->replacePlaceholders($template->body, $variables),
        ];
    }

    /**
     * @param  array<string, scalar|\Stringable|null>  $variables
     */
    public function buildWhatsAppUrl(string $phoneWa, string $code, array $variables = []): ?string
    {
        $normalizedPhone = $this->normalizeIndonesianPhone($phoneWa);

        if ($normalizedPhone === null) {
            return null;
        }

        $rendered = $this->render($code, $variables, 'whatsapp');

        if ($rendered === null) {
            return null;
        }

        return 'https://wa.me/'.$normalizedPhone.'?text='.rawurlencode($rendered['body']);
    }

    public function buildInvoiceWhatsAppUrl(string $code, Invoice $invoice): ?string
    {
        $invoice->loadMissing(['student', 'order.package']);
        $student = $invoice->student;

        if (! $student instanceof User || $student->phone_wa === null || trim($student->phone_wa) === '') {
            return null;
        }

        return $this->buildWhatsAppUrl($student->phone_wa, $code, $this->invoiceVariables($invoice));
    }

    public function buildInvoiceWhatsAppUrlForStatus(Invoice $invoice): ?string
    {
        $code = match ($invoice->status) {
            InvoiceStatus::Paid => self::INVOICE_PAID_WA,
            InvoiceStatus::Expired => self::INVOICE_EXPIRED_WA,
            InvoiceStatus::Pending, InvoiceStatus::WaitingVerification => self::INVOICE_CREATED_WA,
        };

        return $this->buildInvoiceWhatsAppUrl($code, $invoice);
    }

    public function buildManualProofWhatsAppUrl(string $code, ManualTransferProof $proof): ?string
    {
        $proof->load(['invoice.student', 'invoice.order.package']);
        $invoice = $proof->invoice;

        if (! $invoice instanceof Invoice) {
            return null;
        }

        $student = $invoice->student;

        if (! $student instanceof User || $student->phone_wa === null || trim($student->phone_wa) === '') {
            return null;
        }

        return $this->buildWhatsAppUrl($student->phone_wa, $code, $this->manualProofVariables($proof));
    }

    public function buildManualProofWhatsAppUrlForStatus(ManualTransferProof $proof): ?string
    {
        $code = match ($proof->status) {
            'underpaid' => self::MANUAL_PROOF_UNDERPAID_WA,
            'rejected' => self::MANUAL_PROOF_REJECTED_WA,
            default => null,
        };

        if ($code === null) {
            $proof->load(['invoice.student', 'invoice.order.package']);

            return $proof->invoice instanceof Invoice
                ? $this->buildInvoiceWhatsAppUrlForStatus($proof->invoice)
                : null;
        }

        return $this->buildManualProofWhatsAppUrl($code, $proof);
    }

    /**
     * @param  array<string, scalar|\Stringable|null>  $variables
     */
    public function sendEmail(string $code, string $toEmail, array $variables = []): bool
    {
        $normalizedEmail = trim($toEmail);

        if (filter_var($normalizedEmail, FILTER_VALIDATE_EMAIL) === false) {
            return false;
        }

        $rendered = $this->render($code, $variables, 'email');

        if ($rendered === null) {
            return false;
        }

        $subject = trim($rendered['subject'] ?? '');

        if ($subject === '') {
            $subject = (string) config('app.name', 'Aqila Persada');
        }

        Mail::to($normalizedEmail)->queue(
            new TemplateNotificationMail($subject, $rendered['body'])
        );

        return true;
    }

    public function sendInvoiceEmail(string $code, Invoice $invoice): bool
    {
        $invoice->loadMissing(['student', 'order.package']);
        $student = $invoice->student;

        if (! $student instanceof User || trim($student->email) === '') {
            return false;
        }

        try {
            return $this->sendEmail($code, $student->email, $this->invoiceVariables($invoice));
        } catch (Throwable $exception) {
            Log::warning('Gagal memasukkan email notifikasi tagihan ke antrean.', [
                'template_code' => $code,
                'invoice_id' => $invoice->id,
                'invoice_number' => $invoice->invoice_number,
                'error' => $exception->getMessage(),
            ]);

            return false;
        }
    }

    public function sendManualProofEmail(string $code, ManualTransferProof $proof): bool
    {
        $proof->load(['invoice.student', 'invoice.order.package']);
        $invoice = $proof->invoice;

        if (! $invoice instanceof Invoice) {
            return false;
        }

        $student = $invoice->student;

        if (! $student instanceof User || trim($student->email) === '') {
            return false;
        }

        try {
            return $this->sendEmail($code, $student->email, $this->manualProofVariables($proof));
        } catch (Throwable $exception) {
            Log::warning('Gagal memasukkan email notifikasi verifikasi transfer manual ke antrean.', [
                'template_code' => $code,
                'proof_id' => $proof->id,
                'invoice_id' => $invoice->id,
                'invoice_number' => $invoice->invoice_number,
                'error' => $exception->getMessage(),
            ]);

            return false;
        }
    }

    /**
     * @return array{
     *     nama: string,
     *     invoice_number: string,
     *     order_code: string,
     *     package_name: string,
     *     nominal: string,
     *     deadline: string,
     *     payment_url: string,
     * }
     */
    public function invoiceVariables(Invoice $invoice): array
    {
        $invoice->loadMissing(['student', 'order.package']);
        $student = $invoice->student;
        $order = $invoice->order;
        $package = $order instanceof Order ? $order->package : null;

        return [
            'nama' => $student instanceof User ? $student->name : '-',
            'invoice_number' => $invoice->invoice_number,
            'order_code' => $order instanceof Order ? $order->order_code : '-',
            'package_name' => $package instanceof Package ? $package->name : '-',
            'nominal' => 'Rp '.number_format((float) $invoice->amount, 2, ',', '.'),
            'deadline' => $invoice->payment_deadline_at->copy()->setTimezone('Asia/Jakarta')->translatedFormat('d M Y, H:i').' WIB',
            'payment_url' => route('payment.show', $invoice),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function manualProofVariables(ManualTransferProof $proof): array
    {
        $proof->load(['invoice.student', 'invoice.order.package']);
        $invoice = $proof->invoice;

        if (! $invoice instanceof Invoice) {
            return [];
        }

        $verifiedSum = (float) ManualTransferProof::query()
            ->where('invoice_id', $invoice->id)
            ->whereIn('status', ['approved', 'underpaid'])
            ->sum('verified_amount');

        $remainingAmount = max(0.0, round((float) $invoice->amount - round($verifiedSum, 2), 2));
        $adminNote = trim($proof->admin_note ?? '');

        return [
            ...$this->invoiceVariables($invoice),
            'claimed_amount' => 'Rp '.number_format((float) $proof->claimed_amount, 2, ',', '.'),
            'verified_amount' => $proof->verified_amount !== null
                ? 'Rp '.number_format((float) $proof->verified_amount, 2, ',', '.')
                : '-',
            'remaining_amount' => 'Rp '.number_format($remainingAmount, 2, ',', '.'),
            'admin_note' => $adminNote !== '' ? $adminNote : '-',
        ];
    }

    /**
     * @param  array<string, scalar|\Stringable|null>  $variables
     */
    private function replacePlaceholders(string $template, array $variables): string
    {
        return (string) preg_replace_callback(
            '/\{\{\s*([a-zA-Z0-9_.-]+)\s*\}\}|\{([a-zA-Z0-9_.-]+)\}/',
            static function (array $matches) use ($variables): string {
                $key = $matches[1] !== '' ? $matches[1] : $matches[2];

                if (! array_key_exists($key, $variables) || $variables[$key] === null) {
                    return $matches[0];
                }

                $value = $variables[$key];

                if (is_bool($value)) {
                    return $value ? '1' : '0';
                }

                return (string) $value;
            },
            $template,
        );
    }

    private function normalizeIndonesianPhone(string $phone): ?string
    {
        try {
            return BookingService::normalizeIndonesianPhone($phone);
        } catch (ValidationException) {
            return null;
        }
    }
}
