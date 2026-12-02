<?php

function handleAdminAction(string $action, PDO $pdo, ?array $me, array $input): void {
    requireAdmin($me);

    switch ($action) {
        case 'users':
            $users = $pdo->query("SELECT id, vartotojo_vardas AS name, epastas AS email, role, rasymo_blokas AS isBanned FROM naudotojai ORDER BY id ASC")->fetchAll();
            $mcStmt = $pdo->query("SELECT naudotojas_id, kategorija_id FROM moderatoriaus_kategorijos");
            $map = [];
            foreach ($mcStmt->fetchAll() as $row) {
                $map[(int)$row['naudotojas_id']][] = (int)$row['kategorija_id'];
            }
            foreach ($users as &$u) {
                $u['id'] = (int)$u['id'];
                $u['isBanned'] = (bool)$u['isBanned'];
                if ($u['role'] === 'moderatorius') {
                    $u['cats'] = $map[$u['id']] ?? [];
                }
            }
            unset($u);
            jsonOut($users);

        case 'setRole':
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

        case 'setUserWritingBan':
            $uid = (int)($input['uid'] ?? 0);
            $banned = $input['banned'] ?? null;
            if ($uid === $me['id'] || !is_bool($banned)) {
                jsonOut(['error' => 'Netinkama vartotojo blokavimo užklausa.']);
            }
            $stmt = $pdo->prepare("SELECT role FROM naudotojai WHERE id = ?");
            $stmt->execute([$uid]);
            $target = $stmt->fetch();
            if (!$target || $target['role'] === 'administratorius') {
                jsonOut(['error' => 'Šio vartotojo rašymo blokavimo pakeisti negalima.']);
            }
            $pdo->prepare("UPDATE naudotojai SET rasymo_blokas = ? WHERE id = ?")->execute([(int)$banned, $uid]);
            jsonOut(['ok' => 1]);

        case 'setModCats':
            $uid = (int)($input['uid'] ?? 0);
            $cats = $input['cats'] ?? [];
            $pdo->prepare("DELETE FROM moderatoriaus_kategorijos WHERE naudotojas_id = ?")->execute([$uid]);
            $ins = $pdo->prepare("INSERT INTO moderatoriaus_kategorijos (naudotojas_id, kategorija_id) VALUES (?, ?)");
            foreach ($cats as $cid) {
                $ins->execute([$uid, (int)$cid]);
            }
            jsonOut(['ok' => 1]);

        case 'saveCategory':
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
            $id = (int)($input['id'] ?? 0);
            $fStmt = $pdo->prepare(
                "SELECT f.failo_kelias FROM failai f
                 LEFT JOIN temos t ON t.id = f.tema_id
                 LEFT JOIN komentarai k ON k.id = f.komentaras_id
                 LEFT JOIN temos kt ON kt.id = k.tema_id
                 WHERE t.kategorija_id = ? OR kt.kategorija_id = ?"
            );
            $fStmt->execute([$id, $id]);
            foreach ($fStmt->fetchAll(PDO::FETCH_COLUMN) as $path) {
                $full = __DIR__ . '/../../' . $path;
                if (is_file($full)) @unlink($full);
            }
            $pdo->prepare("DELETE FROM kategorijos WHERE id = ?")->execute([$id]);
            jsonOut(['ok' => 1]);
    }

    http_response_code(400);
    jsonOut(['error' => 'Nežinoma administravimo komanda.']);
}
