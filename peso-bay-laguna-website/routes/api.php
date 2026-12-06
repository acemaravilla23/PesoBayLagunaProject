<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ChatController;
use App\Http\Controllers\Api\DocumentController;
use App\Http\Controllers\Api\GoScanController;
use App\Http\Controllers\Api\MobileEmailVerificationController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\ScholarController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

// Test endpoint to verify API is working
Route::get('/test', function () {
    return response()->json([
        'success' => true,
        'message' => 'API is working!',
        'timestamp' => now(),
    ]);
});

// Test notification endpoint
Route::get('/test-notifications/{email}', function ($email) {
    $user = DB::table('users')->where('email', $email)->first();

    if (!$user) {
        return response()->json(['error' => 'User not found', 'email' => $email]);
    }

    $notifications = DB::table('notification_tbl')
        ->where('user_id', $user->user_id)
        ->orderBy('created_at', 'desc')
        ->get();

    return response()->json([
        'user_id' => $user->user_id,
        'user_email' => $user->email,
        'user_role' => $user->role,
        'notification_count' => $notifications->count(),
        'notifications' => $notifications
    ]);
});

Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);
    Route::post('/resend-verification', [AuthController::class, 'resendVerification']);
    Route::post('/forgot-password', [AuthController::class, 'sendPasswordResetLink']);
    Route::post('/reset-password', [AuthController::class, 'resetPassword']);
    // Temporarily removed auth middleware until Sanctum is installed
    Route::post('/logout', [AuthController::class, 'logout']); // ->middleware('auth:sanctum');
    Route::get('/user', [AuthController::class, 'user']); // ->middleware('auth:sanctum');
});

// Mobile Email Verification Routes
Route::get('/mobile/email/verify/{id}/{hash}', [MobileEmailVerificationController::class, 'verify'])
    ->middleware('signed')
    ->name('mobile.verification.verify');

// Temporarily removed auth middleware until Sanctum is installed
// Route::middleware('auth:sanctum')->group(function () {
    // Protected routes for authenticated mobile users
    Route::get('/profile', [AuthController::class, 'profile']);
    Route::put('/profile', [AuthController::class, 'updateProfile']);

    // Scholarship application routes
    Route::get('/scholarship/status', [AuthController::class, 'getScholarshipStatus']);
    Route::get('/scholarship/check-application', [AuthController::class, 'checkExistingApplication']);
    Route::get('/scholarship/application-data', [AuthController::class, 'getApplicationData']);
    Route::get('/scholarship/requirements-status', [AuthController::class, 'getRequirementsStatus']);
    Route::get('/scholarship/exam-interview-details', [AuthController::class, 'getExamInterviewDetails']);
    Route::post('/scholarship/apply', [AuthController::class, 'submitApplication']);

    // Document download routes
Route::prefix('documents')->name('api.documents.')->group(function () {
    Route::get('/list', [DocumentController::class, 'getDocumentsList'])->name('list');
    Route::get('/get-batch-dates', [DocumentController::class, 'getCurrentBatchDates'])->name('get-batch-dates');
    Route::get('/check-availability', [DocumentController::class, 'checkDocumentAvailability'])->name('check-availability');
    Route::get('/application-form', [DocumentController::class, 'downloadApplicationForm'])->name('application-form');
    // Allow both POST and GET for mobile-friendly direct downloads
    Route::post('/application-form/pdf', [DocumentController::class, 'downloadFilledApplicationFormPdf'])->name('application-form-pdf-post');
    Route::get('/application-form/pdf', [DocumentController::class, 'downloadFilledApplicationFormPdf'])->name('application-form-pdf');
    // New: HTML-rendered PDF using dompdf
    Route::get('/application-form/pdf-html', [DocumentController::class, 'downloadApplicationFormPdfHtml'])->name('application-form-pdf-html');
    // New: DOCX-rendered PDF via Flask (preserves original form)
    Route::get('/application-form/pdf-docx', [DocumentController::class, 'downloadApplicationFormPdfDocxFlask'])->name('application-form-pdf-docx');
    // Route now serves PDF via Flask renderer
    Route::get('/certificate-employment', [DocumentController::class, 'downloadCertificateOfEmploymentPdfDocxFlask'])->name('certificate-employment');
    // Convenience aliases to match Application Form style
    Route::get('/certificate-employment/pdf', [DocumentController::class, 'downloadCertificateOfEmploymentPdfDocxFlask'])->name('certificate-employment-pdf');
    Route::post('/certificate-employment/pdf', [DocumentController::class, 'downloadCertificateOfEmploymentPdfDocxFlask'])->name('certificate-employment-pdf-post');
    // DOCX-rendered Certificate of Employment via Flask
    Route::get('/certificate-employment/pdf-docx', [DocumentController::class, 'downloadCertificateOfEmploymentPdfDocxFlask'])->name('certificate-employment-pdf-docx');
    Route::post('/certificate-employment/pdf-docx', [DocumentController::class, 'downloadCertificateOfEmploymentPdfDocxFlask'])->name('certificate-employment-pdf-docx-post');

    // School Certification rendered via Flask DOCX→PDF (optional email; no GWA/Principal)
    Route::get('/school-certification', [DocumentController::class, 'downloadSchoolCertification'])->name('school-certification');
    // Allow both POST and GET for mobile-friendly direct downloads
    Route::get('/school-certification/pdf', [DocumentController::class, 'downloadSchoolCertification'])->name('school-certification-pdf');
    Route::post('/school-certification/pdf', [DocumentController::class, 'downloadSchoolCertification'])->name('school-certification-pdf-post');
    Route::get('/school-certification/pdf-docx', [DocumentController::class, 'downloadSchoolCertification'])->name('school-certification-pdf-docx');
    Route::post('/school-certification/pdf-docx', [DocumentController::class, 'downloadSchoolCertification'])->name('school-certification-pdf-docx-post');
    // Letter of Verification rendered via Flask DOCX→PDF (optional email)
    Route::get('/letter-of-verification', [DocumentController::class, 'downloadLetterOfVerification'])->name('letter-of-verification');
    Route::get('/letter-of-verification/pdf', [DocumentController::class, 'downloadLetterOfVerification'])->name('letter-of-verification-pdf');
    Route::post('/letter-of-verification/pdf', [DocumentController::class, 'downloadLetterOfVerification'])->name('letter-of-verification-pdf-post');
    Route::get('/letter-of-verification/pdf-docx', [DocumentController::class, 'downloadLetterOfVerification'])->name('letter-of-verification-pdf-docx');
    Route::post('/letter-of-verification/pdf-docx', [DocumentController::class, 'downloadLetterOfVerification'])->name('letter-of-verification-pdf-docx-post');
    Route::get('/rules-undertaking', [DocumentController::class, 'downloadRulesAndUndertaking'])->name('rules-undertaking');
    // DOCX-rendered Rules & Undertaking via Flask
    Route::get('/rules-undertaking/pdf-docx', [DocumentController::class, 'downloadRulesAndUndertakingPdfDocxFlask'])->name('rules-undertaking-pdf-docx');
    Route::post('/rules-undertaking/pdf-docx', [DocumentController::class, 'downloadRulesAndUndertakingPdfDocxFlask'])->name('rules-undertaking-pdf-docx-post');
    Route::get('/requirements-checklist', [DocumentController::class, 'downloadRequirementsChecklist'])->name('requirements-checklist');
    Route::get('/provincial-endorsement', [DocumentController::class, 'downloadProvincialEndorsement'])->name('provincial-endorsement');
    // SPES Endorsement Renewal
    Route::get('/endorsement-renewal', [DocumentController::class, 'downloadEndorsementRenewalPdfDocxFlask'])->name('endorsement-renewal');
    Route::post('/mark-submitted', [DocumentController::class, 'markDocumentAsSubmitted'])->name('mark-submitted');
});

    // Profile routes
    Route::prefix('profile')->group(function () {
        Route::get('/details', [ProfileController::class, 'getProfileDetails']);
        Route::post('/upload-picture', [ProfileController::class, 'uploadProfilePicture']);
        Route::post('/update-personal', [ProfileController::class, 'updatePersonalInfo']);
        Route::post('/change-password', [ProfileController::class, 'changePassword']);

        // New: Contact, Family, Education - get & update
        Route::get('/contact', [ProfileController::class, 'getContactInfo']);
        Route::post('/update-contact', [ProfileController::class, 'updateContactInfo']);
        Route::get('/family', [ProfileController::class, 'getFamilyInfo']);
        Route::post('/update-family', [ProfileController::class, 'updateFamilyInfo']);
        Route::get('/education', [ProfileController::class, 'getEducationInfo']);
        Route::post('/update-education', [ProfileController::class, 'updateEducationInfo']);
    });

Route::prefix('chat')->group(function () {
    Route::get('/conversations', [ChatController::class, 'listConversations']);
    Route::get('/conversations/{conversationId}/messages', [ChatController::class, 'getMessages']);
    Route::get('/conversations/{conversationId}/participants', [ChatController::class, 'getParticipants']);
    Route::post('/messages', [ChatController::class, 'sendMessage']);
    Route::post('/conversations/{conversationId}/read', [ChatController::class, 'markRead']);
    Route::post('/conversations/{conversationId}/archive', [ChatController::class, 'archiveConversation']);
    Route::post('/conversations/{conversationId}/unarchive', [ChatController::class, 'unarchiveConversation']);
    Route::post('/direct-with-admin', [ChatController::class, 'createOrGetDirectWithAdmin']);
    Route::post('/direct', [ChatController::class, 'createOrGetDirect']);
    Route::post('/groups', [ChatController::class, 'adminCreateGroup']);
    Route::post('/groups/{conversationId}/participants', [ChatController::class, 'adminAddParticipants']);
    Route::delete('/groups/{conversationId}/participants/{userId}', [ChatController::class, 'adminRemoveParticipant']);
    Route::post('/groups/{conversationId}/avatar', [ChatController::class, 'adminUpdateGroupAvatar']);
    Route::get('/admin/users', [ChatController::class, 'adminSearchUsers']);
});

// Scholar routes
Route::prefix('scholar')->group(function () {
    Route::get('/availments', [ScholarController::class, 'getAvailments']);
    Route::get('/deployments', [ScholarController::class, 'getDeployments']);
    Route::get('/dashboard-analytics', [ScholarController::class, 'getDashboardAnalytics']);
    Route::get('/announcements', [ScholarController::class, 'getAnnouncements']);
    Route::get('/requirements-status', [ScholarController::class, 'getRequirementsStatus']);
    Route::post('/renewal-decision', [ScholarController::class, 'setRenewalDecision']);
});

// Notification routes (for mobile users - Scholar & New Applicant)
Route::prefix('notifications')->group(function () {
    Route::get('/', [NotificationController::class, 'index']);
    Route::post('/{notification}/mark-read', [NotificationController::class, 'markAsRead']);
    Route::post('/mark-all-read', [NotificationController::class, 'markAllAsRead']);
    Route::delete('/{notification}', [NotificationController::class, 'destroy']);
});

// GoScan routes
Route::prefix('goscan')->group(function () {
    Route::get('/test-connection', [GoScanController::class, 'testConnection']);
    Route::get('/templates', [GoScanController::class, 'getTemplates']);
    Route::post('/create-session', [GoScanController::class, 'createScanSession']);
    Route::post('/update-session', [GoScanController::class, 'updateScanSession']);
    Route::post('/save-fields', [GoScanController::class, 'saveExtractedFields']);
    Route::get('/session', [GoScanController::class, 'getScanSession']);
    Route::get('/history', [GoScanController::class, 'getScanHistory']);
    Route::post('/init-document', [GoScanController::class, 'initDocumentRecord']);
    Route::post('/submit-document', [GoScanController::class, 'submitDocument']);
    Route::post('/user-documents-status', [GoScanController::class, 'getUserDocumentsStatus']);
    Route::post('/documents-status', [GoScanController::class, 'getUserDocumentsStatus']);
});
// });
