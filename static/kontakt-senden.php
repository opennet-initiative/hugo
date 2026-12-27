<?php
declare(strict_types=1);

function antwort(int $status, string $meldung): never
{
    http_response_code($status);
    header('Content-Type: text/html; charset=UTF-8');
    header('X-Content-Type-Options: nosniff');

    echo '<!doctype html><html lang="de"><meta charset="utf-8">';
    echo '<meta name="viewport" content="width=device-width, initial-scale=1">';
    echo '<title>Kontakt</title><main><p>' .
         htmlspecialchars($meldung, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') .
         '</p><p><a href="/#kontakt">Zurück zum Kontaktbereich</a></p></main>';
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    antwort(405, 'Diese Seite nimmt nur Formularübermittlungen entgegen.');
}

// Einfaches Honeypot-Feld: normale Besucher lassen es leer.
if (!empty($_POST['website'])) {
    antwort(200, 'Vielen Dank für deine Nachricht.');
}

// Formulardaten lesen
$name     = trim((string) ($_POST['name'] ?? ''));
$email    = trim((string) ($_POST['email'] ?? ''));
$subject  = trim((string) ($_POST['subject'] ?? ''));
$message  = trim((string) ($_POST['message'] ?? ''));
$spamtest = trim((string) ($_POST['spamtest'] ?? ''));
$privacy  = isset($_POST['privacy']);

if ($name === '' || $subject === '' || $message === '' || !$privacy) {
    antwort(400, 'Bitte fülle alle Pflichtfelder aus.');
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    antwort(400, 'Bitte gib eine gültige E-Mail-Adresse ein.');
}

// Spam-Schutz-Testfrage; Groß-/Kleinschreibung wird ignoriert.
if (strcasecmp($spamtest, 'opennet') !== 0) {
    antwort(400, 'Bitte beantworte die Spam-Schutzfrage korrekt.');
}

// Längenbegrenzungen
if (
    mb_strlen($name) > 120 ||
    mb_strlen($subject) > 160 ||
    mb_strlen($message) > 10000
) {
    antwort(400, 'Ein oder mehrere Felder sind zu lang.');
}

// Steuerzeichen aus Header-Feldern entfernen
$name = preg_replace('/[\r\n]+/', ' ', $name);
$subject = preg_replace('/[\r\n]+/', ' ', $subject);
$email = str_replace(["\r", "\n"], '', $email);

// Anpassen:
$recipient = 'admin@lists.opennet-initiative.de';
$sender    = 'no-reply@opennet-initiative.de';

$mailSubject = 'Kontaktformular: ' . $subject;
$mailBody = "Name: {$name}\n"
          . "E-Mail: {$email}\n\n"
          . "Nachricht:\n{$message}\n";

$headers = [
    'From' => "Opennet-Kontaktformular <{$sender}>",
    'Reply-To' => $email,
    'Content-Type' => 'text/plain; charset=UTF-8',
];

$encodedSubject = '=?UTF-8?B?' . base64_encode($mailSubject) . '?=';

$sent = mail(
    $recipient,
    $encodedSubject,
    $mailBody,
    $headers
);

if (!$sent) {
    antwort(500, 'Die Nachricht konnte gerade nicht versendet werden. Bitte versuche es später erneut.');
}

header('Location: /kontakt/', true, 303);
exit;
