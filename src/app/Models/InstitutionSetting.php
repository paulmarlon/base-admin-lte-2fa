<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

class InstitutionSetting extends Model
{
    public const CACHE_KEY = 'institution_settings.current';

    public const LEGAL_IDENTIFIER_TYPES = [
        'license' => 'Licencia',
        'resolution' => 'Resolución',
        'nit' => 'NIT',
    ];

    protected $table = 'institution_settings';

    protected $fillable = [
        'name',
        'description',
        'legal_identifier',
        'legal_identifier_type',
        'address',
        'phone',
        'email',
        'website',
        'logo',
        'latitude',
        'longitude',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
        ];
    }

    public static function current(): ?self
    {
        $attributes = Cache::rememberForever(self::CACHE_KEY, function () {
            $model = static::query()->orderBy('id')->first();

            return $model?->getAttributes();
        });

        if (! is_array($attributes)) {
            Cache::forget(self::CACHE_KEY);

            $model = static::query()->orderBy('id')->first();

            if (! $model) {
                return null;
            }

            Cache::forever(self::CACHE_KEY, $model->getAttributes());

            return $model;
        }

        return (new static())->newFromBuilder($attributes);
    }

    public static function currentOrNew(): self
    {
        return static::current() ?? new static([
            'name' => config('app.name', 'Sistema Base'),
        ]);
    }

    public function getLogoUrlAttribute(): ?string
    {
        if (! $this->logo) {
            return null;
        }

        return Storage::disk('public')->url($this->logo);
    }

    public function getLegalIdentifierLabelAttribute(): ?string
    {
        if (! $this->legal_identifier) {
            return null;
        }

        $typeLabel = self::LEGAL_IDENTIFIER_TYPES[$this->legal_identifier_type] ?? null;

        return $typeLabel
            ? "{$typeLabel}: {$this->legal_identifier}"
            : $this->legal_identifier;
    }

    public function hasCoordinates(): bool
    {
        return $this->latitude !== null && $this->longitude !== null;
    }

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget(self::CACHE_KEY));
        static::deleted(fn () => Cache::forget(self::CACHE_KEY));
    }
}
