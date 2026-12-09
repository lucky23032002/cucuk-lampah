<?php
namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable;
    protected $fillable = ['name','email','password','role','roles','phone','is_active'];
    protected $hidden = ['password','remember_token'];
    protected function casts(): array { return ['password'=>'hashed','roles'=>'array','is_active'=>'boolean','email_verified_at'=>'datetime','last_login_at'=>'datetime','last_seen_at'=>'datetime']; }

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
}
