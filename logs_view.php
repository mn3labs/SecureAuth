<?php
session_start();

// Accès réservé aux utilisateurs connectés, et éventuellement à l'admin (user_id === 1)
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// cast en int pour être sûr
$isAdmin = ((int) $_SESSION['user_id'] === 1);

if (!$isAdmin) {
    http_response_code(403);
    echo "Accès interdit.";
    exit;
}

$logFile = __DIR__ . '/logs/login.log';
$logContent = '';

if (file_exists($logFile)) {
    $logContent = file_get_contents($logFile);
} else {
    $logContent = "Aucun log pour le moment.";
}
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <title>Logs de connexion - SecureAuth</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        pre.logs-view {
            background: #020617;
            border: 1px solid #1f2937;
            border-radius: 6px;
            padding: 10px;
            font-size: 0.8rem;
            max-height: 300px;
            overflow: auto;
            white-space: pre-wrap;
        }
    </style>
</head>

<body>
    <div class="card">
        <h1>Logs de connexion</h1>

        <p class="small">
            Affichage du fichier <code>logs/login.log</code><br>
            (accessible uniquement à l'admin).
        </p>

        <pre class="logs-view"><?= htmlspecialchars($logContent, ENT_QUOTES, 'UTF-8') ?></pre>

        <div class="small" style="margin-top: 12px;">
            <a href="profile.php">Retour au profil</a>
        </div>
    </div>
</body>

</html>