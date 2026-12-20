<?php

use App\Http\Controllers\Api\AppointmentController;
use App\Http\Controllers\Api\AuditController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BillingController;
use App\Http\Controllers\Api\BrandingController;
use App\Http\Controllers\Api\CatalogController;
use App\Http\Controllers\Api\ClinicalController;
use App\Http\Controllers\Api\CommunicationController;
use App\Http\Controllers\Api\ContactListController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\ExportController;
use App\Http\Controllers\Api\MedicalController;
use App\Http\Controllers\Api\PatientController;
use App\Http\Controllers\Api\PatientFileController;
use App\Http\Controllers\Api\SettingsController;
use App\Http\Controllers\Api\SiteController;
use App\Http\Controllers\Api\StatsController;
use Illuminate\Support\Facades\Route;

// API publique des sites médecins (cabinet déduit du domaine, cf. ResolveSite).
// Webhook WhatsApp (Meta) : signature vérifiée dans le contrôleur.
Route::get('/webhooks/whatsapp', [\App\Http\Controllers\WhatsAppWebhookController::class, 'verify']);
Route::post('/webhooks/whatsapp', [\App\Http\Controllers\WhatsAppWebhookController::class, 'handle'])->middleware('throttle:600,1');

Route::prefix('public')->middleware(['site', 'throttle:public-read'])->group(function () {
    Route::get('/site', [\App\Http\Controllers\PublicSiteController::class, 'show']);
    Route::get('/posts/{slug}', [\App\Http\Controllers\PublicSiteController::class, 'post']);
    Route::get('/availability', [\App\Http\Controllers\PublicSiteController::class, 'availability']);
    Route::post('/events', [\App\Http\Controllers\PublicSiteController::class, 'event']);
    Route::post('/verifications', [\App\Http\Controllers\PublicSiteController::class, 'sendCode'])->middleware('throttle:phone-code');
    Route::post('/bookings', [\App\Http\Controllers\PublicSiteController::class, 'book'])->middleware('throttle:public-write');
    Route::post('/contact', [\App\Http\Controllers\PublicSiteController::class, 'contact'])->middleware('throttle:public-write');
});

Route::post('/auth/login', [AuthController::class, 'login'])->middleware('throttle:login');
Route::post('/auth/two-factor-challenge', [AuthController::class, 'challenge'])->middleware('throttle:two-factor');
Route::post('/auth/forgot-password', [\App\Http\Controllers\Api\PasswordResetController::class, 'send'])->middleware('throttle:password-email');
Route::post('/auth/reset-password', [\App\Http\Controllers\Api\PasswordResetController::class, 'reset'])->middleware('throttle:token');
Route::post('/auth/logout', [AuthController::class, 'logout'])->middleware('auth:sanctum');

Route::get('/invitations/{token}', [\App\Http\Controllers\Api\TeamController::class, 'showInvitation'])->middleware('throttle:token');
Route::post('/invitations/{token}/accept', [\App\Http\Controllers\Api\TeamController::class, 'accept'])->middleware('throttle:token');

// Back-office Tabib Pro (équipe de la plateforme), hors contexte cabinet.
Route::middleware(['auth:sanctum', 'two-factor', 'platform', 'throttle:admin'])->prefix('admin')->controller(\App\Http\Controllers\Api\AdminController::class)->group(function () {
    Route::get('/overview', 'overview');
    Route::post('/cabinets', 'store');
    Route::post('/cabinets/{ulid}/credits', 'credits');
    Route::post('/cabinets/{ulid}/renew', 'renew');
    Route::patch('/cabinets/{ulid}/status', 'status');
    Route::post('/cabinets/{ulid}/invitation', 'resendInvitation');
});

// Mot de passe et double authentification : ouvert même quand le reste est fermé, et sans cabinet (équipe Tabib Pro).
Route::middleware(['auth:sanctum', 'cabinet:optional', 'throttle:10,1'])->prefix('account')->group(function () {
    Route::put('/password', [\App\Http\Controllers\Api\AccountController::class, 'updatePassword']);
    Route::post('/two-factor', [\App\Http\Controllers\Api\AccountController::class, 'setupTwoFactor']);
    Route::post('/two-factor/confirm', [\App\Http\Controllers\Api\AccountController::class, 'confirmTwoFactor']);
    Route::post('/two-factor/recovery-codes', [\App\Http\Controllers\Api\AccountController::class, 'regenerateRecoveryCodes']);
    Route::delete('/two-factor', [\App\Http\Controllers\Api\AccountController::class, 'disableTwoFactor']);
});

Route::middleware(['auth:sanctum', 'cabinet'])->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::get('/notifications', [DashboardController::class, 'notifications']);

});

// Tout le reste de l'application : fermé tant que la double authentification exigée n'est pas activée.
Route::middleware(['auth:sanctum', 'cabinet', 'two-factor'])->group(function () {
    Route::get('/dashboard/today', [DashboardController::class, 'today'])->middleware('permission:appointments.view');

    Route::middleware('permission:appointments.view')->group(function () {
        Route::get('/appointments', [AppointmentController::class, 'index']);
        Route::get('/appointments/options', [AppointmentController::class, 'options']);
        Route::get('/appointments/pending', [AppointmentController::class, 'pending']);
        Route::get('/appointments/contacts', [ContactListController::class, 'index']);
    });
    Route::middleware('permission:appointments.manage')->group(function () {
        Route::post('/appointments', [AppointmentController::class, 'store']);
        Route::patch('/appointments/{appointment}', [AppointmentController::class, 'update']);
        Route::patch('/appointments/{appointment}/contact', [ContactListController::class, 'update']);
        Route::patch('/appointments/{appointment}/status', [AppointmentController::class, 'updateStatus']);
    });

    Route::get('/patients', [PatientController::class, 'index'])->middleware('permission:patients.view');
    Route::get('/patients/options', [PatientController::class, 'options'])->middleware('permission:patients.view|billing.view');
    Route::get('/patients/{patient}', [PatientController::class, 'show'])->middleware('permission:patients.view')->withTrashed();
    Route::middleware('permission:patients.manage')->group(function () {
        Route::post('/patients', [PatientController::class, 'store']);
        Route::patch('/patients/{patient}', [PatientController::class, 'update']);
        Route::delete('/patients/{patient}', [PatientController::class, 'destroy']);
        Route::post('/patients/{patient}/restore', [PatientController::class, 'restore'])->withTrashed();
    });
    // Le secrétariat dépose les pièces reçues à l'accueil ; les ouvrir exige medical.view.
    Route::post('/patients/{patient}/files', [PatientFileController::class, 'store'])->middleware(['permission:medical.write|patients.manage', 'throttle:60,1']);

    Route::middleware('permission:medical.view')->group(function () {
        Route::get('/consultations', [ClinicalController::class, 'consultations']);
        Route::get('/prescriptions', [ClinicalController::class, 'prescriptions']);
        Route::get('/drugs', [ClinicalController::class, 'drugs']);
        Route::get('/consultations/{consultation}', [MedicalController::class, 'show']);
        Route::get('/document-templates', [MedicalController::class, 'documentTemplates']);
        Route::get('/prescriptions/{prescription}/pdf', [MedicalController::class, 'prescriptionPdf']);
        Route::get('/files/{document}', [PatientFileController::class, 'show']);
        Route::get('/documents/{document}/pdf', [MedicalController::class, 'documentPdf']);
    });

    Route::middleware('permission:medical.write')->group(function () {
        Route::delete('/files/{document}', [PatientFileController::class, 'destroy']);
        Route::post('/appointments/{appointment}/consultation', [MedicalController::class, 'startFromAppointment']);
        Route::post('/consultations', [MedicalController::class, 'store']);
        Route::patch('/consultations/{consultation}', [MedicalController::class, 'update']);
        Route::post('/consultations/{consultation}/sign', [MedicalController::class, 'sign']);
        Route::post('/patients/{patient}/histories', [MedicalController::class, 'storeHistory']);
        Route::delete('/patients/{patient}/histories/{history}', [MedicalController::class, 'destroyHistory']);
        Route::post('/patients/{patient}/treatments', [MedicalController::class, 'storeTreatment']);
        Route::delete('/patients/{patient}/treatments/{treatment}', [MedicalController::class, 'destroyTreatment']);
    });
    Route::middleware('permission:prescriptions.write')->group(function () {
        Route::post('/prescriptions', [MedicalController::class, 'storePrescription']);
        Route::post('/prescriptions/{prescription}/cancel', [MedicalController::class, 'cancelPrescription']);
        Route::post('/prescriptions/{prescription}/send', [MedicalController::class, 'sendPrescription'])->middleware('throttle:20,1');
        Route::post('/documents', [MedicalController::class, 'storeDocument']);
        Route::post('/drugs', [MedicalController::class, 'storeDrug']);
        Route::post('/prescription-templates', [CatalogController::class, 'storeTemplate']);
        Route::patch('/prescription-templates/{template}', [CatalogController::class, 'updateTemplate']);
        Route::delete('/prescription-templates/{template}', [CatalogController::class, 'destroyTemplate']);
    });

    Route::middleware('permission:billing.view')->group(function () {
        Route::get('/invoices', [BillingController::class, 'invoices']);
        Route::get('/invoices/{invoice}', [BillingController::class, 'show']);
        Route::get('/invoices/{invoice}/pdf', [BillingController::class, 'pdf']);
    });
    Route::middleware('permission:billing.manage')->group(function () {
        Route::get('/appointments/{appointment}/invoice-draft', [BillingController::class, 'draftFromAppointment']);
        Route::post('/invoices', [BillingController::class, 'store']);
        Route::post('/invoices/{invoice}/payments', [BillingController::class, 'pay']);
        Route::post('/invoices/{invoice}/cancel', [BillingController::class, 'cancel']);
    });
    Route::get('/messages', [CommunicationController::class, 'index'])->middleware('permission:messages.view');
    Route::patch('/contact-messages/{contactMessage}', [CommunicationController::class, 'updateContact'])->middleware('permission:messages.view');
    Route::middleware('permission:site.manage')->group(function () {
        Route::get('/site', [SiteController::class, 'show']);
        Route::patch('/site/settings', [\App\Http\Controllers\Api\SiteEditorController::class, 'updateSettings']);
        Route::patch('/site/blocks/{block}', [\App\Http\Controllers\Api\SiteEditorController::class, 'updateBlock'])->whereNumber('block');
        Route::put('/site/profiles/{practitioner}', [\App\Http\Controllers\Api\SiteEditorController::class, 'updateProfile']);
        Route::post('/site/profiles/{practitioner}/photo', [\App\Http\Controllers\Api\SiteEditorController::class, 'uploadPhoto']);
        Route::post('/site/services', [\App\Http\Controllers\Api\SiteEditorController::class, 'storeService']);
        Route::patch('/site/services/{service}', [\App\Http\Controllers\Api\SiteEditorController::class, 'updateService']);
        Route::delete('/site/services/{service}', [\App\Http\Controllers\Api\SiteEditorController::class, 'destroyService']);
        Route::post('/site/faqs', [\App\Http\Controllers\Api\SiteEditorController::class, 'storeFaq']);
        Route::patch('/site/faqs/{faq}', [\App\Http\Controllers\Api\SiteEditorController::class, 'updateFaq']);
        Route::delete('/site/faqs/{faq}', [\App\Http\Controllers\Api\SiteEditorController::class, 'destroyFaq']);
        Route::put('/site/order/{kind}', [\App\Http\Controllers\Api\SiteEditorController::class, 'reorder']);
        Route::get('/site/posts/{post}', [\App\Http\Controllers\Api\SiteEditorController::class, 'showPost']);
        Route::post('/site/posts', [\App\Http\Controllers\Api\SiteEditorController::class, 'storePost']);
        Route::patch('/site/posts/{post}', [\App\Http\Controllers\Api\SiteEditorController::class, 'updatePost']);
        Route::delete('/site/posts/{post}', [\App\Http\Controllers\Api\SiteEditorController::class, 'destroyPost']);
        Route::post('/site/publish', [\App\Http\Controllers\Api\SiteEditorController::class, 'publish']);
        Route::post('/site/versions/{version}/restore', [\App\Http\Controllers\Api\SiteEditorController::class, 'restore'])->whereNumber('version');
    });
    Route::get('/stats', [StatsController::class, 'index'])->middleware('permission:stats.view');
    Route::middleware('permission:settings.manage')->group(function () {
        Route::get('/settings', [SettingsController::class, 'show']);
        Route::patch('/settings/cabinet', [SettingsController::class, 'updateCabinet']);
        Route::patch('/settings/practitioners/{practitioner}', [SettingsController::class, 'updatePractitioner']);
        Route::put('/settings/practitioners/{practitioner}/schedules', [SettingsController::class, 'updateSchedules']);
        Route::post('/settings/practitioners/{practitioner}/absences', [SettingsController::class, 'storeAbsence']);
        Route::delete('/settings/absences/{scheduleException}', [SettingsController::class, 'destroyAbsence']);
        Route::post('/settings/appointment-types', [SettingsController::class, 'storeType']);
        Route::patch('/settings/appointment-types/{appointmentType}', [SettingsController::class, 'updateType']);
        Route::put('/settings/reminders', [SettingsController::class, 'updateReminder']);
        Route::put('/settings/reminder-message', [SettingsController::class, 'updateReminderMessage']);
        Route::put('/settings/security', [SettingsController::class, 'updateSecurity']);
        Route::post('/settings/acts', [CatalogController::class, 'storeAct']);
        Route::patch('/settings/acts/{act}', [CatalogController::class, 'updateAct']);
        Route::put('/settings/layout', [BrandingController::class, 'updateLayout']);
        Route::post('/settings/logo', [BrandingController::class, 'storeLogo']);
        Route::delete('/settings/logo', [BrandingController::class, 'destroyLogo']);
        Route::post('/settings/practitioners/{practitioner}/images/{kind}', [BrandingController::class, 'storeImage'])->whereIn('kind', ['signature', 'stamp']);
        Route::delete('/settings/practitioners/{practitioner}/images/{kind}', [BrandingController::class, 'destroyImage'])->whereIn('kind', ['signature', 'stamp']);
        Route::get('/audit-logs', [AuditController::class, 'index']);
        Route::post('/export', [ExportController::class, 'cabinet'])->middleware('throttle:5,60');
        Route::post('/patients/{patient}/export', [ExportController::class, 'patient'])->middleware('throttle:20,60')->withTrashed();
    });
    Route::middleware('permission:team.manage')->group(function () {
        Route::post('/settings/invitations', [\App\Http\Controllers\Api\TeamController::class, 'invite']);
        Route::delete('/settings/invitations/{invitation}', [\App\Http\Controllers\Api\TeamController::class, 'revoke']);
        Route::patch('/settings/team/{user}', [\App\Http\Controllers\Api\TeamController::class, 'update']);
    });
});
