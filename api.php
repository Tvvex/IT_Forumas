<?php
require_once __DIR__ . '/config.php';
header('Content-Type: application/json; charset=utf-8');

$action = $_GET['action'] ?? '';
$me = getCurrentUser($pdo);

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

require_once __DIR__ . '/backend/controllers/AuthController.php';
require_once __DIR__ . '/backend/controllers/ForumController.php';
require_once __DIR__ . '/backend/controllers/NotificationsController.php';
require_once __DIR__ . '/backend/controllers/ModerationController.php';
require_once __DIR__ . '/backend/controllers/AdminController.php';

$handlers = [
    'me' => 'handleAuthAction',
    'login' => 'handleAuthAction',
    'logout' => 'handleAuthAction',
    'register' => 'handleAuthAction',
    'categories' => 'handleForumAction',
    'category' => 'handleForumAction',
    'topic' => 'handleForumAction',
    'createTopic' => 'handleForumAction',
    'addComment' => 'handleForumAction',
    'edit' => 'handleForumAction',
    'remove' => 'handleForumAction',
    'rate' => 'handleForumAction',
    'notifications' => 'handleNotificationsAction',
    'warn' => 'handleModerationAction',
    'setWritingBan' => 'handleModerationAction',
    'users' => 'handleAdminAction',
    'setRole' => 'handleAdminAction',
    'setUserWritingBan' => 'handleAdminAction',
    'setModCats' => 'handleAdminAction',
    'saveCategory' => 'handleAdminAction',
    'deleteCategory' => 'handleAdminAction'
];

if (!isset($handlers[$action])) {
    http_response_code(400);
    jsonOut(['error' => 'Nežinoma API komanda.']);
}

$handler = $handlers[$action];
$handler($action, $pdo, $me, $input);
