<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/csrf.php';
$csrf_token = generate_csrf_token();
$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $password_confirm = $_POST['password_confirm'] ?? '';
    $csrf_token = $_POST['csrf_token'] ?? '';
    // Validations
    if (!verify_csrf_token($csrf_token)) {
        $errors[] = "Token CSRF invalide, veuillez recharger la page.";
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Email invalide.";
    }

    if (strlen($username) < 3 || strlen($username) > 50) {
        $errors[] = "Le nom d'utilisateur doit faire entre 3 et 50 caractères.";
    }

    // Politique de mot de passe plus stricte
    if (strlen($password) < 10) {
        $errors[] = "Le mot de passe doit faire au moins 10 caractères.";
    }

    if (!preg_match('/[A-Z]/', $password)) {
        $errors[] = "Le mot de passe doit contenir au moins une majuscule.";
    }

    if (!preg_match('/[a-z]/', $password)) {
        $errors[] = "Le mot de passe doit contenir au moins une minuscule.";
    }

    if (!preg_match('/\d/', $password)) {
        $errors[] = "Le mot de passe doit contenir au moins un chiffre.";
    }

    if (!preg_match('/[^A-Za-z0-9]/', $password)) {
        $errors[] = "Le mot de passe doit contenir au moins un caractère spécial.";
    }

    if ($password !== $password_confirm) {
        $errors[] = "Les mots de passe ne correspondent pas.";
    }

    if (empty($errors)) {
        // Vérifier si l'email existe déjà
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = :email");
        $stmt->execute(['email' => $email]);
        if ($stmt->fetch()) {
            $errors[] = "Un compte existe déjà avec cet email.";
        } else {
            // Hash du mot de passe
            $password_hash = password_hash($password, PASSWORD_DEFAULT);

            // Insertion sécurisée
            $stmt = $pdo->prepare("
                INSERT INTO users (email, username, password_hash)
                VALUES (:email, :username, :password_hash)
            ");
            $stmt->execute([
                'email'         => $email,
                'username'      => $username,
                'password_hash' => $password_hash,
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
    <title>Inscription - SecureAuth</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <script src="assets/js/validation.js"></script>
</head>

<body>
    <div class="card">
        <h1>Créer un compte</h1>

        <?php if ($success): ?>
            <div class="success">
                Compte créé avec succès. Vous pouvez maintenant vous connecter.
            </div>
        <?php endif; ?>

        <?php if (!empty($errors)): ?>
            <div class="errors errors-php">
                <?php foreach ($errors as $error): ?>
                    <div>- <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form method="post" action="">
            <input type="hidden" name="csrf_token"
                value="<?= isset($csrf_token) ? htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8') : '' ?>">
            <label for="email">Email</label>
            <input type="email" name="email" id="email"
                value="<?= isset($email) ? htmlspecialchars($email, ENT_QUOTES, 'UTF-8') : '' ?>"
                required>

            <label for="username">Nom d'utilisateur</label>
            <input type="text" name="username" id="username"
                value="<?= isset($username) ? htmlspecialchars($username, ENT_QUOTES, 'UTF-8') : '' ?>"
                required>

            <label for="password">Mot de passe</label>
            <div class="password-row">
                <input type="password" name="password" id="password" required>
                <button type="button" class="password-toggle" data-toggle-password="password">Afficher</button>
            </div>
            <label for="password_confirm">Confirmer le mot de passe</label>
            <div class="password-row">
                <input type="password" name="password_confirm" id="password_confirm" required>
                <button type="button" class="password-toggle" data-toggle-password="password_confirm">Afficher</button>
            </div>

            <button type="submit">S'inscrire</button>
        </form>

        <div class="small">
            Déjà un compte ?
            <a href="login.php">Se connecter</a>
        </div>
    </div>
</body>

</html>