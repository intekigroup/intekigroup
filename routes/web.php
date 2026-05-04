<?php

use App\Http\Controllers\ActivityController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\AutomationController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\CommunicationController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\InviteProController;
use App\Http\Controllers\InviteProGuestController;
use App\Http\Controllers\InviteProPackageController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\LeadController;
use App\Http\Controllers\LeaveRequestController;
use App\Http\Controllers\LoanController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PayrollController;
use App\Http\Controllers\PrintingController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\QuotationController;
use App\Http\Controllers\ReceiptController;
use App\Http\Controllers\ReconciliationController;
use App\Http\Controllers\RecurringExpenseController;
use App\Http\Controllers\ReportsController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\StaffAdvanceController;
use App\Http\Controllers\StaffController;
use App\Http\Controllers\StockController;
use App\Http\Controllers\SubscriptionController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\VideoProjectController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login',  [LoginController::class, 'showLogin'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->middleware('throttle:5,1');

    // Password reset
    Route::get ('/forgot-password',       [\App\Http\Controllers\Auth\PasswordResetController::class, 'showRequest'])->name('password.request');
    Route::post('/forgot-password',       [\App\Http\Controllers\Auth\PasswordResetController::class, 'sendLink'])->middleware('throttle:5,1')->name('password.email');
    Route::get ('/reset-password/{token}',[\App\Http\Controllers\Auth\PasswordResetController::class, 'showReset'])->name('password.reset');
    Route::post('/reset-password',        [\App\Http\Controllers\Auth\PasswordResetController::class, 'reset'])->middleware('throttle:5,1')->name('password.update');
});

Route::post('/logout', [LoginController::class, 'logout'])->middleware('auth')->name('logout');
Route::post('/brand/switch', \App\Http\Controllers\BrandSwitchController::class)->middleware('auth')->name('brand.switch');

Route::middleware('auth')->group(function () {
    Route::get('/',          DashboardController::class)->name('dashboard');
    Route::get('/dashboard', DashboardController::class)->name('dashboard.alt');
    Route::get ('/dashboard/customize', [DashboardController::class, 'customize'])->name('dashboard.customize');
    Route::post('/dashboard/customize', [DashboardController::class, 'saveCustomize'])->name('dashboard.customize.save');

    // Self-service profile (avatar + password)
    Route::get('/profile',           [\App\Http\Controllers\ProfileController::class, 'show'])->name('profile.show');
    Route::put('/profile',           [\App\Http\Controllers\ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password',  [\App\Http\Controllers\ProfileController::class, 'changePassword'])->name('profile.password');

    // Clients (CRM)
    Route::get   ('/clients',              [ClientController::class, 'index'])->middleware('permission:client.view')->name('clients.index');
    Route::get   ('/clients/create',       [ClientController::class, 'create'])->middleware('permission:client.create')->name('clients.create');
    Route::post  ('/clients',              [ClientController::class, 'store'])->middleware('permission:client.create')->name('clients.store');
    Route::get   ('/clients/{client}',     [ClientController::class, 'show'])->middleware('permission:client.view')->name('clients.show');
    Route::get   ('/clients/{client}/edit',[ClientController::class, 'edit'])->middleware('permission:client.edit')->name('clients.edit');
    Route::put   ('/clients/{client}',     [ClientController::class, 'update'])->middleware('permission:client.edit')->name('clients.update');
    Route::delete('/clients/{client}',     [ClientController::class, 'destroy'])->middleware('permission:client.delete')->name('clients.destroy');
    Route::post  ('/clients/{client}/portal-link', [ClientController::class, 'sendPortalLink'])->middleware('permission:client.send')->name('clients.sendPortalLink');

    // Leads
    Route::get   ('/leads',             [LeadController::class, 'index'])->middleware('permission:lead.view')->name('leads.index');
    Route::get   ('/leads/create',      [LeadController::class, 'create'])->middleware('permission:lead.create')->name('leads.create');
    Route::post  ('/leads',             [LeadController::class, 'store'])->middleware('permission:lead.create')->name('leads.store');
    Route::get   ('/leads/{lead}',      [LeadController::class, 'show'])->middleware('permission:lead.view')->name('leads.show');
    Route::get   ('/leads/{lead}/edit', [LeadController::class, 'edit'])->middleware('permission:lead.edit')->name('leads.edit');
    Route::put   ('/leads/{lead}',      [LeadController::class, 'update'])->middleware('permission:lead.edit')->name('leads.update');
    Route::delete('/leads/{lead}',      [LeadController::class, 'destroy'])->middleware('permission:lead.delete')->name('leads.destroy');

    // Quotations
    Route::get   ('/quotations',                  [QuotationController::class, 'index'])->middleware('permission:quotation.view')->name('quotations.index');
    Route::get   ('/quotations/create',           [QuotationController::class, 'create'])->middleware('permission:quotation.create')->name('quotations.create');
    Route::post  ('/quotations',                  [QuotationController::class, 'store'])->middleware('permission:quotation.create')->name('quotations.store');
    Route::get   ('/quotations/{quotation}',      [QuotationController::class, 'show'])->middleware('permission:quotation.view')->name('quotations.show');
    Route::get   ('/quotations/{quotation}/edit', [QuotationController::class, 'edit'])->middleware('permission:quotation.edit')->name('quotations.edit');
    Route::put   ('/quotations/{quotation}',      [QuotationController::class, 'update'])->middleware('permission:quotation.edit')->name('quotations.update');
    Route::delete('/quotations/{quotation}',      [QuotationController::class, 'destroy'])->middleware('permission:quotation.delete')->name('quotations.destroy');
    Route::post  ('/quotations/{quotation}/convert', [QuotationController::class, 'convertToInvoice'])->middleware('permission:invoice.create')->name('quotations.convert');

    // Invoices
    Route::get   ('/invoices',                [InvoiceController::class, 'index'])->middleware('permission:invoice.view')->name('invoices.index');
    Route::get   ('/invoices/create',         [InvoiceController::class, 'create'])->middleware('permission:invoice.create')->name('invoices.create');
    Route::post  ('/invoices',                [InvoiceController::class, 'store'])->middleware('permission:invoice.create')->name('invoices.store');
    Route::get   ('/invoices/{invoice}',      [InvoiceController::class, 'show'])->middleware('permission:invoice.view')->name('invoices.show');
    Route::get   ('/invoices/{invoice}/edit', [InvoiceController::class, 'edit'])->middleware('permission:invoice.edit')->name('invoices.edit');
    Route::put   ('/invoices/{invoice}',      [InvoiceController::class, 'update'])->middleware('permission:invoice.edit')->name('invoices.update');
    Route::delete('/invoices/{invoice}',      [InvoiceController::class, 'destroy'])->middleware('permission:invoice.delete')->name('invoices.destroy');
    Route::get   ('/invoices/{invoice}/print',[InvoiceController::class, 'printable'])->middleware('permission:invoice.print')->name('invoices.print');

    // Receipt printable view
    Route::get   ('/receipts/{receipt}/print',[ReceiptController::class, 'print'])->middleware('permission:receipt.print')->name('receipts.print');

    // Payments (auto-issues receipts)
    Route::get   ('/payments',            [PaymentController::class, 'index'])->middleware('permission:payment.view')->name('payments.index');
    Route::get   ('/payments/create',     [PaymentController::class, 'create'])->middleware('permission:payment.create')->name('payments.create');
    Route::post  ('/payments',            [PaymentController::class, 'store'])->middleware('permission:payment.create')->name('payments.store');
    Route::get   ('/payments/{payment}',  [PaymentController::class, 'show'])->middleware('permission:payment.view')->name('payments.show');
    Route::delete('/payments/{payment}',  [PaymentController::class, 'destroy'])->middleware('permission:payment.cancel')->name('payments.destroy');
    Route::post  ('/payments/{payment}/confirm', [PaymentController::class, 'confirm'])->middleware('permission:payment.create')->name('payments.confirm');
    Route::post  ('/payments/{payment}/reject',  [PaymentController::class, 'reject'])->middleware('permission:payment.cancel')->name('payments.reject');
    Route::get   ('/payments/{payment}/proof',   [PaymentController::class, 'proof'])->middleware('permission:payment.view')->name('payments.proof');

    // Bank reconciliation (CSV upload + fuzzy match)
    Route::get   ('/reconciliation',                 [ReconciliationController::class, 'index'])->middleware('permission:payment.reconcile')->name('reconciliation.index');
    Route::post  ('/reconciliation/upload',          [ReconciliationController::class, 'upload'])->middleware('permission:payment.reconcile')->name('reconciliation.upload');
    Route::post  ('/reconciliation/{line}/confirm', [ReconciliationController::class, 'confirm'])->middleware('permission:payment.reconcile')->name('reconciliation.confirm');
    Route::put   ('/reconciliation/{line}/unmatch', [ReconciliationController::class, 'unmatch'])->middleware('permission:payment.reconcile')->name('reconciliation.unmatch');
    Route::put   ('/reconciliation/{line}/ignore',  [ReconciliationController::class, 'ignore'])->middleware('permission:payment.reconcile')->name('reconciliation.ignore');

    // Expenses
    Route::get   ('/expenses',                    [ExpenseController::class, 'index'])->middleware('permission:expense.view')->name('expenses.index');
    Route::get   ('/expenses/create',             [ExpenseController::class, 'create'])->middleware('permission:expense.create')->name('expenses.create');
    Route::post  ('/expenses',                    [ExpenseController::class, 'store'])->middleware('permission:expense.create')->name('expenses.store');
    Route::get   ('/expenses/{expense}',          [ExpenseController::class, 'show'])->middleware('permission:expense.view')->name('expenses.show');
    Route::get   ('/expenses/{expense}/edit',     [ExpenseController::class, 'edit'])->middleware('permission:expense.edit')->name('expenses.edit');
    Route::put   ('/expenses/{expense}',          [ExpenseController::class, 'update'])->middleware('permission:expense.edit')->name('expenses.update');
    Route::post  ('/expenses/{expense}/approve',  [ExpenseController::class, 'approve'])->middleware('permission:expense.approve')->name('expenses.approve');
    Route::post  ('/expenses/{expense}/reject',   [ExpenseController::class, 'reject'])->middleware('permission:expense.reject')->name('expenses.reject');
    Route::post  ('/expenses/{expense}/pay',      [ExpenseController::class, 'markPaid'])->middleware('permission:expense.pay')->name('expenses.markPaid');
    Route::post  ('/expenses/{expense}/cancel',   [ExpenseController::class, 'cancel'])->middleware('permission:expense.reject')->name('expenses.cancel');
    Route::post  ('/expenses/{expense}/reverse', [ExpenseController::class, 'reverse'])->middleware('permission:expense.pay')->name('expenses.reverse');
    Route::delete('/expenses/{expense}',          [ExpenseController::class, 'destroy'])->middleware('permission:expense.delete')->name('expenses.destroy');

    // Projects
    Route::get   ('/projects',                [ProjectController::class, 'index'])->middleware('permission:project.view')->name('projects.index');
    Route::get   ('/projects/create',         [ProjectController::class, 'create'])->middleware('permission:project.create')->name('projects.create');
    Route::post  ('/projects',                [ProjectController::class, 'store'])->middleware('permission:project.create')->name('projects.store');
    Route::get   ('/projects/{project}',      [ProjectController::class, 'show'])->middleware('permission:project.view')->name('projects.show');
    Route::get   ('/projects/{project}/edit', [ProjectController::class, 'edit'])->middleware('permission:project.edit')->name('projects.edit');
    Route::put   ('/projects/{project}',      [ProjectController::class, 'update'])->middleware('permission:project.edit')->name('projects.update');
    Route::delete('/projects/{project}',      [ProjectController::class, 'destroy'])->middleware('permission:project.delete')->name('projects.destroy');

    // Printing
    Route::get   ('/printing',           [PrintingController::class, 'index'])->middleware('permission:printing.view')->name('printing.index');
    Route::get   ('/printing/create',    [PrintingController::class, 'create'])->middleware('permission:printing.create')->name('printing.create');
    Route::post  ('/printing',           [PrintingController::class, 'store'])->middleware('permission:printing.create')->name('printing.store');
    Route::get   ('/printing/{job}',     [PrintingController::class, 'show'])->middleware('permission:printing.view')->name('printing.show');
    Route::get   ('/printing/{job}/edit',[PrintingController::class, 'edit'])->middleware('permission:printing.edit')->name('printing.edit');
    Route::put   ('/printing/{job}',     [PrintingController::class, 'update'])->middleware('permission:printing.edit')->name('printing.update');
    Route::delete('/printing/{job}',     [PrintingController::class, 'destroy'])->middleware('permission:printing.delete')->name('printing.destroy');
    Route::post  ('/printing/{job}/materials',                       [PrintingController::class, 'planMaterial'])->middleware('permission:printing.edit')->name('printing.materials.plan');
    Route::post  ('/printing/{job}/materials/{material}/consume',    [PrintingController::class, 'consumeMaterial'])->middleware('permission:printing.edit')->name('printing.materials.consume');
    Route::delete('/printing/{job}/materials/{material}',            [PrintingController::class, 'removeMaterial'])->middleware('permission:printing.edit')->name('printing.materials.remove');

    // InvitePro — events
    Route::get   ('/invitepro',                       [InviteProController::class, 'index'])->middleware('permission:invitepro.view')->name('invitepro.index');
    Route::get   ('/invitepro/events/create',         [InviteProController::class, 'create'])->middleware('permission:invitepro.create')->name('invitepro.events.create');
    Route::post  ('/invitepro/events',                [InviteProController::class, 'store'])->middleware('permission:invitepro.create')->name('invitepro.events.store');
    Route::get   ('/invitepro/events/{event}',        [InviteProController::class, 'show'])->middleware('permission:invitepro.view')->name('invitepro.events.show');
    Route::get   ('/invitepro/events/{event}/edit',   [InviteProController::class, 'edit'])->middleware('permission:invitepro.edit')->name('invitepro.events.edit');
    Route::put   ('/invitepro/events/{event}',        [InviteProController::class, 'update'])->middleware('permission:invitepro.edit')->name('invitepro.events.update');
    Route::delete('/invitepro/events/{event}',        [InviteProController::class, 'destroy'])->middleware('permission:invitepro.delete')->name('invitepro.events.destroy');

    // InvitePro — packages
    Route::get   ('/invitepro/packages',                  [InviteProPackageController::class, 'index'])->middleware('permission:invitepro.configure')->name('invitepro.packages.index');
    Route::get   ('/invitepro/packages/create',           [InviteProPackageController::class, 'create'])->middleware('permission:invitepro.configure')->name('invitepro.packages.create');
    Route::post  ('/invitepro/packages',                  [InviteProPackageController::class, 'store'])->middleware('permission:invitepro.configure')->name('invitepro.packages.store');
    Route::get   ('/invitepro/packages/{package}/edit',   [InviteProPackageController::class, 'edit'])->middleware('permission:invitepro.configure')->name('invitepro.packages.edit');
    Route::put   ('/invitepro/packages/{package}',        [InviteProPackageController::class, 'update'])->middleware('permission:invitepro.configure')->name('invitepro.packages.update');
    Route::delete('/invitepro/packages/{package}',        [InviteProPackageController::class, 'destroy'])->middleware('permission:invitepro.configure')->name('invitepro.packages.destroy');

    // InvitePro — guests
    Route::get   ('/invitepro/events/{event}/guests/create', [InviteProGuestController::class, 'create'])->middleware('permission:invitepro.edit')->name('invitepro.events.guests.create');
    Route::post  ('/invitepro/events/{event}/guests',        [InviteProGuestController::class, 'store'])->middleware('permission:invitepro.edit')->name('invitepro.events.guests.store');
    Route::get   ('/invitepro/guests/{guest}/edit',          [InviteProGuestController::class, 'edit'])->middleware('permission:invitepro.edit')->name('invitepro.guests.edit');
    Route::put   ('/invitepro/guests/{guest}',               [InviteProGuestController::class, 'update'])->middleware('permission:invitepro.edit')->name('invitepro.guests.update');
    Route::post  ('/invitepro/guests/{guest}/scan',          [InviteProGuestController::class, 'scan'])->middleware('permission:invitepro.edit')->name('invitepro.guests.scan');
    Route::delete('/invitepro/guests/{guest}',               [InviteProGuestController::class, 'destroy'])->middleware('permission:invitepro.edit')->name('invitepro.guests.destroy');

    // Subscriptions
    Route::get   ('/subscriptions',                       [SubscriptionController::class, 'index'])->middleware('permission:subscription.view')->name('subscriptions.index');
    Route::get   ('/subscriptions/create',                [SubscriptionController::class, 'create'])->middleware('permission:subscription.create')->name('subscriptions.create');
    Route::post  ('/subscriptions',                       [SubscriptionController::class, 'store'])->middleware('permission:subscription.create')->name('subscriptions.store');
    Route::get   ('/subscriptions/{subscription}',        [SubscriptionController::class, 'show'])->middleware('permission:subscription.view')->name('subscriptions.show');
    Route::get   ('/subscriptions/{subscription}/edit',   [SubscriptionController::class, 'edit'])->middleware('permission:subscription.edit')->name('subscriptions.edit');
    Route::put   ('/subscriptions/{subscription}',        [SubscriptionController::class, 'update'])->middleware('permission:subscription.edit')->name('subscriptions.update');
    Route::post  ('/subscriptions/{subscription}/renew',  [SubscriptionController::class, 'renew'])->middleware('permission:subscription.edit')->name('subscriptions.renew');
    Route::delete('/subscriptions/{subscription}',        [SubscriptionController::class, 'destroy'])->middleware('permission:subscription.delete')->name('subscriptions.destroy');

    // Timeless productions (video projects)
    Route::get   ('/timeless',                 [VideoProjectController::class, 'index'])->middleware('permission:video_project.view')->name('timeless.index');
    Route::get   ('/timeless/create',          [VideoProjectController::class, 'create'])->middleware('permission:video_project.create')->name('timeless.create');
    Route::post  ('/timeless',                 [VideoProjectController::class, 'store'])->middleware('permission:video_project.create')->name('timeless.store');
    Route::get   ('/timeless/{timeless}',      [VideoProjectController::class, 'show'])->middleware('permission:video_project.view')->name('timeless.show');
    Route::get   ('/timeless/{timeless}/edit', [VideoProjectController::class, 'edit'])->middleware('permission:video_project.edit')->name('timeless.edit');
    Route::put   ('/timeless/{timeless}',      [VideoProjectController::class, 'update'])->middleware('permission:video_project.edit')->name('timeless.update');
    Route::delete('/timeless/{timeless}',      [VideoProjectController::class, 'destroy'])->middleware('permission:video_project.delete')->name('timeless.destroy');

    // HRM — Staff
    Route::get   ('/hrm',                  [StaffController::class, 'index'])->middleware('permission:staff.view')->name('hrm.index');
    Route::get   ('/hrm/staff/create',     [StaffController::class, 'create'])->middleware('permission:staff.create')->name('hrm.staff.create');
    Route::post  ('/hrm/staff',            [StaffController::class, 'store'])->middleware('permission:staff.create')->name('hrm.staff.store');
    Route::get   ('/hrm/staff/{staff}',    [StaffController::class, 'show'])->middleware('permission:staff.view')->name('hrm.staff.show');
    Route::get   ('/hrm/staff/{staff}/edit', [StaffController::class, 'edit'])->middleware('permission:staff.edit')->name('hrm.staff.edit');
    Route::put   ('/hrm/staff/{staff}',    [StaffController::class, 'update'])->middleware('permission:staff.edit')->name('hrm.staff.update');
    Route::delete('/hrm/staff/{staff}',    [StaffController::class, 'destroy'])->middleware('permission:staff.delete')->name('hrm.staff.destroy');

    // HRM — Attendance
    Route::get   ('/hrm/attendance',                  [AttendanceController::class, 'index'])->middleware('permission:attendance.view')->name('hrm.attendance.index');
    Route::post  ('/hrm/attendance',                  [AttendanceController::class, 'store'])->middleware('permission:attendance.create')->name('hrm.attendance.store');
    Route::put   ('/hrm/attendance/{attendance}',     [AttendanceController::class, 'update'])->middleware('permission:attendance.create')->name('hrm.attendance.update');
    Route::delete('/hrm/attendance/{attendance}',     [AttendanceController::class, 'destroy'])->middleware('permission:attendance.create')->name('hrm.attendance.destroy');

    // HRM — Leaves
    Route::get ('/hrm/leaves',                  [LeaveRequestController::class, 'index'])->middleware('permission:leave.view')->name('hrm.leaves.index');
    Route::get ('/hrm/leaves/create',           [LeaveRequestController::class, 'create'])->middleware('permission:leave.create')->name('hrm.leaves.create');
    Route::post('/hrm/leaves',                  [LeaveRequestController::class, 'store'])->middleware('permission:leave.create')->name('hrm.leaves.store');
    Route::post('/hrm/leaves/{leave}/approve',  [LeaveRequestController::class, 'approve'])->middleware('permission:leave.approve')->name('hrm.leaves.approve');
    Route::post('/hrm/leaves/{leave}/reject',   [LeaveRequestController::class, 'reject'])->middleware('permission:leave.reject')->name('hrm.leaves.reject');

    // HRM — Advances
    Route::get ('/hrm/advances',                  [StaffAdvanceController::class, 'index'])->middleware('permission:advance.view')->name('hrm.advances.index');
    Route::get ('/hrm/advances/create',           [StaffAdvanceController::class, 'create'])->middleware('permission:advance.create')->name('hrm.advances.create');
    Route::post('/hrm/advances',                  [StaffAdvanceController::class, 'store'])->middleware('permission:advance.create')->name('hrm.advances.store');
    Route::post('/hrm/advances/{advance}/approve',[StaffAdvanceController::class, 'approve'])->middleware('permission:advance.approve')->name('hrm.advances.approve');
    Route::post('/hrm/advances/{advance}/reject', [StaffAdvanceController::class, 'reject'])->middleware('permission:advance.approve')->name('hrm.advances.reject');
    Route::post('/hrm/advances/{advance}/pay',    [StaffAdvanceController::class, 'markPaid'])->middleware('permission:advance.pay')->name('hrm.advances.markPaid');

    // Payroll
    Route::get   ('/payroll',                    [PayrollController::class, 'index'])->middleware('permission:payroll.view')->name('payroll.index');
    Route::get   ('/payroll/create',             [PayrollController::class, 'create'])->middleware('permission:payroll.create')->name('payroll.create');
    Route::post  ('/payroll',                    [PayrollController::class, 'store'])->middleware('permission:payroll.create')->name('payroll.store');
    Route::get   ('/payroll/{payroll}',          [PayrollController::class, 'show'])->middleware('permission:payroll.view')->name('payroll.show');
    Route::put   ('/payroll/lines/{line}',       [PayrollController::class, 'updateLine'])->middleware('permission:payroll.edit')->name('payroll.lines.update');
    Route::post  ('/payroll/{payroll}/approve',  [PayrollController::class, 'approve'])->middleware('permission:payroll.approve')->name('payroll.approve');
    Route::post  ('/payroll/{payroll}/pay',      [PayrollController::class, 'payAll'])->middleware('permission:payroll.pay')->name('payroll.payAll');
    Route::post  ('/payroll/{payroll}/reverse',  [PayrollController::class, 'reverse'])->middleware('permission:payroll.pay')->name('payroll.reverse');
    Route::delete('/payroll/{payroll}',          [PayrollController::class, 'destroy'])->middleware('permission:payroll.delete')->name('payroll.destroy');

    // Activities
    Route::get   ('/activities',                     [ActivityController::class, 'index'])->middleware('permission:activity.view')->name('activities.index');
    Route::get   ('/activities/create',              [ActivityController::class, 'create'])->middleware('permission:activity.create')->name('activities.create');
    Route::post  ('/activities',                     [ActivityController::class, 'store'])->middleware('permission:activity.create')->name('activities.store');
    Route::get   ('/activities/{activity}',          [ActivityController::class, 'show'])->middleware('permission:activity.view')->name('activities.show');
    Route::get   ('/activities/{activity}/edit',     [ActivityController::class, 'edit'])->middleware('permission:activity.edit')->name('activities.edit');
    Route::put   ('/activities/{activity}',          [ActivityController::class, 'update'])->middleware('permission:activity.edit')->name('activities.update');
    Route::post  ('/activities/{activity}/review',   [ActivityController::class, 'review'])->middleware('permission:activity.approve')->name('activities.review');
    Route::delete('/activities/{activity}',          [ActivityController::class, 'destroy'])->middleware('permission:activity.delete')->name('activities.destroy');

    // Tasks (assignable units of work; list + kanban board)
    Route::get   ('/tasks',                    [TaskController::class, 'index'])->middleware('permission:task.view')->name('tasks.index');
    Route::get   ('/tasks/create',             [TaskController::class, 'create'])->middleware('permission:task.create')->name('tasks.create');
    Route::post  ('/tasks',                    [TaskController::class, 'store'])->middleware('permission:task.create')->name('tasks.store');
    Route::get   ('/tasks/{task}',             [TaskController::class, 'show'])->middleware('permission:task.view')->name('tasks.show');
    Route::get   ('/tasks/{task}/edit',        [TaskController::class, 'edit'])->middleware('permission:task.edit')->name('tasks.edit');
    Route::put   ('/tasks/{task}',             [TaskController::class, 'update'])->middleware('permission:task.edit')->name('tasks.update');
    Route::post  ('/tasks/{task}/status',      [TaskController::class, 'quickStatus'])->middleware('permission:task.edit')->name('tasks.quickStatus');
    Route::delete('/tasks/{task}',             [TaskController::class, 'destroy'])->middleware('permission:task.delete')->name('tasks.destroy');

    // WhatsApp inbox — operator console for live conversations + bot oversight
    Route::get ('/inbox/whatsapp',                                  [\App\Http\Controllers\WhatsAppInboxController::class, 'index'])->middleware('permission:communication.view')->name('inbox.whatsapp');
    Route::get ('/inbox/whatsapp/{conversationId}',                 [\App\Http\Controllers\WhatsAppInboxController::class, 'index'])->middleware('permission:communication.view')->name('inbox.whatsapp.show');
    Route::post('/inbox/whatsapp/{conversationId}/reply',           [\App\Http\Controllers\WhatsAppInboxController::class, 'reply'])->middleware('permission:communication.send')->name('inbox.whatsapp.reply');
    Route::post('/inbox/whatsapp/{conversationId}/toggle-bot',      [\App\Http\Controllers\WhatsAppInboxController::class, 'toggleBot'])->middleware('permission:communication.edit')->name('inbox.whatsapp.toggleBot');

    // Communications log (WhatsApp/SMS/Email/Call/Internal)
    Route::get   ('/communications',                              [CommunicationController::class, 'index'])->middleware('permission:communication.view')->name('communications.index');
    Route::get   ('/communications/create',                       [CommunicationController::class, 'create'])->middleware('permission:communication.create')->name('communications.create');
    Route::post  ('/communications',                              [CommunicationController::class, 'store'])->middleware('permission:communication.create')->name('communications.store');
    Route::get   ('/communications/{communication}',              [CommunicationController::class, 'show'])->middleware('permission:communication.view')->name('communications.show');
    Route::post  ('/communications/{communication}/status',       [CommunicationController::class, 'markStatus'])->middleware('permission:communication.edit')->name('communications.markStatus');
    Route::post  ('/communications/{communication}/send',         [CommunicationController::class, 'send'])->middleware('permission:communication.send')->name('communications.send');
    Route::delete('/communications/{communication}',              [CommunicationController::class, 'destroy'])->middleware('permission:communication.delete')->name('communications.destroy');

    // Recurring expenses (auto-generates Expense rows on cycle)
    Route::get   ('/recurring-expenses',                              [RecurringExpenseController::class, 'index'])->middleware('permission:expense.recurring')->name('recurring-expenses.index');
    Route::get   ('/recurring-expenses/create',                       [RecurringExpenseController::class, 'create'])->middleware('permission:expense.recurring')->name('recurring-expenses.create');
    Route::post  ('/recurring-expenses',                              [RecurringExpenseController::class, 'store'])->middleware('permission:expense.recurring')->name('recurring-expenses.store');
    Route::get   ('/recurring-expenses/{recurring_expense}/edit',     [RecurringExpenseController::class, 'edit'])->middleware('permission:expense.recurring')->name('recurring-expenses.edit');
    Route::put   ('/recurring-expenses/{recurring_expense}',          [RecurringExpenseController::class, 'update'])->middleware('permission:expense.recurring')->name('recurring-expenses.update');
    Route::post  ('/recurring-expenses/{recurring_expense}/run',      [RecurringExpenseController::class, 'runNow'])->middleware('permission:expense.recurring')->name('recurring-expenses.runNow');
    Route::delete('/recurring-expenses/{recurring_expense}',          [RecurringExpenseController::class, 'destroy'])->middleware('permission:expense.recurring')->name('recurring-expenses.destroy');

    // Loans (company-borrowed)
    Route::get   ('/loans',                 [LoanController::class, 'index'])->middleware('permission:loan.view')->name('loans.index');
    Route::get   ('/loans/create',          [LoanController::class, 'create'])->middleware('permission:loan.create')->name('loans.create');
    Route::post  ('/loans',                 [LoanController::class, 'store'])->middleware('permission:loan.create')->name('loans.store');
    Route::get   ('/loans/{loan}',          [LoanController::class, 'show'])->middleware('permission:loan.view')->name('loans.show');
    Route::get   ('/loans/{loan}/edit',     [LoanController::class, 'edit'])->middleware('permission:loan.edit')->name('loans.edit');
    Route::put   ('/loans/{loan}',          [LoanController::class, 'update'])->middleware('permission:loan.edit')->name('loans.update');
    Route::post  ('/loans/{loan}/repay',    [LoanController::class, 'repay'])->middleware('permission:loan.pay')->name('loans.repay');
    Route::post  ('/loans/{loan}/writeoff', [LoanController::class, 'writeOff'])->middleware('permission:loan.delete')->name('loans.writeOff');
    Route::delete('/loans/{loan}',          [LoanController::class, 'destroy'])->middleware('permission:loan.delete')->name('loans.destroy');

    // Stock / inventory (printing materials)
    Route::get   ('/stock',                 [StockController::class, 'index'])->middleware('permission:stock.view')->name('stock.index');
    Route::get   ('/stock/create',          [StockController::class, 'create'])->middleware('permission:stock.create')->name('stock.create');
    Route::post  ('/stock',                 [StockController::class, 'store'])->middleware('permission:stock.create')->name('stock.store');
    Route::get   ('/stock/{stock}',         [StockController::class, 'show'])->middleware('permission:stock.view')->name('stock.show');
    Route::get   ('/stock/{stock}/edit',    [StockController::class, 'edit'])->middleware('permission:stock.edit')->name('stock.edit');
    Route::put   ('/stock/{stock}',         [StockController::class, 'update'])->middleware('permission:stock.edit')->name('stock.update');
    Route::post  ('/stock/{stock}/receive', [StockController::class, 'receive'])->middleware('permission:stock.edit')->name('stock.receive');
    Route::post  ('/stock/{stock}/adjust',  [StockController::class, 'adjust'])->middleware('permission:stock.edit')->name('stock.adjust');
    Route::delete('/stock/{stock}',         [StockController::class, 'destroy'])->middleware('permission:stock.delete')->name('stock.destroy');

    // Suppliers (procurement directory)
    Route::get   ('/suppliers',                 [SupplierController::class, 'index'])->middleware('permission:supplier.view')->name('suppliers.index');
    Route::get   ('/suppliers/create',          [SupplierController::class, 'create'])->middleware('permission:supplier.create')->name('suppliers.create');
    Route::post  ('/suppliers',                 [SupplierController::class, 'store'])->middleware('permission:supplier.create')->name('suppliers.store');
    Route::get   ('/suppliers/{supplier}/edit', [SupplierController::class, 'edit'])->middleware('permission:supplier.edit')->name('suppliers.edit');
    Route::put   ('/suppliers/{supplier}',      [SupplierController::class, 'update'])->middleware('permission:supplier.edit')->name('suppliers.update');
    Route::delete('/suppliers/{supplier}',      [SupplierController::class, 'destroy'])->middleware('permission:supplier.delete')->name('suppliers.destroy');

    // Settings
    Route::get('/settings',                           [SettingController::class, 'index'])->middleware('permission:setting.configure')->name('settings.index');
    Route::get('/settings/brands',                    [SettingController::class, 'brands'])->middleware('permission:setting.configure')->name('settings.brands.index');
    Route::get('/settings/brands/{brand}',            [SettingController::class, 'editBrand'])->middleware('permission:setting.configure')->name('settings.brands.edit');
    Route::put('/settings/brands/{brand}',            [SettingController::class, 'updateBrand'])->middleware('permission:setting.configure')->name('settings.brands.update');
    Route::get('/settings/app',                       [SettingController::class, 'app'])->middleware('permission:setting.configure')->name('settings.app');
    Route::put('/settings/app',                       [SettingController::class, 'updateApp'])->middleware('permission:setting.configure')->name('settings.app.update');
    Route::get ('/settings/whatsapp',                 [SettingController::class, 'whatsapp'])->middleware('permission:setting.configure')->name('settings.whatsapp');
    Route::put ('/settings/whatsapp',                 [SettingController::class, 'updateWhatsapp'])->middleware('permission:setting.configure')->name('settings.whatsapp.update');
    Route::post('/settings/whatsapp/test',            [SettingController::class, 'testWhatsapp'])->middleware('permission:setting.configure')->name('settings.whatsapp.test');
    Route::get ('/settings/sms',                      [SettingController::class, 'sms'])->middleware('permission:setting.configure')->name('settings.sms');
    Route::put ('/settings/sms',                      [SettingController::class, 'updateSms'])->middleware('permission:setting.configure')->name('settings.sms.update');
    Route::post('/settings/sms/test',                 [SettingController::class, 'testSms'])->middleware('permission:setting.configure')->name('settings.sms.test');
    Route::get ('/settings/loan-reminders',           [SettingController::class, 'loanReminders'])->middleware('permission:setting.configure')->name('settings.loanReminders');
    Route::put ('/settings/loan-reminders',           [SettingController::class, 'updateLoanReminders'])->middleware('permission:setting.configure')->name('settings.loanReminders.update');
    Route::post('/settings/loan-reminders/run',       [SettingController::class, 'runLoanReminders'])->middleware('permission:setting.configure')->name('settings.loanReminders.run');
    Route::get ('/settings/invoice-reminders',        [SettingController::class, 'invoiceReminders'])->middleware('permission:setting.configure')->name('settings.invoiceReminders');
    Route::put ('/settings/invoice-reminders',        [SettingController::class, 'updateInvoiceReminders'])->middleware('permission:setting.configure')->name('settings.invoiceReminders.update');
    Route::post('/settings/invoice-reminders/run',    [SettingController::class, 'runInvoiceReminders'])->middleware('permission:setting.configure')->name('settings.invoiceReminders.run');
    Route::get ('/settings/digest',                   [SettingController::class, 'digest'])->middleware('permission:setting.configure')->name('settings.digest');
    Route::put ('/settings/digest',                   [SettingController::class, 'updateDigest'])->middleware('permission:setting.configure')->name('settings.digest.update');
    Route::post('/settings/digest/run',               [SettingController::class, 'runDigest'])->middleware('permission:setting.configure')->name('settings.digest.run');
    Route::get   ('/settings/roles',                  [SettingController::class, 'roles'])->middleware('permission:setting.configure')->name('settings.roles');
    Route::post  ('/settings/roles',                  [SettingController::class, 'storeRole'])->middleware('permission:setting.configure')->name('settings.roles.store');
    Route::get   ('/settings/roles/{role}/edit',      [SettingController::class, 'editRole'])->middleware('permission:setting.configure')->name('settings.roles.edit');
    Route::put   ('/settings/roles/{role}',           [SettingController::class, 'updateRole'])->middleware('permission:setting.configure')->name('settings.roles.update');
    Route::delete('/settings/roles/{role}',           [SettingController::class, 'destroyRole'])->middleware('permission:setting.configure')->name('settings.roles.destroy');

    Route::get   ('/settings/users',                  [SettingController::class, 'users'])->middleware('permission:setting.configure')->name('settings.users.index');
    Route::get   ('/settings/users/create',           [SettingController::class, 'createUser'])->middleware('permission:setting.configure')->name('settings.users.create');
    Route::post  ('/settings/users',                  [SettingController::class, 'storeUser'])->middleware('permission:setting.configure')->name('settings.users.store');
    Route::get   ('/settings/users/{user}/edit',      [SettingController::class, 'editUser'])->middleware('permission:setting.configure')->name('settings.users.edit');
    Route::put   ('/settings/users/{user}',           [SettingController::class, 'updateUser'])->middleware('permission:setting.configure')->name('settings.users.update');
    Route::delete('/settings/users/{user}',           [SettingController::class, 'destroyUser'])->middleware('permission:setting.configure')->name('settings.users.destroy');

    // Audit log (read-only viewer over audit_logs)
    Route::get('/audit', [AuditLogController::class, 'index'])->middleware('permission:audit.view')->name('audit.index');

    // Money-out approvals inbox
    Route::get ('/approvals',      [\App\Http\Controllers\ApprovalsController::class, 'index'])->middleware('permission:expense.view')->name('approvals.index');
    Route::post('/approvals/bulk', [\App\Http\Controllers\ApprovalsController::class, 'bulk'])->middleware('permission:expense.approve')->name('approvals.bulk');

    // Notifications (per-user)
    Route::get ('/notifications',                       [\App\Http\Controllers\NotificationsController::class, 'index'])->name('notifications.index');
    Route::get ('/notifications/preferences',           [\App\Http\Controllers\NotificationsController::class, 'preferences'])->name('notifications.preferences');
    Route::put ('/notifications/preferences',           [\App\Http\Controllers\NotificationsController::class, 'savePreferences'])->name('notifications.preferences.save');
    Route::post('/notifications/{notification}/read',   [\App\Http\Controllers\NotificationsController::class, 'read'])->name('notifications.read');
    Route::post('/notifications/read-all',              [\App\Http\Controllers\NotificationsController::class, 'readAll'])->name('notifications.readAll');

    // Command-palette search
    Route::get('/api/search', \App\Http\Controllers\SearchController::class)->name('api.search');

    // Reports
    Route::get('/reports',            [ReportsController::class, 'index'])->middleware('permission:report.view')->name('reports.index');
    Route::get('/reports/sales',      [ReportsController::class, 'sales'])->middleware('permission:report.view')->name('reports.sales');
    Route::get('/reports/sales.csv',  [ReportsController::class, 'salesExport'])->middleware('permission:report.export')->name('reports.sales.export');
    Route::get('/reports/ar',         [ReportsController::class, 'arAging'])->middleware('permission:report.view')->name('reports.ar');
    Route::get('/reports/ar.csv',     [ReportsController::class, 'arAgingExport'])->middleware('permission:report.export')->name('reports.ar.export');
    Route::get('/reports/expenses',   [ReportsController::class, 'expenses'])->middleware('permission:report.view')->name('reports.expenses');
    Route::get('/reports/expenses.csv', [ReportsController::class, 'expensesExport'])->middleware('permission:report.export')->name('reports.expenses.export');
    Route::get('/reports/payroll',    [ReportsController::class, 'payroll'])->middleware('permission:report.view')->name('reports.payroll');
    Route::get('/reports/payroll.csv', [ReportsController::class, 'payrollExport'])->middleware('permission:report.export')->name('reports.payroll.export');
    Route::get('/reports/activities',         [ReportsController::class, 'activities'])->middleware('permission:report.view')->name('reports.activities');
    Route::get('/reports/activities/daily',   [ReportsController::class, 'dailyActivities'])->middleware('permission:report.view')->name('reports.activitiesDaily');
    Route::get('/reports/activities/daily.csv', [ReportsController::class, 'dailyActivitiesExport'])->middleware('permission:report.export')->name('reports.activitiesDaily.export');
    Route::get('/reports/cashflow',     [ReportsController::class, 'cashflow'])->middleware('permission:report.view')->name('reports.cashflow');
    Route::get('/reports/cashflow.csv', [ReportsController::class, 'cashflowExport'])->middleware('permission:report.export')->name('reports.cashflow.export');
    Route::get('/reports/productivity',     [ReportsController::class, 'productivity'])->middleware('permission:report.view')->name('reports.productivity');
    Route::get('/reports/productivity.csv', [ReportsController::class, 'productivityExport'])->middleware('permission:report.export')->name('reports.productivity.export');
    Route::get('/reports/pnl',     [ReportsController::class, 'pnl'])->middleware('permission:report.view')->name('reports.pnl');
    Route::get('/reports/pnl.csv', [ReportsController::class, 'pnlExport'])->middleware('permission:report.export')->name('reports.pnl.export');
    Route::get('/reports/vat',     [ReportsController::class, 'vat'])->middleware('permission:report.view')->name('reports.vat');
    Route::get('/reports/vat.csv', [ReportsController::class, 'vatExport'])->middleware('permission:report.export')->name('reports.vat.export');

    // Automation rules (if-this-then-that engine over invoices/tasks/leads/recurring)
    Route::get   ('/automation',                       [AutomationController::class, 'index'])->middleware('permission:automation.view')->name('automation.index');
    Route::get   ('/automation/create',                [AutomationController::class, 'create'])->middleware('permission:automation.create')->name('automation.create');
    Route::post  ('/automation',                       [AutomationController::class, 'store'])->middleware('permission:automation.create')->name('automation.store');
    Route::get   ('/automation/{automation}',          [AutomationController::class, 'show'])->middleware('permission:automation.view')->name('automation.show');
    Route::get   ('/automation/{automation}/edit',     [AutomationController::class, 'edit'])->middleware('permission:automation.edit')->name('automation.edit');
    Route::put   ('/automation/{automation}',          [AutomationController::class, 'update'])->middleware('permission:automation.edit')->name('automation.update');
    Route::post  ('/automation/{automation}/run',      [AutomationController::class, 'runNow'])->middleware('permission:automation.edit')->name('automation.runNow');
    Route::delete('/automation/{automation}',          [AutomationController::class, 'destroy'])->middleware('permission:automation.delete')->name('automation.destroy');
});

Route::view('/offline', 'offline')->name('offline');

Route::post('/webhooks/nextsms/delivery', [\App\Http\Controllers\NextSmsWebhookController::class, 'delivery'])
    ->middleware('throttle:120,1')
    ->name('webhooks.nextsms.delivery')
    ->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class]);

Route::get ('/webhooks/whatsapp', [\App\Http\Controllers\WhatsAppWebhookController::class, 'verify'])
    ->middleware('throttle:30,1')
    ->name('webhooks.whatsapp.verify');
Route::post('/webhooks/whatsapp', [\App\Http\Controllers\WhatsAppWebhookController::class, 'receive'])
    ->middleware('throttle:300,1')
    ->name('webhooks.whatsapp.receive')
    ->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class]);

// Public document verification (QR scan target)
Route::get('/r/inv/{token}', [\App\Http\Controllers\PublicDocumentController::class, 'invoice'])->name('public.invoice');
Route::get('/r/rcp/{token}', [\App\Http\Controllers\PublicDocumentController::class, 'receipt'])->name('public.receipt');

// Client portal — passwordless magic link
Route::get ('/portal',                [\App\Http\Controllers\ClientPortalController::class, 'landing'])->name('portal.landing');
Route::get ('/portal/enter/{token}',  [\App\Http\Controllers\ClientPortalController::class, 'enter'])->middleware('throttle:10,1')->name('portal.enter');
Route::post('/portal/logout',         [\App\Http\Controllers\ClientPortalController::class, 'logout'])->name('portal.logout');
Route::middleware('portal.auth')->group(function () {
    Route::get('/portal/dashboard',           [\App\Http\Controllers\ClientPortalController::class, 'dashboard'])->name('portal.dashboard');
    Route::get('/portal/invoices/{invoice}',  [\App\Http\Controllers\ClientPortalController::class, 'invoice'])->name('portal.invoice');
    Route::get('/portal/receipts/{receipt}',  [\App\Http\Controllers\ClientPortalController::class, 'receipt'])->name('portal.receipt');
    Route::post('/portal/invoices/{invoice}/proof', [\App\Http\Controllers\ClientPortalController::class, 'submitProof'])->name('portal.invoice.submitProof');
});
