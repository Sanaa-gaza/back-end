<?php

use App\Http\Controllers\Admin\AdminAccountController;
use App\Http\Controllers\Admin\AdminSubscriptionController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\VerificationController;
use App\Http\Controllers\ContactMessageController;
use App\Http\Controllers\CraftsmanController;
use App\Http\Controllers\Institution\OfferController;
use App\Http\Controllers\Institution\OfferReviewController;
use App\Http\Controllers\Institution\ProjectController;
use App\Http\Controllers\Institution\SubscriptionController;
use App\Http\Controllers\Institution\TenderActivityController;
use App\Http\Controllers\Institution\TenderAttachmentController;
use App\Http\Controllers\Institution\TenderBroadcastController;
use App\Http\Controllers\Institution\TenderClarificationController;
use App\Http\Controllers\Institution\TenderController;
use App\Http\Controllers\Institution\TenderStatusController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReferenceDataController;
use App\Http\Controllers\ServiceRequestController;
use App\Http\Controllers\UploadController;
use Illuminate\Support\Facades\Route;

Route::get('/governorates', [ReferenceDataController::class, 'governorates']);
Route::get('/governorates/{governorate}/areas', [ReferenceDataController::class, 'areas']);
Route::get('/services', [ReferenceDataController::class, 'services']);
Route::get('/activity-types', [ReferenceDataController::class, 'activityTypes']);
Route::get('/tender-categories', [ReferenceDataController::class, 'tenderCategories']);

Route::get('/craftsmen', [CraftsmanController::class, 'index']);
Route::get('/craftsmen/featured', [CraftsmanController::class, 'featured']);

Route::post('/contact', [ContactMessageController::class, 'store']);

Route::post('/uploads', [UploadController::class, 'store']);

Route::post('/auth/register/customer', [RegisterController::class, 'customer']);
Route::post('/auth/register/craftsman', [RegisterController::class, 'craftsman']);
Route::post('/auth/register/institution', [RegisterController::class, 'institution']);
Route::post('/auth/register/contractor', [RegisterController::class, 'contractor']);

Route::post('/auth/verify-email', [VerificationController::class, 'verifyEmail']);
Route::post('/auth/resend-code', [VerificationController::class, 'resendCode']);

Route::post('/auth/login', [LoginController::class, 'login']);

Route::post('/auth/forgot-password', [VerificationController::class, 'forgotPassword']);
Route::post('/auth/reset-password', [VerificationController::class, 'resetPassword']);

Route::middleware(['auth:sanctum', 'verified.email', 'active.account'])->group(function () {
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::get('/auth/me', [AuthController::class, 'me']);

    Route::get('/profile', [ProfileController::class, 'show']);
    Route::put('/profile', [ProfileController::class, 'update']);

    Route::post('/service-requests', [ServiceRequestController::class, 'store']);
    Route::get('/service-requests', [ServiceRequestController::class, 'index']);
    Route::post('/service-requests/{serviceRequest}/accept', [ServiceRequestController::class, 'accept']);
    Route::post('/service-requests/{serviceRequest}/reject', [ServiceRequestController::class, 'reject']);
    Route::post('/service-requests/{serviceRequest}/complete', [ServiceRequestController::class, 'complete']);
    Route::post('/service-requests/{serviceRequest}/review', [ServiceRequestController::class, 'review']);

    // Sprint 3 — the bell, shared by every role.
    Route::get('/notifications', [NotificationController::class, 'index']);
    Route::get('/notifications/unread-count', [NotificationController::class, 'unreadCount']);
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead']);
    Route::post('/notifications/{id}/read', [NotificationController::class, 'markRead']);
});

Route::middleware(['auth:sanctum', 'verified.email', 'active.account', 'role:admin'])
    ->prefix('admin')
    ->group(function () {
        Route::get('/accounts/pending', [AdminAccountController::class, 'pending']);
        Route::get('/accounts/{type}/{id}', [AdminAccountController::class, 'show']);
        Route::post('/accounts/{type}/{id}/approve', [AdminAccountController::class, 'approve']);
        Route::post('/accounts/{type}/{id}/reject', [AdminAccountController::class, 'reject']);
        Route::post('/accounts/{type}/{id}/suspend', [AdminAccountController::class, 'suspend']);
        Route::post('/accounts/{type}/{id}/activate', [AdminAccountController::class, 'activate']);

        Route::post('/institutions/{institution}/subscription', [AdminSubscriptionController::class, 'store']);
    });

// Sprint 3 — institution dashboard. Ownership of individual resources is enforced by policies.
Route::middleware(['auth:sanctum', 'verified.email', 'active.account', 'role:institution'])
    ->prefix('institution')
    ->group(function () {
        Route::get('/subscription', [SubscriptionController::class, 'show']);

        Route::get('/tenders', [TenderController::class, 'index']);
        Route::post('/tenders', [TenderController::class, 'store']);
        Route::get('/tenders/{tender}', [TenderController::class, 'show']);
        Route::patch('/tenders/{tender}', [TenderController::class, 'update']);
        Route::delete('/tenders/{tender}', [TenderController::class, 'destroy']);
        Route::post('/tenders/{tender}/publish', [TenderController::class, 'publish'])
            ->middleware(['approved.account', 'active.subscription']);

        Route::post('/tenders/{tender}/extend-deadline', [TenderStatusController::class, 'extendDeadline']);
        Route::post('/tenders/{tender}/pause', [TenderStatusController::class, 'pause']);
        Route::post('/tenders/{tender}/resume', [TenderStatusController::class, 'resume']);
        Route::post('/tenders/{tender}/cancel', [TenderStatusController::class, 'cancel']);

        Route::get('/tenders/{tender}/activity', [TenderActivityController::class, 'index']);

        Route::get('/offers', [OfferController::class, 'index']);
        Route::get('/offers/{offer}', [OfferReviewController::class, 'show']);
        Route::put('/offers/{offer}/note', [OfferReviewController::class, 'updateNote']);
        Route::post('/offers/{offer}/shortlist', [OfferReviewController::class, 'shortlist']);
        Route::delete('/offers/{offer}/shortlist', [OfferReviewController::class, 'unshortlist']);
        Route::post('/offers/{offer}/reject', [OfferReviewController::class, 'reject']);
        Route::post('/offers/{offer}/accept', [OfferReviewController::class, 'accept']);
        Route::post('/offers/{offer}/clarification-request', [OfferReviewController::class, 'requestClarification']);
        Route::get('/tenders/{tender}/offers', [OfferController::class, 'forTender']);
        Route::get('/tenders/{tender}/offers/compare', [OfferController::class, 'compare']);

        Route::post('/tenders/{tender}/broadcasts', [TenderBroadcastController::class, 'store']);
        Route::get('/tenders/{tender}/clarifications', [TenderClarificationController::class, 'index']);
        Route::post('/tenders/{tender}/clarifications', [TenderClarificationController::class, 'store']);

        Route::post('/tenders/{tender}/attachments', [TenderAttachmentController::class, 'store']);
        Route::delete('/tenders/{tender}/attachments/{attachment}', [TenderAttachmentController::class, 'destroy']);

        Route::get('/projects', [ProjectController::class, 'index']);
        Route::get('/projects/{project}', [ProjectController::class, 'show']);
        Route::put('/projects/{project}/checklist/{item}', [ProjectController::class, 'updateChecklist']);
    });
