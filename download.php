<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/backend/controllers/DownloadController.php';

handleDownload($pdo, getCurrentUser($pdo));