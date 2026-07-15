<?php
require __DIR__.'/../vendor/autoload.php';
$app = require_once __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\EmailAccount;

$account = EmailAccount::where('provider', 'imap')->first();
if (!$account) {
    die("No IMAP account found in DB.\n");
}

echo "Account: {$account->email}\n";
$mailbox = '{'.$account->imap_host.':'.$account->imap_port.'/imap/'.($account->encryption ?: 'ssl').'}INBOX';
$stream = @imap_open($mailbox, $account->email, $account->password, 0, 1);
if (!$stream) {
    die("IMAP Connection failed: " . implode('; ', imap_errors()) . "\n");
}

echo "Connected successfully to {$mailbox}\n";

// Search using X-GM-RAW "has:attachment"
@imap_errors();
$uids = @imap_search($stream, 'X-GM-RAW "has:attachment"', SE_UID);
if ($uids === false || empty($uids)) {
    echo "X-GM-RAW has:attachment returned empty/false. Errors: " . implode('; ', imap_errors() ?: []) . "\n";
    echo "Trying standard MULTIPART search...\n";
    $uids = @imap_search($stream, 'ALL', SE_UID) ?: [];
}

rsort($uids);
$uids = array_slice($uids, 0, 5);

foreach ($uids as $uid) {
    $overview = imap_fetch_overview($stream, (string) $uid, FT_UID);
    $subject = $overview[0]->subject ?? '(No Subject)';
    echo "Message UID: {$uid} - Subject: {$subject}\n";
    
    $structure = imap_fetchstructure($stream, $uid, FT_UID);
    printStructure($structure);
    echo "----------------------------------------\n";
}

imap_close($stream);

function printStructure($part, $prefix = '') {
    $type = $part->type ?? 0;
    $subtype = $part->subtype ?? '';
    $bytes = $part->bytes ?? 0;
    $disposition = $part->disposition ?? '(none)';
    
    $filename = null;
    if (!empty($part->dparameters)) {
        foreach ($part->dparameters as $p) {
            if (strcasecmp($p->attribute, 'filename') === 0) {
                $filename = $p->value;
            }
        }
    }
    if (!$filename && !empty($part->parameters)) {
        foreach ($part->parameters as $p) {
            if (strcasecmp($p->attribute, 'name') === 0) {
                $filename = $p->value;
            }
        }
    }
    
    echo "{$prefix}Part: Type={$type}, Subtype={$subtype}, Bytes={$bytes}, Disp={$disposition}, File=" . ($filename ?: '(none)') . "\n";
    
    if (!empty($part->parts)) {
        foreach ($part->parts as $i => $sub) {
            printStructure($sub, $prefix . "  " . ($i + 1) . ": ");
        }
    }
}
