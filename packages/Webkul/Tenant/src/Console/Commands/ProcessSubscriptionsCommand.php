<?php

namespace Webkul\Tenant\Console\Commands;

use Illuminate\Console\Command;
use Webkul\Tenant\Services\SubscriptionLifecycleService;
use Illuminate\Support\Facades\Log;

/**
 * Process Subscriptions Command
 *
 * Scheduled command to process subscription lifecycle events including
 * trial conversions, renewals, and grace period expirations.
 */
class ProcessSubscriptionsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'tenant:subscriptions:process';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Process subscription lifecycle events (trials, renewals, grace periods)';

    /**
     * The subscription lifecycle service instance.
     *
     * @var \Webkul\Tenant\Services\SubscriptionLifecycleService
     */
    protected SubscriptionLifecycleService $lifecycleService;

    /**
     * Create a new command instance.
     *
     * @param  \Webkul\Tenant\Services\SubscriptionLifecycleService  $lifecycleService
     * @return void
     */
    public function __construct(SubscriptionLifecycleService $lifecycleService)
    {
        parent::__construct();

        $this->lifecycleService = $lifecycleService;
    }

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $this->info('Processing subscription lifecycle events...');

        try {
            // Process ending trials
            $this->info('Processing ending trials...');
            $trialsProcessed = $this->lifecycleService->processEndingTrials();
            $this->info("Processed {$trialsProcessed} trial(s)");

            // Process due renewals
            $this->info('Processing due renewals...');
            $renewalsProcessed = $this->lifecycleService->processDueRenewals();
            $this->info("Processed {$renewalsProcessed} renewal(s)");

            // Process grace period expirations
            $this->info('Processing grace period expirations...');
            $gracePeriodsProcessed = $this->lifecycleService->processGracePeriodExpirations();
            $this->info("Processed {$gracePeriodsProcessed} grace period expiration(s)");

            $totalProcessed = $trialsProcessed + $renewalsProcessed + $gracePeriodsProcessed;

            $this->info("Subscription lifecycle processing completed. Total processed: {$totalProcessed}");

            Log::info('Subscription lifecycle command completed', [
                'trials_processed' => $trialsProcessed,
                'renewals_processed' => $renewalsProcessed,
                'grace_periods_processed' => $gracePeriodsProcessed,
                'total_processed' => $totalProcessed,
            ]);

            return Command::SUCCESS;
        } catch (\Exception $e) {
            $this->error("Failed to process subscriptions: {$e->getMessage()}");

            Log::error('Subscription lifecycle command failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return Command::FAILURE;
        }
    }
}
