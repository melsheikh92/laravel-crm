<?php

namespace Webkul\Tenant\Exceptions;

use Exception;

class QuotaExceeded extends Exception
{
    /**
     * The resource that exceeded the quota.
     *
     * @var string
     */
    protected $resource;

    /**
     * The current usage.
     *
     * @var int
     */
    protected $currentUsage;

    /**
     * The maximum allowed.
     *
     * @var int|null
     */
    protected $maxLimit;

    /**
     * Create a new QuotaExceeded exception instance.
     *
     * @param  string  $resource
     * @param  int  $currentUsage
     * @param  int|null  $maxLimit
     * @return void
     */
    public function __construct(string $resource, int $currentUsage, ?int $maxLimit)
    {
        $this->resource = $resource;
        $this->currentUsage = $currentUsage;
        $this->maxLimit = $maxLimit;

        $message = $this->buildMessage();

        parent::__construct($message);
    }

    /**
     * Build the exception message.
     *
     * @return string
     */
    protected function buildMessage(): string
    {
        if ($this->maxLimit === null) {
            return __('tenant::app.quota.no_limit_set', [
                'resource' => $this->getResourceLabel(),
            ]);
        }

        return __('tenant::app.quota.exceeded', [
            'resource' => $this->getResourceLabel(),
            'current'  => $this->currentUsage,
            'max'      => $this->maxLimit,
        ]);
    }

    /**
     * Get the resource label.
     *
     * @return string
     */
    protected function getResourceLabel(): string
    {
        return __("tenant::app.quota.resources.{$this->resource}");
    }

    /**
     * Get the resource type.
     *
     * @return string
     */
    public function getResource(): string
    {
        return $this->resource;
    }

    /**
     * Get the current usage.
     *
     * @return int
     */
    public function getCurrentUsage(): int
    {
        return $this->currentUsage;
    }

    /**
     * Get the maximum limit.
     *
     * @return int|null
     */
    public function getMaxLimit(): ?int
    {
        return $this->maxLimit;
    }

    /**
     * Render the exception as an HTTP response.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function render($request)
    {
        return response()->json([
            'error'   => 'quota_exceeded',
            'message' => $this->getMessage(),
            'quota'   => [
                'resource' => $this->resource,
                'current'  => $this->currentUsage,
                'max'      => $this->maxLimit,
                'action'   => 'upgrade',
            ],
        ], 422);
    }
}
