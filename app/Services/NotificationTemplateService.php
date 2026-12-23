<?php

namespace App\Services;

use App\Mail\TemplateNotificationMail;
use App\Models\NotificationTemplate;
use Illuminate\Support\Facades\Mail;

class NotificationTemplateService
{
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

        Mail::to($normalizedEmail)->send(
            new TemplateNotificationMail($subject, $rendered['body'])
        );

        return true;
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
        $digits = (string) preg_replace('/\D+/', '', $phone);

        if ($digits === '') {
            return null;
        }

        if (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        } elseif (str_starts_with($digits, '8')) {
            $digits = '62'.$digits;
        }

        if (preg_match('/^628\d{7,13}$/', $digits) !== 1) {
            return null;
        }

        return $digits;
    }
}
