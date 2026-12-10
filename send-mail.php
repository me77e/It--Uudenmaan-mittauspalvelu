<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/phpmailer/Exception.php';
require_once __DIR__ . '/phpmailer/PHPMailer.php';
require_once __DIR__ . '/phpmailer/SMTP.php';

header('Content-Type: application/json; charset=utf-8');

function respond($success, $message, $status = 200) {
    http_response_code($status);

    echo json_encode([
        'success' => $success,
        'message' => $message
    ], JSON_UNESCAPED_UNICODE);

    exit;
}

// Hyväksytään vain POST-pyynnöt
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond(false, 'Virheellinen pyyntö.', 405);
}

// Vastaanotetaan lomakkeen tiedot
function field($name) {
    $value = $_POST[$name] ?? '';
    return is_string($value) ? trim($value) : '';
}

$name = field('name');
$company = field('company');
$email = field('email');
$phone = field('phone');
$message = field('message');
// Roskapostisuojaus
if (field('website') !== '') {
    respond(false, 'Viestin lähettäminen estettiin.', 400);
}
// Lähetysmäärien rajoittaminen
session_start();

$now = time();
$lastSubmission = $_SESSION['last_submission'] ?? 0;

if ($now - $lastSubmission < 60) {
    respond(false, 'Odota hetki ennen uuden viestin lähettämistä.', 429);
}

// Tarkistetaan pakolliset kentät
if ($name === '' || $email === '' || $message === '') {
    respond(false, 'Täytä kaikki pakolliset kentät.', 400);
}

// Tarkistetaan sähköpostiosoite
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    respond(false, 'Tarkista sähköpostiosoitteesi.', 400);
}

// Tarkistetaan kenttien enimmäispituudet
if (
    strlen($name) > 200 ||
    strlen($company) > 200 ||
    strlen($email) > 254 ||
    strlen($phone) > 50 ||
    strlen($message) > 10000
) {
    respond(false, 'Lomakkeen tiedot ovat liian pitkiä.', 400);
}

// Sähköpostin vastaanottaja
$recipient = 'toni.sepperi@iumittaus.fi';

// Sähköpostin otsikko
$subject = 'Uusi yhteydenotto verkkosivuilta';

// Sähköpostin sisältö
$body = "Nimi: $name\n";
$body .= "Yritys: $company\n";
$body .= "Sähköposti: $email\n";
$body .= "Puhelin: $phone\n\n";
$body .= "Viesti:\n$message\n";

// SMTP-tunnukset palvelimen asetuksista
$smtpUser = getenv('SMTP_USERNAME');
$smtpPassword = getenv('SMTP_PASSWORD');

if (!$smtpUser || !$smtpPassword) {
    respond(false, 'Lomakkeen lähetys ei ole vielä käytössä.', 503);
}

// Sähköpostin lähettäminen
$mail = new PHPMailer(true);

try {
    $mail->isSMTP();
    $mail->Host = 'smtp.tnnet.fi';
    $mail->SMTPAuth = true;
    $mail->Username = $smtpUser;
    $mail->Password = $smtpPassword;
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
    $mail->Port = 465;
    $mail->CharSet = 'UTF-8';
    $mail->Timeout = 15;

    // Lähettäjä ja vastaanottaja
    $mail->setFrom($smtpUser, 'Itä-Uudenmaan mittauspalvelu');
    $mail->addAddress($recipient);
    $mail->addReplyTo($email, $name);

    // Viestin sisältö
    $mail->isHTML(false);
    $mail->Subject = $subject;
    $mail->Body = $body;

    // Lähetetään viesti
    $mail->send();
    $_SESSION['last_submission'] = time();
    
    respond(true, 'Kiitos yhteydenotostasi! Viestisi on lähetetty.');

} catch (Exception $e) {
    error_log('Yhteydenottolomakkeen SMTP-lähetys epäonnistui.');

    respond(false, 'Viestin lähettäminen epäonnistui. Yritä myöhemmin uudelleen.', 500);
}