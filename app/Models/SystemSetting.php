<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

class SystemSetting extends Model
{
    protected $fillable = [
        'key',
        'value',
        'type',
        'description',
        'group',
        'is_encrypted',
    ];

    protected $casts = [
        'is_encrypted' => 'boolean',
    ];

    /**
     * Get a setting value by key
     */
    public static function get(string $key, $default = null)
    {
        $setting = self::where('key', $key)->first();

        if (! $setting) {
            return $default;
        }

        return $setting->getDecryptedValue();
    }

    /**
     * Set a setting value
     */
    public static function set(string $key, $value, string $type = 'string', bool $encrypt = false, ?string $group = null, ?string $description = null): self
    {
        $setting = self::updateOrCreate(
            ['key' => $key],
            [
                'value' => $encrypt ? Crypt::encryptString($value) : $value,
                'type' => $type,
                'is_encrypted' => $encrypt,
                'group' => $group,
                'description' => $description,
            ]
        );

        return $setting;
    }

    /**
     * Get decrypted value
     */
    public function getDecryptedValue()
    {
        if ($this->is_encrypted && $this->value) {
            try {
                $decrypted = Crypt::decryptString($this->value);
            } catch (\Exception $e) {
                return null;
            }
        } else {
            $decrypted = $this->value;
        }

        // Cast to appropriate type
        return match ($this->type) {
            'boolean' => filter_var($decrypted, FILTER_VALIDATE_BOOLEAN),
            'integer' => (int) $decrypted,
            'json' => json_decode($decrypted, true),
            default => $decrypted,
        };
    }

    /**
     * Scope for a specific group
     */
    public function scopeGroup($query, string $group)
    {
        return $query->where('group', $group);
    }

    /**
     * Get all settings in a group as array
     */
    public static function getGroup(string $group): array
    {
        $settings = self::where('group', $group)->get();

        $result = [];
        foreach ($settings as $setting) {
            $result[$setting->key] = $setting->getDecryptedValue();
        }

        return $result;
    }
}
