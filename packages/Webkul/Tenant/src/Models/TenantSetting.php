<?php

namespace Webkul\Tenant\Models;

use Illuminate\Database\Eloquent\Model;
use Webkul\Tenant\Contracts\TenantSetting as TenantSettingContract;

class TenantSetting extends Model implements TenantSettingContract
{
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'tenant_id',
        'key',
        'value',
        'type',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array
     */
    protected $casts = [
        // Value is stored as text and type-cast based on 'type' field
    ];

    /**
     * Get the tenant that owns the setting.
     */
    public function tenant()
    {
        return $this->belongsTo(TenantProxy::modelClass());
    }

    /**
     * Scope a query to filter by key.
     *
     * @param  \Illuminate\Database\Eloquent\Builder  $query
     * @param  string  $key
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeForKey($query, string $key)
    {
        return $query->where('key', $key);
    }

    /**
     * Scope a query to filter by type.
     *
     * @param  \Illuminate\Database\Eloquent\Builder  $query
     * @param  string  $type
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeOfType($query, string $type)
    {
        return $query->where('type', $type);
    }

    /**
     * Get the typed value.
     *
     * @param  mixed  $default
     * @return mixed
     */
    public function getTypedValue($default = null)
    {
        $value = $this->value;

        if ($value === null || $value === '') {
            return $default;
        }

        if ($this->type === 'boolean' || $this->type === 'bool') {
            return filter_var($value, FILTER_VALIDATE_BOOLEAN);
        }

        if ($this->type === 'integer' || $this->type === 'int') {
            return (int) $value;
        }

        if ($this->type === 'float' || $this->type === 'double') {
            return (float) $value;
        }

        if ($this->type === 'json' || $this->type === 'array') {
            return json_decode($value, true);
        }

        return $value;
    }

    /**
     * Set the typed value.
     *
     * @param  mixed  $value
     * @param  string  $type
     * @return void
     */
    public function setTypedValue($value, string $type = 'string')
    {
        $this->type = $type;

        if ($type === 'json' || $type === 'array') {
            $this->value = json_encode($value);
        } elseif ($type === 'boolean' || $type === 'bool') {
            $this->value = $value ? '1' : '0';
        } else {
            $this->value = $value;
        }
    }
}
