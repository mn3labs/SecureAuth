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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $posted_token = $_POST['csrf_token'] ?? '';

    if (!verify_csrf_token($posted_token)) {
        $errors[] = "Token CSRF invalide, veuillez recharger la page.";
    } else {
        $current_password = $_POST['current_password'] ?? '';
        $new_password     = $_POST['new_password'] ?? '';
        $new_password_confirm = $_POST['new_password_confirm'] ?? '';

        // Vérifier l'ancien mot de passe
        $stmt = $pdo->prepare("SELECT password_hash FROM users WHERE id = :id");
        $stmt->execute(['id' => $userId]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($current_password, $user['password_hash'])) {
            $errors[] = "Ancien mot de passe incorrect.";
        }

        // Politique de mot de passe (même que register.php)
        if (strlen($new_password) < 10) {
            $errors[] = "Le nouveau mot de passe doit faire au moins 10 caractères.";
        }
        if (!preg_match('/[A-Z]/', $new_password)) {
            $errors[] = "Le nouveau mot de passe doit contenir au moins une majuscule.";
        }
        if (!preg_match('/[a-z]/', $new_password)) {
            $errors[] = "Le nouveau mot de passe doit contenir au moins une minuscule.";
        }
        if (!preg_match('/\d/', $new_password)) {
            $errors[] = "Le nouveau mot de passe doit contenir au moins un chiffre.";
        }
        if (!preg_match('/[^A-Za-z0-9]/', $new_password)) {
            $errors[] = "Le nouveau mot de passe doit contenir au moins un caractère spécial.";
        }

        if ($new_password !== $new_password_confirm) {
            $errors[] = "Les nouveaux mots de passe ne correspondent pas.";
        }

        if (empty($errors)) {
            $new_hash = password_hash($new_password, PASSWORD_DEFAULT);

            $stmt = $pdo->prepare("UPDATE users SET password_hash = :hash WHERE id = :id");
            $stmt->execute([
                'hash' => $new_hash,
                'id'   => $userId,
            ]);

            $success = true;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <title>Changer le mot de passe - SecureAuth</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <script src="assets/js/validation.js"></script>
</head>

<body>
    <div class="card">
        <h1>Changer mon mot de passe</h1>

        <?php if ($success): ?>
            <div class="success">
                Mot de passe mis à jour avec succès.
            </div>
        <?php endif; ?>

        <?php if (!empty($errors)): ?>
            <div class="errors">
                <?php foreach ($errors as $error): ?>
                    <div>- <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form method="post" action="">
            <input type="hidden" name="csrf_token"
                value="<?= htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8') ?>">

            <label for="current_password">Ancien mot de passe</label>
            <input type="password" name="current_password" id="current_password" required>
            <button type="button" class="password-toggle" data-toggle-password="current_password">Afficher</button>

            <label for="new_password">Nouveau mot de passe</label>
            <input type="password" name="new_password" id="new_password" required>
            <button type="button" class="password-toggle" data-toggle-password="new_password">Afficher</button>

            <label for="new_password_confirm">Confirmer le nouveau mot de passe</label>
            <input type="password" name="new_password_confirm" id="new_password_confirm" required>
            <button type="button" class="password-toggle" data-toggle-password="new_password_confirm">Afficher</button>

            <button type="submit">Mettre à jour le mot de passe</button>
        </form>

        <div class="small" style="margin-top: 12px;">
            <a href="index.php">Retour à l'accueil</a>
        </div>
    </div>
</body>

</html>