<?php
session_start();
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/csrf.php';
function log_login_attempt(string $email, bool $success): void
{
    $ip   = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $time = date('Y-m-d H:i:s');
    $status = $success ? 'SUCCESS' : 'FAIL';

    $line = "[$time] [$ip] [$status] $email" . PHP_EOL;

    // __DIR__ est le dossier de login.php
    file_put_contents(__DIR__ . '/logs/login.log', $line, FILE_APPEND);
}
// Limitation de tentatives de connexion (rate limiting simple)
if (!isset($_SESSION['login_attempts'])) {
    $_SESSION['login_attempts'] = 0;
}
if (!isset($_SESSION['login_last_attempt'])) {
    $_SESSION['login_last_attempt'] = time();
}

$maxAttempts    = 5;    // nombre max. de tentatives
$lockoutSeconds = 60;   // durée de blocage (en secondes)

$now = time();
$remainingLock = 0;

// Si trop de tentatives récentes, on calcule le temps restant de blocage
if ($_SESSION['login_attempts'] >= $maxAttempts) {
    $elapsed = $now - $_SESSION['login_last_attempt'];
    if ($elapsed < $lockoutSeconds) {
        $remainingLock = $lockoutSeconds - $elapsed;
    } else {
        // blocage expiré -> on réinitialise
        $_SESSION['login_attempts'] = 0;
        $_SESSION['login_last_attempt'] = $now;
    }
}
$csrf_token = generate_csrf_token();
$errors = [];

if ($remainingLock > 0) {
    $errors[] = "Trop de tentatives. Réessayez dans {$remainingLock} secondes.";
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $remainingLock === 0) {
    // On enregistre la tentative
    $_SESSION['login_attempts']++;
    $_SESSION['login_last_attempt'] = time();
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Email invalide.";
    }

    if (empty($password)) {
        $errors[] = "Mot de passe requis.";
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare("SELECT id, username, password_hash FROM users WHERE email = :email");
        $stmt->execute(['email' => $email]);
        $user = $stmt->fetch();

        // Message neutre pour ne pas révéler si l'email existe
        $loginError = "Identifiants invalides.";

        if ($user && password_verify($password, $user['password_hash'])) {
            log_login_attempt($email, true);
            // Login réussi -> on réinitialise le compteur de tentatives
            $_SESSION['login_attempts'] = 0;
            $_SESSION['login_last_attempt'] = time();
            // Regeneration d'ID de session (sécurité)
            session_regenerate_id(true);
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];

            header('Location: profile.php');
            exit;
        } else {
            log_login_attempt($email, false);
            $errors[] = $loginError;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <title>Connexion - SecureAuth</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <script src="assets/js/validation.js"></script>
</head>

<body>
    <div class="card">
        <h1>Connexion</h1>

        <?php if (!empty($errors)): ?>
            <div class="errors">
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

            <label for="password">Mot de passe</label>
            <div class="password-row">
                <input type="password" name="password" id="password" required>
                <button type="button" class="password-toggle" data-toggle-password="password">Afficher</button>
            </div>

            <button type="submit">Se connecter</button>
        </form>

        <div class="small">
            Pas encore de compte ?
            <a href="register.php">Créer un compte</a>
        </div>
    </div>
</body>

</html>