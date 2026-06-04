<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Concerns\HasVersion7Uuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Passkeys\Contracts\PasskeyUser;
use Laravel\Passkeys\PasskeyAuthenticatable;

class User extends Authenticatable implements PasskeyUser
{
    use HasFactory;
    use HasVersion7Uuids;
    use Notifiable;
    use PasskeyAuthenticatable;

    protected $fillable = ["username", "email", "role"];

    protected function casts(): array
    {
        return [
            "created_at" => "datetime",
            "updated_at" => "datetime",
        ];
    }

    public function channels(): BelongsToMany
    {
        return $this->belongsToMany(Channel::class)->withPivot([
            "id",
            "role",
            "created_at",
        ]);
    }

    public function videos(): HasMany
    {
        return $this->hasMany(Video::class);
    }

    public function ratings(): HasMany
    {
        return $this->hasMany(Rating::class);
    }

    public function views(): HasMany
    {
        return $this->hasMany(View::class);
    }

    public function isAdmin(): bool
    {
        return $this->role === "admin";
    }

    public function isUserSetUp(): bool
    {
        return $this->passkeys()->exists();
    }

    public function canUploadTo(Channel $channel): bool
    {
        if ($this->isAdmin()) {
            return true;
        }

        return $this->channels()
            ->where("channels.id", $channel->getKey())
            ->whereIn("channel_user.role", ["owner", "member"])
            ->exists();
    }

    public function canManageChannel(Channel $channel): bool
    {
        if ($this->isAdmin()) {
            return true;
        }

        return $this->channels()
            ->where("channels.id", $channel->getKey())
            ->where("channel_user.role", "owner")
            ->exists();
    }

    public function canEditVideo(Video $video): bool
    {
        if ($this->isAdmin()) {
            return true;
        }

        if ((string) $this->getKey() === (string) $video->user_id) {
            return true;
        }

        return $this->canManageChannel($video->channel);
    }

    protected function gravatarUrl(): Attribute
    {
        return Attribute::get(
            fn(): string => "https://gravatar.com/avatar/" .
                md5(strtolower(trim($this->email))),
        );
    }

    public function getPasskeyDisplayName(): string
    {
        return $this->username;
    }

    public function getPasskeyUsername(): string
    {
        return $this->email;
    }
}
