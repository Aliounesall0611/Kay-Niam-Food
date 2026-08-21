<?php

use App\Http\Controllers\Admin\ActivityLogController as AdminActivityLogController;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\CustomerController as AdminCustomerController;
use App\Http\Controllers\Admin\PaymentController as AdminPaymentController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\PromotionController as AdminPromotionController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CartPromotionController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\ClientNotificationController;
use App\Http\Controllers\ClientOrderController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HealthController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Secretary\CashPaymentController;
use App\Http\Controllers\Secretary\OrderController as SecretaryOrderController;
use App\Http\Controllers\Secretary\SecretaryDashboardController;
use App\Http\Controllers\Staff\NotificationController as StaffNotificationController;
use Illuminate\Support\Facades\Route;

Route::get('/health/live', [HealthController::class, 'live'])->middleware('throttle:health')->name('health.live');
Route::get('/health/ready', [HealthController::class, 'ready'])->middleware('throttle:health')->name('health.ready');

Route::get('/', HomeController::class)->name('home');
Route::get('/contact', ContactController::class)->name('contact');
Route::get('/menu', [CatalogController::class, 'index'])->name('catalog.index');
Route::get('/menu/{product:slug}', [CatalogController::class, 'show'])->name('catalog.show');

Route::middleware('guest')->group(function (): void {
    Route::get('/inscription', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('/inscription', [RegisteredUserController::class, 'store'])->middleware('throttle:registration');
    Route::get('/connexion', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/connexion', [AuthenticatedSessionController::class, 'store'])->middleware('throttle:login');
    Route::get('/mot-de-passe-oublie', [PasswordResetLinkController::class, 'create'])->name('password.request');
    Route::post('/mot-de-passe-oublie', [PasswordResetLinkController::class, 'store'])->middleware('throttle:password-reset')->name('password.email');
    Route::get('/reinitialiser-mot-de-passe/{token}', [NewPasswordController::class, 'create'])->name('password.reset');
    Route::post('/reinitialiser-mot-de-passe', [NewPasswordController::class, 'store'])->name('password.update');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/deconnexion', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
    Route::get('/tableau-de-bord', DashboardController::class)->name('dashboard');
    Route::get('/profil', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profil', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profil/mot-de-passe', [ProfileController::class, 'password'])->name('profile.password');

    Route::view('/client', 'dashboards.client')->middleware('role:client')->name('client.dashboard');
    Route::middleware('role:client')->group(function (): void {
        Route::get('/panier', [CartController::class, 'index'])->name('cart.index');
        Route::post('/panier/promotion', [CartPromotionController::class, 'store'])->middleware('throttle:cart')->name('cart.promotion.apply');
        Route::delete('/panier/promotion', [CartPromotionController::class, 'destroy'])->middleware('throttle:cart')->name('cart.promotion.remove');
        Route::post('/panier/{product}', [CartController::class, 'store'])->middleware('throttle:cart')->name('cart.store');
        Route::patch('/panier/{product}', [CartController::class, 'update'])->middleware('throttle:cart')->name('cart.update');
        Route::delete('/panier/{product}', [CartController::class, 'destroy'])->middleware('throttle:cart')->name('cart.destroy');
        Route::delete('/panier', [CartController::class, 'clear'])->middleware('throttle:cart')->name('cart.clear');
        Route::get('/commande/confirmer', [CheckoutController::class, 'create'])->name('checkout.create');
        Route::post('/commande/confirmer', [CheckoutController::class, 'store'])->middleware('throttle:checkout')->name('checkout.store');
        Route::get('/mes-commandes', [ClientOrderController::class, 'index'])->name('client.orders.index');
        Route::get('/mes-commandes/{order}', [ClientOrderController::class, 'show'])->name('client.orders.show');
        Route::patch('/mes-commandes/{order}/annuler', [ClientOrderController::class, 'cancel'])->name('client.orders.cancel');
        Route::get('/mes-notifications', [ClientNotificationController::class, 'index'])->name('client.notifications.index');
        Route::patch('/mes-notifications/tout-lire', [ClientNotificationController::class, 'readAll'])->name('client.notifications.read-all');
        Route::patch('/mes-notifications/{notification}/ouvrir', [ClientNotificationController::class, 'open'])->name('client.notifications.open');
        Route::get('/mes-notifications-statut', [ClientNotificationController::class, 'status'])->middleware('throttle:60,1')->name('client.notifications.status');
    });
    Route::middleware('role:secretary,admin')->prefix('secretariat')->name('secretary.')->group(function (): void {
        Route::get('/', SecretaryDashboardController::class)->name('dashboard');
        Route::get('/commandes', [SecretaryOrderController::class, 'index'])->name('orders.index');
        Route::get('/commandes/{order}', [SecretaryOrderController::class, 'show'])->name('orders.show');
        Route::patch('/commandes/{order}/etat', [SecretaryOrderController::class, 'transition'])->middleware('throttle:30,1')->name('orders.transition');
        Route::post('/commandes/{order}/paiements/especes', [CashPaymentController::class, 'store'])->middleware('throttle:10,1')->name('orders.payments.cash');
    });

    Route::middleware('role:secretary,admin')->prefix('equipe/notifications')->name('staff.notifications.')->group(function (): void {
        Route::get('/', [StaffNotificationController::class, 'index'])->name('index');
        Route::patch('/tout-lire', [StaffNotificationController::class, 'readAll'])->name('read-all');
        Route::patch('/{notification}/ouvrir', [StaffNotificationController::class, 'open'])->name('open');
        Route::get('/statut', [StaffNotificationController::class, 'status'])->middleware('throttle:60,1')->name('status');
    });
    Route::get('/administration', AdminDashboardController::class)->middleware('role:admin')->name('admin.dashboard');

    Route::prefix('administration')->name('admin.')->middleware('role:admin')->group(function (): void {
        Route::resource('categories', CategoryController::class)->except('show');
        Route::resource('produits', ProductController::class)->parameters(['produits' => 'product'])->except('show')->names('products');
        Route::get('paiements', [AdminPaymentController::class, 'index'])->name('payments.index');
        Route::get('paiements/{payment}', [AdminPaymentController::class, 'show'])->name('payments.show');
        Route::resource('promotions', AdminPromotionController::class)->except('show');
        Route::get('clients', [AdminCustomerController::class, 'index'])->name('customers.index');
        Route::get('clients/{customer}', [AdminCustomerController::class, 'show'])->name('customers.show');
        Route::patch('clients/{customer}/statut', [AdminCustomerController::class, 'status'])->middleware('throttle:20,1')->name('customers.status');
        Route::get('journal-securite', [AdminActivityLogController::class, 'index'])->name('activity-logs.index');
        Route::get('journal-securite/{activityLog}', [AdminActivityLogController::class, 'show'])->name('activity-logs.show');
    });
});
