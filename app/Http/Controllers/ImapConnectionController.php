<?php

namespace App\Http\Controllers;

use App\Http\Requests\ConnectImapRequest;
use App\Http\Requests\UpdateImapConnectionRequest;
use App\Models\EmailAccount;
use App\Services\Providers\ImapProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

class ImapConnectionController extends Controller
{
    public function __construct(protected ImapProvider $provider)
    {
    }

    public function testConnection(ConnectImapRequest $request)
    {
        $ok = $this->provider->testConnection($request->validated());
        if ($ok) {
            return response()->json(['success' => true]);
        }
        
        return response()->json([
            'success' => false,
            'message' => $this->provider->getLastError() ?: 'Unable to connect to IMAP server.'
        ], 422);
    }

    public function store(ConnectImapRequest $request)
    {
        $data = $request->validated();
        if (!$this->provider->testConnection($data)) {
            $errorMsg = $this->provider->getLastError() ?: 'Unable to connect to IMAP server with provided credentials.';
            return back()->with('error', 'Connection failed: ' . $errorMsg);
        }

        EmailAccount::updateOrCreate(
            ['provider' => 'imap', 'email' => $data['email']],
            [
                'user_id' => Auth::id(),
                'auth_type' => 'imap_password',
                'password' => $data['password'],
                'imap_host' => $data['imap_host'],
                'imap_port' => $data['imap_port'],
                'encryption' => $data['encryption'],
                'status' => 'connected',
            ]
        );

        return redirect()->route('email.dashboard')->with('success', 'IMAP mailbox connected.');
    }

    public function update(UpdateImapConnectionRequest $request, int $id)
    {
        $account = EmailAccount::findOrFail($id);
        Gate::authorize('update', $account);

        $data = $request->validated();
        if (empty($data['password'])) {
            unset($data['password']);
        }
        $account->update($data);

        return back()->with('success', 'IMAP connection updated.');
    }
}
