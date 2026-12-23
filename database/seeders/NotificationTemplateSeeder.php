<?php

namespace Database\Seeders;

use App\Models\NotificationTemplate;
use App\Services\NotificationTemplateService;
use Illuminate\Database\Seeder;

class NotificationTemplateSeeder extends Seeder
{
    /**
     * Isi 10 template notifikasi default (idempoten dan tidak menimpa template yang sudah diubah admin).
     */
    public function run(): void
    {
        foreach ($this->templates() as $template) {
            NotificationTemplate::query()->firstOrCreate(
                ['code' => $template['code']],
                $template,
            );
        }
    }

    /**
     * @return list<array{code: string, channel: string, subject: string|null, body: string, is_active: bool}>
     */
    private function templates(): array
    {
        return [
            [
                'code' => NotificationTemplateService::INVOICE_CREATED_EMAIL,
                'channel' => 'email',
                'subject' => 'Tagihan {invoice_number} - {package_name}',
                'body' => "Halo {nama},\n\nPesanan Anda ({order_code}) untuk paket {package_name} telah dibuat.\nNomor Tagihan: {invoice_number}\nTotal Tagihan: {nominal}\nBatas Pembayaran: {deadline}\n\nSilakan selesaikan pembayaran melalui tautan berikut:\n{payment_url}\n\nTerima kasih,\nAqila Persada",
                'is_active' => true,
            ],
            [
                'code' => NotificationTemplateService::INVOICE_CREATED_WA,
                'channel' => 'whatsapp',
                'subject' => null,
                'body' => 'Halo {nama}, tagihan {invoice_number} untuk {package_name} ({order_code}) sebesar {nominal} telah dibuat. Batas bayar: {deadline}. Bayar di: {payment_url}',
                'is_active' => true,
            ],
            [
                'code' => NotificationTemplateService::INVOICE_PAID_EMAIL,
                'channel' => 'email',
                'subject' => 'Pembayaran Lunas {invoice_number} - {package_name}',
                'body' => "Halo {nama},\n\nPembayaran tagihan {invoice_number} untuk pesanan {order_code} ({package_name}) sebesar {nominal} telah kami terima dan berstatus lunas.\n\nDetail tagihan dan pesanan dapat dilihat di:\n{payment_url}\n\nTerima kasih,\nAqila Persada",
                'is_active' => true,
            ],
            [
                'code' => NotificationTemplateService::INVOICE_PAID_WA,
                'channel' => 'whatsapp',
                'subject' => null,
                'body' => 'Halo {nama}, pembayaran tagihan {invoice_number} untuk {package_name} ({order_code}) sebesar {nominal} sudah lunas. Detail: {payment_url}',
                'is_active' => true,
            ],
            [
                'code' => NotificationTemplateService::INVOICE_EXPIRED_EMAIL,
                'channel' => 'email',
                'subject' => 'Tagihan Kedaluwarsa {invoice_number}',
                'body' => "Halo {nama},\n\nTagihan {invoice_number} untuk pesanan {order_code} ({package_name}) sebesar {nominal} telah melewati batas pembayaran ({deadline}) dan berstatus kedaluwarsa.\n\nJika Anda masih ingin mendaftar, silakan buat pesanan baru melalui website Aqila Persada. Detail tagihan lama:\n{payment_url}\n\nTerima kasih,\nAqila Persada",
                'is_active' => true,
            ],
            [
                'code' => NotificationTemplateService::INVOICE_EXPIRED_WA,
                'channel' => 'whatsapp',
                'subject' => null,
                'body' => 'Halo {nama}, tagihan {invoice_number} untuk {package_name} ({order_code}) sebesar {nominal} sudah melewati batas waktu ({deadline}) dan kedaluwarsa. Info: {payment_url}',
                'is_active' => true,
            ],
            [
                'code' => NotificationTemplateService::MANUAL_PROOF_UNDERPAID_EMAIL,
                'channel' => 'email',
                'subject' => 'Bukti Transfer Kurang Bayar - {invoice_number}',
                'body' => "Halo {nama},\n\nBukti transfer untuk tagihan {invoice_number} ({order_code} - {package_name}) telah diperiksa dengan status kurang bayar.\nNominal Klaim: {claimed_amount}\nNominal Diterima: {verified_amount}\nSisa Tagihan: {remaining_amount}\nCatatan Admin: {admin_note}\nBatas Pembayaran Terbaru: {deadline}\n\nSilakan unggah bukti pelunasan sisa melalui tautan berikut:\n{payment_url}\n\nTerima kasih,\nAqila Persada",
                'is_active' => true,
            ],
            [
                'code' => NotificationTemplateService::MANUAL_PROOF_UNDERPAID_WA,
                'channel' => 'whatsapp',
                'subject' => null,
                'body' => 'Halo {nama}, bukti transfer tagihan {invoice_number} berstatus kurang bayar. Diterima: {verified_amount}, sisa: {remaining_amount}. Catatan: {admin_note}. Batas baru: {deadline}. Lanjutkan di: {payment_url}',
                'is_active' => true,
            ],
            [
                'code' => NotificationTemplateService::MANUAL_PROOF_REJECTED_EMAIL,
                'channel' => 'email',
                'subject' => 'Bukti Transfer Ditolak - {invoice_number}',
                'body' => "Halo {nama},\n\nBukti transfer untuk tagihan {invoice_number} ({order_code} - {package_name}) belum dapat kami verifikasi dan berstatus ditolak.\nNominal Klaim: {claimed_amount}\nCatatan Admin: {admin_note}\nBatas Pembayaran Terbaru: {deadline}\n\nSilakan unggah ulang bukti transfer yang jelas melalui tautan berikut:\n{payment_url}\n\nTerima kasih,\nAqila Persada",
                'is_active' => true,
            ],
            [
                'code' => NotificationTemplateService::MANUAL_PROOF_REJECTED_WA,
                'channel' => 'whatsapp',
                'subject' => null,
                'body' => 'Halo {nama}, bukti transfer tagihan {invoice_number} ditolak. Catatan: {admin_note}. Batas baru: {deadline}. Unggah ulang di: {payment_url}',
                'is_active' => true,
            ],
        ];
    }
}
