<?php
namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable;
    protected $fillable = ['name','email','password','role','roles','phone','is_active'];
    protected $hidden = ['password','remember_token'];
    protected function casts(): array { return ['password'=>'hashed','roles'=>'array','is_active'=>'boolean','email_verified_at'=>'datetime']; }

    const ROLES = [
        'owner'=>'Owner','admin'=>'Admin','penari'=>'Tim Penari','konten'=>'Tim Konten',
        'accounting'=>'Accounting','fotografer'=>'Fotografer','videografer'=>'Videografer',
        'editor_foto'=>'Editor Foto','editor_video'=>'Editor Video','asisten'=>'Asisten'
    ];
    const ACCESS = [
        'owner'=>['*'],'admin'=>['*'],
        'penari'=>['schedule','payment_read','receipt_read'],
        'konten'=>['schedule','payment_read','receipt_read','editor'],
        'accounting'=>[],
        'editor_foto'=>['editor'],'editor_video'=>['editor'],
        'fotografer'=>['schedule'],'videografer'=>['schedule'],'asisten'=>['schedule'],
    ];
    public function getRolesAttribute($value): array {
        $roles=$value ? json_decode($value,true) : [];
        return is_array($roles)&&count($roles) ? $roles : (isset($this->attributes['role']) ? [$this->attributes['role']] : []);
    }
    public function hasRole(string $role): bool { return in_array($role,$this->roles,true); }
    public function canAccess(string $module): bool {
        foreach($this->roles as $role) {
            $a=self::ACCESS[$role]??[];
            if(in_array('*',$a,true)||in_array($module,$a,true)) return true;
        }
        return false;
    }
    public function isEditor(): bool { return $this->hasRole('konten') || $this->hasRole('editor_foto') || $this->hasRole('editor_video'); }
    public function isAdmin(): bool { return $this->hasRole('owner') || $this->hasRole('admin'); }
    public function getRoleLabelAttribute(): string {
        return collect($this->roles)->map(fn($r)=>self::ROLES[$r]??$r)->join(' + ');
    }
    public function assignments() { return $this->hasMany(InvoiceTeam::class); }
}
