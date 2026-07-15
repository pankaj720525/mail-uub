<?php

namespace App\Http\Controllers;

use App\Models\GmailAttachment;
use App\Models\GmailMessage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

class GmailViewController extends Controller
{
    /**
     * Display the Gmail dashboard.
     */
    public function dashboard()
    {
        $user = Auth::user();
        $account = $user->gmailAccount;

        $stats = [
            'connected' => (bool) $account,
            'email' => $account?->google_email,
            'status' => $account ? 'Connected' : 'Disconnected',
            'last_sync' => $account ? GmailMessage::where('gmail_account_id', $account->id)->max('synced_at') : null,
            'total_messages' => $account ? GmailMessage::where('gmail_account_id', $account->id)->count() : 0,
            'total_attachments' => $account ? GmailAttachment::whereHas('message', function ($q) use ($account) {
                $q->where('gmail_account_id', $account->id);
            })->where('download_status', 'downloaded')->count() : 0,
        ];

        return view('gmail.dashboard', compact('stats', 'account'));
    }

    /**
     * Display a list of synchronized messages.
     */
    public function messages()
    {
        $user = Auth::user();
        $account = $user->gmailAccount;

        if (!$account) {
            return redirect()->route('gmail.dashboard')->with('error', 'Please connect your Gmail account first.');
        }

        $messages = GmailMessage::where('gmail_account_id', $account->id)
            ->withCount('attachments')
            ->latest('received_at')
            ->paginate(15);

        return view('gmail.messages', compact('messages'));
    }

    /**
     * Display a list of downloaded attachments.
     */
    public function attachments()
    {
        $user = Auth::user();
        $account = $user->gmailAccount;

        if (!$account) {
            return redirect()->route('gmail.dashboard')->with('error', 'Please connect your Gmail account first.');
        }

        $attachments = GmailAttachment::select('gmail_attachments.*')
            ->join('gmail_messages', 'gmail_attachments.gmail_message_id', '=', 'gmail_messages.id')
            ->where('gmail_messages.gmail_account_id', $account->id)
            ->orderBy('gmail_messages.received_at', 'desc')
            ->with('message')
            ->paginate(15);

        return view('gmail.attachments', compact('attachments'));
    }
}
