<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\HR\EmployeeController;
use App\Http\Controllers\HR\EmployeeBusinessCardController;
use App\Http\Controllers\Master\DivisionController;
use App\Http\Controllers\Master\PositionController;
use App\Http\Controllers\Master\ProjectController;
use App\Http\Controllers\LeaveApprovalSettingController;
use App\Http\Controllers\HR\LeaveRequestController;
use App\Http\Controllers\HR\SpdController;
use App\Http\Controllers\HR\SpdApprovalController;
use App\Http\Controllers\Master\CostLevelController;
use App\Http\Controllers\HR\SpdReportController;
use App\Http\Controllers\HR\SpdReportApprovalController;
use Illuminate\Support\Facades\Mail;

// =========================
// Guest
// =========================

Route::middleware('guest')->group(function () {

    Route::get('/login', [AuthController::class, 'showLogin'])
        ->name('login');

    Route::post('/login', [AuthController::class, 'login'])
        ->name('login.submit');
});


// =========================
// Public Digital Business Card (Guest / QR Scan)
// =========================

Route::middleware('throttle:60,1')->group(function () {
    Route::get('/c/{token}', [\App\Http\Controllers\Public\PublicBusinessCardController::class, 'show'])
        ->name('public.business-card.show');

    Route::get('/c/{token}/vcf', [\App\Http\Controllers\Public\PublicBusinessCardController::class, 'downloadVcf'])
        ->name('public.business-card.vcf');
});


// =========================
// Authentication
// =========================

Route::middleware('auth')->group(function () {

    // Logout
        Route::post('/logout', [AuthController::class, 'logout'])
            ->name('logout');

        // Change Password
        Route::get('/password/change', function () {
            return view('auth.change-password');
        })->name('password.change');

        Route::post('/password/change', [AuthController::class, 'changePassword'])
            ->name('password.change.update');

    
    // Approval Manager 
    Route::middleware('role:Employee Approval')->group(function () {

        //Leave Approval Routes

        Route::get('/leave-approvals', [LeaveRequestController::class, 'managerIndex'])
            ->name('leave-approvals.index');

        Route::get('/leave-approvals/{leaveRequest}', [LeaveRequestController::class, 'managerShow'])
            ->name('leave-approvals.show');

        Route::post('/leave-approvals/{leaveRequest}/approve', [LeaveRequestController::class, 'managerApprove'])
            ->name('leave-approvals.approve');

        Route::post('/leave-approvals/{leaveRequest}/reject', [LeaveRequestController::class, 'managerReject'])
            ->name('leave-approvals.reject');


        // SPD Approval Routes

        Route::get('/spd-approvals', [SpdApprovalController::class, 'index'])
        ->name('spd.approvals.index');

        Route::get('/spd-approvals/{spd}', [SpdApprovalController::class, 'show'])
        ->name('spd.approvals.show');

        Route::post('/spd-approvals/{spd}/approve', [SpdApprovalController::class, 'approve'])
        ->name('spd.approvals.approve');

        Route::post('/spd-approvals/{spd}/reject', [SpdApprovalController::class, 'reject'])
        ->name('spd.approvals.reject');

        
        // SPD Approval Email Confirmation
        Route::get(
            '/spd-approvals/{spd}/email-confirm/{stage}',
            [SpdApprovalController::class, 'emailConfirm']
        )
            ->middleware('signed')
            ->name('spd.approvals.email-confirm');


        // SPD Report Approval Routes

        Route::get('/spd-report-approvals', [SpdReportApprovalController::class, 'index'])
            ->name('spd-report-approvals.index');

        Route::get('/spd-report-approvals/{spdReport}', [SpdReportApprovalController::class, 'show'])
            ->name('spd-report-approvals.show');

        Route::post('/spd-report-approvals/{spdReport}/approve', [SpdReportApprovalController::class, 'approve'])
            ->name('spd-report-approvals.approve');

        Route::post('/spd-report-approvals/{spdReport}/reject', [SpdReportApprovalController::class, 'reject'])
            ->name('spd-report-approvals.reject');

        
        // SPD Report Approval Email Confirmation
        Route::get(
            '/spd-report-approvals/{spdReport}/email-confirm',
            [SpdReportApprovalController::class, 'emailConfirm']
        )
            ->middleware('signed')
            ->name('spd-report-approvals.email-confirm');


    });

    Route::get('/leave-approvals/{leaveRequest}/email-approve',[LeaveRequestController::class, 'managerApproveFromEmail'])
    ->middleware('signed')
    ->name('leave-approvals.email-approve');



  // HR Monitoring - HRD ONLY
    Route::middleware('role:HRD')->group(function () {
        
        //Leave Monitoring Routes
        Route::get('/leave-monitoring', [LeaveRequestController::class, 'hrIndex'])
            ->name('leave-monitoring.index');

        Route::get('/leave-monitoring/{leaveRequest}', [LeaveRequestController::class, 'monitoringShow'])
            ->name('leave-monitoring.show');

        // SPD Report Monitoring 
        Route::get('/spd-report-monitoring', [SpdReportController::class, 'hrMonitoring']) 
            ->name('spd-report-monitoring.index');
        Route::get('/spd-report-monitoring/{spdReport}', [SpdReportController::class, 'hrMonitoringShow'])
            ->name('spd-report-monitoring.show');
    });
});


// =========================
// EIMS Application
// =========================

Route::middleware(['auth', 'force.password.change'])->group(function () {

// Dashboard
    Route::get('/', [\App\Http\Controllers\DashboardController::class, 'index'])->name('dashboard');


// Master
Route::middleware('role:System Administrator')->group(function () {

    Route::resource('divisions', DivisionController::class);
    Route::resource('positions', PositionController::class);
    Route::resource('projects', ProjectController::class);
    Route::resource('cost-levels', CostLevelController::class);

});


// HR
    Route::resource('employees', EmployeeController::class);

    // Digital Business Card (Internal)
    Route::prefix('employees/{employee}/business-card')->name('employees.business-card.')->group(function () {
        Route::get('/', [EmployeeBusinessCardController::class, 'show'])->name('show');
        Route::put('/', [EmployeeBusinessCardController::class, 'update'])->name('update');
        Route::get('/qr', [EmployeeBusinessCardController::class, 'downloadQr'])->name('qr');
        Route::get('/pdf', [EmployeeBusinessCardController::class, 'downloadPdf'])->name('pdf');
    });

    Route::get('/leave-requests',[LeaveRequestController::class, 'index'])
    ->name('leave-requests.index');

    Route::get('/leave-requests/create',[LeaveRequestController::class, 'create'])
    ->name('leave-requests.create');

    Route::post('/leave-requests',[LeaveRequestController::class, 'store'])
    ->name('leave-requests.store');

    Route::get('/leave-requests/{leaveRequest}/pdf', [LeaveRequestController::class, 'pdf'])
    ->name('leave-requests.pdf');

    Route::get('/leave-requests/{leaveRequest}', [LeaveRequestController::class, 'show'])
    ->name('leave-requests.show');

    Route::delete('/leave-requests/{leaveRequest}', [LeaveRequestController::class, 'destroy'])
    ->name('leave-requests.destroy');

// SPD Report Routes
    Route::get('/spd-reports', [SpdReportController::class, 'index'])
        ->name('spd-reports.index');

    Route::get('/spd-reports/create', [SpdReportController::class, 'create'])
        ->name('spd-reports.create');

    Route::post('/spd-reports', [SpdReportController::class, 'store'])
        ->name('spd-reports.store');

    Route::get('/spd-reports/{spdReport}', [SpdReportController::class, 'show'])
        ->name('spd-reports.show');
    Route::get('/spd-reports/{spdReport}/pdf',[SpdReportController::class, 'pdf'])
        ->name('spd-reports.pdf');


// SPD Routes
    Route::middleware('auth')->group(function () {

    Route::get('/spds', [SpdController::class, 'index'])
        ->name('spds.index');

    Route::get('/spds/create', [SpdController::class, 'create'])
        ->name('spds.create');

    Route::post('/spds', [SpdController::class, 'store'])
        ->name('spds.store');

    Route::get('/spds/{spd}/pdf', [SpdController::class, 'pdf'])
        ->name('spds.pdf');

    Route::get('/spds/{spd}', [SpdController::class, 'show'])
        ->name('spds.show');

    Route::delete('/spds/{spd}', [SpdController::class, 'destroy'])
    ->name('spds.destroy');

});

 // User Management
    Route::resource('users', UserController::class);

    Route::get(
        '/leave-approval-settings',
        [LeaveApprovalSettingController::class, 'edit']
        )->name('leave-approval-settings.edit');

    Route::put(
        '/leave-approval-settings',
        [LeaveApprovalSettingController::class, 'update']
        )->name('leave-approval-settings.update');

    // Travel Management - Master Vendors & Requests
    Route::prefix('travel')->name('travel.')->group(function () {
        // Central Travel Requests & Project Travel Requests
        Route::get('requests', [\App\Http\Controllers\Travel\TravelRequestController::class, 'index'])
            ->name('requests.index');
        Route::get('requests/create', [\App\Http\Controllers\Travel\TravelRequestController::class, 'create'])
            ->name('requests.create');
        Route::post('requests', [\App\Http\Controllers\Travel\TravelRequestController::class, 'store'])
            ->name('requests.store');
        Route::post('requests/merge-spds', [\App\Http\Controllers\Travel\TravelRequestController::class, 'mergeSpds'])
            ->name('requests.merge-spds');
        Route::get('requests/{travelRequest}', [\App\Http\Controllers\Travel\TravelRequestController::class, 'show'])
            ->name('requests.show');
        Route::post('requests/{travelRequest}/approve', [\App\Http\Controllers\Travel\TravelRequestController::class, 'approve'])
            ->name('requests.approve');
        Route::post('requests/{travelRequest}/revision', [\App\Http\Controllers\Travel\TravelRequestController::class, 'requestRevision'])
            ->name('requests.revision');
        Route::post('requests/{travelRequest}/cancel', [\App\Http\Controllers\Travel\TravelRequestController::class, 'cancel'])
            ->name('requests.cancel');
        Route::delete('requests/{travelRequest}', [\App\Http\Controllers\Travel\TravelRequestController::class, 'destroy'])
            ->name('requests.destroy');
        Route::post('requests/{travelRequest}/return-booking', [\App\Http\Controllers\Travel\TravelBookingController::class, 'storeReturnBooking'])
            ->name('requests.return-booking');
        Route::post('requests/{travelRequest}/manual-booking', [\App\Http\Controllers\Travel\TravelBookingController::class, 'storeManualBooking'])
            ->name('requests.manual-booking');

        // Inquiries & Quotations (Internal HR/GA HO & Site)
        Route::get('inquiries/create', [\App\Http\Controllers\Travel\TravelInquiryController::class, 'create'])
            ->name('inquiries.create');
        Route::post('inquiries', [\App\Http\Controllers\Travel\TravelInquiryController::class, 'store'])
            ->name('inquiries.store');
        Route::get('inquiries/{inquiry}', [\App\Http\Controllers\Travel\TravelInquiryController::class, 'show'])
            ->name('inquiries.show');
        Route::post('inquiries/{inquiry}/resend', [\App\Http\Controllers\Travel\TravelInquiryController::class, 'resend'])
            ->name('inquiries.resend');
        Route::post('inquiries/{inquiry}/poll', [\App\Http\Controllers\Travel\TravelInquiryController::class, 'pollReplies'])
            ->name('inquiries.poll');
        Route::post('inquiries/{inquiry}/revision', [\App\Http\Controllers\Travel\TravelInquiryController::class, 'revision'])
            ->name('inquiries.revision');
        Route::post('inquiries/{inquiry}/reject', [\App\Http\Controllers\Travel\TravelInquiryController::class, 'reject'])
            ->name('inquiries.reject');
        Route::post('email-messages/{message}/review', [\App\Http\Controllers\Travel\TravelInquiryController::class, 'reviewMessage'])
            ->name('email-messages.review');
        Route::get('email-attachments/{attachment}/download', [\App\Http\Controllers\Travel\TravelInquiryController::class, 'downloadAttachment'])
            ->name('email-attachments.download');

        Route::get('inquiries/{inquiry}/quotations/create', [\App\Http\Controllers\Travel\VendorQuotationController::class, 'create'])
            ->name('quotations.create');
        Route::post('inquiries/{inquiry}/quotations', [\App\Http\Controllers\Travel\VendorQuotationController::class, 'store'])
            ->name('quotations.store');
        Route::get('inquiries/{inquiry}/quotations/review', [\App\Http\Controllers\Travel\VendorQuotationController::class, 'review'])
            ->name('quotations.review');
        Route::post('quotations/{package}/select', [\App\Http\Controllers\Travel\VendorQuotationController::class, 'select'])
            ->name('quotations.select');

        // Confirmed Bookings & Tickets (Internal HR/GA HO)
        Route::get('bookings', [\App\Http\Controllers\Travel\TravelBookingController::class, 'index'])
            ->name('bookings.index');
        Route::get('bookings/{booking}', [\App\Http\Controllers\Travel\TravelBookingController::class, 'show'])
            ->name('bookings.show');
        Route::put('bookings/{booking}', [\App\Http\Controllers\Travel\TravelBookingController::class, 'update'])
            ->name('bookings.update');
        Route::post('bookings/{booking}/passengers', [\App\Http\Controllers\Travel\TravelBookingController::class, 'addPassenger'])
            ->name('bookings.passengers.store');
        Route::post('bookings/{booking}/send-final-confirmation', [\App\Http\Controllers\Travel\TravelBookingController::class, 'sendFinalConfirmation'])
            ->name('bookings.send-final-confirmation');
        Route::post('bookings/{booking}/issue-ticket', [\App\Http\Controllers\Travel\TravelBookingController::class, 'issueTicket'])
            ->name('bookings.issue-ticket');
        Route::post('bookings/{booking}/cancel', [\App\Http\Controllers\Travel\TravelBookingController::class, 'cancel'])
            ->name('bookings.cancel');
        Route::post('bookings/{booking}/tickets', [\App\Http\Controllers\Travel\TravelBookingController::class, 'uploadTicket'])
            ->name('bookings.tickets.store');
        Route::post('tickets/{ticket}/verify', [\App\Http\Controllers\Travel\TravelBookingController::class, 'verifyTicket'])
            ->name('tickets.verify');
        Route::get('tickets/{ticket}/download', [\App\Http\Controllers\Travel\TravelBookingController::class, 'downloadTicket'])
            ->name('tickets.download');

        Route::resource('vendors', \App\Http\Controllers\Travel\MasterVendorController::class);
        Route::post('vendors/{vendor}/activate', [\App\Http\Controllers\Travel\MasterVendorController::class, 'activate'])
            ->name('vendors.activate');
        Route::post('vendors/{vendor}/credit-limit', [\App\Http\Controllers\Travel\VendorCreditLimitController::class, 'update'])
            ->name('vendors.credit-limit.update');

        // Travel Orders Register & Detail (HR/GA HO & Site)
        Route::get('orders', [\App\Http\Controllers\Travel\TravelOrderController::class, 'index'])
            ->name('orders.index');
        Route::get('orders/{order}', [\App\Http\Controllers\Travel\TravelOrderController::class, 'show'])
            ->name('orders.show');
        Route::get('orders/{order}/tickets/{ticket}/download', [\App\Http\Controllers\Travel\TravelOrderController::class, 'downloadTicket'])
            ->name('orders.tickets.download');

        // RFP & Invoice Management (GA HO & Finance)
        Route::get('rfps', [\App\Http\Controllers\Travel\TravelRfpController::class, 'index'])
            ->name('rfps.index');
        Route::get('rfps/create', [\App\Http\Controllers\Travel\TravelRfpController::class, 'create'])
            ->name('rfps.create');
        Route::post('rfps', [\App\Http\Controllers\Travel\TravelRfpController::class, 'store'])
            ->name('rfps.store');
        Route::get('rfps/{rfp}', [\App\Http\Controllers\Travel\TravelRfpController::class, 'show'])
            ->name('rfps.show');
        Route::get('rfps/{rfp}/invoice/download', [\App\Http\Controllers\Travel\TravelRfpController::class, 'downloadInvoice'])
            ->name('rfps.invoice.download');
        Route::post('rfps/{rfp}/invoice', [\App\Http\Controllers\Travel\TravelRfpController::class, 'uploadInvoice'])
            ->name('rfps.invoice.upload');
        Route::post('rfps/{rfp}/mark-as-paid', [\App\Http\Controllers\Travel\TravelRfpController::class, 'markAsPaid'])
            ->name('rfps.mark-as-paid');

        // Finance RFP & Invoice Monitoring (Finance & Admin)
        Route::get('finance/rfps', [\App\Http\Controllers\Travel\TravelFinanceRfpController::class, 'index'])
            ->name('finance.rfps.index');
        Route::get('finance/rfps/{rfp}', [\App\Http\Controllers\Travel\TravelFinanceRfpController::class, 'show'])
            ->name('finance.rfps.show');
        Route::patch('finance/rfps/{rfp}/due-date', [\App\Http\Controllers\Travel\TravelFinanceRfpController::class, 'updateDueDate'])
            ->name('finance.rfps.due-date.update');
        Route::post('finance/rfps/{rfp}/mark-as-paid', [\App\Http\Controllers\Travel\TravelFinanceRfpController::class, 'markAsPaid'])
            ->name('finance.rfps.mark-as-paid');

        // Finance Vendor Payment Report (Finance Only)
        Route::get('finance/payment-report', [\App\Http\Controllers\Travel\VendorPaymentReportController::class, 'index'])
            ->name('finance.payment-report.index');
        Route::get('finance/payment-report/export/excel', [\App\Http\Controllers\Travel\VendorPaymentReportController::class, 'exportExcel'])
            ->name('finance.payment-report.export.excel');
        Route::get('finance/payment-report/export/pdf', [\App\Http\Controllers\Travel\VendorPaymentReportController::class, 'exportPdf'])
            ->name('finance.payment-report.export.pdf');

        // Finance Vendor Outstanding Report (Finance Only)
        Route::get('finance/outstanding-report', [\App\Http\Controllers\Travel\VendorOutstandingReportController::class, 'index'])
            ->name('finance.outstanding-report.index');
        Route::post('finance/outstanding-report/send-email', [\App\Http\Controllers\Travel\VendorOutstandingReportController::class, 'sendEmail'])
            ->name('finance.outstanding-report.send-email');
        Route::get('finance/outstanding-report/export/excel', [\App\Http\Controllers\Travel\VendorOutstandingReportController::class, 'exportExcel'])
            ->name('finance.outstanding-report.export.excel');
        Route::get('finance/outstanding-report/export/pdf', [\App\Http\Controllers\Travel\VendorOutstandingReportController::class, 'exportPdf'])
            ->name('finance.outstanding-report.export.pdf');
    });

    // System Administration: Centralized Notification Settings & System Activity Log (System Administrator only)
    Route::middleware('role:System Administrator')->prefix('admin')->name('admin.')->group(function () {
        Route::get('dashboard', [\App\Http\Controllers\DashboardController::class, 'adminDashboard'])
            ->name('dashboard');
        Route::prefix('notification-settings')->name('notification-settings.')->group(function () {
            Route::middleware('permission:notification-setting.view')->group(function () {
                Route::get('/', [\App\Http\Controllers\Admin\NotificationSettingController::class, 'index'])
                    ->name('index');
                Route::get('{setting}', [\App\Http\Controllers\Admin\NotificationSettingController::class, 'show'])
                    ->name('show');
            });

            Route::middleware('permission:notification-setting.manage')->group(function () {
                Route::patch('{setting}/toggle', [\App\Http\Controllers\Admin\NotificationSettingController::class, 'toggleMaster'])
                    ->name('toggle');
                Route::post('{setting}/recipients', [\App\Http\Controllers\Admin\NotificationSettingController::class, 'storeRecipient'])
                    ->name('recipients.store');
                Route::put('{setting}/recipients/{recipient}', [\App\Http\Controllers\Admin\NotificationSettingController::class, 'updateRecipient'])
                    ->name('recipients.update');
                Route::patch('{setting}/recipients/{recipient}/toggle', [\App\Http\Controllers\Admin\NotificationSettingController::class, 'toggleRecipient'])
                    ->name('recipients.toggle');
                Route::delete('{setting}/recipients/{recipient}', [\App\Http\Controllers\Admin\NotificationSettingController::class, 'destroyRecipient'])
                    ->name('recipients.destroy');
                Route::put('{setting}/schedule', [\App\Http\Controllers\Admin\NotificationSettingController::class, 'updateSchedule'])
                    ->name('schedule.update');
                Route::patch('{setting}/schedule/toggle', [\App\Http\Controllers\Admin\NotificationSettingController::class, 'toggleSchedule'])
                    ->name('schedule.toggle');
                Route::put('{setting}/template', [\App\Http\Controllers\Admin\NotificationSettingController::class, 'updateTemplate'])
                    ->name('template.update');
                Route::delete('{setting}/template', [\App\Http\Controllers\Admin\NotificationSettingController::class, 'resetTemplate'])
                    ->name('template.reset');
                Route::put('{setting}/threshold', [\App\Http\Controllers\Admin\NotificationSettingController::class, 'updateThreshold'])
                    ->name('threshold.update');
            });
        });

        Route::prefix('system-activity-logs')->name('system-activity-logs.')->group(function () {
            Route::get('/', [\App\Http\Controllers\Admin\SystemActivityLogController::class, 'index'])
                ->name('index');
            Route::get('activities/{activityLog}', [\App\Http\Controllers\Admin\SystemActivityLogController::class, 'showActivity'])
                ->name('show');
            Route::get('delivery-logs/{deliveryLog}', [\App\Http\Controllers\Admin\SystemActivityLogController::class, 'showDeliveryLog'])
                ->name('delivery-logs.show');
            Route::get('config-audits/{auditLog}', [\App\Http\Controllers\Admin\SystemActivityLogController::class, 'showConfigAudit'])
                ->name('config-audits.show');
        });
    });

    // Legacy Travel Notification Settings & Delivery Log routes (restricted to System Administrator, redirects to centralized UI)
    Route::middleware('role:System Administrator')->prefix('notification-settings')->name('notification-settings.')->group(function () {
        Route::prefix('travel')->name('travel.')->group(function () {
            Route::get('delivery-logs', [\App\Http\Controllers\Notification\TravelNotificationDeliveryLogController::class, 'index'])
                ->name('delivery-logs.index');
            Route::get('delivery-logs/{deliveryLog}', [\App\Http\Controllers\Notification\TravelNotificationDeliveryLogController::class, 'show'])
                ->name('delivery-logs.show');

            Route::middleware('permission:notification-setting.view')->group(function () {
                Route::get('recipients', [\App\Http\Controllers\Notification\TravelNotificationSettingController::class, 'index'])
                    ->name('recipients.index');
            });

            Route::middleware('permission:notification-setting.manage')->group(function () {
                Route::post('recipients', [\App\Http\Controllers\Notification\TravelNotificationSettingController::class, 'storeRecipient'])
                    ->name('recipients.store');
                Route::put('recipients/{recipient}', [\App\Http\Controllers\Notification\TravelNotificationSettingController::class, 'updateRecipient'])
                    ->name('recipients.update');
                Route::patch('recipients/{recipient}/toggle', [\App\Http\Controllers\Notification\TravelNotificationSettingController::class, 'toggleRecipient'])
                    ->name('recipients.toggle');

                Route::put('schedule', [\App\Http\Controllers\Notification\TravelNotificationSettingController::class, 'updateSchedule'])
                    ->name('schedule.update');
                Route::patch('schedule/toggle', [\App\Http\Controllers\Notification\TravelNotificationSettingController::class, 'toggleSchedule'])
                    ->name('schedule.toggle');
            });
        });
    });
});



