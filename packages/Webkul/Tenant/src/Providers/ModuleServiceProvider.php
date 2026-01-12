<?php

namespace Webkul\Tenant\Providers;

use Webkul\Core\Providers\BaseModuleServiceProvider;

class ModuleServiceProvider extends BaseModuleServiceProvider
{
    protected $models = [
        \Webkul\Tenant\Models\Tenant::class,
    ];
}
