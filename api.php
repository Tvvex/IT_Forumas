<?php
require_once 'config.php';
header('Content-Type: application/json; charset=utf-8');

$action = $_GET['action'] ?? '';
$me = getCurrentUser($pdo);

// Nuskaitome JSON arba FormData (jei keliami failai)
$input = [];
if (!empty($_SERVER['CONTENT_TYPE']) && str_contains($_SERVER['CONTENT_TYPE'], 'application/json')) {
    $input = json_decode(file_get_contents('php://input'), true) ?? [];
} else {
    $input = $_POST;
}

function jsonOut($data) {
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function requireLogin(?array $me) {
    if (!$me) {
        jsonOut(['error' => 'Šiai operacijai reikia prisijungti.']);
    }
}

function requireAdmin(?array $me) {
    if (!$me || $me['role'] !== 'administratorius') {
        jsonOut(['error' => 'Prieiga leidžiama tik administratoriui.']);
    }
}

function saveAttachments(PDO $pdo, array $files, ?int $topicId, ?int $commentId): array {
    if (($topicId === null) === ($commentId === null)) {
        throw new Exception('Failas turi būti susietas su tema arba komentaru.');
    }
    if (!isset($files['name'], $files['error'], $files['tmp_name'], $files['size']) ||
        !is_array($files['name'])) {
        throw new Exception('Netinkami įkelti failai.');
    }

    $privateDir = dirname(__DIR__) . '/IT_Forumas_private_uploads';
    if (!is_dir($privateDir) && !mkdir($privateDir, 0750, true)) {
        throw new Exception('Nepavyko sukurti saugaus failų katalogo.');
    }

    $allowedTypes = [
        'jpg' => ['image/jpeg'],
        'jpeg' => ['image/jpeg'],
        'png' => ['image/png'],
        'gif' => ['image/gif'],
        'pdf' => ['application/pdf'],
        'txt' => ['text/plain']
    ];
    $insert = $pdo->prepare(
        "INSERT INTO failai (tema_id, komentaras_id, pavadinimas, tipas, failo_kelias) VALUES (?, ?, ?, ?, ?)"
    );
    $storedPaths = [];

    try {
        foreach ($files['name'] as $i => $name) {
            $error = (int)($files['error'][$i] ?? UPLOAD_ERR_NO_FILE);
            if ($error === UPLOAD_ERR_NO_FILE) continue;
            if ($error !== UPLOAD_ERR_OK) {
                throw new Exception('Nepavyko įkelti failo.');
            }

            $originalName = basename($name);
            $tmpName = $files['tmp_name'][$i] ?? '';
            $size = (int)($files['size'][$i] ?? 0);
            $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
            if ($size > 5 * 1024 * 1024 || !isset($allowedTypes[$extension]) ||
                !is_uploaded_file($tmpName)) {
                throw new Exception('Leidžiami tik JPG, PNG, GIF, PDF ir TXT failai iki 5 MB.');
            }

            $detectedMime = (new finfo(FILEINFO_MIME_TYPE))->file($tmpName);
            if (!in_array($detectedMime, $allowedTypes[$extension], true)) {
                throw new Exception('Leidžiami tik JPG, PNG, GIF, PDF ir TXT failai iki 5 MB.');
            }

            $safeName = bin2hex(random_bytes(16)) . '.' . $extension;
            $fullPath = $privateDir . '/' . $safeName;
            $relativePath = '../IT_Forumas_private_uploads/' . $safeName;
            if (!move_uploaded_file($tmpName, $fullPath)) {
                throw new Exception('Nepavyko išsaugoti įkelto failo.');
            }
            $storedPaths[] = $fullPath;
            $insert->execute([$topicId, $commentId, $originalName, $detectedMime, $relativePath]);
        }
    } catch (Throwable $e) {
        foreach ($storedPaths as $path) {
            if (is_file($path)) unlink($path);
        }
        throw $e;
    }

    return $storedPaths;
}

function formatAttachment(array $file): array {
    $fullPath = __DIR__ . '/' . $file['failo_kelias'];
    $size = is_file($fullPath) ? round(filesize($fullPath) / 1024, 1) . ' KB' : '—';
    return [
        'id' => (int)$file['id'],
        'name' => $file['name'],
        'size' => $size,
        'img' => str_starts_with($file['tipas'], 'image/'),
        'url' => 'download.php?id=' . (int)$file['id']
    ];
}

switch ($action) {
    /* ---------- AUTENTIFIKACIJA ---------- */
    case 'me':
        jsonOut($me);

    case 'login':
        $email = trim($input['email'] ?? '');
        $pw = $input['pw'] ?? '';
        if ($email === '' || $pw === '') {
            jsonOut(['error' => 'Įveskite el. paštą ir slaptažodį.']);
        }
        $stmt = $pdo->prepare("SELECT id, slaptazodis_hash FROM naudotojai WHERE epastas = ?");
        $stmt->execute([$email]);
        $u = $stmt->fetch();
        if (!$u || !password_verify($pw, $u['slaptazodis_hash'])) {
            jsonOut(['error' => 'Neteisingas el. paštas arba slaptažodis.']);
        }
        $_SESSION['uid'] = (int)$u['id'];
        jsonOut(['ok' => 1]);

    case 'logout':
        session_destroy();
        jsonOut(['ok' => 1]);

    case 'register':
        $name = trim($input['name'] ?? '');
        $email = trim($input['email'] ?? '');
        $pw = $input['pw'] ?? '';
        $pw2 = $input['pw2'] ?? '';

        if ($name === '' || $email === '' || $pw === '' || $pw2 === '') {
            jsonOut(['error' => 'Užpildykite visus privalomus laukus.']);
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            jsonOut(['error' => 'Neteisingas el. pašto formatas.']);
        }
        if (mb_strlen($pw) < 8 || !preg_match('/[#?!@$%^&*\-_+=]/', $pw)) {
            jsonOut(['error' => 'Slaptažodis turi būti bent 8 simbolių ir turėti specialų simbolį (pvz., #, !, @).']);
        }
        if ($pw !== $pw2) {
            jsonOut(['error' => 'Slaptažodžiai nesutampa.']);
        }

        $chk = $pdo->prepare("SELECT id FROM naudotojai WHERE LOWER(vartotojo_vardas) = LOWER(?) OR LOWER(epastas) = LOWER(?)");
        $chk->execute([$name, $email]);
        if ($chk->fetch()) {
            jsonOut(['error' => 'Toks vartotojo vardas arba el. paštas jau užimtas.']);
        }

        $hash = password_hash($pw, PASSWORD_DEFAULT);
        $ins = $pdo->prepare("INSERT INTO naudotojai (vartotojo_vardas, epastas, slaptazodis_hash, role) VALUES (?, ?, ?, 'vartotojas')");
        $ins->execute([$name, $email, $hash]);
        jsonOut(['ok' => 1]);

    /* ---------- KATEGORIJOS IR TEMŲ SĄRAŠAS ---------- */
    case 'categories':
        $visSql = $me ? "" : "AND t.viesa = 1";
        $sql = "
            SELECT k.id, k.pavadinimas AS name, k.aprasymas AS `desc`,
                   (SELECT COUNT(*) FROM temos t WHERE t.kategorija_id = k.id $visSql) AS count
            FROM kategorijos k
            ORDER BY k.id ASC
        ";
        $rows = $pdo->query($sql)->fetchAll();
        foreach ($rows as &$r) {
            $r['id'] = (int)$r['id'];
            $r['count'] = (int)$r['count'];
        }
        jsonOut($rows);

    case 'category':
        $id = (int)($_GET['id'] ?? 0);
        $q = trim($_GET['q'] ?? '');
        $cStmt = $pdo->prepare("SELECT id, pavadinimas AS name, aprasymas AS `desc` FROM kategorijos WHERE id = ?");
        $cStmt->execute([$id]);
        $cat = $cStmt->fetch();
        if (!$cat) jsonOut(null);
        $cat['id'] = (int)$cat['id'];

        $params = [$id];
        $sql = "
            SELECT t.id, t.pavadinimas AS title, t.viesa AS pub, t.data AS at,
                   n.vartotojo_vardas AS authorName,
                   COALESCE((SELECT SUM(ivertis) FROM ivertinimai WHERE tema_id = t.id), 0) AS score,
                   (SELECT COUNT(*) FROM komentarai WHERE tema_id = t.id) AS n
            FROM temos t
            JOIN naudotojai n ON n.id = t.autorius_id
            WHERE t.kategorija_id = ?
        ";
        if (!$me) {
            $sql .= " AND t.viesa = 1";
        }
        if ($q !== '') {
            $sql .= " AND t.pavadinimas LIKE ?";
            $params[] = '%' . $q . '%';
        }
        $sql .= " ORDER BY t.data DESC";

        $tStmt = $pdo->prepare($sql);
        $tStmt->execute($params);
        $topics = $tStmt->fetchAll();
        foreach ($topics as &$t) {
            $t['id'] = (int)$t['id'];
            $t['pub'] = (bool)$t['pub'];
            $t['score'] = (int)$t['score'];
            $t['n'] = (int)$t['n'];
        }
        jsonOut(['cat' => $cat, 'topics' => $topics]);

    /* ---------- TEMOS PERŽIŪRA ---------- */
    case 'topic':
        $id = (int)($_GET['id'] ?? 0);
        $stmt = $pdo->prepare("
            SELECT t.id, t.kategorija_id AS cat, t.autorius_id AS author, t.pavadinimas AS title,
                   t.zinute AS body, t.viesa AS pub, t.perziuros, t.data AS at,
                   n.vartotojo_vardas AS authorName, n.role AS authorRole,
                   COALESCE((SELECT SUM(ivertis) FROM ivertinimai WHERE tema_id = t.id), 0) AS score
            FROM temos t
            JOIN naudotojai n ON n.id = t.autorius_id
            WHERE t.id = ?
        ");
        $stmt->execute([$id]);
        $t = $stmt->fetch();
        if (!$t || (!$t['pub'] && !$me)) {
            jsonOut(['denied' => 1]);
        }

        // Padidiname peržiūrų skaitiklį
        $pdo->prepare("UPDATE temos SET perziuros = perziuros + 1 WHERE id = ?")->execute([$id]);

        $catId = (int)$t['cat'];
        $cStmt = $pdo->prepare("SELECT id, pavadinimas AS name, aprasymas AS `desc` FROM kategorijos WHERE id = ?");
        $cStmt->execute([$catId]);
        $cat = $cStmt->fetch();
        $cat['id'] = (int)$cat['id'];

        $myTopicVote = 0;
        if ($me) {
            $vStmt = $pdo->prepare("SELECT ivertis FROM ivertinimai WHERE tema_id = ? AND naudotojas_id = ?");
            $vStmt->execute([$id, $me['id']]);
            $myTopicVote = (int)($vStmt->fetchColumn() ?: 0);
        }

        $t['id'] = (int)$t['id'];
        $t['author'] = (int)$t['author'];
        $t['pub'] = (bool)$t['pub'];
        $t['score'] = (int)$t['score'];
        $t['mine'] = $myTopicVote;
        $t['canEdit'] = $me && $me['id'] === $t['author'];
        $t['canDelete'] = $me && ($me['id'] === $t['author'] || isStaff($me, $catId));
        $t['canWarn'] = isStaff($me, $catId) && $me['id'] !== $t['author'] && $t['authorRole'] === 'vartotojas';

        // Prisegtus failus ir komentarus mato tik prisijungę vartotojai
        $atts = null;
        $comments = null;

        if ($me) {
            $fStmt = $pdo->prepare("SELECT id, pavadinimas AS name, tipas, failo_kelias FROM failai WHERE tema_id = ?");
            $fStmt->execute([$id]);
            $atts = [];
            foreach ($fStmt->fetchAll() as $f) {
                $atts[] = formatAttachment($f);
            }

            $cmStmt = $pdo->prepare("
                SELECT k.id, k.autorius_id AS author, k.zinute AS body, k.data AS at,
                       n.vartotojo_vardas AS authorName, n.role AS authorRole,
                       COALESCE((SELECT SUM(ivertis) FROM ivertinimai WHERE komentaras_id = k.id), 0) AS score,
                       COALESCE((SELECT ivertis FROM ivertinimai WHERE komentaras_id = k.id AND naudotojas_id = ?), 0) AS mine
                FROM komentarai k
                JOIN naudotojai n ON n.id = k.autorius_id
                WHERE k.tema_id = ?
                ORDER BY k.data ASC
            ");
            $cmStmt->execute([$me['id'], $id]);
            $comments = [];
            $commentIds = [];
            foreach ($cmStmt->fetchAll() as $c) {
                $c['id'] = (int)$c['id'];
                $c['author'] = (int)$c['author'];
                $c['score'] = (int)$c['score'];
                $c['mine'] = (int)$c['mine'];
                $c['canEdit'] = $me['id'] === $c['author'];
                $c['canDelete'] = $me['id'] === $c['author'] || isStaff($me, $catId);
                $c['canWarn'] = isStaff($me, $catId) && $me['id'] !== $c['author'] && $c['authorRole'] === 'vartotojas';
                $commentIds[] = $c['id'];
                $comments[] = $c;
            }
            if ($commentIds) {
                $placeholders = implode(',', array_fill(0, count($commentIds), '?'));
                $fileStmt = $pdo->prepare(
                    "SELECT id, komentaras_id, pavadinimas AS name, tipas, failo_kelias
                     FROM failai WHERE komentaras_id IN ($placeholders)"
                );
                $fileStmt->execute($commentIds);
                $filesByComment = [];
                foreach ($fileStmt->fetchAll() as $file) {
                    $commentId = (int)$file['komentaras_id'];
                    $filesByComment[$commentId][] = formatAttachment($file);
                }
                foreach ($comments as &$comment) {
                    $comment['atts'] = $filesByComment[$comment['id']] ?? [];
                }
                unset($comment);
            } else {
                foreach ($comments as &$comment) {
                    $comment['atts'] = [];
                }
                unset($comment);
            }
        }
        $t['atts'] = $atts;

        jsonOut(['t' => $t, 'cat' => $cat, 'comments' => $comments]);

    /* ---------- TEMOS SUKŪRIMAS SU FAILAIS ---------- */
    case 'createTopic':
        requireLogin($me);
        $catId = (int)($input['cat'] ?? 0);
        $title = trim($input['title'] ?? '');
        $body = trim($input['body'] ?? '');
        $pub = isset($input['pub']) && ($input['pub'] === '1' || $input['pub'] === true || $input['pub'] === 'true') ? 1 : 0;

        if ($title === '' || $body === '') {
            jsonOut(['error' => 'Įveskite temos pavadinimą ir žinutę.']);
        }
        $cStmt = $pdo->prepare("SELECT id FROM kategorijos WHERE id = ?");
        $cStmt->execute([$catId]);
        if (!$cStmt->fetch()) {
            jsonOut(['error' => 'Kategorija nerasta.']);
        }

        $pdo->beginTransaction();
        $uploadedPaths = [];
        try {
            $ins = $pdo->prepare("INSERT INTO temos (kategorija_id, autorius_id, pavadinimas, zinute, viesa) VALUES (?, ?, ?, ?, ?)");
            $ins->execute([$catId, $me['id'], $title, $body, $pub]);
            $topicId = (int)$pdo->lastInsertId();

            if (!empty($_FILES['files'])) {
                $uploadedPaths = saveAttachments($pdo, $_FILES['files'], $topicId, null);
            }
            $pdo->commit();
            jsonOut(['id' => $topicId]);
        } catch (Throwable $e) {
            $pdo->rollBack();
            foreach ($uploadedPaths as $path) {
                if (is_file($path)) unlink($path);
            }
            jsonOut(['error' => 'Klaida kuriant temą: ' . $e->getMessage()]);
        }

    /* ---------- KOMENTARO RAŠYMAS ---------- */
    case 'addComment':
        requireLogin($me);
        $topicId = (int)($input['topic'] ?? 0);
        $body = trim($input['body'] ?? '');
        if ($body === '') {
            jsonOut(['error' => 'Įveskite komentaro tekstą.']);
        }

        $tStmt = $pdo->prepare("SELECT id, autorius_id, pavadinimas FROM temos WHERE id = ?");
        $tStmt->execute([$topicId]);
        $topic = $tStmt->fetch();
        if (!$topic) {
            jsonOut(['error' => 'Tema nerasta.']);
        }

        $pdo->beginTransaction();
        $uploadedPaths = [];
        try {
            $ins = $pdo->prepare("INSERT INTO komentarai (tema_id, autorius_id, zinute) VALUES (?, ?, ?)");
            $ins->execute([$topicId, $me['id'], $body]);
            $commentId = (int)$pdo->lastInsertId();

            if (!empty($_FILES['files'])) {
                $uploadedPaths = saveAttachments($pdo, $_FILES['files'], null, $commentId);
            }

            if ((int)$topic['autorius_id'] !== $me['id']) {
                $noteText = $me['name'] . ' parašė komentarą jūsų temoje „' . $topic['pavadinimas'] . '“';
                $nIns = $pdo->prepare("INSERT INTO pranesimai (gavejas_id, tema_id, komentaras_id, tipas, zinute) VALUES (?, ?, ?, 'komentaras', ?)");
                $nIns->execute([(int)$topic['autorius_id'], $topicId, $commentId, $noteText]);
            }
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            foreach ($uploadedPaths as $path) {
                if (is_file($path)) unlink($path);
            }
            jsonOut(['error' => 'Klaida rašant komentarą: ' . $e->getMessage()]);
        }
        jsonOut(['ok' => 1]);

    /* ---------- ŽINUTĖS REDAGAVIMAS ---------- */
    case 'edit':
        requireLogin($me);
        $kind = $input['kind'] ?? '';
        $id = (int)($input['id'] ?? 0);
        $body = trim($input['body'] ?? '');
        if ($body === '') {
            jsonOut(['error' => 'Žinutė negali būti tuščia.']);
        }
        if ($kind === 't') {
            $stmt = $pdo->prepare("UPDATE temos SET zinute = ? WHERE id = ? AND autorius_id = ?");
            $stmt->execute([$body, $id, $me['id']]);
        } elseif ($kind === 'c') {
            $stmt = $pdo->prepare("UPDATE komentarai SET zinute = ? WHERE id = ? AND autorius_id = ?");
            $stmt->execute([$body, $id, $me['id']]);
        }
        jsonOut(['ok' => 1]);

    /* ---------- TEMOS ARBA KOMENTARO TRYNIMAS ---------- */
    case 'remove':
        requireLogin($me);
        $kind = $input['kind'] ?? '';
        $id = (int)($input['id'] ?? 0);

        if ($kind === 't') {
            $stmt = $pdo->prepare("SELECT autorius_id, kategorija_id FROM temos WHERE id = ?");
            $stmt->execute([$id]);
            $t = $stmt->fetch();
            if ($t && ((int)$t['autorius_id'] === $me['id'] || isStaff($me, (int)$t['kategorija_id']))) {
                // Ištriname fizinius failus iš disko
                $fStmt = $pdo->prepare(
                    "SELECT f.failo_kelias FROM failai f
                     LEFT JOIN komentarai k ON k.id = f.komentaras_id
                     WHERE f.tema_id = ? OR k.tema_id = ?"
                );
                $fStmt->execute([$id, $id]);
                foreach ($fStmt->fetchAll(PDO::FETCH_COLUMN) as $path) {
                    $full = __DIR__ . '/' . $path;
                    if (is_file($full)) @unlink($full);
                }
                $pdo->prepare("DELETE FROM temos WHERE id = ?")->execute([$id]);
            }
        } elseif ($kind === 'c') {
            $stmt = $pdo->prepare("SELECT k.autorius_id, t.kategorija_id FROM komentarai k JOIN temos t ON t.id = k.tema_id WHERE k.id = ?");
            $stmt->execute([$id]);
            $c = $stmt->fetch();
            if ($c && ((int)$c['autorius_id'] === $me['id'] || isStaff($me, (int)$c['kategorija_id']))) {
                $fStmt = $pdo->prepare("SELECT failo_kelias FROM failai WHERE komentaras_id = ?");
                $fStmt->execute([$id]);
                foreach ($fStmt->fetchAll(PDO::FETCH_COLUMN) as $path) {
                    $full = __DIR__ . '/' . $path;
                    if (is_file($full)) unlink($full);
                }
                $pdo->prepare("DELETE FROM komentarai WHERE id = ?")->execute([$id]);
            }
        }
        jsonOut(['ok' => 1]);

    /* ---------- ĮVERTINIMAS (+1 / -1) ---------- */
    case 'rate':
        requireLogin($me);
        $kind = $input['kind'] ?? '';
        $id = (int)($input['id'] ?? 0);
        $v = (int)($input['v'] ?? 0);
        if (!in_array($v, [-1, 1], true)) jsonOut(['error' => 'Netinkamas įvertis.']);

        if ($kind === 't') {
            $chk = $pdo->prepare("SELECT autorius_id FROM temos WHERE id = ?");
            $chk->execute([$id]);
            if ((int)$chk->fetchColumn() === $me['id']) jsonOut(['error' => 'Negalite vertinti savo žinutės.']);

            $cur = $pdo->prepare("SELECT id, ivertis FROM ivertinimai WHERE naudotojas_id = ? AND tema_id = ?");
            $cur->execute([$me['id'], $id]);
            $row = $cur->fetch();
            if ($row && (int)$row['ivertis'] === $v) {
                $pdo->prepare("DELETE FROM ivertinimai WHERE id = ?")->execute([$row['id']]);
            } elseif ($row) {
                $pdo->prepare("UPDATE ivertinimai SET ivertis = ? WHERE id = ?")->execute([$v, $row['id']]);
            } else {
                $pdo->prepare("INSERT INTO ivertinimai (naudotojas_id, tema_id, komentaras_id, ivertis) VALUES (?, ?, NULL, ?)")->execute([$me['id'], $id, $v]);
            }
        } elseif ($kind === 'c') {
            $chk = $pdo->prepare("SELECT autorius_id FROM komentarai WHERE id = ?");
            $chk->execute([$id]);
            if ((int)$chk->fetchColumn() === $me['id']) jsonOut(['error' => 'Negalite vertinti savo komentaro.']);

            $cur = $pdo->prepare("SELECT id, ivertis FROM ivertinimai WHERE naudotojas_id = ? AND komentaras_id = ?");
            $cur->execute([$me['id'], $id]);
            $row = $cur->fetch();
            if ($row && (int)$row['ivertis'] === $v) {
                $pdo->prepare("DELETE FROM ivertinimai WHERE id = ?")->execute([$row['id']]);
            } elseif ($row) {
                $pdo->prepare("UPDATE ivertinimai SET ivertis = ? WHERE id = ?")->execute([$v, $row['id']]);
            } else {
                $pdo->prepare("INSERT INTO ivertinimai (naudotojas_id, tema_id, komentaras_id, ivertis) VALUES (?, NULL, ?, ?)")->execute([$me['id'], $id, $v]);
            }
        }
        jsonOut(['ok' => 1]);

    /* ---------- PRANEŠIMŲ ISTORIJA IR ATSAKYMAI ---------- */
    case 'notifications':
        requireLogin($me);
        $stmt = $pdo->prepare("
            SELECT id, tema_id AS topic, komentaras_id AS commentId, tipas AS type, zinute AS text, data AS at
            FROM pranesimai
            WHERE gavejas_id = ?
            ORDER BY data DESC
        ");
        $stmt->execute([$me['id']]);
        $notes = $stmt->fetchAll();
        foreach ($notes as &$n) {
            $n['id'] = (int)$n['id'];
            $n['topic'] = $n['topic'] ? (int)$n['topic'] : null;
        }
        $pdo->prepare("UPDATE pranesimai SET perskaitytas = 1 WHERE gavejas_id = ?")->execute([$me['id']]);
        jsonOut($notes);

    /* ---------- MODERATORIAUS ĮSPĖJIMAS ---------- */
    case 'warn':
        requireLogin($me);
        $uid = (int)($input['uid'] ?? 0);
        $kind = $input['kind'] ?? '';
        $id = (int)($input['id'] ?? 0);
        $text = trim($input['text'] ?? '');
        if ($me['role'] !== 'moderatorius' && $me['role'] !== 'administratorius') {
            jsonOut(['error' => 'Neturite teisių siųsti įspėjimo.']);
        }
        if ($text === '') {
            jsonOut(['error' => 'Įveskite įspėjimo tekstą.']);
        }
        if ($kind === 't') {
            $stmt = $pdo->prepare("SELECT t.autorius_id, t.kategorija_id, n.role FROM temos t JOIN naudotojai n ON n.id = t.autorius_id WHERE t.id = ?");
            $stmt->execute([$id]);
        } elseif ($kind === 'c') {
            $stmt = $pdo->prepare("SELECT k.autorius_id, t.kategorija_id, n.role FROM komentarai k JOIN temos t ON t.id = k.tema_id JOIN naudotojai n ON n.id = k.autorius_id WHERE k.id = ?");
            $stmt->execute([$id]);
        } else {
            jsonOut(['error' => 'Netinkamas įspėjimo objektas.']);
        }
        $target = $stmt->fetch();
        if (!$target || (int)$target['autorius_id'] !== $uid ||
            $target['role'] !== 'vartotojas' ||
            !isStaff($me, (int)$target['kategorija_id'])) {
            jsonOut(['error' => 'Neturite teisių siųsti įspėjimo šiam vartotojui.']);
        }
        $ins = $pdo->prepare("INSERT INTO pranesimai (gavejas_id, tema_id, komentaras_id, tipas, zinute) VALUES (?, NULL, NULL, 'ispejimas', ?)");
        $ins->execute([$uid, 'Moderatoriaus įspėjimas: ' . $text]);
        jsonOut(['ok' => 1]);

    /* ---------- ADMINISTRAVIMAS ---------- */
    case 'users':
        requireAdmin($me);
        $users = $pdo->query("SELECT id, vartotojo_vardas AS name, epastas AS email, role FROM naudotojai ORDER BY id ASC")->fetchAll();
        $mcStmt = $pdo->query("SELECT naudotojas_id, kategorija_id FROM moderatoriaus_kategorijos");
        $map = [];
        foreach ($mcStmt->fetchAll() as $row) {
            $map[(int)$row['naudotojas_id']][] = (int)$row['kategorija_id'];
        }
        foreach ($users as &$u) {
            $u['id'] = (int)$u['id'];
            if ($u['role'] === 'moderatorius') {
                $u['cats'] = $map[$u['id']] ?? [];
            }
        }
        jsonOut($users);

    case 'setRole':
        requireAdmin($me);
        $uid = (int)($input['uid'] ?? 0);
        $role = $input['role'] ?? '';
        if (!in_array($role, ['vartotojas', 'moderatorius'], true) || $uid === $me['id']) {
            jsonOut(['error' => 'Negalima keisti šios rolės.']);
        }
        $pdo->prepare("UPDATE naudotojai SET role = ? WHERE id = ?")->execute([$role, $uid]);
        if ($role === 'vartotojas') {
            $pdo->prepare("DELETE FROM moderatoriaus_kategorijos WHERE naudotojas_id = ?")->execute([$uid]);
        }
        jsonOut(['ok' => 1]);

    case 'setModCats':
        requireAdmin($me);
        $uid = (int)($input['uid'] ?? 0);
        $cats = $input['cats'] ?? [];
        $pdo->prepare("DELETE FROM moderatoriaus_kategorijos WHERE naudotojas_id = ?")->execute([$uid]);
        $ins = $pdo->prepare("INSERT INTO moderatoriaus_kategorijos (naudotojas_id, kategorija_id) VALUES (?, ?)");
        foreach ($cats as $cid) {
            $ins->execute([$uid, (int)$cid]);
        }
        jsonOut(['ok' => 1]);

    case 'saveCategory':
        requireAdmin($me);
        $id = (int)($input['id'] ?? 0);
        $name = trim($input['name'] ?? '');
        $desc = trim($input['desc'] ?? '');
        if ($name === '') {
            jsonOut(['error' => 'Įveskite kategorijos pavadinimą.']);
        }
        if ($id > 0) {
            $pdo->prepare("UPDATE kategorijos SET pavadinimas = ?, aprasymas = ? WHERE id = ?")->execute([$name, $desc, $id]);
        } else {
            $pdo->prepare("INSERT INTO kategorijos (pavadinimas, aprasymas) VALUES (?, ?)")->execute([$name, $desc]);
        }
        jsonOut(['ok' => 1]);

    case 'deleteCategory':
        requireAdmin($me);
        $id = (int)($input['id'] ?? 0);
        // Pašaliname fizinius failus iš visų šios kategorijos temų
        $fStmt = $pdo->prepare(
            "SELECT f.failo_kelias FROM failai f
             LEFT JOIN temos t ON t.id = f.tema_id
             LEFT JOIN komentarai k ON k.id = f.komentaras_id
             LEFT JOIN temos kt ON kt.id = k.tema_id
             WHERE t.kategorija_id = ? OR kt.kategorija_id = ?"
        );
        $fStmt->execute([$id, $id]);
        foreach ($fStmt->fetchAll(PDO::FETCH_COLUMN) as $path) {
            $full = __DIR__ . '/' . $path;
            if (is_file($full)) @unlink($full);
        }
        $pdo->prepare("DELETE FROM kategorijos WHERE id = ?")->execute([$id]);
        jsonOut(['ok' => 1]);

    default:
        http_response_code(400);
        jsonOut(['error' => 'Nežinoma API komanda.']);
}