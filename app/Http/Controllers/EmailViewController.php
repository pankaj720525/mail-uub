<?php

namespace App\Http\Controllers;

use App\Models\Email;
use App\Models\EmailAccount;
use App\Models\EmailAttachment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class EmailViewController extends Controller
{
    public function dashboard()
    {
        $accounts = EmailAccount::query()
            ->where('user_id', Auth::id())
            ->withCount(['emails', 'syncLogs'])
            ->latest()
            ->get()
            ->map(function (EmailAccount $account) {
                $account->pending_attachments_count = EmailAttachment::query()
                    ->where('download_status', 'pending')
                    ->whereHas('email', fn ($q) => $q->where('account_id', $account->id))
                    ->count();

                $account->downloaded_attachments_count = EmailAttachment::query()
                    ->where('download_status', 'downloaded')
                    ->whereHas('email', fn ($q) => $q->where('account_id', $account->id))
                    ->count();

                return $account;
            });

        return view('email.dashboard', compact('accounts'));
    }

    public function connect()
    {
        return view('email.connect');
    }

    public function syncHistory(int $accountId)
    {
        $account = EmailAccount::query()
            ->where('user_id', Auth::id())
            ->with(['syncLogs' => fn ($query) => $query->latest('created_at')])
            ->findOrFail($accountId);

        return view('email.sync-history', compact('account'));
    }

    public function emails(Request $request)
    {
        $userId = Auth::id();
        $accounts = EmailAccount::query()->where('user_id', $userId)->orderBy('email')->get();

        $query = Email::query()
            ->with(['account', 'attachments'])
            ->withCount('attachments')
            ->whereHas('account', fn ($q) => $q->where('user_id', $userId));

        if ($request->filled('account_id')) {
            $query->where('account_id', $request->integer('account_id'));
        }

        if ($request->filled('provider')) {
            $query->whereHas('account', fn ($q) => $q->where('provider', $request->string('provider')));
        }

        if ($request->filled('sender')) {
            $sender = $request->string('sender');
            $query->where(function ($q) use ($sender) {
                $q->where('sender_email', 'like', "%{$sender}%")
                    ->orWhere('sender_name', 'like', "%{$sender}%");
            });
        }

        if ($request->filled('subject')) {
            $query->where('subject', 'like', '%'.$request->string('subject').'%');
        }

        if ($request->filled('has_attachment')) {
            if ($request->string('has_attachment') === '1') {
                $query->where('has_attachment', true);
            } elseif ($request->string('has_attachment') === '0') {
                $query->where('has_attachment', false);
            }
        }

        $emails = $query->latest('received_at')->paginate(20)->withQueryString();

        return view('email.emails', compact('emails', 'accounts'));
    }

    public function attachments(Request $request)
    {
        $userId = Auth::id();
        $accounts = EmailAccount::query()->where('user_id', $userId)->orderBy('email')->get();

        $query = EmailAttachment::query()
            ->with(['email.account'])
            ->whereHas('email.account', fn ($q) => $q->where('user_id', $userId));

        if ($request->filled('account_id')) {
            $query->whereHas('email', fn ($q) => $q->where('account_id', $request->integer('account_id')));
        }

        if ($request->filled('provider')) {
            $query->whereHas('email.account', fn ($q) => $q->where('provider', $request->string('provider')));
        }

        if ($request->filled('status')) {
            $query->where('download_status', $request->string('status'));
        }

        if ($request->filled('filename')) {
            $query->where(function ($q) use ($request) {
                $filename = $request->string('filename');
                $q->where('filename', 'like', "%{$filename}%")
                    ->orWhere('original_filename', 'like', "%{$filename}%");
            });
        }

        if ($request->filled('extension')) {
            $query->where('extension', strtolower($request->string('extension')));
        }

        $attachments = $query->latest('id')->paginate(20)->withQueryString();

        return view('email.attachments', compact('attachments', 'accounts'));
    }

    public function downloadAttachment(int $id)
    {
        $attachment = EmailAttachment::with('email.account')->findOrFail($id);
        Gate::authorize('view', $attachment->email->account);

        if ($attachment->download_status !== 'downloaded' || !$attachment->storage_path) {
            abort(404, 'Attachment file not downloaded yet.');
        }

        $disk = config('email.storage_disk', 'local');
        if (!Storage::disk($disk)->exists($attachment->storage_path)) {
            abort(404, 'Attachment file not found in storage.');
        }

        return Storage::disk($disk)->download(
            $attachment->storage_path,
            $attachment->original_filename ?: $attachment->filename
        );
    }

    public function destroyAttachment(int $id)
    {
        $attachment = EmailAttachment::with('email.account')->findOrFail($id);
        Gate::authorize('view', $attachment->email->account);

        if ($attachment->storage_path) {
            $disk = config('email.storage_disk', 'local');
            if (Storage::disk($disk)->exists($attachment->storage_path)) {
                Storage::disk($disk)->delete($attachment->storage_path);
            }
        }

        $attachment->delete();

        return response()->json([
            'success' => true,
            'message' => 'Attachment deleted successfully',
        ]);
    }
}
