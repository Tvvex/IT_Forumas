<?php

function handleModerationAction(string $action, PDO $pdo, ?array $me, array $input): void {
    requireLogin($me);

    if ($action === 'setWritingBan') {
        $uid = (int)($input['uid'] ?? 0);
        $kind = $input['kind'] ?? '';
        $id = (int)($input['id'] ?? 0);
        $banned = $input['banned'] ?? null;
        if (!is_bool($banned)) {
            jsonOut(['error' => 'Netinkama blokavimo reikšmė.']);
        }
        if ($me['role'] !== 'moderatorius' && $me['role'] !== 'administratorius') {
            jsonOut(['error' => 'Neturite teisių blokuoti vartotojų.']);
        }
        if ($kind === 't') {
            $stmt = $pdo->prepare("SELECT t.autorius_id, t.kategorija_id, n.role FROM temos t JOIN naudotojai n ON n.id = t.autorius_id WHERE t.id = ?");
        } elseif ($kind === 'c') {
            $stmt = $pdo->prepare("SELECT k.autorius_id, t.kategorija_id, n.role FROM komentarai k JOIN temos t ON t.id = k.tema_id JOIN naudotojai n ON n.id = k.autorius_id WHERE k.id = ?");
        } else {
            jsonOut(['error' => 'Netinkamas blokavimo objektas.']);
        }
        $stmt->execute([$id]);
        $target = $stmt->fetch();
        if (!$target || (int)$target['autorius_id'] !== $uid ||
            $target['role'] !== 'vartotojas' ||
            !isStaff($me, (int)$target['kategorija_id'])) {
            jsonOut(['error' => 'Neturite teisių blokuoti šį vartotoją.']);
        }
        $pdo->prepare("UPDATE naudotojai SET rasymo_blokas = ? WHERE id = ?")->execute([(int)$banned, $uid]);
        jsonOut(['ok' => 1]);
    }

    if ($action !== 'warn') {
        http_response_code(400);
        jsonOut(['error' => 'Nežinoma moderavimo komanda.']);
    }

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
}
