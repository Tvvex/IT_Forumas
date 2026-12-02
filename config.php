<?php
session_start();

$DB_HOST = '127.0.0.1';
$DB_NAME = 'forumas';
$DB_USER = 'root';      // Pakeiskite, jei jūsų MySQL vartotojas kitas
$DB_PASS = '';          // Pakeiskite, jei turite MySQL slaptažodį (pvz., 'root' arba 'stud')

try {
    $pdo = new PDO(
        "mysql:host=$DB_HOST;dbname=$DB_NAME;charset=utf8mb4",
        $DB_USER,
        $DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );
} catch (PDOException $e) {
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['error' => 'Nepavyko prisijungti prie duomenų bazės: ' . $e->getMessage()]);
    exit;
}

function getCurrentUser(PDO $pdo): ?array {
    if (empty($_SESSION['uid'])) {
        return null;
    }
    $stmt = $pdo->prepare("SELECT id, vartotojo_vardas AS name, epastas AS email, role, rasymo_blokas AS isBanned FROM naudotojai WHERE id = ?");
    $stmt->execute([$_SESSION['uid']]);
    $user = $stmt->fetch();
    if (!$user) {
        unset($_SESSION['uid']);
        return null;
    }
    $user['id'] = (int)$user['id'];
    $user['isBanned'] = (bool)$user['isBanned'];
    if ($user['role'] === 'moderatorius') {
        $cStmt = $pdo->prepare("SELECT kategorija_id FROM moderatoriaus_kategorijos WHERE naudotojas_id = ?");
        $cStmt->execute([$user['id']]);
        $user['cats'] = array_map('intval', $cStmt->fetchAll(PDO::FETCH_COLUMN));
    } else {
        $user['cats'] = [];
    }
    return $user;
}

function isStaff(?array $user, int $catId): bool {
    if (!$user) return false;
    if ($user['role'] === 'administratorius') return true;
    if ($user['role'] === 'moderatorius' && in_array($catId, $user['cats'], true)) return true;
    return false;
}