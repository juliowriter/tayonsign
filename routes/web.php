<?php

use App\Http\Controllers\AdminFileController;
use App\Http\Controllers\FileController;
use App\Http\Controllers\MarketingController;
use App\Http\Controllers\PublicController;
use App\Http\Controllers\TayonLaunchController;
use App\Http\Controllers\UploadController;
use App\Http\Controllers\VerifyController;
use App\Http\Middleware\SetLocale;
use App\Livewire;
use App\Support\Seo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// ---- public, indexable pages: one URL per page and locale (see App\Support\Seo) ----
foreach (Seo::PAGES as $page => $paths) {
    foreach ($paths as $locale => $path) {
        Route::get($path === '' ? '/' : $path, [MarketingController::class, 'page'])
            ->name($page === 'home' && $locale === 'en' ? 'home' : "seo.$page.$locale")
            ->defaults('seo_page', $page)
            ->defaults('seo_locale', $locale);
    }
}
Route::get('/sitemap.xml', [MarketingController::class, 'sitemap'])->name('sitemap');
Route::get('/llms.txt', [MarketingController::class, 'llms'])->name('llms');
Route::get('/llms-full.txt', [MarketingController::class, 'llmsFull'])->name('llms.full');

// ---- verification (public, never indexed per document) ----
Route::middleware('throttle:verify')->group(function () {
    Route::get('/verify/{verificationId}', [VerifyController::class, 'show'])->where('verificationId', '[0-9A-Za-z]{10}')->name('verify.show');
    Route::post('/verify/{verificationId}/copy', [VerifyController::class, 'requestCopy'])->where('verificationId', '[0-9A-Za-z]{10}')->name('verify.copy');
    Route::post('/verify', [VerifyController::class, 'lookup'])->name('verify.lookup');
});
Route::get('/trust/simplesign-ca.pem', [VerifyController::class, 'caCertificate'])->name('trust.ca');

// ---- senders (guests and accounts) ----
Route::get('/documents', Livewire\Envelopes\Index::class)->name('envelopes.index');
Route::post('/envelopes', [UploadController::class, 'create'])->middleware('throttle:uploads')->name('envelopes.create');
Route::post('/e/{envelope}/documents', [UploadController::class, 'add'])->middleware('throttle:uploads')->name('envelopes.documents.add');
Route::get('/e/{envelope}/edit', Livewire\Envelopes\Editor::class)->name('envelopes.edit');
Route::get('/e/{envelope}', Livewire\Envelopes\Show::class)->name('envelopes.show');
Route::middleware('throttle:files')->group(function () {
    Route::get('/e/{envelope}/doc/{document}', [FileController::class, 'ownerDocument'])->name('envelopes.document');
    Route::get('/e/{envelope}/download/{file}', [FileController::class, 'ownerDownload'])->whereIn('file', ['final', 'certificate', 'audit'])->name('envelopes.download');
});
Route::get('/sender/magic', [PublicController::class, 'magic'])->middleware('signed')->name('sender.magic');

// ---- signers (no account) ----
Route::middleware('throttle:sign')->group(function () {
    Route::get('/s/{token}', Livewire\Sign\Session::class)->name('sign.show');
    Route::get('/s/{token}/doc/{document}', [FileController::class, 'signerDocument'])->name('sign.document');
    Route::get('/s/{token}/download/{file}', [FileController::class, 'signerDownload'])->whereIn('file', ['original', 'final', 'certificate'])->name('sign.download');
});
Route::get('/d/{recipient}/{file}', [FileController::class, 'participantDownload'])->middleware(['signed', 'throttle:files'])->whereIn('file', ['final', 'certificate'])->name('files.participant');

// ---- abuse report and opt-out (links in every email) ----
Route::middleware(['signed', 'throttle:public-forms'])->group(function () {
    Route::get('/report/{recipient}', [PublicController::class, 'reportForm'])->name('report.show');
    Route::post('/report/{recipient}', [PublicController::class, 'report'])->name('report.store');
    Route::get('/unsubscribe/{recipient}', [PublicController::class, 'unsubscribeForm'])->name('unsubscribe.show');
    Route::post('/unsubscribe/{recipient}', [PublicController::class, 'unsubscribe'])->name('unsubscribe.store');
});

Route::get('/locale/{locale}', function (Request $request, string $locale) {
    if (array_key_exists($locale, SetLocale::LOCALES)) {
        session(['locale' => $locale]);
        $request->user()?->update(['locale' => $locale]);
    }
    $from = trim((string) parse_url((string) $request->headers->get('referer'), PHP_URL_PATH), '/');
    foreach (Seo::PAGES as $page => $paths) {
        if (in_array($from, $paths, true) && array_key_exists($locale, $paths)) {
            return redirect(Seo::url($page, $locale));
        }
    }

    return redirect()->back(fallback: Seo::url('home', array_key_exists($locale, SetLocale::LOCALES) ? $locale : 'en'));
})->name('locale');

// ---- auth ----
Route::middleware('guest')->group(function () {
    Route::get('/login', Livewire\Auth\Login::class)->name('login');
    Route::get('/register', Livewire\Auth\Register::class)->name('register');
    Route::get('/forgot-password', Livewire\Auth\ForgotPassword::class)->name('password.request');
    Route::get('/reset-password/{token}', Livewire\Auth\ResetPassword::class)->name('password.reset');
});
// ---- Tayon launch (Apps → Doc Sign): public, no Turnstile ----
Route::get('/tayon/connect', [TayonLaunchController::class, 'connect'])->middleware('throttle:tayon-connect')->name('tayon.connect');
Route::get('/tayon/link', Livewire\Auth\TayonLink::class)->name('tayon.link');
Route::get('/tayon/link/confirm/{user}/{nonce}', [TayonLaunchController::class, 'confirm'])->middleware('throttle:tayon-connect')->where('nonce', '[A-Za-z0-9]{40}')->name('tayon.link.confirm');

Route::post('/logout', function (Request $request) {
    Auth::logout();
    $request->session()->invalidate();
    $request->session()->regenerateToken();

    return redirect()->route('home');
})->middleware('auth')->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/account', Livewire\Account\Profile::class)->name('account');
    Route::get('/account/export/{export}', [FileController::class, 'export'])->name('account.export.download');
    Route::get('/templates', Livewire\Templates\Index::class)->name('templates.index');
});

// Promo slot images (hashed names, stored in storage/app/private/promos)
Route::get('/promo/{file}', function (string $file) {
    $path = storage_path('app/private/promos/'.$file);
    abort_unless(is_file($path), 404);

    return response()->file($path, ['Cache-Control' => 'public, max-age=31536000, immutable']);
})->where('file', '[a-f0-9]{40}\.(jpg|png|webp|gif)')->name('promo.image');

// ---- admin ----
Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', Livewire\Admin\Dashboard::class)->name('dashboard');
    Route::get('/users', Livewire\Admin\Users::class)->name('users');
    Route::get('/users/{user}', Livewire\Admin\UserShow::class)->name('users.show');
    Route::get('/envelopes', Livewire\Admin\Envelopes::class)->name('envelopes');
    Route::get('/envelopes/{envelope}', Livewire\Admin\EnvelopeShow::class)->name('envelopes.show');
    Route::get('/envelopes/{envelope}/file/{file}', [AdminFileController::class, 'show'])->name('envelopes.file');
    Route::get('/abuse', Livewire\Admin\Abuse::class)->name('abuse');
    Route::get('/emails', Livewire\Admin\Emails::class)->name('emails');
    Route::get('/health', Livewire\Admin\Health::class)->name('health');
    Route::get('/promos', Livewire\Admin\Promos::class)->name('promos');
});
