<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class ApiKey extends Model
{
    public const PREFIX = 'rsv_';

    /** Scopes an integration key can hold. Application keys hold none. */
    public const SCOPES = [
        'tickets:read',
        'tickets:read-internal',
        'summary:read',
        'feedback:read',
        'tickets:write',
        'tickets:manage',
    ];

    protected $fillable = [
        'application_id',
        'scopes',
        'name',
        'key_hash',
        'key_prefix',
        'created_by',
        'last_used_at',
        'revoked_at',
    ];

    protected $hidden = [
        'key_hash',
    ];

    protected $casts = [
        'scopes' => 'array',
        'last_used_at' => 'datetime',
        'revoked_at' => 'datetime',
    ];

    /**
     * Create a key for the application. The plain key is returned only here and is never stored.
     *
     * @return array{0: ApiKey, 1: string}
     */
    public static function issue(Application $application, string $name, ?User $createdBy = null): array
    {
        $plain = self::PREFIX.Str::random(40);

        $key = $application->apiKeys()->create([
            'name' => $name,
            'key_hash' => self::hash($plain),
            'key_prefix' => substr($plain, 0, 12),
            'created_by' => $createdBy?->id,
        ]);

        return [$key, $plain];
    }

    /**
     * Create an integration key, not tied to one application. The plain key is returned only here.
     *
     * @param  list<string>  $scopes
     * @return array{0: ApiKey, 1: string}
     */
    public static function issueIntegration(string $name, array $scopes, ?User $createdBy = null): array
    {
        $plain = self::PREFIX.Str::random(40);

        $key = self::create([
            'application_id' => null,
            'scopes' => array_values(array_intersect(self::SCOPES, $scopes)),
            'name' => $name,
            'key_hash' => self::hash($plain),
            'key_prefix' => substr($plain, 0, 12),
            'created_by' => $createdBy?->id,
        ]);

        return [$key, $plain];
    }

    /**
     * The active key matching a plain key, if any.
     */
    public static function findActive(string $plain): ?self
    {
        return self::query()->active()->where('key_hash', self::hash($plain))->first();
    }

    public static function hash(string $plain): string
    {
        return hash('sha256', $plain);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNull('revoked_at');
    }

    public function isIntegration(): bool
    {
        return $this->application_id === null;
    }

    public function hasScope(string $scope): bool
    {
        return in_array($scope, $this->scopes ?? [], true);
    }

    public function isRevoked(): bool
    {
        return $this->revoked_at !== null;
    }

    public function revoke(): void
    {
        $this->update(['revoked_at' => now()]);
    }

    public function markUsed(): void
    {
        $this->forceFill(['last_used_at' => now()])->saveQuietly();
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(Application::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
