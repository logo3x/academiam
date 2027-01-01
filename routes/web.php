<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\Auth\EmailVerificationController;
use App\Http\Controllers\Auth\InvitationController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\CertificateController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\ClassroomController;
use App\Http\Controllers\ConsentController;
use App\Http\Controllers\CustomerRequestController;
use App\Http\Controllers\ExamController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\SiteController;
use App\Http\Controllers\StaffFileController;
use App\Http\Middleware\RequireAdminMultiFactor;
use Illuminate\Support\Facades\Route;

Route::get('/', [SiteController::class, 'home'])->name('home');
Route::get('servicios', [SiteController::class, 'services'])->name('services.index');
Route::get('servicios/{service:slug}', [SiteController::class, 'service'])->name('services.show');
Route::get('preguntas-frecuentes', [SiteController::class, 'faqs'])->name('faqs');
Route::get('empresas', [SiteController::class, 'companies'])->name('companies');
Route::get('pagina/{page:slug}', [SiteController::class, 'page'])->name('pages.show');

Route::get('cursos', [CatalogController::class, 'index'])->name('courses.index');
Route::get('cursos/{course:slug}', [CatalogController::class, 'show'])->name('courses.show');
Route::get('paquetes/{bundle:slug}', [CatalogController::class, 'bundle'])->name('bundles.show');

Route::get('contacto', [CustomerRequestController::class, 'contact'])->name('contact');
Route::get('cotizacion', [CustomerRequestController::class, 'quote'])->name('quote');
Route::get('pqr', [CustomerRequestController::class, 'pqr'])->name('pqr');
Route::post('solicitudes', [CustomerRequestController::class, 'store'])->middleware('throttle:forms')->name('requests.store');
Route::get('solicitud-radicada', [CustomerRequestController::class, 'confirmation'])->name('requests.confirmation');

Route::middleware('throttle:verification')->group(function () {
    Route::get('verificar', [CertificateController::class, 'search'])->name('certificates.search');
    Route::get('verificar/{certificate:code}', [CertificateController::class, 'show'])->name('certificates.show');
});

Route::post('webhooks/wompi', [PaymentController::class, 'webhook'])->middleware('throttle:120,1')->name('webhooks.wompi');
Route::get('pago/resultado', [PaymentController::class, 'handleReturn'])->middleware('throttle:20,1')->name('payments.return');

Route::middleware('guest')->group(function () {
    Route::get('registro', [RegisterController::class, 'create'])->name('register');
    Route::post('registro', [RegisterController::class, 'store'])->middleware('throttle:forms');
    Route::get('ingresar', [LoginController::class, 'create'])->name('login');
    Route::post('ingresar', [LoginController::class, 'store'])->middleware('throttle:login');
    Route::get('recuperar-clave', [PasswordResetController::class, 'request'])->name('password.request');
    Route::post('recuperar-clave', [PasswordResetController::class, 'email'])->middleware('throttle:forms')->name('password.email');
    Route::get('recuperar-clave/{token}', [PasswordResetController::class, 'reset'])->name('password.reset');
    Route::post('nueva-clave', [PasswordResetController::class, 'update'])->middleware('throttle:forms')->name('password.update');
    Route::get('invitacion/{token}', [InvitationController::class, 'show'])->name('invitation.show');
    Route::post('invitacion', [InvitationController::class, 'store'])->middleware('throttle:forms')->name('invitation.store');
});

Route::get('confirmar-correo/{id}/{hash}', [EmailVerificationController::class, 'verify'])
    ->middleware(['signed', 'throttle:6,1'])->name('verification.verify');

Route::middleware('auth')->group(function () {
    Route::post('salir', [LoginController::class, 'destroy'])->name('logout');
    Route::get('confirmar-correo', [EmailVerificationController::class, 'notice'])->name('verification.notice');
    Route::post('confirmar-correo', [EmailVerificationController::class, 'send'])->middleware('throttle:3,1')->name('verification.send');
    Route::get('autorizacion-datos', [ConsentController::class, 'show'])->name('consent.show');
    Route::post('autorizacion-datos', [ConsentController::class, 'store'])->name('consent.store');

    Route::get('admin/archivos/ordenes/{order:token}', [StaffFileController::class, 'receipt'])->middleware(RequireAdminMultiFactor::class)->name('staff.receipt');

    Route::middleware('policy.accepted')->group(function () {
        Route::get('mi-cuenta', [AccountController::class, 'edit'])->name('account.edit');
        Route::put('mi-cuenta', [AccountController::class, 'update'])->name('account.update');
        Route::put('mi-cuenta/clave', [AccountController::class, 'password'])->middleware('throttle:forms')->name('account.password');

        Route::get('comprar/{type}/{slug}', [CheckoutController::class, 'create'])->whereIn('type', ['curso', 'paquete'])->middleware('throttle:checkout')->name('checkout.create');
        Route::post('comprar/{type}/{slug}', [CheckoutController::class, 'store'])->whereIn('type', ['curso', 'paquete'])->middleware('throttle:forms')->name('checkout.store');

        Route::get('mis-compras', [OrderController::class, 'index'])->name('orders.index');
        Route::get('mis-compras/{order:token}', [OrderController::class, 'show'])->name('orders.show');
        Route::post('mis-compras/{order:token}/pagar', [OrderController::class, 'pay'])->middleware('throttle:forms')->name('orders.pay');
        Route::post('mis-compras/{order:token}/soporte', [OrderController::class, 'receipt'])->middleware('throttle:forms')->name('orders.receipt');
        Route::post('mis-compras/{order:token}/retracto', [OrderController::class, 'withdraw'])->middleware('throttle:forms')->name('orders.withdraw');

        Route::middleware('verified')->group(function () {
            Route::get('mis-cursos', [ClassroomController::class, 'index'])->name('classroom.index');
            Route::get('mis-constancias', [CertificateController::class, 'index'])->name('certificates.index');
            Route::get('mis-constancias/{certificate:code}/pdf', [CertificateController::class, 'download'])->name('certificates.download');

            Route::get('aula/{course:slug}', [ClassroomController::class, 'course'])->name('classroom.course');
            Route::get('aula/{course:slug}/leccion/{lesson}', [ClassroomController::class, 'lesson'])->scopeBindings()->name('classroom.lesson');
            Route::post('aula/{course:slug}/leccion/{lesson}', [ClassroomController::class, 'complete'])->scopeBindings()->name('classroom.complete');
            Route::get('aula/{course:slug}/leccion/{lesson}/{file}', [ClassroomController::class, 'file'])->scopeBindings()->whereIn('file', ['pdf', 'audio'])->name('classroom.file');

            Route::get('aula/{course:slug}/evaluacion', [ExamController::class, 'show'])->name('exam.show');
            Route::post('aula/{course:slug}/evaluacion', [ExamController::class, 'start'])->name('exam.start');
            Route::get('aula/{course:slug}/evaluacion/{attempt}/{question}', [ExamController::class, 'question'])->whereNumber(['attempt', 'question'])->name('exam.question');
            Route::post('aula/{course:slug}/evaluacion/{attempt}/{question}', [ExamController::class, 'answer'])->whereNumber(['attempt', 'question'])->name('exam.answer');
            Route::get('aula/{course:slug}/evaluacion/{attempt}/resultado', [ExamController::class, 'result'])->whereNumber('attempt')->name('exam.result');
        });
    });
});
