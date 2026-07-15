<?php

namespace App\Http\Controllers;

use App\Services\GmailAuthService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class GmailAuthController extends Controller
{
    protected GmailAuthService $authService;

    public function __construct(GmailAuthService $authService)
    {
        $this->authService = $authService;
    }

    /**
     * Redirect to Google's OAuth consent screen.
     */
    public function connect()
    {
        try {
            $url = $this->authService->getAuthUrl();
            return redirect()->away($url);
        } catch (\Exception $e) {
            Log::error("Failed to generate Google auth URL: " . $e->getMessage());
            return redirect()->route('gmail.dashboard')->with('error', 'Failed to connect to Google OAuth.');
        }
    }

    /**
     * Handle the OAuth callback from Google.
     */
    public function callback(Request $request)
    {
        if ($request->has('error')) {
            Log::error("Google OAuth error on callback: " . $request->get('error'));
            return redirect()->route('gmail.dashboard')->with('error', 'Google authentication was cancelled or failed.');
        }

        if (!$request->has('code')) {
            return redirect()->route('gmail.dashboard')->with('error', 'Authorization code not returned.');
        }

        try {
            $user = Auth::user();
            if (!$user) {
                // If there's no active user session (e.g. testing), we can associate with first user
                // but in production we require authentication.
                return redirect()->route('login')->with('error', 'You must be logged in to connect Gmail.');
            }

            $this->authService->handleCallback($request->get('code'), $user->id);

            return redirect()->route('gmail.dashboard')->with('success', 'Gmail account connected successfully.');
        } catch (\Exception $e) {
            Log::error("Error handling Google OAuth callback: " . $e->getMessage());
            return redirect()->route('gmail.dashboard')->with('error', 'Failed to complete Gmail connection: ' . $e->getMessage());
        }
    }

    /**
     * Disconnect and revoke Gmail integration.
     */
    public function disconnect(Request $request)
    {
        try {
            $user = Auth::user();
            if (!$user) {
                return redirect()->route('login')->with('error', 'You must be logged in to disconnect Gmail.');
            }

            $account = $user->gmailAccount;
            if ($account) {
                $account->delete();
                return redirect()->route('gmail.dashboard')->with('success', 'Gmail account disconnected successfully.');
            }

            return redirect()->route('gmail.dashboard')->with('error', 'No connected Gmail account found.');
        } catch (\Exception $e) {
            Log::error("Failed to disconnect Gmail: " . $e->getMessage());
            return redirect()->route('gmail.dashboard')->with('error', 'Failed to disconnect Gmail.');
        }
    }
}
