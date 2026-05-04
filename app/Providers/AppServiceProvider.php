<?php

namespace App\Providers;

use App\Models\AutomationRule;
use App\Models\Client;
use App\Models\CommunicationMessage;
use App\Models\Expense;
use App\Models\Invoice;
use App\Models\Lead;
use App\Models\Loan;
use App\Models\Payment;
use App\Models\Project;
use App\Models\Quotation;
use App\Models\Staff;
use App\Models\Supplier;
use App\Models\Task;
use App\Models\PrintingJob;
use App\Models\Receipt;
use App\Observers\AuditObserver;
use App\Observers\WhatsAppAutoTemplateObserver;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        foreach ([
            Client::class, Lead::class, Quotation::class, Invoice::class, Payment::class,
            Expense::class, Project::class, Task::class, CommunicationMessage::class,
            AutomationRule::class, Supplier::class, Staff::class, Loan::class,
        ] as $cls) {
            $cls::observe(AuditObserver::class);
        }

        Task::observe(\App\Observers\TaskNotifyObserver::class);

        Invoice::observe(WhatsAppAutoTemplateObserver::class);
        Receipt::observe(WhatsAppAutoTemplateObserver::class);
        PrintingJob::observe(WhatsAppAutoTemplateObserver::class);
    }
}
