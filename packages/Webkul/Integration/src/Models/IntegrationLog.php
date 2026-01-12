<?php

namespace Webkul\Integration\Models;

use Illuminate\Database\Eloquent\Model;
use Webkul\Integration\Contracts\IntegrationLog as IntegrationLogContract;
use Webkul\Tenant\Traits\BelongsToTenant;

class IntegrationLog extends Model implements IntegrationLogContract
{
    use BelongsToTenant;
    protected $table = 'integration_logs';

    protected $fillable = [
        'integration_id',
        'level',
        'message',
        'context',
    ];

    protected $casts = [
        'context' => 'array',
    ];
}

