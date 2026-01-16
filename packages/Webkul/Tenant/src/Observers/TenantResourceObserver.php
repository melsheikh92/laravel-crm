<?php

namespace Webkul\Tenant\Observers;

use Webkul\Tenant\Services\UsageTracker;

class TenantResourceObserver
{
    /**
     * The usage tracker instance.
     *
     * @var \Webkul\Tenant\Services\UsageTracker
     */
    protected UsageTracker $tracker;

    /**
     * The resource type being tracked.
     *
     * @var string
     */
    protected string $resourceType;

    /**
     * Create a new observer instance.
     *
     * @param  string  $resourceType
     * @return void
     */
    public function __construct(string $resourceType = '')
    {
        $this->tracker = app(UsageTracker::class);
        $this->resourceType = $resourceType;
    }

    /**
     * Handle the model "created" event.
     *
     * @param  \Illuminate\Database\Eloquent\Model  $model
     * @return void
     */
    public function created($model)
    {
        if ($this->shouldTrack($model)) {
            $this->tracker->increment(
                $model->tenant_id,
                $this->getResourceType($model)
            );
        }
    }

    /**
     * Handle the model "deleted" event.
     *
     * @param  \Illuminate\Database\Eloquent\Model  $model
     * @return void
     */
    public function deleted($model)
    {
        if ($this->shouldTrack($model)) {
            $this->tracker->decrement(
                $model->tenant_id,
                $this->getResourceType($model)
            );
        }
    }

    /**
     * Handle the model "restored" event.
     *
     * @param  \Illuminate\Database\Eloquent\Model  $model
     * @return void
     */
    public function restored($model)
    {
        if ($this->shouldTrack($model)) {
            $this->tracker->increment(
                $model->tenant_id,
                $this->getResourceType($model)
            );
        }
    }

    /**
     * Determine if the model should be tracked.
     *
     * @param  \Illuminate\Database\Eloquent\Model  $model
     * @return bool
     */
    protected function shouldTrack($model): bool
    {
        // Don't track if model doesn't have tenant_id
        if (!isset($model->tenant_id) || !$model->tenant_id) {
            return false;
        }

        // Don't track if usage tracking is disabled in config
        if (!config('tenant.usage_tracking.enabled', true)) {
            return false;
        }

        return true;
    }

    /**
     * Get the resource type for the model.
     *
     * @param  \Illuminate\Database\Eloquent\Model  $model
     * @return string
     */
    protected function getResourceType($model): string
    {
        // Use explicit resource type if set
        if (!empty($this->resourceType)) {
            return $this->resourceType;
        }

        // Infer from model class name
        $class = get_class($model);

        $mapping = [
            \Webkul\User\Models\User::class => 'users',
            \Webkul\Contact\Models\Person::class => 'contacts',
            \Webkul\Lead\Models\Lead::class => 'leads',
            \Webkul\Activity\Models\Activity::class => 'activities',
        ];

        return $mapping[$class] ?? strtolower(class_basename($class));
    }
}
