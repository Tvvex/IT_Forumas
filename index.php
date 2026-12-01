<!DOCTYPE html>
<html lang="lt">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Programavimo forumas</title>
<link rel="stylesheet" href="frontend/styles.css">
</head>
<body>
<div id="root"></div>

<script src="https://cdn.jsdelivr.net/npm/react@18.3.1/umd/react.production.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/react-dom@18.3.1/umd/react-dom.production.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/@babel/standalone@7.25.6/babel.min.js"></script>

<script type="text/babel">
<?php
require __DIR__ . '/frontend/core.jsx';
require __DIR__ . '/frontend/shared.jsx';
require __DIR__ . '/frontend/features/forum.jsx';
require __DIR__ . '/frontend/features/auth.jsx';
require __DIR__ . '/frontend/features/notifications.jsx';
require __DIR__ . '/frontend/features/admin.jsx';
require __DIR__ . '/frontend/app.jsx';
?>
</script>
</body>
</html>
