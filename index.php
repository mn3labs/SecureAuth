<?php
session_start();
$isLoggedIn = isset($_SESSION['user_id']);
$username   = $_SESSION['username'] ?? null;
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <title>SecureAuth - Accueil</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body>
    <div class="card">
        <?php if ($isLoggedIn): ?>
            <a href="profile.php" class="profile-avatar">
                <?= strtoupper(htmlspecialchars($username[0], ENT_QUOTES, 'UTF-8')) ?>
            </a>
        <?php endif; ?>
        <h1>SecureAuth</h1>
        <p class="small">
            Mini système d'authentification sécurisé (PHP / MySQL)<br>
            avec hash de mot de passe, PDO, CSRF, sessions.
        </p>

        <?php if ($isLoggedIn): ?>
            <p class="small">
                Connecté en tant que
                <strong><?= htmlspecialchars($username, ENT_QUOTES, 'UTF-8') ?></strong>.
            </p>
            <form method="post" action="logout.php" style="margin-top:8px;">
                <button type="submit">Se déconnecter</button>
            </form>
        <?php else: ?>
            <form action="login.php" method="get">
                <button type="submit">Se connecter</button>
            </form>
            <form action="register.php" method="get" style="margin-top:8px;">
                <button type="submit">Créer un compte</button>
            </form>
        <?php endif; ?>
    </div>
</body>

</html>