<?php
mb_internal_encoding('UTF-8');

$config = require __DIR__ . '/db_config.php';

$destinataire = "fabrice@tahiti-hypnose.com";
$fromAdresse  = "formulaire@tahiti-hypnose.com";
$objetAdmin   = "Réponse - Questionnaire Tahiti Hypnose";

function email_valide($email){ return filter_var($email, FILTER_VALIDATE_EMAIL); }

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); echo "Méthode non autorisée."; exit; }

$clientName  = trim($_POST['clientName'] ?? '');
$clientEmail = trim($_POST['clientEmail'] ?? '');
$rdvDate     = trim($_POST['rdvDate'] ?? '');
$consent     = isset($_POST['consent']) && $_POST['consent'] == '1';
if (!$consent) { echo "Merci de cocher le consentement avant l’envoi."; exit; }

$labels = [
  1=>"1 — Quel est l’objectif que tu veux atteindre ? Que veux-tu ?",
  2=>"2 — Est-ce que cela dépend de toi ?",
  3=>"3 — Qu’est-ce que l’atteinte de ton objectif t’apportera ?",
  4=>"4 — Comment sauras-tu que ton objectif est atteint ?",
  5=>"5 — Que verras-tu, qu’entendras-tu, que ressentiras-tu à ce moment-là ?",
  6=>"6 — Qu’est-ce que cela va t’apporter de plus ?",
  7=>"7 — Qu’est-ce qui t’empêche, aujourd’hui, d’atteindre l’objectif ?",
  8=>"8 — De quoi as-tu besoin pour atteindre ton objectif ?",
  9=>"9 — Est-ce qu’il y a des inconvénients à atteindre l’objectif ?",
  10=>"10 — Quel est le pire scénario en cas d’échec dans l’atteinte de l’objectif ?",
  11=>"11 — Qui pourrait t’aider à atteindre ton objectif ?",
  12=>"12 — Quand tu auras atteint l’objectif, qu’est-ce qui sera différent dans ta vie ?",
  13=>"13 — Pourquoi est-ce important pour toi d’atteindre cet objectif ?",
  14=>"14 — Que comptes-tu faire en premier pour atteindre ton objectif ?",
  15=>"15 — Que se passera-t-il quand tu auras atteint ton objectif ?",
  16=>"16 — Quelles seront les conséquences lorsque tu auras atteint ton objectif ?",
  17=>"17 — Combien, sur une échelle de 1 à 10, es-tu motivé à surmonter ce problème ?",
  18=>"18 — Qu’est-ce qui, selon toi, a déclenché ce problème ?",
  19=>"19 — Depuis quand ?",
  20=>"20 — Te souviens-tu d’un moment spécifique ou précis lié à ce souci ?",
  21=>"21 — Est-ce qu’il y a du stress dans ta vie ?",
  22=>"22 — Qu’est-ce qu’en ce moment tu ne fais pas à cause de ce problème ?",
  23=>"23 — Qu’est-ce qui devrait se passer en premier pour que tu saches que le problème est résolu ?",
  24=>"24 — Combien de fois auras-tu besoin de cette preuve pour te convaincre que ça a marché pour toi ?",
  25=>"25 — Décris la seule chose que tu veux apprendre, changer ou renforcer.",
  26=>"26 — Si tu avais à te décrire à quelqu’un, que dirais-tu ?",
  27=>"27 — Quel a toujours été ton intérêt principal dans la vie ?",
  28=>"28 — Qu’est-ce qui est important pour toi ?",
  29=>"29 — Qu’est-ce qui te fait le plus plaisir ?",
  30=>"30 — Quelles activités ou loisirs as-tu ?",
  31=>"31 — As-tu été sous hypnose auparavant ?",
  32=>"32 — Quelles sont tes opinions sur l’hypnose ?",
  33=>"33 — As-tu des questions, ou des informations supplémentaires que tu aimerais ajouter ?",
  34=>"34 — Qu’est-ce qui te fait avancer quand tu as une baisse de moral ?",
  35=>"35 — Peux-tu me donner 5 de tes défauts ?",
  36=>"36 — Peux-tu me donner 5 de tes qualités ?"
];

$responses = [];
$lines = [];
$lines[] = "Prénom : " . ($clientName !== "" ? $clientName : "—");
$lines[] = "E-mail : " . ($clientEmail !== "" ? $clientEmail : "—");
$lines[] = "RDV    : " . ($rdvDate !== "" ? $rdvDate : "—");
$lines[] = str_repeat("-", 60);
for ($i=1; $i<=36; $i++) {
  $key = "q".$i;
  $val = trim($_POST[$key] ?? "");
  $responses[$key] = $val;
  $lines[] = $labels[$i];
  $lines[] = ($val !== "" ? $val : "—");
  $lines[] = "";
}
$message = implode("\r\n", $lines);

$headers  = "From: Tahiti Hypnose <".$fromAdresse.">\r\n";
if (email_valide($clientEmail)) { $headers .= "Reply-To: ".$clientEmail."\r\n"; }
$headers .= "MIME-Version: 1.0\r\n";
$headers .= "Content-Type: text/plain; charset=UTF-8\r\n";
$headers .= "Content-Transfer-Encoding: 8bit\r\n";

$okAdmin = mail($destinataire, $objetAdmin, $message, $headers);

if (email_valide($clientEmail)) {
  $objetClient = "Copie de vos réponses – Tahiti Hypnose";
  $headersClient  = "From: Tahiti Hypnose <".$fromAdresse.">\r\n";
  $headersClient .= "MIME-Version: 1.0\r\n";
  $headersClient .= "Content-Type: text/plain; charset=UTF-8\r\n";
  $headersClient .= "Content-Transfer-Encoding: 8bit\r\n";
  mail($clientEmail, $objetClient, $message, $headersClient);
}

try {
  $dsn = "mysql:host=".$config['host'].";port=".$config['port'].";dbname=".$config['dbname'].";charset=utf8mb4";
  $options = [ PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC ];
  if (!empty($config['ssl'])) { $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = false; }
  $pdo = new PDO($dsn, $config['user'], $config['pass'], $options);

  $stmt = $pdo->prepare("INSERT INTO questionnaire_responses
    (client_name, client_email, rdv_date, consent, responses, ip, user_agent)
    VALUES (:client_name, :client_email, :rdv_date, :consent, :responses, :ip, :ua)");

  $payload = json_encode($responses, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);

  $stmt->execute([
    ':client_name' => $clientName ?: NULL,
    ':client_email'=> $clientEmail ?: NULL,
    ':rdv_date'    => $rdvDate ?: NULL,
    ':consent'     => $consent ? 1 : 0,
    ':responses'   => $payload,
    ':ip'          => $_SERVER['REMOTE_ADDR'] ?? NULL,
    ':ua'          => substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255)
  ]);

} catch (Throwable $e) {
  // logging optionnel
}

header("Location: merci.html");
exit;
