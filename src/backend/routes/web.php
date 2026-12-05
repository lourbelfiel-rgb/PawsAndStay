<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\AdminChatController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\ProfileController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', fn () => Inertia::render('Home'));
Route::get('/services', fn () => Inertia::render('Services'));
Route::get('/services/{service}', function (int $service) {
    $record = DB::table('services')->where('id', $service)->where('active', true)->first();
    abort_if($record === null, 404);

    return Inertia::render('Service', ['service' => $record]);
})->whereNumber('service');
Route::get('/login', fn () => Inertia::render('Auth', ['mode' => 'login']))->middleware('guest:web')->name('login');
Route::get('/register', fn () => Inertia::render('Auth', ['mode' => 'register']))->middleware('guest:web');
Route::post('/login', [AuthController::class, 'login'])->middleware(['guest:web', 'throttle:auth']);
Route::post('/register', [AuthController::class, 'register'])->middleware(['guest:web', 'throttle:auth']);
Route::post('/logout', [AuthController::class, 'logout']);
Route::get('/admin/login', fn () => Inertia::render('Auth', ['mode' => 'admin']))->middleware('guest:admin');
Route::post('/admin/login', [AuthController::class, 'login'])->middleware(['guest:admin', 'throttle:auth']);
Route::get('/bookings/{booking}/receipt', [BookingController::class, 'receipt'])->whereNumber('booking');
Route::middleware('auth')->group(function (): void {
    Route::get('/dashboard', [BookingController::class, 'index']);
    Route::get('/book', fn (Request $request) => redirect('/checkout'.($request->getQueryString() ? '?'.$request->getQueryString() : '')));
    Route::get('/checkout', [BookingController::class, 'create']);
    Route::get('/availability', [BookingController::class, 'availability']);
    Route::post('/bookings', [BookingController::class, 'store'])->middleware('throttle:20,1');
    Route::post('/bookings/{booking}/cancel', [BookingController::class, 'cancel']);
    Route::post('/bookings/{booking}/refund', [BookingController::class, 'refund']);
    Route::put('/bookings/{booking}/schedule', [BookingController::class, 'reschedule'])->whereNumber('booking');
    Route::get('/bookings/{booking}/calendar', [BookingController::class, 'calendar'])->whereNumber('booking');
    Route::post('/bookings/{booking}/acknowledge', [BookingController::class, 'acknowledge']);
    Route::get('/chat', [ChatController::class, 'show']);
    Route::get('/chat/attachments/{message}', [ChatController::class, 'attachment'])->whereNumber('message');
    Route::post('/chat', [ChatController::class, 'send'])->middleware('throttle:40,1');
    Route::get('/profile', [ProfileController::class, 'index']);
    Route::put('/profile', [ProfileController::class, 'update']);
    Route::put('/profile/card', [ProfileController::class, 'saveCard']);
    Route::delete('/profile/card', [ProfileController::class, 'deleteCard']);
    Route::get('/profile/avatar', [ProfileController::class, 'avatar']);
    Route::post('/profile/avatar', [ProfileController::class, 'storeAvatar'])->middleware('throttle:20,1');
    Route::delete('/profile/avatar', [ProfileController::class, 'deleteAvatar']);
    Route::post('/addresses', [ProfileController::class, 'saveAddress'])->middleware('throttle:30,1');
    Route::put('/addresses/{address}', [ProfileController::class, 'saveAddress'])->whereNumber('address');
    Route::patch('/addresses/{address}/default', [ProfileController::class, 'defaultAddress'])->whereNumber('address');
    Route::delete('/addresses/{address}', [ProfileController::class, 'deleteAddress'])->whereNumber('address');
});
Route::prefix('admin')->middleware('auth:admin')->group(function (): void {
    Route::get('/', [AdminController::class, 'index']);
    Route::get('/bookings/{booking}', [AdminController::class, 'show'])->whereNumber('booking');
    Route::post('/bookings/{booking}/refunds', [AdminController::class, 'issueRefund'])->whereNumber('booking');
    Route::post('/bookings/{booking}/overtime', [AdminController::class, 'collectOvertime'])->whereNumber('booking');
    Route::patch('/bookings/{booking}', [AdminController::class, 'booking']);
    Route::patch('/bookings/{booking}/services/{item}', [AdminController::class, 'progress'])->whereNumber(['booking', 'item']);
    Route::delete('/bookings/{booking}', [AdminController::class, 'destroy']);
    Route::post('/services', [AdminController::class, 'addService']);
    Route::patch('/services/{service}', [AdminController::class, 'service'])->whereNumber('service');
    Route::delete('/services/{service}', [AdminController::class, 'removeService'])->whereNumber('service');
    Route::patch('/services/{service}/restore', [AdminController::class, 'restoreService'])->whereNumber('service');
    Route::patch('/refunds/{refund}', [AdminController::class, 'refund']);
    Route::post('/admins', [AdminController::class, 'storeAdmin']);
    Route::get('/chats', [AdminChatController::class, 'index']);
    Route::get('/chats/attachments/{message}', [AdminChatController::class, 'attachment'])->whereNumber('message');
    Route::get('/chats/{thread}', [AdminChatController::class, 'show'])->whereNumber('thread');
    Route::post('/chats/{thread}', [AdminChatController::class, 'reply'])->whereNumber('thread');
    Route::post('/chats/{thread}/close', [AdminChatController::class, 'close'])->whereNumber('thread');
});
foreach (['/index.php', '/index.html'] as $path) {
    Route::redirect($path, '/');
}
Route::redirect('/login.php', '/login');
Route::redirect('/manager-login.php', '/admin/login');
Route::redirect('/admin/login.php', '/admin/login');
Route::redirect('/admin/index.php', '/admin');
