<?php



use App\Http\Controllers\WebController;
use App\Http\Controllers\Admin\SpesBatchController;
use App\Http\Controllers\Admin\ApplicationManagementController;
use App\Http\Controllers\Admin\AttendanceTrackingController;
use App\Http\Controllers\Admin\DeploymentManagementController;
use App\Http\Controllers\Admin\EmploymentHistoryController;
use App\Http\Controllers\Admin\LogbookController;
use App\Http\Controllers\Admin\LoginActivityController;
use App\Http\Controllers\Admin\PayrollManagementController;
use App\Http\Controllers\Admin\RenewalManagementController;
use App\Http\Controllers\Admin\ReportsAndAnalyticsController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\SpesManagementController;
use App\Http\Controllers\Admin\ActivityLogsController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\AnnouncementManagementController;
use App\Http\Controllers\Admin\AdminNotificationController;
use App\Http\Controllers\Admin\AccountManagementController;
use App\Http\Controllers\Admin\MessagesController;
use Illuminate\Support\Facades\Route;

// Web Routes
Route::get('/', [WebController::class, 'home'])->name('home');
Route::get('/about', [WebController::class, 'about'])->name('about');
Route::get('/services', [WebController::class, 'services'])->name('services');
Route::get('/announcements', [WebController::class, 'announcements'])->name('announcements');
Route::get('/contact', [WebController::class, 'contact'])->name('contact');
Route::get('/procedures', [WebController::class, 'procedures'])->name('procedures');
Route::get('/privacy-policy', [WebController::class, 'privacyPolicy'])->name('privacy.policy');
Route::get('/terms-of-service', [WebController::class, 'termsOfService'])->name('terms.service');


Route::middleware(['auth', 'verified'])->group(function () {

    //----------------- Admin -----------------//
    Route::middleware(['role:Admin'])->prefix('admin')->group(function () {


        //----------------- Dashboard -----------------//
        Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');

        //----------------- Spes Batch -----------------//
        Route::get('spes-batch', [SpesBatchController::class, 'index'])->name('spes_batch');
        Route::post('spes-batch/start-new-batch', [SpesBatchController::class, 'startNewBatch'])->name('spes_batch.startNewBatch');
        Route::post('spes-batch/end-batch', [SpesBatchController::class, 'endBatch'])->name('spes_batch.endBatch');
        Route::get('spes-batch/statistics', [SpesBatchController::class, 'getBatchStatistics'])->name('spes_batch.statistics');
        Route::post('spes-batch/set-application-dates', [SpesBatchController::class, 'setApplicationDates'])->name('spes_batch.setApplicationDates');
        Route::post('spes-batch/update-application-dates', [SpesBatchController::class, 'updateApplicationDates'])->name('spes_batch.updateApplicationDates');
        Route::post('spes-batch/set-orientation-date', [SpesBatchController::class, 'setOrientationDate'])->name('spes_batch.setOrientationDate');
        Route::post('spes-batch/mark-orientation-done', [SpesBatchController::class, 'markOrientationAsDone'])->name('spes_batch.markOrientationAsDone');
        Route::post('spes-batch/close-application-date', [SpesBatchController::class, 'closeApplicationDate'])->name('spes_batch.closeApplicationDate');

        //----------------- Application Management -----------------//
        Route::get('application-management', [ApplicationManagementController::class, 'index'])->name('application_management');
        Route::get('application-management/{applicant}/details', [ApplicationManagementController::class, 'details'])->name('application_management.details');
        Route::post('application-management/bulk/approve', [ApplicationManagementController::class, 'bulkApproveApplicant'])->name('application_management.bulk.approve');
        Route::post('application-management/bulk/assign-interview', [ApplicationManagementController::class, 'bulkAssignInterview'])->name('application_management.bulk.assign-interview');
        Route::post('application-management/bulk/evaluate-interview', [ApplicationManagementController::class, 'bulkEvaluateInterview'])->name('application_management.bulk.evaluate-interview');
        Route::post('application-management/bulk/assign-exam', [ApplicationManagementController::class, 'bulkAssignExam'])->name('application_management.bulk.assign-exam');
        Route::post('application-management/bulk/evaluate-exam', [ApplicationManagementController::class, 'bulkEvaluateExam'])->name('application_management.bulk.evaluate-exam');
        Route::post('application-management/bulk/move-to-contract-signing', [ApplicationManagementController::class, 'bulkMoveToContractSigning'])->name('application_management.bulk.moveToContractSigning');
        Route::post('application-management/bulk/approve-application', [ApplicationManagementController::class, 'bulkApproveApplication'])->name('application_management.bulk.approveApplication');
        Route::post('application-management/bulk/reject-application', [ApplicationManagementController::class, 'bulkRejectApplication'])->name('application_management.bulk.rejectApplication');
        Route::post('application-management/bulk/complete-requirements', [ApplicationManagementController::class, 'bulkCompleteRequirements'])->name('application_management.bulk.complete_requirements');
        Route::post('application-management/convert-to-spes', [ApplicationManagementController::class, 'convertToSpes'])->name('application_management.convertToSpes');
        Route::post('application-management/check-spes-id', [ApplicationManagementController::class, 'checkSpesId'])->name('application_management.checkSpesId');
        Route::get('application-management/{applicant}/requirements', [ApplicationManagementController::class, 'getRequirements'])->name('application_management.requirements.get');
        Route::post('application-management/requirements/save', [ApplicationManagementController::class, 'saveRequirements'])->name('application_management.requirements.save');
        Route::post('application-management/verify-document', [ApplicationManagementController::class, 'verifyDocument'])->name('application_management.verify_document');
        Route::post('application-management/import', [ApplicationManagementController::class, 'import'])->name('application_management.import');
        Route::post('application-management/export', [ApplicationManagementController::class, 'export'])->name('application_management.export');

        //----------------- Renewal Management -----------------//
        Route::get('renewal-management', [RenewalManagementController::class, 'index'])->name('renewal_management');
        Route::post('renewal-management/bulk/apply-renewal', [RenewalManagementController::class, 'bulkApplyRenewal'])->name('renewal_management.bulk.apply_renewal');
        Route::post('renewal-management/bulk/pause-renewal', [RenewalManagementController::class, 'bulkPauseRenewal'])->name('renewal_management.bulk.pause_renewal');
        Route::post('renewal-management/bulk/complete-requirements', [RenewalManagementController::class, 'bulkCompleteRenewalRequirements'])->name('renewal_management.bulk.complete_requirements');
        Route::post('renewal-management/bulk/approve-verification', [RenewalManagementController::class, 'bulkApproveVerification'])->name('renewal_management.bulk.approve_verification');
        Route::post('renewal-management/bulk/reject-verification', [RenewalManagementController::class, 'bulkRejectVerification'])->name('renewal_management.bulk.reject_verification');
        Route::post('renewal-management/bulk/contract-signed', [RenewalManagementController::class, 'bulkContractSigned'])->name('renewal_management.bulk.contract_signed');
        Route::post('renewal-management/bulk/complete-renewal', [RenewalManagementController::class, 'bulkCompleteRenewal'])->name('renewal_management.bulk.complete_renewal');
        Route::post('renewal-management/bulk/renew', [RenewalManagementController::class, 'bulkRenewScholars'])->name('renewal_management.bulk.renew');
        Route::post('renewal-management/bulk/reject', [RenewalManagementController::class, 'bulkRejectScholars'])->name('renewal_management.bulk.reject');
        Route::get('renewal-management/{spes}/requirements', [RenewalManagementController::class, 'getRenewalRequirements'])->name('renewal_management.requirements.get');
        Route::post('renewal-management/requirements/save', [RenewalManagementController::class, 'saveRenewalRequirements'])->name('renewal_management.requirements.save');
        Route::post('renewal-management/verify-document', [RenewalManagementController::class, 'verifyDocument'])->name('renewal_management.verify_document');

        //----------------- Spes Management -----------------//
        Route::get('spes-management', [SpesManagementController::class, 'index'])->name('spes_management');
        Route::get('spes-management/{availment}/details', [SpesManagementController::class, 'details'])->name('spes_management.details');
        Route::post('spes-management/bulk/complete', [SpesManagementController::class, 'bulkChangeToComplete'])->name('spes_management.bulk.complete');
        Route::post('spes-management/import', [SpesManagementController::class, 'import'])->name('spes_management.import');
        Route::post('spes-management/export', [SpesManagementController::class, 'export'])->name('spes_management.export');

        //----------------- Deployment Management -----------------//
        Route::get('deployment-management', [DeploymentManagementController::class, 'index'])->name('deployment_management');
        Route::post('deployment-management/deploy', [DeploymentManagementController::class, 'deploy'])->name('deployment_management.deploy');
        Route::put('deployment-management/{id}', [DeploymentManagementController::class, 'update'])->name('deployment_management.update');
        Route::post('deployment-management/{id}/terminate', [DeploymentManagementController::class, 'terminate'])->name('deployment_management.terminate');
        Route::post('deployment-management/{id}/complete', [DeploymentManagementController::class, 'complete'])->name('deployment_management.complete');
        Route::post('deployment-management/bulk/terminate', [DeploymentManagementController::class, 'bulkTerminate'])->name('deployment_management.bulk.terminate');
        Route::post('deployment-management/bulk/complete', [DeploymentManagementController::class, 'bulkComplete'])->name('deployment_management.bulk.complete');

        //----------------- Attendance Tracking -----------------//
        Route::get('attendance-tracking', [App\Http\Controllers\Admin\AttendanceTrackingController::class, 'index'])->name('attendance_tracking');
        Route::post('attendance-tracking/save', [App\Http\Controllers\Admin\AttendanceTrackingController::class, 'saveAttendance'])->name('attendance_tracking.save');
        Route::post('attendance-tracking/bulk-update', [App\Http\Controllers\Admin\AttendanceTrackingController::class, 'bulkUpdate'])->name('attendance_tracking.bulk_update');
        Route::get('attendance-tracking/monthly-summary', [App\Http\Controllers\Admin\AttendanceTrackingController::class, 'getMonthlySummary'])->name('attendance_tracking.monthly_summary');

        //----------------- Payroll Management -----------------//
        Route::get('payroll-management', [App\Http\Controllers\Admin\PayrollManagementController::class, 'index'])->name('payroll_management');
        Route::post('payroll-management/create-period', [App\Http\Controllers\Admin\PayrollManagementController::class, 'createPeriod'])->name('payroll_management.create_period');
        Route::post('payroll-management/generate', [App\Http\Controllers\Admin\PayrollManagementController::class, 'generatePayroll'])->name('payroll_management.generate');
        Route::post('payroll-management/update-status', [App\Http\Controllers\Admin\PayrollManagementController::class, 'updateStatus'])->name('payroll_management.update_status');
        Route::get('payroll-management/{id}', [App\Http\Controllers\Admin\PayrollManagementController::class, 'show'])->name('payroll_management.show');

        //----------------- Employment History -----------------//
        Route::get('employment-history', [EmploymentHistoryController::class, 'index'])->name('employment_history');
        Route::post('employment-history/export', [EmploymentHistoryController::class, 'export'])->name('employment_history.export');

        //----------------- Announcement Management -----------------//
        Route::get('announcement-management', [AnnouncementManagementController::class, 'index'])->name('announcement_management');
        Route::post('announcements', [AnnouncementManagementController::class, 'store'])->name('announcements.store');
        Route::get('announcements/{announcement}', [AnnouncementManagementController::class, 'show'])->name('announcements.show');
        Route::get('announcements/{announcement}/edit', [AnnouncementManagementController::class, 'edit'])->name('announcements.edit');
        Route::put('announcements/{announcement}', [AnnouncementManagementController::class, 'update'])->name('announcements.update');
        Route::delete('announcements/{announcement}', [AnnouncementManagementController::class, 'destroy'])->name('announcements.destroy');
        Route::post('announcements/{announcement}/toggle-status', [AnnouncementManagementController::class, 'toggleStatus'])->name('announcements.toggle-status');
        Route::post('announcements/bulk-update-status', [AnnouncementManagementController::class, 'bulkUpdateStatus'])->name('announcements.bulk-update-status');
        Route::post('announcements/bulk-delete', [AnnouncementManagementController::class, 'bulkDelete'])->name('announcements.bulk-delete');

        //----------------- Reports and Analytics -----------------//
        Route::get('reports-and-analytics', [ReportsAndAnalyticsController::class, 'index'])->name('reports_and_analytics');

        //----------------- Logbook -----------------//
        Route::get('logbook', [LogbookController::class, 'index'])->name('admin.logbook');
        Route::post('logbook/archive', [LogbookController::class, 'archive'])->name('admin.logbook.archive');
        Route::post('logbook/bulk/archive', [LogbookController::class, 'bulkArchive'])->name('admin.logbook.bulk.archive');

        //----------------- Settings -----------------//
        Route::get('settings', [SettingsController::class, 'index'])->name('settings');
        Route::post('settings/profile', [SettingsController::class, 'updateProfile'])->name('settings.profile');
        Route::put('settings/email', [SettingsController::class, 'updateEmail'])->name('settings.email');
        Route::put('settings/password', [SettingsController::class, 'updatePassword'])->name('settings.password');
        Route::delete('settings/profile-picture', [SettingsController::class, 'deleteProfilePicture'])->name('settings.profile-picture');

        //----------------- Document & School Management -----------------//
        Route::get('document', [App\Http\Controllers\Admin\DocumentManagementController::class, 'index'])->name('admin.document.schools');
        Route::post('document/bulk-verify', [App\Http\Controllers\Admin\DocumentManagementController::class, 'bulkVerify'])->name('admin.document.bulk_verify');
        Route::post('document/bulk-reject', [App\Http\Controllers\Admin\DocumentManagementController::class, 'bulkReject'])->name('admin.document.bulk_reject');
        Route::post('document/send-lov-alerts', [App\Http\Controllers\Admin\DocumentManagementController::class, 'sendLetterOfVerificationAlerts'])->name('admin.document.send_lov_alerts');

        //----------------- Messages -----------------//
        Route::get('messages', [MessagesController::class, 'index'])->name('admin.messages');

        //----------------- Account Management -----------------//
        Route::get('account-management', [AccountManagementController::class, 'index'])->name('account_management');
        Route::post('account-management/{id}/archive', [AccountManagementController::class, 'archive'])->name('account_management.archive');
        Route::post('account-management/{id}/unarchive', [AccountManagementController::class, 'unarchive'])->name('account_management.unarchive');
        Route::post('account-management/bulk/archive', [AccountManagementController::class, 'bulkArchive'])->name('account_management.bulk.archive');
        Route::post('account-management/bulk/unarchive', [AccountManagementController::class, 'bulkUnarchive'])->name('account_management.bulk.unarchive');
        Route::get('account-management/get-all-ids', [AccountManagementController::class, 'getAllIds'])->name('account_management.getAllIds');

        //----------------- Activity Logs -----------------//
        Route::get('activity-logs', [ActivityLogsController::class, 'index'])->name('admin.activity-logs');
        Route::post('activity-logs/archive', [ActivityLogsController::class, 'archive'])->name('admin.activity-logs.archive');
        Route::post('activity-logs/bulk/archive', [ActivityLogsController::class, 'bulkArchive'])->name('admin.activity-logs.bulk.archive');

        //----------------- Login Activity -----------------//
        Route::get('login-activity', [LoginActivityController::class, 'index'])->name('login_activity');
        Route::get('login-activity/{id}', [LoginActivityController::class, 'show'])->name('login_activity.show');
        Route::post('login-activity/cleanup', [LoginActivityController::class, 'cleanup'])->name('login_activity.cleanup');

        //----------------- Notifications -----------------//
        Route::get('/notifications', [AdminNotificationController::class, 'index'])->name('admin.notifications.index');
        Route::post('/notifications/{notification}/mark-read', [AdminNotificationController::class, 'markAsRead'])->name('admin.notifications.mark-read');
        Route::post('/notifications/mark-all-read', [AdminNotificationController::class, 'markAllAsRead'])->name('admin.notifications.mark-all-read');
        Route::delete('/notifications/{notification}', [AdminNotificationController::class, 'destroy'])->name('admin.notifications.destroy');






    });
});



/*
Route::middleware(['auth', 'verified'])->group(function () {

    //----------------- Admin -----------------//
    Route::middleware(['role:Admin'])->prefix('admin')->group(function () {


        //----------------- Dashboard -----------------//
        Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('dashboard/statistics', [DashboardController::class, 'getStatistics'])->name('dashboard.statistics');

        //----------------- Batch Selection -----------------//
        Route::get('/batch-selection', [BatchSelectionController::class, 'index'])->name('batch_selection');
        Route::post('/batch-selection/start-new-batch', [BatchSelectionController::class, 'startNewBatch'])->name('batch_selection.startNewBatch');
        Route::post('/batch-selection/end-batch', [BatchSelectionController::class, 'endBatch'])->name('batch_selection.endBatch');
        Route::get('/batch-selection/statistics', [BatchSelectionController::class, 'getBatchStatistics'])->name('batch_selection.statistics');

        //----------------- New Applicant -----------------//
        Route::get('/new-applicant', [NewApplicantController::class, 'index'])->name('new_applicant');
        Route::post('/new-applicant/export', [NewApplicantController::class, 'export'])->name('new_applicant.export');
        Route::post('/new-applicant/import', [NewApplicantController::class, 'import'])->name('new_applicant.import');
        Route::get('/new-applicant/get-all-ids', [NewApplicantController::class, 'getAllIds'])->name('new_applicant.getAllIds');
        Route::get('/new-applicant/{applicant}/requirements', [NewApplicantController::class, 'getRequirements'])->name('new_applicant.requirements.get');
        Route::post('/new-applicant/requirements/save', [NewApplicantController::class, 'saveRequirements'])->name('new_applicant.requirements.save');
        Route::post('/new-applicant/bulk/approve', [NewApplicantController::class, 'bulkApproveApplicant'])->name('new_applicant.bulk.approve');
        Route::post('/new-applicant/bulk/assign-exam', [NewApplicantController::class, 'bulkAssignExam'])
            ->name('new_applicant.bulk.assign-exam');
        Route::post('/new-applicant/bulk/evaluate-exam', [NewApplicantController::class, 'bulkEvaluateExam'])
            ->name('new_applicant.bulk.evaluate-exam');
        Route::post('/new-applicant/bulk/assign-interview', [NewApplicantController::class, 'bulkAssignInterview'])
            ->name('new_applicant.bulk.assign-interview');
        Route::post('/new-applicant/bulk/evaluate-interview', [NewApplicantController::class, 'bulkEvaluateInterview'])
            ->name('new_applicant.bulk.evaluate-interview');
        Route::post('/new-applicant/bulk/approve_application', [NewApplicantController::class, 'bulkApproveApplication'])->name('new_applicant.bulk.approveApplication');
        Route::post('/new-applicant/bulk/reject_application', [NewApplicantController::class, 'bulkRejectApplication'])->name('new_applicant.bulk.rejectApplication');
        Route::post('/new-applicant/bulk/complete-requirements', [NewApplicantController::class, 'bulkCompleteRequirements'])->name('new_applicant.bulk.complete_requirements');
        Route::post('/new-applicant/convert-to-scholars', [NewApplicantController::class, 'convertToScholars'])->name('new_applicant.convertToScholars');
        Route::post('/new-applicant/check-spes-id', [NewApplicantController::class, 'checkSpesIdExists'])->name('new_applicant.checkSpesId');

        //----------------- Application Dates -----------------//
        Route::post('/application-dates', [App\Http\Controllers\Admin\ApplicationDateController::class, 'store'])->name('application_dates.store');
        Route::get('/application-dates/{academicYearId}', [App\Http\Controllers\Admin\ApplicationDateController::class, 'show'])->name('application_dates.show');
        Route::put('/application-dates/{applicationDate}/status', [App\Http\Controllers\Admin\ApplicationDateController::class, 'updateStatus'])->name('application_dates.update_status');
        Route::post('/application-dates/{applicationDate}/force-close', [App\Http\Controllers\Admin\ApplicationDateController::class, 'forceClose'])->name('application_dates.force_close');

        //----------------- Renewal Dates -----------------//
        Route::post('/renewal-dates', [App\Http\Controllers\Admin\RenewalDateController::class, 'store'])->name('renewal_dates.store');
        Route::get('/renewal-dates/{academicYearId}', [App\Http\Controllers\Admin\RenewalDateController::class, 'show'])->name('renewal_dates.show');
        Route::put('/renewal-dates/{renewalDate}/status', [App\Http\Controllers\Admin\RenewalDateController::class, 'updateStatus'])->name('renewal_dates.update_status');
        Route::post('/renewal-dates/{renewalDate}/force-close', [App\Http\Controllers\Admin\RenewalDateController::class, 'forceClose'])->name('renewal_dates.force_close');


        //----------------- Scholar Management -----------------//
        Route::get('/scholar-management', [ScholarManagementController::class, 'index'])->name('scholar_management');
        Route::post('/scholar-management/export', [ScholarManagementController::class, 'export'])->name('scholar_management.export');
        Route::post('/scholar-management/import', [ScholarManagementController::class, 'import'])->name('scholar_management.import');
        Route::post('/scholar-management/bulk/force-complete', [ScholarManagementController::class, 'bulkChangeToComplete'])->name('scholar_management.bulk.complete');
        Route::post('/scholar-management/bulk/force-ongoing', [ScholarManagementController::class, 'bulkChangeToOngoing'])->name('scholar_management.bulk.ongoing');
        Route::get('/scholar-management/get-all-ids', [ScholarManagementController::class, 'getAllIds'])->name('scholar_management.getAllIds');
        Route::post('/scholar-management/debug', [ScholarManagementController::class, 'debugScholar'])->name('scholar_management.debug');


        //----------------- Scholar Renewal -----------------//
        Route::get('/scholar-renewal', [ScholarRenewalController::class, 'index'])->name('scholar_renewal');
        Route::post('/scholar-renewal/export', [ScholarRenewalController::class, 'export'])->name('scholar_renewal.export');
        Route::post('/scholar-renewal/bulk/renew', [ScholarRenewalController::class, 'bulkRenewScholars'])->name('scholar_renewal.bulk.renew');
        Route::post('/scholar-renewal/bulk/reject', [ScholarRenewalController::class, 'bulkRejectScholars'])->name('scholar_renewal.bulk.reject');
        Route::post('/scholar-renewal/bulk/complete-requirements', [ScholarRenewalController::class, 'bulkCompleteRenewalRequirements'])->name('scholar_renewal.bulk.complete_requirements');
        Route::get('/scholar-renewal/get-all-ids', [ScholarRenewalController::class, 'getAllIds'])->name('scholar_renewal.getAllIds');
        Route::get('/scholar-renewal/{scholar}/requirements', [ScholarRenewalController::class, 'getRenewalRequirements'])->name('scholar_renewal.requirements.get');
        Route::post('/scholar-renewal/requirements/save', [ScholarRenewalController::class, 'saveRenewalRequirements'])->name('scholar_renewal.requirements.save');


        //----------------- Scholar Funds Allocation -----------------//
        Route::get('/scholar-allowance', [ScholarAllowanceController::class, 'index'])->name('scholar_allowance');
        Route::get('/scholar-allowance/export', [ScholarAllowanceController::class, 'export'])->name('scholar_allowance.export');
        Route::post('/scholar-allowance/release', [ScholarAllowanceController::class, 'releaseAllowance'])->name('scholar_allowance.release');
        Route::post('/scholar-allowance/bulk-release', [ScholarAllowanceController::class, 'bulkReleaseAllowances'])->name('scholar_allowance.bulk_release');


        //----------------- Scholar Account -----------------//
        Route::get('/scholar_account', [ScholarAccountController::class, 'index'])->name('scholar_account');
        Route::post('/scholar_account/{id}/archive', [ScholarAccountController::class, 'archive'])->name('scholar_account.archive');
        Route::post('/scholar_account/{id}/unarchive', [ScholarAccountController::class, 'unarchive'])->name('scholar_account.unarchive');
        Route::post('/scholar-account/bulk/archive', [ScholarAccountController::class, 'bulkArchive'])->name('scholar_account.bulk.archive');
        Route::post('/scholar-account/bulk/unarchive', [ScholarAccountController::class, 'bulkUnarchive'])->name('scholar_account.bulk.unarchive');
        Route::get('/scholar-account/get-all-ids', [ScholarAccountController::class, 'getAllIds'])->name('scholar_account.getAllIds');

        //----------------- Scholar History -----------------//
        Route::get('/scholar-history', [ScholarHistoryController::class, 'index'])->name('scholar_history');
        Route::get('/scholar-history/export', [ScholarHistoryController::class, 'export'])->name('scholar_history.export');


        //----------------- Message Center -----------------//
        Route::get('/message-center', [MessageCenterController::class, 'index'])->name('message_center');

        //----------------- Announcements -----------------//
        Route::get('/announcement-management', [App\Http\Controllers\Admin\AnnouncementsController::class, 'index'])->name('announcement_management');
        Route::post('/announcements', [App\Http\Controllers\Admin\AnnouncementsController::class, 'store'])->name('announcements.store');
        Route::get('/announcements/{announcement}', [App\Http\Controllers\Admin\AnnouncementsController::class, 'show'])->name('announcements.show');
        Route::get('/announcements/{announcement}/edit', [App\Http\Controllers\Admin\AnnouncementsController::class, 'edit'])->name('announcements.edit');
        Route::put('/announcements/{announcement}', [App\Http\Controllers\Admin\AnnouncementsController::class, 'update'])->name('announcements.update');
        Route::delete('/announcements/{announcement}', [App\Http\Controllers\Admin\AnnouncementsController::class, 'destroy'])->name('announcements.destroy');
        Route::post('/announcements/bulk-delete', [App\Http\Controllers\Admin\AnnouncementsController::class, 'bulkDelete'])->name('announcements.bulk-delete');
        Route::post('/announcements/bulk-update-status', [App\Http\Controllers\Admin\AnnouncementsController::class, 'bulkUpdateStatus'])->name('announcements.bulk-update-status');
        Route::post('/announcements/{announcement}/toggle-status', [App\Http\Controllers\Admin\AnnouncementsController::class, 'toggleStatus'])->name('announcements.toggle-status');

        //----------------- Settings -----------------//
        Route::get('/settings', [App\Http\Controllers\Admin\SettingsController::class, 'index'])->name('admin.settings');
        Route::post('/settings/profile', [App\Http\Controllers\Admin\SettingsController::class, 'updateProfile'])->name('admin.settings.profile');
        Route::put('/settings/email', [App\Http\Controllers\Admin\SettingsController::class, 'updateEmail'])->name('admin.settings.email');
        Route::put('/settings/password', [App\Http\Controllers\Admin\SettingsController::class, 'updatePassword'])->name('admin.settings.password');
        Route::delete('/settings/profile-picture', [App\Http\Controllers\Admin\SettingsController::class, 'deleteProfilePicture'])->name('admin.settings.profile-picture');

        //----------------- Login Activity -----------------//
        Route::get('/login-activity', [App\Http\Controllers\Admin\LoginActivityController::class, 'index'])->name('login_activity');
        Route::get('/login-activity/{id}', [App\Http\Controllers\Admin\LoginActivityController::class, 'show'])->name('login_activity.show');
        Route::get('/login-activity/get-all-ids', [App\Http\Controllers\Admin\LoginActivityController::class, 'getAllIds'])->name('login_activity.getAllIds');
        Route::post('/login-activity/bulk-archive', [App\Http\Controllers\Admin\LoginActivityController::class, 'bulkArchive'])->name('login_activity.bulk.archive');
        Route::post('/login-activity/bulk-restore', [App\Http\Controllers\Admin\LoginActivityController::class, 'bulkRestore'])->name('login_activity.bulk.restore');

        //----------------- Notifications -----------------//
        Route::get('/notifications', [AdminNotificationController::class, 'index'])->name('admin.notifications.index');
        Route::post('/notifications/{notification}/mark-read', [AdminNotificationController::class, 'markAsRead'])->name('admin.notifications.mark-read');
        Route::post('/notifications/mark-all-read', [AdminNotificationController::class, 'markAllAsRead'])->name('admin.notifications.mark-all-read');
        Route::delete('/notifications/{notification}', [AdminNotificationController::class, 'destroy'])->name('admin.notifications.destroy');
        Route::post('/notifications/create-test', [AdminNotificationController::class, 'createTestNotification'])->name('admin.notifications.create-test');



    });

    //----------------- Scholar & New Applicant (Mobile Users) -----------------//
    // Mobile users primarily use the mobile app
    // Email verification is handled by separate mobile routes

});
*/



require __DIR__ . '/auth.php';
