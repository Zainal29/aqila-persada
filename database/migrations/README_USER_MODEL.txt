Jangan timpa app/Models/User.php bawaan starter kit (karena berisi trait Passkeys/2FA).
Tambahkan secara manual ke app/Models/User.php:
1. Import:
   use Spatie\Permission\Traits\HasRoles;
   use Illuminate\Database\Eloquent\Relations\HasMany;
   use Illuminate\Database\Eloquent\Relations\HasOne;
2. Di dalam class User:
   use HasRoles;
3. Tambahkan ke $fillable:
   'phone_wa', 'unpaid_fail_count', 'blocked_at', 'blocked_reason', 'is_legacy_data'
4. Tambahkan ke casts():
   'blocked_at' => 'datetime',
   'is_legacy_data' => 'boolean',
5. Tambahkan relasi: socialAccounts(), mentorProfile(), affiliate(), studentOrders(), invoices(), isBlocked().
