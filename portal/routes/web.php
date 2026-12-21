<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\MfaController;
use App\Http\Controllers\Member;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PublicController;
use Illuminate\Support\Facades\Route;

/* ---------------- Public website ---------------- */
Route::controller(PublicController::class)->group(function () {
    Route::get('/', 'home')->name('home');
    Route::get('/about', 'about')->name('about');
    Route::get('/membership', 'membership')->name('membership');
    Route::get('/news', 'news')->name('news.index');
    Route::get('/news/{slug}', 'post')->name('news.show');
    Route::get('/events', 'events')->name('events.index');
    Route::get('/events/{slug}', 'event')->name('events.show');
    Route::get('/resources', 'resources')->name('resources.index');
    Route::get('/resources/{slug}', 'resource')->name('resources.show');
    Route::get('/resources/{resource}/download', 'download')->name('resources.download')->middleware('signed');
    Route::get('/programs', 'programs')->name('programs');
    Route::get('/leadership', 'leadership')->name('leadership');
    Route::get('/gallery', 'gallery')->name('gallery');
    Route::get('/offline', 'offline')->name('offline');
    Route::get('/contact', 'contact')->name('contact');
    Route::post('/contact', 'sendContact')->name('contact.send')->middleware('throttle:forms');
    Route::get('/verify/{token}', 'verifyMember')->name('verify.member')->middleware('throttle:30,1');
    Route::get('/locale/{locale}', 'locale')->name('locale');
    Route::get('/sitemap.xml', 'sitemap')->name('sitemap');
    Route::get('/robots.txt', 'robots');
    Route::get('/p/{slug}', 'page')->name('page');
});

Route::get('/knowledge-hub', [\App\Http\Controllers\KnowledgeController::class, 'index'])->name('knowledge.index');
Route::get('/knowledge-hub/{slug}', [\App\Http\Controllers\KnowledgeController::class, 'show'])->name('knowledge.show');
Route::get('/knowledge-hub/{slug}/file', [\App\Http\Controllers\KnowledgeController::class, 'download'])->name('knowledge.download')->middleware('throttle:30,1');

/* ---------------- Authentication ---------------- */
Route::middleware('guest')->controller(AuthController::class)->group(function () {
    Route::get('/register', 'showRegister')->name('register');
    Route::post('/register', 'register')->middleware('throttle:forms');
    Route::get('/login', 'showLogin')->name('login');
    Route::post('/login', 'login')->middleware('throttle:login');
    Route::get('/forgot-password', 'showForgot')->name('password.request');
    Route::post('/forgot-password', 'sendReset')->name('password.email')->middleware('throttle:forms');
    Route::get('/reset-password/{token}', 'showReset')->name('password.reset');
    Route::post('/reset-password', 'reset')->name('password.update')->middleware('throttle:forms');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/email/verify', [AuthController::class, 'verifyNotice'])->name('verification.notice');
    Route::get('/email/verify/{id}/{hash}', [AuthController::class, 'verifyEmail'])->name('verification.verify')->middleware(['signed', 'throttle:6,1']);
    Route::post('/email/verification-notification', [AuthController::class, 'resendVerification'])->name('verification.send')->middleware('throttle:6,1');

    Route::get('/security/two-factor', [MfaController::class, 'setup'])->name('mfa.setup');
    Route::post('/security/two-factor', [MfaController::class, 'enable'])->name('mfa.enable')->middleware('throttle:mfa');
    Route::delete('/security/two-factor', [MfaController::class, 'disable'])->name('mfa.disable');
    Route::get('/security/challenge', [MfaController::class, 'challenge'])->name('mfa.challenge');
    Route::post('/security/challenge', [MfaController::class, 'verify'])->name('mfa.verify')->middleware('throttle:mfa');
});

/* ---------------- Payments ---------------- */
Route::get('/payments/return/{reference}', [PaymentController::class, 'return'])->name('payments.return')->middleware('auth');
Route::post('/webhooks/chapa', [PaymentController::class, 'webhook'])->name('webhooks.chapa')->middleware('throttle:webhooks');
Route::post('/webhooks/telegram', \App\Http\Controllers\TelegramWebhookController::class)->name('webhooks.telegram')->middleware('throttle:webhooks');
Route::get('/payments/fake/{ref}', [PaymentController::class, 'fakeCheckout'])->name('payments.fake.checkout')->middleware('auth');
Route::post('/payments/fake/{ref}', [PaymentController::class, 'fakeComplete'])->name('payments.fake.complete')->middleware('auth');

/* ---------------- Member area ---------------- */
Route::middleware(['auth', 'verified'])->prefix('account')->name('member.')->group(function () {
    Route::get('/', [Member\DashboardController::class, 'index'])->name('dashboard');
    Route::get('/profile', [Member\ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [Member\ProfileController::class, 'update'])->name('profile.update');
    Route::put('/password', [Member\ProfileController::class, 'password'])->name('password.update');

    Route::get('/application', [Member\ApplicationController::class, 'edit'])->name('application.edit');
    Route::post('/application', [Member\ApplicationController::class, 'save'])->name('application.save');
    Route::post('/application/submit', [Member\ApplicationController::class, 'submit'])->name('application.submit');
    Route::post('/application/documents', [Member\ApplicationController::class, 'upload'])->name('application.documents.store');
    Route::delete('/application/documents/{document}', [Member\ApplicationController::class, 'deleteDocument'])->name('application.documents.destroy');
    Route::get('/application/documents/{document}', [Member\ApplicationController::class, 'download'])->name('application.documents.show');

    Route::get('/invoices', [Member\BillingController::class, 'index'])->name('invoices.index');
    Route::get('/invoices/{invoice}', [Member\BillingController::class, 'show'])->name('invoices.show');
    Route::post('/invoices/{invoice}/pay', [Member\BillingController::class, 'pay'])->name('invoices.pay');
    Route::post('/invoices/{invoice}/transfer', [Member\BillingController::class, 'transfer'])->name('invoices.transfer');
    Route::get('/receipts/{receipt}', [Member\BillingController::class, 'receipt'])->name('receipts.show');
    Route::post('/renew', [Member\BillingController::class, 'renew'])->name('renew');

    Route::get('/card', [Member\DashboardController::class, 'card'])->name('card');
    Route::get('/certificate', [Member\DashboardController::class, 'certificate'])->name('certificate');
    Route::get('/directory', [Member\DashboardController::class, 'directory'])->name('directory');
    Route::get('/notifications', [Member\DashboardController::class, 'notifications'])->name('notifications');
    Route::post('/notifications/read', [Member\DashboardController::class, 'markRead'])->name('notifications.read');
    Route::get('/notifications/settings', [Member\NotificationSettingsController::class, 'edit'])->name('notifications.settings');
    Route::put('/notifications/settings', [Member\NotificationSettingsController::class, 'update'])->name('notifications.settings.update');
    Route::post('/telegram/link', [Member\NotificationSettingsController::class, 'linkTelegram'])->name('telegram.link');
    Route::post('/telegram/test', [Member\NotificationSettingsController::class, 'testTelegram'])->name('telegram.test')->middleware('throttle:6,1');
    Route::delete('/telegram', [Member\NotificationSettingsController::class, 'unlinkTelegram'])->name('telegram.unlink');

    Route::get('/contributions', [Member\ContributionController::class, 'index'])->name('contributions.index');
    Route::get('/contributions/new', [Member\ContributionController::class, 'create'])->name('contributions.create');
    Route::post('/contributions', [Member\ContributionController::class, 'store'])->name('contributions.store');
    Route::get('/contributions/{contribution}/edit', [Member\ContributionController::class, 'edit'])->name('contributions.edit');
    Route::put('/contributions/{contribution}', [Member\ContributionController::class, 'update'])->name('contributions.update');
    Route::delete('/contributions/{contribution}', [Member\ContributionController::class, 'destroy'])->name('contributions.destroy');
    Route::get('/support', [Member\DashboardController::class, 'support'])->name('support');
    Route::post('/support', [Member\DashboardController::class, 'sendSupport'])->name('support.send')->middleware('throttle:forms');
    Route::get('/privacy', [Member\PrivacyController::class, 'index'])->name('privacy');
    Route::get('/privacy/export', [Member\PrivacyController::class, 'export'])->name('privacy.export');
    Route::post('/privacy/request', [Member\PrivacyController::class, 'request'])->name('privacy.request')->middleware('throttle:forms');
});

/* ---------------- Administration ---------------- */
Route::middleware(['auth', 'verified', 'can:admin.access', 'mfa'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [Admin\DashboardController::class, 'index'])->name('dashboard');

    Route::middleware('can:applications.review')->controller(Admin\ApplicationController::class)->group(function () {
        Route::get('/applications', 'index')->name('applications.index');
        Route::get('/applications/{application}', 'show')->name('applications.show');
        Route::post('/applications/{application}/decide', 'decide')->name('applications.decide');
    });
    Route::middleware('can:knowledge.review')->controller(Admin\ContributionController::class)->group(function () {
        Route::get('/contributions', 'index')->name('contributions.index');
        Route::get('/contributions/{contribution}', 'show')->name('contributions.show');
        Route::get('/contributions/{contribution}/file', 'file')->name('contributions.file');
        Route::post('/contributions/{contribution}/decide', 'decide')->name('contributions.decide');
    });
    Route::get('/documents/{document}', [Admin\ApplicationController::class, 'document'])->name('documents.show')->middleware('can:documents.view');

    Route::middleware('can:members.view')->controller(Admin\MemberController::class)->group(function () {
        Route::get('/members', 'index')->name('members.index');
        Route::get('/members/export', 'export')->name('members.export')->middleware('can:members.export');
        Route::get('/members/{user}', 'show')->name('members.show');
        Route::post('/members/{user}/status', 'status')->name('members.status')->middleware('can:members.manage');
        Route::post('/members/{user}/level', 'level')->name('members.level')->middleware('can:members.manage');
    });

    Route::middleware('can:members.import')->controller(Admin\ImportController::class)->group(function () {
        Route::get('/imports', 'index')->name('imports.index');
        Route::get('/imports/template', 'template')->name('imports.template');
        Route::post('/imports', 'upload')->name('imports.upload');
        Route::get('/imports/{batch}', 'show')->name('imports.show');
        Route::post('/imports/{batch}/commit', 'commit')->name('imports.commit');
        Route::post('/imports/{batch}/discard', 'discard')->name('imports.discard');
    });

    Route::middleware('can:categories.manage')->controller(Admin\CategoryController::class)->group(function () {
        Route::get('/categories', 'index')->name('categories.index');
        Route::post('/categories', 'store')->name('categories.store');
        Route::get('/categories/{category}', 'edit')->name('categories.edit');
        Route::put('/categories/{category}', 'update')->name('categories.update');
        Route::post('/categories/{category}/fees', 'storeFee')->name('categories.fees.store')->middleware('can:fees.manage');
    });

    Route::prefix('finance')->name('finance.')->middleware('can:finance.view')->controller(Admin\FinanceController::class)->group(function () {
        Route::get('/', 'dashboard')->name('dashboard');
        Route::get('/invoices', 'invoices')->name('invoices');
        Route::get('/invoices/{invoice}', 'invoice')->name('invoices.show');
        Route::post('/invoices/{invoice}/void', 'voidInvoice')->name('invoices.void')->middleware('can:finance.operate');
        Route::post('/invoices/{invoice}/waiver', 'requestWaiver')->name('invoices.waiver')->middleware('can:finance.operate');
        Route::get('/payments', 'payments')->name('payments');
        Route::post('/payments/{attempt}/verify', 'reverify')->name('payments.verify')->middleware('can:finance.operate');
        Route::get('/manual', 'manualRequests')->name('manual');
        Route::get('/manual/{manual}', 'manualRequest')->name('manual.show');
        Route::get('/manual/{manual}/proof', 'proof')->name('manual.proof');
        Route::post('/manual/{manual}/review', 'reviewManual')->name('manual.review')->middleware('can:finance.operate');
        Route::post('/manual/{manual}/decide', 'decideManual')->name('manual.decide')->middleware('can:finance.approve');
        Route::get('/refunds', 'refunds')->name('refunds');
        Route::post('/receipts/{receipt}/refund', 'requestRefund')->name('refunds.request')->middleware('can:finance.operate');
        Route::post('/refunds/{refund}/decide', 'decideRefund')->name('refunds.decide')->middleware('can:finance.approve');
        Route::post('/refunds/{refund}/processed', 'markRefundProcessed')->name('refunds.processed')->middleware('can:finance.operate');
        Route::get('/settlements', 'settlements')->name('settlements');
        Route::post('/settlements', 'storeSettlement')->name('settlements.store')->middleware('can:finance.operate');
        Route::get('/export/{type}', 'export')->name('export')->middleware('can:finance.export');
    });

    Route::middleware('can:content.edit')->group(function () {
        Route::get('/content/{type}', [Admin\ContentController::class, 'index'])->name('content.index');
        Route::get('/content/{type}/create', [Admin\ContentController::class, 'create'])->name('content.create');
        Route::post('/content/{type}', [Admin\ContentController::class, 'store'])->name('content.store');
        Route::get('/content/{type}/{id}/edit', [Admin\ContentController::class, 'edit'])->name('content.edit');
        Route::put('/content/{type}/{id}', [Admin\ContentController::class, 'update'])->name('content.update');
        Route::post('/content/{type}/{id}/workflow', [Admin\ContentController::class, 'workflow'])->name('content.workflow');
        Route::delete('/content/{type}/{id}', [Admin\ContentController::class, 'destroy'])->name('content.destroy');
        Route::get('/media', [Admin\MediaController::class, 'index'])->name('media.index');
        Route::post('/media', [Admin\MediaController::class, 'store'])->name('media.store');
        Route::delete('/media/{media}', [Admin\MediaController::class, 'destroy'])->name('media.destroy');
        Route::get('/partners', [Admin\PartnerController::class, 'index'])->name('partners.index');
        Route::post('/partners', [Admin\PartnerController::class, 'store'])->name('partners.store');
        Route::put('/partners/{partner}', [Admin\PartnerController::class, 'update'])->name('partners.update')->middleware('can:content.publish');
        Route::delete('/partners/{partner}', [Admin\PartnerController::class, 'destroy'])->name('partners.destroy')->middleware('can:content.publish');
        Route::get('/people', [Admin\PeopleController::class, 'index'])->name('people.index');
        Route::post('/people', [Admin\PeopleController::class, 'store'])->name('people.store');
        Route::get('/people/{person}', [Admin\PeopleController::class, 'edit'])->name('people.edit');
        Route::put('/people/{person}', [Admin\PeopleController::class, 'update'])->name('people.update');
        Route::delete('/people/{person}', [Admin\PeopleController::class, 'destroy'])->name('people.destroy')->middleware('can:content.publish');
        Route::get('/gallery', [Admin\GalleryController::class, 'index'])->name('gallery.index');
        Route::post('/gallery', [Admin\GalleryController::class, 'store'])->name('gallery.store');
        Route::put('/gallery/{item}', [Admin\GalleryController::class, 'update'])->name('gallery.update');
        Route::delete('/gallery/{item}', [Admin\GalleryController::class, 'destroy'])->name('gallery.destroy')->middleware('can:content.publish');
        Route::post('/social/facebook-import', [Admin\GalleryController::class, 'facebookImport'])->name('social.facebook-import')->middleware(['can:content.publish', 'throttle:3,1']);
    });

    Route::middleware('can:messages.view')->group(function () {
        Route::get('/messages', [Admin\SystemController::class, 'messages'])->name('messages.index');
        Route::post('/messages/{message}', [Admin\SystemController::class, 'updateMessage'])->name('messages.update');
    });
    Route::middleware('can:templates.manage')->group(function () {
        Route::get('/templates', [Admin\SystemController::class, 'templates'])->name('templates.index');
        Route::put('/templates/{template}', [Admin\SystemController::class, 'updateTemplate'])->name('templates.update');
    });
    Route::middleware('can:settings.manage')->group(function () {
        Route::get('/settings', [Admin\SystemController::class, 'settings'])->name('settings');
        Route::put('/settings', [Admin\SystemController::class, 'saveSettings'])->name('settings.save');
    });
    Route::middleware('can:roles.manage')->group(function () {
        Route::get('/users', [Admin\SystemController::class, 'users'])->name('users.index');
        Route::put('/users/{user}/roles', [Admin\SystemController::class, 'updateRoles'])->name('users.roles');
        Route::resource('roles', Admin\RoleController::class)->except('show');
    });
    Route::get('/analytics', Admin\AnalyticsController::class)->name('analytics')->middleware('can:analytics.view');
    Route::get('/audit', [Admin\SystemController::class, 'audit'])->name('audit')->middleware('can:audit.view');
    Route::get('/health', [Admin\SystemController::class, 'health'])->name('health')->middleware('can:system.health');
});
