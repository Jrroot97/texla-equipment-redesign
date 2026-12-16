<?php
/**
 * Texla Equipment - website form handler.
 * Emails inbound requests to the sales inbox and keeps a local backup copy.
 */
declare(strict_types=1);

// Where the leads go. Change this line to redirect them.
const RECIPIENT = 'sales@texlaequipment.com';
// Must be an address on this domain or the host's mail server will drop it (SPF).
const FROM = 'noreply@texlaequipment.com';
// Backup copy, written one level above the web root so it is never servable.
const LOGFILE = '/texla-leads.log';

header('Content-Type: application/json');

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
  http_response_code(405);
  echo json_encode(['ok' => false, 'error' => 'post only']);
  exit;
}

/** Strips newlines so a submitted value cannot inject mail headers. */
function clean(string $value, int $max = 200): string {
  $value = str_replace(["\r", "\n", "%0a", "%0d", "%0A", "%0D"], ' ', trim($value));
  // mbstring is not enabled on every host, so fall back to plain substr.
  return function_exists('mb_substr') ? mb_substr($value, 0, $max) : substr($value, 0, $max);
}

// Bots fill every field they find; real visitors never see this one.
if (clean((string)($_POST['website'] ?? '')) !== '') {
  echo json_encode(['ok' => true]);
  exit;
}

$form    = clean((string)($_POST['form'] ?? 'Website'));
$name    = clean((string)($_POST['name'] ?? ''));
$company = clean((string)($_POST['company'] ?? ''));
$phone   = clean((string)($_POST['phone'] ?? ''));
$email   = clean((string)($_POST['email'] ?? ''));
$page    = clean((string)($_POST['page'] ?? ''));
$message = clean((string)($_POST['message'] ?? ''), 2000);

if ($name === '' || ($phone === '' && $email === '')) {
  http_response_code(422);
  echo json_encode(['ok' => false, 'error' => 'name and a phone or email are required']);
  exit;
}

$validEmail = filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
$when = date('Y-m-d g:i a T');

$subject = sprintf('%s request - %s', $form, $name);
$body = "New $form request from the website.\n\n"
      . "Name:     $name\n"
      . "Company:  " . ($company !== '' ? $company : '-') . "\n"
      . "Phone:    " . ($phone !== '' ? $phone : '-') . "\n"
      . "Email:    " . ($email !== '' ? $email : '-') . "\n"
      . ($message !== '' ? "\nMessage:\n$message\n" : '')
      . "\n--\n"
      . "Page:     " . ($page !== '' ? $page : '-') . "\n"
      . "Received: $when\n";

$headers = [
  'From: Texla Website <' . FROM . '>',
  'Reply-To: ' . ($validEmail ? "$name <$email>" : FROM),
  'X-Mailer: PHP/' . phpversion(),
  'Content-Type: text/plain; charset=UTF-8',
];

$sent = @mail(RECIPIENT, $subject, $body, implode("\r\n", $headers));

// Backup copy, so a mail failure never silently loses a lead.
$logPath = dirname(__DIR__) . LOGFILE;
$logLine = sprintf(
  "%s\t%s\tsent=%s\tname=%s\tcompany=%s\tphone=%s\temail=%s\tpage=%s\n",
  date('c'), $form, $sent ? 'yes' : 'NO', $name, $company, $phone, $email, $page
);
@file_put_contents($logPath, $logLine, FILE_APPEND | LOCK_EX);

if (!$sent) {
  http_response_code(500);
  echo json_encode(['ok' => false, 'error' => 'mail failed']);
  exit;
}

echo json_encode(['ok' => true]);
