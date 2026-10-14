<?php

namespace App\Models;

use Filament\Panel;
use Chatify\Facades\ChatifyMessenger;
use \DateTimeInterface;
use App\Support\HasAdvancedFilter;
use Carbon\Carbon;
use DB;
use Filament\Models\Contracts\FilamentUser;
use Hash;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Lab404\Impersonate\Models\Impersonate;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Laravel\Passport\Contracts\OAuthenticatable;
use Laravel\Passport\HasApiTokens;
use Laravel\Passport\RefreshToken;
use Laravel\Passport\Token;

class User extends Authenticatable implements FilamentUser, OAuthenticatable
{
    use HasApiTokens;
    use HasFactory;
    use HasAdvancedFilter;
    use SoftDeletes;
    use Notifiable;
    use Impersonate;

    public $table = 'users';

    /**
     * @var array<int, string>|null
     */
    protected ?array $permissionTitlesCache = null;

    public $orderable = [
        'id',
        'name',
        'email',
        'email_verified_at',
    ];

    public $filterable = [
        'id',
        'name',
        'email',
        'email_verified_at',
        'roles.title',
    ];

    protected $hidden = [
        'remember_token',
        'password',
    ];

    protected $fillable = [
        'name',
        'email',
        'password',
        'is_staff',
        'last_login_at',
        'last_login_ip',
    ];

    protected $dates = [
        'email_verified_at',
        'created_at',
        'updated_at',
        'deleted_at',
    ];

    public function getIsAdminAttribute()
    {
        return $this->roles()->where('title', 'Admin')->exists();
    }

    public function getIsStudentAttribute()
    {
        return $this->roles()->where('title', 'Student')->exists();
    }

    /**
     * @return bool
     */
    public function canImpersonate()
    {
        // For example
        return $this->is_admin == 1;
    }

    public function scopeAdmins()
    {
        return $this->whereHas('roles', fn($q) => $q->where('title', 'Admin'));
    }

    public function getEmailVerifiedAtAttribute($value)
    {
        return $value ? Carbon::createFromFormat('Y-m-d H:i:s', $value)->format(config('project.datetime_format')) : null;
    }

    public function setPasswordAttribute($input)
    {
        if ($input) {
            $this->attributes['password'] = Hash::needsRehash($input) ? Hash::make($input) : $input;
        }
    }

    public function roles()
    {
        return $this->belongsToMany(Role::class);
    }

    protected function serializeDate(DateTimeInterface $date)
    {
        return $date->format('Y-m-d H:i:s');
    }

    public function student()
    {
        return $this->hasOne(Student::class);
    }

    public function employee()
    {
        return $this->hasOne(Employee::class);
    }

    public function chat_message()
    {
        return DB::table('ch_messages')->where('to_id', $this->id)
            ->where('seen', 0)->get();
    }


    public function mcpAccess(): HasOne
    {
        return $this->hasOne(McpAccess::class);
    }

    public function hasMcpAccess(): bool
    {
        return (bool) $this->mcpAccess?->is_enabled;
    }

    /**
     * Revoke every OAuth access and refresh token issued to this user's AI clients.
     */
    public function revokeOAuthTokens(): void
    {
        $tokenIds = Token::query()->where('user_id', $this->id)->pluck('id');

        Token::query()->whereKey($tokenIds)->update(['revoked' => true]);
        RefreshToken::query()->whereIn('access_token_id', $tokenIds)->update(['revoked' => true]);
    }

    /**
     * Determine whether any of the user's roles grants the given permission title.
     */
    public function hasPermission(string $permission): bool
    {
        return in_array($permission, $this->permissionTitles(), true);
    }

    /**
     * @return array<int, string>
     */
    public function permissionTitles(): array
    {
        return $this->permissionTitlesCache ??= $this->roles()
            ->with('permissions:id,title')
            ->get()
            ->pluck('permissions')
            ->flatten()
            ->pluck('title')
            ->unique()
            ->values()
            ->all();
    }

    public function canAccessPanel(Panel $panel): bool
    {
        if ($panel->getId() === 'app') {
            return (bool) $this->is_super;
        } elseif ($panel->getId() === 'student') {
            return $this->student()->exists();
        }

        return false;
    }
}
