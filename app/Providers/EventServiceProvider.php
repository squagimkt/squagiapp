<?php

namespace App\Providers;

use App\Events\InvoicePaid;
use App\Listeners\ConvertLeadToCustomerListener;
use App\Events\Webhooks\InvoiceCreated;
use App\Events\Webhooks\InvoiceUpdated;
use App\Events\Webhooks\InvoiceDeleted;
use App\Events\Webhooks\EstimateCreated;
use App\Events\Webhooks\EstimateUpdated;
use App\Events\Webhooks\EstimateDeleted;
use App\Events\Webhooks\PaymentReceived;
use App\Events\Webhooks\PaymentFailed;
use App\Listeners\Webhooks\DispatchWebhook;
use App\Events\InvoicePaymentCreated;
use App\Listeners\SendInvoicePaymentWebhook;
use App\Observers\ActivityObserver;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;

// Models to be logged
use App\Models\User;
use App\Models\Invoice;
use App\Models\Expense;
use App\Models\Estimate;
use App\Models\Lead;
use App\Models\Item;
use App\Models\LeadSource;
use App\Models\LeadStage;
use App\Models\Coupon;
use App\Models\ExpenseCategory;
use App\Models\Company;
use App\Models\InvoicePayment;
use App\Models\ExpensePayment;

class EventServiceProvider extends ServiceProvider
{
    /**
     * The event listener mappings for the application.
     *
     * @var array<class-string, array<int, class-string>>
     */
    protected $listen = [
        InvoicePaid::class => [
            ConvertLeadToCustomerListener::class,
            \App\Listeners\GenerateNextRecurringInvoice::class,
            \App\Listeners\LogInvoicePaidActivity::class,
            \App\Listeners\UpdateServiceStatusWhenInvoicePaid::class,
        ],
        InvoicePaymentCreated::class => [
            SendInvoicePaymentWebhook::class,
        ],
    ];

    /**
     * Bootstrap any events for your application.
     */
    public function boot(): void
    {
        // Register activity observer for models
        $observer = new ActivityObserver();

        $modelsToObserve = [
            User::class,
            Invoice::class,
            Expense::class,
            Estimate::class,
            Lead::class,
            Item::class,
            LeadSource::class,
            LeadStage::class,
            Coupon::class,
            ExpenseCategory::class,
            Company::class,
            InvoicePayment::class,
            ExpensePayment::class,
        ];

        foreach ($modelsToObserve as $model) {
            try {
                $model::observe($observer);
            } catch (\Throwable $e) {
                // Log errors silently in production
                if (app()->environment('local')) {
                    \Log::error("Failed to register observer for {$model}: " . $e->getMessage());
                }
            }
        }
    }
}
