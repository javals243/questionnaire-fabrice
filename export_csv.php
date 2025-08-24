<?php
$token = "CHANGE_ME_LONG_RANDOM";
if (!isset($_GET['token']) || $_GET['token'] !== $token) {
  http_response_code(403);
  echo "Accès refusé.";
  exit;
}
$config = require __DIR__ . '/db_config.php';
$dsn = "mysql:host=".$config['host'].";port=".$config['port'].";dbname=".$config['dbname'].";charset=utf8mb4";
$pdo = new PDO($dsn, $config['user'], $config['pass'], [
  PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
  PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="questionnaire_export.csv"');
$out = fopen('php://output', 'w');
$headers = ['id','created_at','client_name','client_email','rdv_date','consent','ip','user_agent'];
for ($i=1; $i<=36; $i++) { $headers[] = "q".$i; }
fputcsv($out, $headers, ';');
$stmt = $pdo->query("SELECT * FROM questionnaire_responses ORDER BY created_at DESC");
while ($row = $stmt->fetch()) {
  $responses = json_decode($row['responses'] ?? "{}", true) ?: [];
  $line = [
    $row['id'],
    $row['created_at'],
    $row['client_name'],
    $row['client_email'],
    $row['rdv_date'],
    $row['consent'],
    $row['ip'],
    $row['user_agent']
  ];
  for ($i=1; $i<=36; $i++) { $line[] = $responses['q'.$i] ?? ''; }
  fputcsv($out, $line, ';');
}
fclose($out);
exit;
