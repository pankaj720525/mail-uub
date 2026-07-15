<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\EmailAccountController;
use App\Http\Controllers\EmailViewController;
use App\Http\Controllers\GmailAuthController;
use App\Http\Controllers\GmailApiController;
use App\Http\Controllers\GmailViewController;
use App\Http\Controllers\ImapConnectionController;
use App\Http\Controllers\MicrosoftAuthController;
use App\Http\Controllers\YahooAuthController;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Http\Request;

// Landing / Redirect to Dashboard
Route::get('/', function () {
    return redirect()->route('email.dashboard');
});

// Authentication Routes (Simplified for Dashboard Access)
Route::get('/login', function () {
    if (Auth::check()) {
        return redirect()->route('email.dashboard');
    }
    return view('gmail.auth.login');
})->name('login');

Route::post('/login', function (Request $request) {
    $credentials = $request->validate([
        'email' => ['required', 'email'],
        'password' => ['required'],
    ]);

    if (Auth::attempt($credentials)) {
        $request->session()->regenerate();
        return redirect()->route('email.dashboard');
    }

    return back()->withErrors([
        'email' => 'The provided credentials do not match our records.',
    ])->onlyInput('email');
});

Route::get('/register', function () {
    return view('gmail.auth.register');
})->name('register');

Route::post('/register', function (Request $request) {
    $data = $request->validate([
        'name' => ['required', 'string', 'max:255'],
        'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
        'password' => ['required', 'string', 'min:8', 'confirmed'],
    ]);

    $user = User::create([
        'name' => $data['name'],
        'email' => $data['email'],
        'password' => Hash::make($data['password']),
    ]);

    Auth::login($user);
    return redirect()->route('email.dashboard');
});

Route::post('/logout', function (Request $request) {
    Auth::logout();
    $request->session()->invalidate();
    $request->session()->regenerateToken();
    return redirect()->route('login');
})->name('logout');

// Quick Demo Auto-Login (Creates & logs in a test user)
Route::post('/demo-login', function () {
    $user = User::firstOrCreate(
        ['email' => 'demo@example.com'],
        [
            'name' => 'Demo User',
            'password' => Hash::make('password123'),
        ]
    );
    Auth::login($user);
    return redirect()->route('email.dashboard')->with('success', 'Logged in as Demo User.');
})->name('demo.login');

// Gmail Routes protected by 'auth' middleware
Route::middleware(['auth'])->group(function () {
    // Generic Email Integration Routes
    Route::get('/email', [EmailViewController::class, 'dashboard'])->name('email.dashboard');
    Route::get('/email/connect', [EmailViewController::class, 'connect'])->name('email.connect');
    Route::get('/email/emails', [EmailViewController::class, 'emails'])->name('email.emails');
    Route::get('/email/attachments', [EmailViewController::class, 'attachments'])->name('email.attachments');
    Route::get('/email/attachments/{id}/download', [EmailViewController::class, 'downloadAttachment'])->name('email.attachments.download');
    Route::delete('/email/attachments/{id}', [EmailViewController::class, 'destroyAttachment'])->name('email.attachments.destroy');
    Route::get('/email/accounts/{id}/sync-history', [EmailViewController::class, 'syncHistory'])->name('email.sync-history');
    Route::post('/email/accounts/{id}/sync', [EmailAccountController::class, 'sync'])->name('email.accounts.sync');
    Route::post('/email/accounts/{id}/download-attachments', [EmailAccountController::class, 'downloadPending'])->name('email.accounts.download');
    Route::post('/email/accounts/{id}/disconnect', [EmailAccountController::class, 'disconnect'])->name('email.accounts.disconnect');

    Route::post('/email/imap/test-connection', [ImapConnectionController::class, 'testConnection'])->name('email.imap.test');
    Route::post('/email/imap/connect', [ImapConnectionController::class, 'store'])->name('email.imap.store');
    Route::put('/email/imap/{id}', [ImapConnectionController::class, 'update'])->name('email.imap.update');

    // Web Pages
    Route::get('/gmail', [GmailViewController::class, 'dashboard'])->name('gmail.dashboard');
    Route::get('/gmail/messages', [GmailViewController::class, 'messages'])->name('gmail.messages');
    Route::get('/gmail/attachments', [GmailViewController::class, 'attachments'])->name('gmail.attachments');

    // OAuth Connect / Disconnect
    Route::get('/gmail/connect', [GmailAuthController::class, 'connect'])->name('gmail.connect');
    Route::post('/gmail/disconnect', [GmailAuthController::class, 'disconnect'])->name('gmail.disconnect');

    // REST API endpoints
    Route::post('/gmail/sync', [GmailApiController::class, 'sync'])->name('gmail.sync');
    Route::get('/gmail/messages/data', [GmailApiController::class, 'messages'])->name('api.gmail.messages');
    Route::get('/gmail/messages/{id}', [GmailApiController::class, 'showMessage'])->name('api.gmail.show_message');
    Route::get('/gmail/attachments/data', [GmailApiController::class, 'attachments'])->name('api.gmail.attachments');
    Route::get('/gmail/attachments/{id}', [GmailApiController::class, 'showAttachment'])->name('api.gmail.show_attachment');
    Route::delete('/gmail/attachments/{id}', [GmailApiController::class, 'destroyAttachment'])->name('api.gmail.delete_attachment');
    Route::get('/gmail/download/{id}', [GmailApiController::class, 'download'])->name('gmail.download');
});

// OAuth Callback (handles state and auth checks inside Controller)
Route::get('/gmail/callback', [GmailAuthController::class, 'callback'])->name('gmail.callback');
Route::get('/microsoft/connect', [MicrosoftAuthController::class, 'connect'])->middleware('auth')->name('microsoft.connect');
Route::get('/microsoft/callback', [MicrosoftAuthController::class, 'callback'])->middleware('auth')->name('microsoft.callback');
Route::get('/yahoo/connect', [YahooAuthController::class, 'connect'])->middleware('auth')->name('yahoo.connect');
Route::get('/yahoo/callback', [YahooAuthController::class, 'callback'])->middleware('auth')->name('yahoo.callback');
