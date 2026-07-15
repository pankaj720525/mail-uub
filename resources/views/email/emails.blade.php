@extends('gmail.layout')

@section('title', 'Synced Emails')
@section('header_title', 'Synced Emails')
@section('header_subtitle', 'Browse imported messages from Gmail, Microsoft, Yahoo, and IMAP.')

@section('content')
<div class="glass-panel filter-bar">
    <form method="GET" action="{{ route('email.emails') }}" class="filter-form">
        <div class="filter-field">
            <label class="form-label" for="filter-account">Mailbox</label>
            <select id="filter-account" name="account_id" class="form-control">
                <option value="">All mailboxes</option>
                @foreach($accounts as $account)
                    <option value="{{ $account->id }}" @selected(request('account_id') == $account->id)>
                        {{ $account->email }} ({{ $account->provider }})
                    </option>
                @endforeach
            </select>
        </div>

        <div class="filter-field">
            <label class="form-label" for="filter-provider">Provider</label>
            <select id="filter-provider" name="provider" class="form-control">
                <option value="">All providers</option>
                @foreach(['gmail','microsoft','imap'] as $provider)
                    <option value="{{ $provider }}" @selected(request('provider') === $provider)>{{ ucfirst($provider) }}</option>
                @endforeach
            </select>
        </div>

        <div class="filter-field grow">
            <label class="form-label" for="filter-sender">Sender</label>
            <input id="filter-sender" type="text" name="sender" value="{{ request('sender') }}" class="form-control" placeholder="Name or email">
        </div>

        <div class="filter-field grow">
            <label class="form-label" for="filter-subject">Subject</label>
            <input id="filter-subject" type="text" name="subject" value="{{ request('subject') }}" class="form-control" placeholder="Subject keywords">
        </div>

        <div class="filter-field">
            <label class="form-label" for="filter-has-attachment">Attachments</label>
            <select id="filter-has-attachment" name="has_attachment" class="form-control">
                <option value="">Any</option>
                <option value="1" @selected(request('has_attachment') === '1')>Has attachments</option>
                <option value="0" @selected(request('has_attachment') === '0')>No attachments</option>
            </select>
        </div>

        <div class="filter-actions">
            <a href="{{ route('email.emails') }}" class="btn btn-secondary">
                <i class="fa-solid fa-rotate-left"></i> Reset
            </a>
            <button type="submit" class="btn btn-primary">
                <i class="fa-solid fa-magnifying-glass"></i> Apply
            </button>
        </div>
    </form>
</div>

<div class="glass-panel">
    <div class="table-container">
        @if($emails->isEmpty())
            <div style="text-align: center; padding: 40px 20px; color: var(--text-secondary);">
                <i class="fa-solid fa-envelope-open" style="font-size: 48px; margin-bottom: 16px; color: var(--panel-border);"></i>
                <h4 style="font-size: 18px; color: var(--text-primary); margin-bottom: 8px;">No Synced Emails</h4>
                <p>Use Sync Now on the Mailboxes dashboard to import messages.</p>
            </div>
        @else
            <table class="custom-table">
                <thead>
                    <tr>
                        <th>Mailbox / Provider</th>
                        <th>Sender</th>
                        <th>Subject</th>
                        <th>Received</th>
                        <th>Attachments</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($emails as $email)
                        <tr class="table-row">
                            <td>
                                <div style="font-weight:600;">{{ $email->account->email }}</div>
                                <div style="font-size:12px; color:var(--text-secondary);">{{ ucfirst($email->account->provider) }}</div>
                            </td>
                            <td>
                                <div style="font-weight:600;">{{ $email->sender_name ?? 'Unknown' }}</div>
                                <div style="font-size:12px; color:var(--text-secondary);">{{ $email->sender_email }}</div>
                            </td>
                            <td>
                                <div style="max-width:320px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;">
                                    {{ $email->subject ?? '(No Subject)' }}
                                </div>
                                @if($email->body_preview)
                                    <div style="font-size:12px; color:var(--text-secondary); margin-top:4px; max-width:320px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;">
                                        {{ $email->body_preview }}
                                    </div>
                                @endif
                            </td>
                            <td>
                                @if($email->received_at)
                                    <div>{{ $email->received_at->format('M d, Y') }}</div>
                                    <div style="font-size:12px; color:var(--text-secondary);">{{ $email->received_at->format('h:i A') }}</div>
                                @else
                                    —
                                @endif
                            </td>
                            <td>
                                <span class="badge" style="background: rgba(99, 102, 241, 0.1); color: var(--accent-blue);">
                                    <i class="fa-solid fa-paperclip"></i> {{ $email->attachments_count }}
                                </span>
                                @if($email->has_attachment && $email->attachments_count === 0)
                                    <div class="warning-text" style="font-size:11px; margin-top:4px;">Flagged but metadata missing — re-sync</div>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <div class="pagination-links">
                {{ $emails->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
