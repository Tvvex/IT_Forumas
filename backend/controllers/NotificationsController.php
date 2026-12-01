<?php

function handleNotificationsAction(string $action, PDO $pdo, ?array $me, array $input): void {
    requireLogin($me);

    if ($action !== 'notifications') {
        http_response_code(400);
        jsonOut(['error' => 'Nežinoma pranešimų komanda.']);
    }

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
    unset($n);
    $pdo->prepare("UPDATE pranesimai SET perskaitytas = 1 WHERE gavejas_id = ?")->execute([$me['id']]);
    jsonOut($notes);
}
