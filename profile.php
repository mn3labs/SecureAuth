<?php
session_start();
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/csrf.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$userId = (int) $_SESSION['user_id'];
$errors = [];
$success = false;

$csrf_token = generate_csrf_token();

// Charger les infos utilisateur
$stmt = $pdo->prepare("SELECT email, username, created_at FROM users WHERE id = :id");
$stmt->execute(['id' => $userId]);
$user = $stmt->fetch();

if (!$user) {
    // Cas anormal: utilisateur plus en BDD
    session_destroy();
    header('Location: login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $posted_token = $_POST['csrf_token'] ?? '';

    if (!verify_csrf_token($posted_token)) {
        $errors[] = "Token CSRF invalide, veuillez recharger la page.";
    } else {
        $newUsername = trim($_POST['username'] ?? '');

        if (strlen($newUsername) < 3 || strlen($newUsername) > 50) {
            $errors[] = "Le nom d'utilisateur doit faire entre 3 et 50 caractères.";
        }

        if (empty($errors)) {
            $stmt = $pdo->prepare("UPDATE users SET username = :username WHERE id = :id");
            $stmt->execute([
                'username' => $newUsername,
                'id'       => $userId,
            ]);

            $success = true;
            $user['username'] = $newUsername;
            $_SESSION['username'] = $newUsername;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <title>Profil - SecureAuth</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body>
    <div class="card">
        <h1>Mon profil</h1>

        <?php if ($success): ?>
            <div class="success">
                Profil mis à jour avec succès.
            </div>
        <?php endif; ?>

        <?php if (!empty($errors)): ?>
            <div class="errors">
                <?php foreach ($errors as $error): ?>
                    <div>- <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        <?php if ($_SESSION['user_id'] === 1): ?>
            <p class="small" style="margin-top: 8px;">
                <a href="logs_view.php">Voir les logs de connexion</a>
            </p>
        <?php endif; ?>

        <p class="small">
            <strong>Email :</strong>
            <?= htmlspecialchars($user['email'], ENT_QUOTES, 'UTF-8') ?><br>
            <strong>Compte créé le :</strong>
            <?= htmlspecialchars($user['created_at'], ENT_QUOTES, 'UTF-8') ?>
        </p>

        <form method="post" action="">
            <input type="hidden" name="csrf_token"
                value="<?= htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8') ?>">

            <label for="username">Nom d'utilisateur</label>
            <input type="text" name="username" id="username"
                value="<?= htmlspecialchars($user['username'], ENT_QUOTES, 'UTF-8') ?>"
                required>

            <button type="submit">Mettre à jour le profil</button>
        </form>

        <div class="small" style="margin-top: 12px;">
            <a href="index.php">Retour à l'accueil</a>
            <a href="change_password.php">Changer mon mot de passe</a>
        </div>
    </div>
</body>

</html>