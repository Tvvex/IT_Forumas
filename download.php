<?php
require_once 'config.php';

$me = getCurrentUser($pdo);
if (!$me) {
    http_response_code(403);
    die('Prisegtus failus gali atsisiųsti tik prisijungę vartotojai.');
}

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT pavadinimas, tipas, failo_kelias FROM failai WHERE id = ?");
$stmt->execute([$id]);
$file = $stmt->fetch();

if (!$file) {
    http_response_code(404);
    die('Failas nerastas.');
}

$fullPath = __DIR__ . '/' . $file['failo_kelias'];
if (!is_file($fullPath)) {
    http_response_code(404);
    die('Failas serveryje nerastas.');
}

header('X-Content-Type-Options: nosniff');
$mime = finfo_file(finfo_open(FILEINFO_MIME_TYPE), $fullPath);
if ($mime === false) {
    $mime = 'application/octet-stream';
}
header('Content-Type: ' . $mime);
header('Content-Length: ' . filesize($fullPath));
$safeName = preg_replace('/[^a-zA-Z0-9._ -]/', '_', basename($file['pavadinimas']));
$safeName = str_replace(['"', "\r", "\n"], '_', $safeName);
// Jei nuotrauka ir prašoma peržiūros naršyklėje (?inline=1), atvaizduojame; kitu atveju – atsisiunčiame
if (isset($_GET['inline']) && in_array($mime, ['image/jpeg', 'image/png', 'image/gif'], true)) {
    header('Content-Disposition: inline; filename="' . $safeName . '"');
} else {
    header('Content-Disposition: attachment; filename="' . $safeName . '"');
}

readfile($fullPath);
exit;