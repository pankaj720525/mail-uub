<?php

namespace App\Http\Controllers;

use App\Models\EmailAccount;
use App\Services\Providers\YahooProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class YahooAuthController extends Controller
{
    public function __construct(protected YahooProvider $provider)
    {
    }

    public function connect()
    {
        return redirect()->away($this->provider->getAuthUrl());
    }

    public function callback(Request $request)
    {
        if ($request->has('error') || !$request->has('code')) {
            return redirect()->route('email.connect')->with('error', 'Yahoo authentication failed.');
        }

        try {
            $tokens = $this->provider->connect(['code' => $request->string('code')->toString()]);

            $email = $this->provider->fetchUserEmail($tokens['access_token'] ?? '')
                ?? ($tokens['xoauth_yahoo_guid'] ?? null);

            if (!$email) {
                return redirect()->route('email.connect')->with('error', 'Could not resolve Yahoo email address.');
            }

            EmailAccount::updateOrCreate(
                [
                    'provider' => 'yahoo',
                    'email' => $email,
                ],
                [
                    'user_id' => Auth::id(),
                    'auth_type' => 'oauth',
                    'access_token' => $tokens['access_token'] ?? null,
                    'refresh_token' => $tokens['refresh_token'] ?? null,
                    'token_expiry' => now()->addSeconds((int) ($tokens['expires_in'] ?? 3600)),
                    'imap_host' => config('email.providers_config.yahoo.imap_host', 'imap.mail.yahoo.com'),
                    'imap_port' => config('email.providers_config.yahoo.imap_port', 993),
                    'encryption' => 'ssl',
                    'status' => 'connected',
                ]
            );

            return redirect()->route('email.dashboard')->with('success', 'Yahoo mailbox connected.');
        } catch (\Throwable $exception) {
            Log::error('Yahoo callback failed: '.$exception->getMessage());
            return redirect()->route('email.connect')->with('error', 'Yahoo authentication failed.');
        }
    }
}
