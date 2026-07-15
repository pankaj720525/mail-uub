@extends('gmail.layout')

@section('title', 'Attachments')
@section('header_title', 'Attachments')
@section('header_subtitle', 'View pending, downloaded, and failed attachments across all connected mailboxes.')

@section('content')
<div class="glass-panel filter-bar">
    <form method="GET" action="{{ route('email.attachments') }}" class="filter-form">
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

        <div class="filter-field">
            <label class="form-label" for="filter-status">Status</label>
            <select id="filter-status" name="status" class="form-control">
                <option value="">Any status</option>
                @foreach(['pending','downloading','downloaded','failed'] as $status)
                    <option value="{{ $status }}" @selected(request('status') === $status)>{{ ucfirst($status) }}</option>
                @endforeach
            </select>
        </div>

        <div class="filter-field grow">
            <label class="form-label" for="filter-filename">Filename</label>
            <input id="filter-filename" type="text" name="filename" value="{{ request('filename') }}" class="form-control" placeholder="invoice.pdf">
        </div>

        <div class="filter-field">
            <label class="form-label" for="filter-extension">Extension</label>
            <input id="filter-extension" type="text" name="extension" value="{{ request('extension') }}" class="form-control" placeholder="pdf">
        </div>

        <div class="filter-actions">
            <a href="{{ route('email.attachments') }}" class="btn btn-secondary">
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
        @if($attachments->isEmpty())
            <div style="text-align: center; padding: 40px 20px; color: var(--text-secondary);">
                <i class="fa-solid fa-paperclip" style="font-size: 48px; margin-bottom: 16px; color: var(--panel-border);"></i>
                <h4 style="font-size: 18px; color: var(--text-primary); margin-bottom: 8px;">No Attachments Found</h4>
                <p>Attachments appear here after sync discovers file metadata. Allowed types: {{ implode(', ', config('email.allowed_file_types', ['pdf'])) }}.</p>
            </div>
        @else
            <table class="custom-table">
                <thead>
                    <tr>
                        <th>File</th>
                        <th>Provider</th>
                        <th>Email</th>
                        <th>Size</th>
                        <th>Status</th>
                        <th style="text-align:right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($attachments as $att)
                        <tr class="table-row" id="attachment-row-{{ $att->id }}">
                            <td>
                                <div style="font-weight:600;">{{ $att->original_filename ?: $att->filename }}</div>
                                <div style="font-size:11px; color:var(--text-secondary);">{{ strtoupper($att->extension ?: 'FILE') }} · {{ $att->mime_type }}</div>
                            </td>
                            <td>
                                <div>{{ ucfirst($att->email->account->provider ?? '—') }}</div>
                                <div style="font-size:11px; color:var(--text-secondary);">{{ $att->email->account->email ?? '' }}</div>
                            </td>
                            <td>
                                <div style="max-width:240px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;">
                                    {{ $att->email->subject ?? '(No Subject)' }}
                                </div>
                                <div style="font-size:11px; color:var(--text-secondary);">{{ $att->email->sender_email }}</div>
                            </td>
                            <td>{{ number_format(($att->size ?? 0) / 1024, 1) }} KB</td>
                            <td>
                                @if($att->download_status === 'downloaded')
                                    <span class="badge badge-success">Downloaded</span>
                                @elseif($att->download_status === 'pending')
                                    <span class="badge badge-warning">Pending</span>
                                @elseif($att->download_status === 'downloading')
                                    <span class="badge badge-info">Downloading</span>
                                @else
                                    <span class="badge badge-danger">Failed</span>
                                @endif
                            </td>
                            <td style="text-align:right;">
                                <div style="display:inline-flex; gap:8px;">
                                    @if($att->download_status === 'downloaded')
                                        <a href="{{ route('email.attachments.download', $att->id) }}" class="btn btn-secondary" style="padding:8px 12px; font-size:12px;">
                                            <i class="fa-solid fa-download"></i>
                                        </a>
                                    @endif
                                    <button onclick="deleteAttachment({{ $att->id }})" class="btn btn-danger" style="padding:8px 12px; font-size:12px;">
                                        <i class="fa-solid fa-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <div class="pagination-links">
                {{ $attachments->links() }}
            </div>
        @endif
    </div>
</div>
@endsection

@section('scripts')
<script>
    function deleteAttachment(id) {
        if (!confirm('Delete this attachment record and file?')) return;
        const row = document.getElementById('attachment-row-' + id);
        row.style.opacity = '0.5';
        fetch(`/email/attachments/${id}`, {
            method: 'DELETE',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                'Accept': 'application/json',
            }
        }).then(r => r.json()).then(data => {
            if (data.success) {
                row.remove();
            } else {
                row.style.opacity = '1';
                alert(data.message || 'Delete failed');
            }
        }).catch(() => {
            row.style.opacity = '1';
            alert('Delete failed');
        });
    }
</script>
@endsection
