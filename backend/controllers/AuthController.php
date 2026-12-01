<?php

function handleAuthAction(string $action, PDO $pdo, ?array $me, array $input): void {
    switch ($action) {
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
    }
}
