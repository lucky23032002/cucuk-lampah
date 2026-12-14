<?php
namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Validation\ValidationException;

class User extends Authenticatable
{
    use Notifiable;
    protected $fillable = ['name','email','password','role','roles','phone','bank_accounts','ewallets','is_active'];
    protected $hidden = ['password','remember_token'];
    protected function casts(): array { return ['password'=>'hashed','roles'=>'array','bank_accounts'=>'array','ewallets'=>'array','is_active'=>'boolean','email_verified_at'=>'datetime','last_login_at'=>'datetime','last_seen_at'=>'datetime']; }

    public const EWALLET_PROVIDERS = ['OVO', 'GoPay', 'ShopeePay', 'DANA', 'LinkAja'];
    public const BANK_SUGGESTIONS = ['BCA', 'BRI', 'BNI', 'Mandiri', 'BSI', 'CIMB Niaga', 'Bank Jatim', 'Permata', 'SeaBank', 'Jago'];

    const TEAM_ROLES = [
        'penari' => 'Tim Penari',
        'konten' => 'Tim Konten',
    ];
    const ROLES = [
        'owner' => 'Owner',
        'admin' => 'Admin',
        'penari' => 'Tim Penari',
        'konten' => 'Tim Konten',
    ];
    const ACCESS = [
        'owner'=>['*'],'admin'=>['*'],
        'penari'=>['schedule','booking_read','receipt_read'],
        'konten'=>['schedule','booking_read','receipt_read','editor'],
        'accounting'=>['schedule'],
        'editor_foto'=>['schedule','booking_read','receipt_read','editor'],'editor_video'=>['schedule','booking_read','receipt_read','editor'],
        'fotografer'=>['schedule','receipt_read'],'videografer'=>['schedule','receipt_read'],'asisten'=>['schedule','receipt_read'],
    ];
    public function getRolesAttribute($value): array {
        $roles=$value ? json_decode($value,true) : [];
        return is_array($roles)&&count($roles) ? $roles : (isset($this->attributes['role']) ? [$this->attributes['role']] : []);
    }
    public function hasRole(string $role): bool { return in_array($role,$this->roles,true); }
    public function canAccess(string $module): bool {
        if ($module === 'notifications') {
            return $this->isOwner();
        }
        foreach($this->roles as $role) {
            $a=self::ACCESS[$role]??[];
            if(in_array('*',$a,true)||in_array($module,$a,true)) return true;
        }
        return false;
    }
    public function isOwner(): bool { return $this->hasRole('owner'); }
    public function isEditor(): bool { return $this->hasRole('konten') || $this->hasRole('editor_foto') || $this->hasRole('editor_video'); }
    public function isAdmin(): bool { return $this->hasRole('owner') || $this->hasRole('admin'); }
    public function getRoleLabelAttribute(): string {
        return collect($this->roles)->map(fn($r)=>self::ROLES[$r]??$r)->join(' + ');
    }
    public function assignments() { return $this->hasMany(InvoiceTeam::class); }
    public function activityLogs() { return $this->hasMany(ActivityLog::class); }
    public function pushSubscriptions() { return $this->hasMany(PushSubscription::class); }

    public function isOnline(int $minutes = 5): bool
    {
        return $this->last_seen_at !== null && $this->last_seen_at->greaterThanOrEqualTo(now()->subMinutes($minutes));
    }

    public function getDeviceLabelAttribute(): string
    {
        return ActivityLog::deviceLabel($this->last_user_agent);
    }

    public function scopeCrew($query)
    {
        return $query->whereNotIn('role', ['owner', 'admin']);
    }

    public function scopeWithRole($query, string $role)
    {
        return $query->where(fn ($w) => $w->where('role', $role)->orWhereJsonContains('roles', $role));
    }

    public static function paymentAccountRules(): array
    {
        return [
            'bank_accounts' => ['nullable', 'array', 'max:10'],
            'bank_accounts.*.bank' => ['nullable', 'string', 'max:60'],
            'bank_accounts.*.number' => ['nullable', 'string', 'max:50'],
            'bank_accounts.*.holder' => ['nullable', 'string', 'max:120'],
            'ewallets' => ['nullable', 'array', 'max:10'],
            'ewallets.*.provider' => ['nullable', 'string', 'max:40'],
            'ewallets.*.custom_provider' => ['nullable', 'string', 'max:40'],
            'ewallets.*.number' => ['nullable', 'string', 'max:50'],
            'ewallets.*.holder' => ['nullable', 'string', 'max:120'],
        ];
    }

    public static function normalizePaymentAccounts(array $input): array
    {
        $banks = [];
        foreach (($input['bank_accounts'] ?? []) as $idx => $row) {
            if (!is_array($row)) {
                continue;
            }
            $bank = trim((string) ($row['bank'] ?? ''));
            $number = trim((string) ($row['number'] ?? ''));
            $holder = trim((string) ($row['holder'] ?? ''));

            if ($bank === '' && $number === '' && $holder === '') {
                continue;
            }
            if ($bank === '' || $number === '') {
                throw ValidationException::withMessages([
                    "bank_accounts.{$idx}.bank" => 'Nama bank dan nomor rekening harus diisi lengkap pada baris yang terisi.',
                ]);
            }

            $banks[] = [
                'bank' => $bank,
                'number' => $number,
                'holder' => $holder,
            ];
        }

        $ewallets = [];
        foreach (($input['ewallets'] ?? []) as $idx => $row) {
            if (!is_array($row)) {
                continue;
            }
            $rawProvider = trim((string) ($row['provider'] ?? ''));
            $custom = trim((string) ($row['custom_provider'] ?? ''));
            $provider = $rawProvider === 'Lainnya' ? $custom : $rawProvider;
            $number = trim((string) ($row['number'] ?? ''));
            $holder = trim((string) ($row['holder'] ?? ''));

            if ($number === '' && $holder === '' && $custom === '' && ($rawProvider === '' || $rawProvider === 'Lainnya')) {
                continue;
            }
            if ($number === '' && $holder === '' && in_array($rawProvider, self::EWALLET_PROVIDERS, true)) {
                continue;
            }
            if ($provider === '' || $number === '') {
                throw ValidationException::withMessages([
                    "ewallets.{$idx}.number" => 'Jenis e-wallet dan nomor tujuan harus diisi lengkap pada baris yang terisi.',
                ]);
            }

            $ewallets[] = [
                'provider' => $provider,
                'number' => $number,
                'holder' => $holder,
            ];
        }

        return [
            'bank_accounts' => array_values($banks),
            'ewallets' => array_values($ewallets),
        ];
    }

    public function getHasPaymentAccountsAttribute(): bool
    {
        return count($this->bank_accounts ?? []) > 0 || count($this->ewallets ?? []) > 0;
    }
}
