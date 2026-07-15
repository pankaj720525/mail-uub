# Laravel Email Integration Module Specification

## Objective

Develop a reusable Email Integration module for a Laravel application that allows users to connect their mailbox, synchronize emails, and download email attachments into the application.

The module should support multiple providers while using a common interface for email synchronization and attachment processing.

---

# Supported Providers

## 1. Gmail (Recommended)

Authentication Method:

* Google OAuth 2.0

Email Reading:

* Gmail API

Features:

* Connect Gmail account using OAuth
* Store Access Token and Refresh Token securely
* Automatically refresh expired tokens
* Read Inbox emails
* Download attachments
* Store attachment files in Laravel Storage
* Sync email metadata into database

---

## 2. Microsoft 365 / Outlook

Authentication Method:

* Microsoft OAuth 2.0

Email Reading:

* Microsoft Graph API (Do NOT use IMAP)

Features:

* Connect Microsoft account using OAuth
* Store Access Token and Refresh Token
* Read Inbox
* Download attachments
* Save attachment files
* Sync email metadata

---

## 3. Other Email Providers

Examples:

* Zoho
* Yahoo
* cPanel
* Custom Domains
* Roundcube
* Any IMAP-supported mail server

Authentication:

* IMAP Username & Password
* App Password (if required)

User will provide:

* Email Address
* Password / App Password
* IMAP Host
* IMAP Port
* Encryption (SSL/TLS)

Example:

Host: mail.example.com

Port: 993

Encryption: SSL

---

# Connection Screen

Display three connection options.

### Option 1

Connect Gmail

Button:
"Connect with Google"

Uses OAuth authentication.

---

### Option 2

Connect Microsoft 365

Button:
"Connect with Microsoft"

Uses Microsoft OAuth authentication.

---

### Option 3

Connect Other Email

Display manual form:

* Email Address
* Password / App Password
* IMAP Host
* IMAP Port
* Encryption
* Test Connection
* Save Connection

---

# Dashboard

For every connected mailbox display:

* Email Address
* Provider
* Connection Status
* Last Sync Time
* Total Emails Synced
* Total Attachments Downloaded

Actions

* Sync Now
* Download Attachments
* Disconnect
* Edit Connection
* View Sync History

---

# Email Synchronization

When user clicks **Sync Now**

The system should:

1. Connect to mailbox
2. Read Inbox
3. Fetch only new emails
4. Skip already synced emails
5. Save email metadata
6. Download attachments
7. Store attachment paths
8. Update last sync timestamp

---

# Duplicate Prevention

Duplicate emails must never be inserted.

Each email should be uniquely identified using the provider's Message ID.

Examples:

Gmail:

* Message ID returned by Gmail API

Microsoft:

* Graph Message ID

IMAP:

* Message-ID header (RFC822)

Database should enforce uniqueness.

Example:

emails.message_id

UNIQUE INDEX

If message_id already exists:

Skip synchronization.

Do not re-download attachments.

---

# Attachment Processing

Download only supported attachment types.

Supported:

* PDF

Store files under:

storage/app/private/email-attachments/

Database should store:

* Email ID
* Original Filename
* Stored Filename
* MIME Type
* File Size
* Storage Path
* Download Date

---

# Database Structure

## email_accounts

Fields:

* id
* user_id
* provider
* auth_type
* email
* access_token
* refresh_token
* token_expiry
* password (encrypted, nullable)
* imap_host
* imap_port
* encryption
* status
* last_sync_at
* created_at
* updated_at

---

## emails

Fields:

* id
* account_id
* provider_message_id
* internet_message_id
* subject
* sender_name
* sender_email
* received_at
* body_preview
* has_attachment
* synced_at
* created_at
* updated_at

Unique Key:

provider_message_id

---

## email_attachments

Fields:

* id
* email_id
* filename
* original_filename
* mime_type
* extension
* size
* storage_path
* downloaded_at
* created_at

---

# Background Jobs

Create Laravel Queue Jobs.

Jobs:

* SyncMailboxJob
* DownloadAttachmentsJob
* RefreshOAuthTokenJob

The synchronization process should never execute inside a web request.

Use queues.

---

# Scheduler

Create Laravel Scheduler.

Run every 5 minutes.

Tasks:

* Refresh expired OAuth tokens
* Sync connected mailboxes
* Download pending attachments

---

# Storage

Store attachments using Laravel Storage.

Support:

* Local Storage
* Amazon S3

Storage disk should be configurable using .env.

---

# Security

* Encrypt passwords before storing.
* Encrypt OAuth tokens before storing.
* Never store Google or Microsoft account passwords.
* Automatically refresh expired OAuth tokens.
* Validate downloaded file types.
* Prevent duplicate downloads.

---

# Logging

Maintain synchronization logs.

Log:

* Connection Success
* Connection Failed
* OAuth Errors
* Sync Started
* Sync Completed
* Attachments Downloaded
* Duplicate Emails Skipped
* Download Errors

---

# Laravel Best Practices

* Laravel 12
* PHP 8.3+
* Service Repository Pattern
* Dependency Injection
* Interface-based provider architecture
* Form Request Validation
* Queue Jobs
* Events & Listeners
* Laravel Scheduler
* Laravel Storage
* Database Transactions
* SOLID Principles
* Clean Architecture

---

# Provider Abstraction

Create a common interface.

Example methods:

* connect()
* disconnect()
* syncEmails()
* getEmails()
* downloadAttachments()
* refreshToken()
* testConnection()

Implement separate provider services:

* GmailProvider
* MicrosoftGraphProvider
* ImapProvider

Business logic should depend only on the interface so additional providers can be added without modifying existing synchronization logic.

---

# User Experience

Users should be able to:

* Connect Gmail using OAuth
* Connect Microsoft 365 using OAuth
* Connect any IMAP-supported mailbox manually
* View connected mailboxes
* Test mailbox connection
* Synchronize emails manually
* Automatically synchronize via scheduler
* Download attachments
* Skip duplicate emails
* View synchronization history
* Disconnect a mailbox safely

The implementation should be production-ready, modular, extensible, secure, and optimized for handling large mailboxes with incremental synchronization.
