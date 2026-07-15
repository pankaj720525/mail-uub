@extends('gmail.layout')

@section('title', 'Downloaded Attachments - Gmail Integration')
@section('header_title', 'Downloaded Attachments')
@section('header_subtitle', 'Manage processed email attachments (PDFs and images).')

@section('content')
<div class="glass-panel">
    <div class="table-container">
        @if($attachments->isEmpty())
            <div style="text-align: center; padding: 40px 20px; color: var(--text-secondary);">
                <i class="fa-solid fa-paperclip" style="font-size: 48px; margin-bottom: 16px; color: var(--panel-border);"></i>
                <h4 style="font-size: 18px; color: var(--text-primary); margin-bottom: 8px;">No Attachments Found</h4>
                <p>Ensure your inbox has emails with attachments, and sync your account to start importing.</p>
            </div>
        @else
            <table class="custom-table">
                <thead>
                    <tr>
                        <th>File Name</th>
                        <th>Type</th>
                        <th>Size</th>
                        <th>Email Source</th>
                        <th style="text-align: right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($attachments as $att)
                        <tr class="table-row" id="attachment-row-{{ $att->id }}">
                            <td>
                                <div style="display: flex; align-items: center; gap: 12px;">
                                    <!-- File Icon based on extension -->
                                    <div style="font-size: 20px; color: var(--accent-blue); width: 32px; display: flex; justify-content: center;">
                                        @if($att->mime_type === 'application/pdf')
                                            <i class="fa-solid fa-file-pdf" style="color: #f87171;"></i>
                                        @else
                                            <i class="fa-solid fa-file-image" style="color: #60a5fa;"></i>
                                        @endif
                                    </div>
                                    <div>
                                        <div style="font-weight: 600; color: var(--text-primary); max-width: 250px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                                            {{ $att->filename }}
                                        </div>
                                        <div style="font-size: 11px; color: var(--text-secondary); margin-top: 2px;">
                                            ID: {{ $att->attachment_id }}
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span class="badge badge-secondary">
                                    {{ strtoupper(pathinfo($att->filename, PATHINFO_EXTENSION)) ?: 'FILE' }}
                                </span>
                            </td>
                            <td>
                                <!-- Human-readable size -->
                                {{ number_format($att->size / 1024, 1) }} KB
                            </td>
                            <td>
                                <div style="font-size: 14px; max-width: 220px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                                    {{ $att->message->subject ?? '(No Subject)' }}
                                </div>
                                <div style="font-size: 12px; color: var(--text-secondary); margin-top: 2px;">
                                    From: {{ $att->message->sender_email }}
                                </div>
                            </td>
                            <td style="text-align: right;">
                                <div style="display: inline-flex; gap: 8px; justify-content: flex-end; align-items: center;">
                                    @if($att->download_status === 'downloaded')
                                        <!-- View (new tab) -->
                                        <a href="{{ route('gmail.download', $att->id) }}" target="_blank" class="btn btn-secondary" style="padding: 8px 14px; font-size: 13px;" title="View File">
                                            <i class="fa-solid fa-eye"></i> View
                                        </a>

                                        <!-- Direct Download -->
                                        <a href="{{ route('gmail.download', $att->id) }}" class="btn btn-secondary" style="padding: 8px 14px; font-size: 13px; border-color: rgba(56,189,248,0.3); color: var(--accent-blue);" title="Download File">
                                            <i class="fa-solid fa-download"></i> Download
                                        </a>
                                    @elseif($att->download_status === 'pending')
                                        <span class="badge badge-warning" title="Waiting for queue worker">
                                            <i class="fa-solid fa-clock"></i> Queued
                                        </span>
                                    @elseif($att->download_status === 'downloading')
                                        <span class="badge badge-info">
                                            <i class="fa-solid fa-spinner fa-spin"></i> Downloading
                                        </span>
                                    @else
                                        <span class="badge badge-danger">
                                            <i class="fa-solid fa-circle-xmark"></i> Failed
                                        </span>
                                    @endif

                                    <!-- Delete AJAX Button -->
                                    <button onclick="deleteAttachment({{ $att->id }})" class="btn btn-danger" style="padding: 8px 14px; font-size: 13px;" title="Delete Record">
                                        <i class="fa-solid fa-trash-can"></i> Delete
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
        if (!confirm('Are you sure you want to delete this attachment? This will delete the file from storage and the record from the database.')) {
            return;
        }
        
        const row = document.getElementById('attachment-row-' + id);
        
        // Disable row opacity during deletion
        row.style.opacity = '0.5';
        
        fetch('/gmail/attachments/' + id, {
            method: 'DELETE',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                'Accept': 'application/json',
                'Content-Type': 'application/json'
            }
        })
        .then(response => {
            if (!response.ok) {
                throw new Error('Network response was not ok');
            }
            return response.json();
        })
        .then(data => {
            if (data.success) {
                // Apply a smooth slide-out transition
                row.style.transition = 'all 0.5s ease-out';
                row.style.transform = 'translateX(50px)';
                row.style.opacity = '0';
                setTimeout(() => {
                    row.remove();
                    // If no rows remain, reload to show empty state
                    if (document.querySelectorAll('.table-row').length === 0) {
                        window.location.reload();
                    }
                }, 500);
            } else {
                row.style.opacity = '1';
                alert('Error: ' + data.message);
            }
        })
        .catch(error => {
            row.style.opacity = '1';
            console.error('Error:', error);
            alert('Failed to delete attachment. Please try again.');
        });
    }
</script>
@endsection
