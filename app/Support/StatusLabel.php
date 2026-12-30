<?php

namespace App\Support;

use BackedEnum;

class StatusLabel
{
    public static function for(string $domain, BackedEnum|string|null $status): string
    {
        return match ($domain) {
            'classSession', 'class_session' => self::classSession($status),
            'mentorResponse', 'mentor_response' => self::mentorResponse($status),
            'order' => self::order($status),
            'invoice' => self::invoice($status),
            'paymentProof', 'payment_proof' => self::paymentProof($status),
            'mentorProfile', 'mentor_profile' => self::mentorProfile($status),
            'affiliate' => self::affiliate($status),
            'commission' => self::commission($status),
            'complaint' => self::complaint($status),
            'branch' => self::branch($status),
            'branchClass', 'branch_class' => self::branchClass($status),
            'payout' => self::payout($status),
            'classType', 'class_type' => self::classType($status),
            default => self::fallback(self::normalize($status)),
        };
    }

    /**
     * @return 'success'|'warning'|'danger'|'info'|'violet'|'neutral'
     */
    public static function tone(string $domain, BackedEnum|string|null $status): string
    {
        $raw = self::normalize($status);

        return match ($domain) {
            'classSession', 'class_session' => match ($raw) {
                'completed' => 'success',
                'departing', 'arrived', 'ongoing' => 'violet',
                'scheduled' => 'info',
                'rescheduled' => 'warning',
                'cancelled', 'canceled', 'no_show', 'missed' => 'danger',
                default => 'neutral',
            },
            'mentorResponse', 'mentor_response' => match ($raw) {
                'accepted' => 'success',
                'pending' => 'warning',
                'rejected', 'declined', 'timeout' => 'danger',
                default => 'neutral',
            },
            'order' => match ($raw) {
                'active', 'paid', 'completed' => 'success',
                'waiting_verification' => 'info',
                'awaiting_payment', 'pending', 'pending_payment' => 'warning',
                'cancelled', 'canceled', 'expired' => 'danger',
                default => 'neutral',
            },
            'invoice' => match ($raw) {
                'paid' => 'success',
                'waiting_verification', 'under_review' => 'info',
                'unpaid', 'pending' => 'warning',
                'expired', 'cancelled', 'canceled' => 'danger',
                default => 'neutral',
            },
            'paymentProof', 'payment_proof' => match ($raw) {
                'approved' => 'success',
                'pending' => 'info',
                'underpaid' => 'warning',
                'rejected', 'superseded' => 'danger',
                default => 'neutral',
            },
            'mentorProfile', 'mentor_profile', 'affiliate', 'branch', 'branchClass', 'branch_class' => match ($raw) {
                'approved' => 'success',
                'survey' => 'info',
                'pending' => 'warning',
                'rejected', 'blocked', 'revoked' => 'danger',
                default => 'neutral',
            },
            'commission' => match ($raw) {
                'paid' => 'success',
                'eligible' => 'info',
                'pending' => 'warning',
                'cancelled', 'canceled' => 'danger',
                default => 'neutral',
            },
            'complaint' => match ($raw) {
                'resolved' => 'success',
                'pending', 'reviewing', 'in_review' => 'warning',
                'open', 'rejected' => 'danger',
                default => 'neutral',
            },
            'payout' => match ($raw) {
                'paid' => 'success',
                'pending' => 'info',
                'held', 'hold' => 'warning',
                'cancelled', 'canceled' => 'danger',
                default => 'neutral',
            },
            default => 'neutral',
        };
    }

    public static function classSession(BackedEnum|string|null $status): string
    {
        $raw = self::normalize($status);

        return match ($raw) {
            'scheduled' => 'Terjadwal',
            'rescheduled' => 'Dijadwalkan Ulang',
            'departing' => 'Berangkat',
            'arrived' => 'Tiba',
            'ongoing' => 'Berlangsung',
            'completed' => 'Selesai',
            'cancelled', 'canceled' => 'Dibatalkan',
            'no_show' => 'Tidak Hadir',
            'missed' => 'Terlewat',
            default => self::fallback($raw),
        };
    }

    public static function mentorResponse(BackedEnum|string|null $response): string
    {
        $raw = self::normalize($response);

        return match ($raw) {
            'pending' => 'Menunggu',
            'accepted' => 'Diterima',
            'rejected', 'declined' => 'Ditolak',
            'timeout' => 'Lewat Batas',
            default => self::fallback($raw),
        };
    }

    public static function order(BackedEnum|string|null $status): string
    {
        $raw = self::normalize($status);

        return match ($raw) {
            'awaiting_payment', 'pending', 'pending_payment' => 'Menunggu Pembayaran',
            'waiting_verification' => 'Menunggu Verifikasi',
            'active', 'paid' => 'Aktif',
            'completed' => 'Selesai',
            'cancelled', 'canceled' => 'Dibatalkan',
            'expired' => 'Kedaluwarsa',
            default => self::fallback($raw),
        };
    }

    public static function invoice(BackedEnum|string|null $status): string
    {
        $raw = self::normalize($status);

        return match ($raw) {
            'unpaid', 'pending' => 'Menunggu Pembayaran',
            'waiting_verification', 'under_review' => 'Menunggu Verifikasi',
            'paid' => 'Lunas',
            'expired' => 'Kedaluwarsa',
            'cancelled', 'canceled' => 'Dibatalkan',
            default => self::fallback($raw),
        };
    }

    public static function paymentProof(BackedEnum|string|null $status): string
    {
        $raw = self::normalize($status);

        return match ($raw) {
            'pending' => 'Menunggu Pemeriksaan',
            'approved' => 'Disetujui Lunas',
            'underpaid' => 'Kurang Bayar',
            'rejected' => 'Ditolak',
            'superseded' => 'Ditutup Otomatis',
            default => self::fallback($raw),
        };
    }

    public static function mentorProfile(BackedEnum|string|null $status): string
    {
        $raw = self::normalize($status);

        return match ($raw) {
            'pending' => 'Menunggu',
            'approved' => 'Disetujui',
            'rejected' => 'Ditolak',
            default => self::fallback($raw),
        };
    }

    public static function affiliate(BackedEnum|string|null $status): string
    {
        $raw = self::normalize($status);

        return match ($raw) {
            'pending' => 'Menunggu',
            'approved' => 'Disetujui',
            'rejected' => 'Ditolak',
            'blocked' => 'Diblokir',
            default => self::fallback($raw),
        };
    }

    public static function commission(BackedEnum|string|null $status): string
    {
        $raw = self::normalize($status);

        return match ($raw) {
            'pending' => 'Menunggu',
            'eligible' => 'Siap Cair',
            'paid' => 'Dibayar',
            'cancelled', 'canceled' => 'Dibatalkan',
            default => self::fallback($raw),
        };
    }

    public static function complaint(BackedEnum|string|null $status): string
    {
        $raw = self::normalize($status);

        return match ($raw) {
            'open' => 'Baru',
            'pending' => 'Menunggu',
            'reviewing', 'in_review' => 'Ditinjau',
            'resolved' => 'Selesai',
            'closed' => 'Ditutup',
            'rejected' => 'Ditolak',
            default => self::fallback($raw),
        };
    }

    public static function branch(BackedEnum|string|null $status): string
    {
        $raw = self::normalize($status);

        return match ($raw) {
            'pending' => 'Menunggu',
            'survey' => 'Survei',
            'approved' => 'Disetujui',
            'rejected' => 'Ditolak',
            'revoked' => 'Dicabut',
            'closed' => 'Ditutup',
            default => self::fallback($raw),
        };
    }

    public static function branchClass(BackedEnum|string|null $status): string
    {
        $raw = self::normalize($status);

        return match ($raw) {
            'pending' => 'Menunggu',
            'approved' => 'Disetujui',
            'rejected' => 'Ditolak',
            'closed' => 'Ditutup',
            default => self::fallback($raw),
        };
    }

    public static function payout(BackedEnum|string|null $status): string
    {
        $raw = self::normalize($status);

        return match ($raw) {
            'pending' => 'Menunggu',
            'held', 'hold' => 'Ditahan',
            'paid' => 'Dibayar',
            'cancelled', 'canceled' => 'Dibatalkan',
            default => self::fallback($raw),
        };
    }

    public static function classType(BackedEnum|string|null $type): string
    {
        $raw = self::normalize($type);

        return match ($raw) {
            'reguler', 'regular' => 'Reguler',
            'privat', 'private' => 'Privat',
            'both', 'keduanya' => 'Keduanya',
            default => self::fallback($raw),
        };
    }

    public static function settingGroup(BackedEnum|string|null $group): string
    {
        $raw = self::normalize($group);

        return match ($raw) {
            'distance' => 'Jarak',
            'payment' => 'Pembayaran',
            'session' => 'Sesi',
            'finance' => 'Keuangan',
            'commission' => 'Komisi',
            'contact' => 'Kontak',
            default => self::fallback($raw),
        };
    }

    public static function subjectType(?string $class): string
    {
        if ($class === null || trim($class) === '') {
            return '-';
        }

        $base = class_basename($class);

        return match ($base) {
            'User' => 'Pengguna',
            'Order' => 'Pesanan',
            'Invoice' => 'Tagihan',
            'ManualTransferProof' => 'Bukti Transfer',
            'ClassSession' => 'Sesi Kelas',
            'SessionTracking' => 'Pelacakan Sesi',
            'ProgressReport' => 'Rapor',
            'MentorProfile' => 'Profil Mentor',
            'MentorPayout' => 'Pencairan Mentor',
            'Branch' => 'Cabang',
            'BranchClass' => 'Kelas Cabang',
            'Affiliate' => 'Afiliator',
            'AffiliateCommission' => 'Komisi Afiliasi',
            'Complaint' => 'Keluhan',
            'Package' => 'Paket',
            'Material' => 'Materi',
            'Post' => 'Artikel',
            'Announcement' => 'Pengumuman',
            'FaqTestimonial' => 'FAQ & Testimoni',
            'NotificationTemplate' => 'Templat Notifikasi',
            'Setting' => 'Pengaturan',
            'ActivityLog' => 'Log Aktivitas',
            default => $base,
        };
    }

    private static function normalize(BackedEnum|string|null $value): string
    {
        if ($value instanceof BackedEnum) {
            return strtolower(trim((string) $value->value));
        }

        if (is_string($value)) {
            return strtolower(trim($value));
        }

        return '';
    }

    private static function fallback(string $raw): string
    {
        if ($raw === '') {
            return '-';
        }

        return ucfirst(str_replace('_', ' ', $raw));
    }
}
