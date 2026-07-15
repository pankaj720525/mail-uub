<?php

namespace App\Http\Controllers;

use App\Jobs\SyncMailboxJob;
use App\Models\EmailAccount;
use App\Models\GmailAttachment;
use App\Models\GmailMessage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class GmailApiController extends Controller
{
    /**
     * List all messages for the connected account.
     */
    public function messages(Request $request)
    {
        $account = Auth::user()->gmailAccount;
        if (!$account) {
            return response()->json(['error' => 'Gmail account not connected'], 400);
        }

        $messages = GmailMessage::where('gmail_account_id', $account->id)
            ->withCount('attachments')
            ->latest('received_at')
            ->paginate($request->get('limit', 15));

        return response()->json($messages);
    }

    /**
     * Show a single message's details.
     */
    public function showMessage(int $id)
    {
        $message = GmailMessage::with('attachments')->findOrFail($id);
        
        // Authorize access
        Gate::authorize('view', $message->gmailAccount);

        return response()->json($message);
    }

    /**
     * List all attachments.
     */
    public function attachments(Request $request)
    {
        $account = Auth::user()->gmailAccount;
        if (!$account) {
            return response()->json(['error' => 'Gmail account not connected'], 400);
        }

        $attachments = GmailAttachment::select('gmail_attachments.*')
            ->join('gmail_messages', 'gmail_attachments.gmail_message_id', '=', 'gmail_messages.id')
            ->where('gmail_messages.gmail_account_id', $account->id)
            ->orderBy('gmail_messages.received_at', 'desc')
            ->with('message')
            ->paginate($request->get('limit', 15));

        return response()->json($attachments);
    }

    /**
     * Show single attachment details.
     */
    public function showAttachment(int $id)
    {
        $attachment = GmailAttachment::with('message')->findOrFail($id);
        
        // Authorize access
        Gate::authorize('view', $attachment->message->gmailAccount);

        return response()->json($attachment);
    }

    /**
     * Download the attachment file.
     */
    public function download(int $id)
    {
        $attachment = GmailAttachment::findOrFail($id);
        
        // Authorize access
        Gate::authorize('view', $attachment->message->gmailAccount);

        if ($attachment->download_status !== 'downloaded' || !$attachment->storage_path) {
            return abort(404, 'Attachment file not downloaded yet.');
        }

        $disk = config('gmail.storage_disk', 'local');
        if (!Storage::disk($disk)->exists($attachment->storage_path)) {
            return abort(404, 'Attachment file not found in storage.');
        }

        return Storage::disk($disk)->download($attachment->storage_path, $attachment->filename);
    }

    /**
     * Delete an attachment (both from storage and database).
     */
    public function destroyAttachment(int $id)
    {
        $attachment = GmailAttachment::findOrFail($id);
        
        // Authorize access
        Gate::authorize('view', $attachment->message->gmailAccount);

        if ($attachment->storage_path) {
            $disk = config('gmail.storage_disk', 'local');
            if (Storage::disk($disk)->exists($attachment->storage_path)) {
                Storage::disk($disk)->delete($attachment->storage_path);
            }
        }

        $attachment->delete();

        return response()->json([
            'success' => true,
            'message' => 'Attachment deleted successfully'
        ]);
    }

    /**
     * Trigger manual synchronization.
     */
    public function sync(Request $request)
    {
        $account = Auth::user()->gmailAccount;
        if (!$account) {
            if ($request->expectsJson()) {
                return response()->json(['error' => 'Gmail account not connected'], 400);
            }
            return redirect()->route('gmail.dashboard')->with('error', 'Gmail account not connected.');
        }

        $generic = EmailAccount::firstOrCreate(
            ['provider' => 'gmail', 'email' => $account->google_email],
            [
                'user_id' => $account->user_id,
                'auth_type' => 'oauth',
                'access_token' => $account->access_token,
                'refresh_token' => $account->refresh_token,
                'token_expiry' => $account->expires_at,
                'status' => 'connected',
            ]
        );
        Gate::authorize('sync', $generic);
        SyncMailboxJob::dispatch($generic->id, [
            'label' => 'INBOX',
            'is_unread' => false,
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Gmail synchronization has been queued.',
            ], 202);
        }

        return redirect()->route('gmail.dashboard')->with('success', 'Gmail synchronization has been queued.');
    }
}
