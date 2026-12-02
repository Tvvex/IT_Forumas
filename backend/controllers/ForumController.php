<?php

function saveAttachments(PDO $pdo, array $files, ?int $topicId, ?int $commentId): array {
    if (($topicId === null) === ($commentId === null)) {
        throw new Exception('Failas turi būti susietas su tema arba komentaru.');
    }
    if (!isset($files['name'], $files['error'], $files['tmp_name'], $files['size']) ||
        !is_array($files['name'])) {
        throw new Exception('Netinkami įkelti failai.');
    }

    $privateDir = dirname(__DIR__, 3) . '/IT_Forumas_private_uploads';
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
    $fullPath = dirname(__DIR__, 2) . '/' . $file['failo_kelias'];
    $size = is_file($fullPath) ? round(filesize($fullPath) / 1024, 1) . ' KB' : '—';
    return [
        'id' => (int)$file['id'],
        'name' => $file['name'],
        'size' => $size,
        'img' => str_starts_with($file['tipas'], 'image/'),
        'url' => 'download.php?id=' . (int)$file['id']
    ];
}

function handleForumAction(string $action, PDO $pdo, ?array $me, array $input): void {
    switch ($action) {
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
            unset($r);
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
            unset($t);
            jsonOut(['cat' => $cat, 'topics' => $topics]);

        case 'topic':
            $id = (int)($_GET['id'] ?? 0);
            $stmt = $pdo->prepare("
                SELECT t.id, t.kategorija_id AS cat, t.autorius_id AS author, t.pavadinimas AS title,
                       t.zinute AS body, t.viesa AS pub, t.perziuros, t.data AS at,
                       n.vartotojo_vardas AS authorName, n.role AS authorRole,
                       n.rasymo_blokas AS authorBanned,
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
            $t['authorBanned'] = (bool)$t['authorBanned'];
            $t['canBan'] = isStaff($me, $catId) && $me['id'] !== $t['author'] && $t['authorRole'] === 'vartotojas';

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
                           n.rasymo_blokas AS authorBanned,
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
                    $c['authorBanned'] = (bool)$c['authorBanned'];
                    $c['canBan'] = isStaff($me, $catId) && $me['id'] !== $c['author'] && $c['authorRole'] === 'vartotojas';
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

        case 'createTopic':
            requireLogin($me);
            if ($me['isBanned']) {
                jsonOut(['error' => 'Jums uždrausta rašyti naujas temas ir komentarus.']);
            }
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

        case 'addComment':
            requireLogin($me);
            if ($me['isBanned']) {
                jsonOut(['error' => 'Jums uždrausta rašyti naujas temas ir komentarus.']);
            }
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

        case 'remove':
            requireLogin($me);
            $kind = $input['kind'] ?? '';
            $id = (int)($input['id'] ?? 0);
            if ($kind === 't') {
                $stmt = $pdo->prepare("SELECT autorius_id, kategorija_id FROM temos WHERE id = ?");
                $stmt->execute([$id]);
                $t = $stmt->fetch();
                if ($t && ((int)$t['autorius_id'] === $me['id'] || isStaff($me, (int)$t['kategorija_id']))) {
                    $fStmt = $pdo->prepare(
                        "SELECT f.failo_kelias FROM failai f
                         LEFT JOIN komentarai k ON k.id = f.komentaras_id
                         WHERE f.tema_id = ? OR k.tema_id = ?"
                    );
                    $fStmt->execute([$id, $id]);
                    foreach ($fStmt->fetchAll(PDO::FETCH_COLUMN) as $path) {
                        $full = dirname(__DIR__, 2) . '/' . $path;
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
                        $full = dirname(__DIR__, 2) . '/' . $path;
                        if (is_file($full)) unlink($full);
                    }
                    $pdo->prepare("DELETE FROM komentarai WHERE id = ?")->execute([$id]);
                }
            }
            jsonOut(['ok' => 1]);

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
    }

    http_response_code(400);
    jsonOut(['error' => 'Nežinoma forumo komanda.']);
}
