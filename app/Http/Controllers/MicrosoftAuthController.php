<?php

namespace App\Http\Controllers;

use App\Models\EmailAccount;
use App\Services\Providers\MicrosoftGraphProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class MicrosoftAuthController extends Controller
{
    public function __construct(protected MicrosoftGraphProvider $provider)
    {
    }

    public function connect()
    {
        return redirect()->away($this->provider->getAuthUrl());
    }

    public function callback(Request $request)
    {
        if ($request->has('error') || !$request->has('code')) {
            return redirect()->route('email.connect')->with('error', 'Microsoft authentication failed.');
        }

        try {
            $tokens = $this->provider->connect(['code' => $request->string('code')->toString()]);
            $me = \Illuminate\Support\Facades\Http::withToken($tokens['access_token'])
                ->acceptJson()
                ->get('https://graph.microsoft.com/v1.0/me')
                ->throw()
                ->json();

            EmailAccount::updateOrCreate(
                [
                    'provider' => 'microsoft',
                    'email' => $me['mail'] ?? $me['userPrincipalName'],
                ],
                [
                    'user_id' => Auth::id(),
                    'auth_type' => 'oauth',
                    'access_token' => $tokens['access_token'],
                    'refresh_token' => $tokens['refresh_token'] ?? null,
                    'token_expiry' => now()->addSeconds((int) ($tokens['expires_in'] ?? 3600)),
                    'status' => 'connected',
                ]
            );

            return redirect()->route('email.dashboard')->with('success', 'Microsoft mailbox connected.');
        } catch (\Throwable $exception) {
            Log::error('Microsoft callback failed: '.$exception->getMessage());
            return redirect()->route('email.connect')->with('error', 'Microsoft authentication failed.');
        }
    }
}
