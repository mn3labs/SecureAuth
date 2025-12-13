# SecureAuth – Authentification sécurisée (PHP / MySQL)

Projet de système de **Login + Register sécurisé** développé en PHP natif pour mon portfolio,
avec une approche orientée sécurité / futur pentester.

## 🎯 Objectifs du projet

- Créer un système d’authentification **simple mais réaliste**.
- Appliquer plusieurs bonnes pratiques de **sécurité web** :
  - hash des mots de passe,
  - protection contre l’injection SQL,
  - protection CSRF,
  - gestion de session,
  - tests de contournement côté client (JavaScript).

## 🧱 Fonctionnalités

- Inscription utilisateur ([register.php](cci:7://file:///c:/wamp64/www/SecureAuth/register.php:0:0-0:0))
- Connexion utilisateur ([login.php](cci:7://file:///c:/wamp64/www/SecureAuth/login.php:0:0-0:0))
- Déconnexion ([logout.php](cci:7://file:///c:/wamp64/www/SecureAuth/assets/css/logout.php:0:0-0:0))
- Page d’accueil ([index.php](cci:7://file:///c:/wamp64/www/SecureAuth/index.php:0:0-0:0)) avec boutons **Se connecter / Créer un compte**
- Messages d’erreur clairs et design dark mode

## 🛠 Stack technique

- **Backend :** PHP 8 natif (procédural)
- **Base de données :** MySQL (InnoDB, utf8mb4)
- **Accès BDD :** PDO + prepared statements
- **Frontend :** HTML5 / CSS3 (UI dark mode), un peu de JavaScript
- **Serveur local :** WAMP sur Windows

## 🧩 Structure du projet

SecureAuth/
config.php # Configuration base de données
db.php # Création de la connexion PDO sécurisée
csrf.php # Fonctions de génération / vérification de token CSRF
index.php # Page d'accueil (Login / Register)
register.php # Inscription utilisateur (formulaire + traitement PHP)
login.php # Connexion utilisateur (formulaire + traitement PHP)
logout.php # Déconnexion (destruction de session)
test_db.php # Petit script de test de la connexion PDO
assets/
css/
style.css # Styles globaux (dark mode, cartes, boutons, messages)
js/
validation.js # Validation côté client du mot de passe sur register.php

## Base de donnée

```sql
CREATE DATABASE IF NOT EXISTS secureauth
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

USE secureauth;

CREATE TABLE IF NOT EXISTS users (
id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
email VARCHAR(255) NOT NULL UNIQUE,
username VARCHAR(50) NOT NULL,
password_hash VARCHAR(255) NOT NULL,
created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4
COLLATE utf8mb4_unicode_ci;
```

## 🔐 Sécurité mise en place

### 1. Hash de mot de passe

Les mots de passe ne sont jamais stockés en clair.

```php
$password_hash = password_hash($password, PASSWORD_DEFAULT);
```

Vérification lors du login :

```php
password_verify($password, $user['password_hash']);
```

### 2. Protection contre l’injection SQL

Utilisation systématique de PDO + requêtes préparées :

```php
$stmt = $pdo->prepare("SELECT id FROM users WHERE email = :email");
$stmt->execute(['email' => $email]);
```

Aucune concaténation directe de variables utilisateur dans les requêtes SQL.

### 3. Gestion de session et page protégée

Démarrage de session avec session_start();.

Après login réussi :

`````php
session_regenerate_id(true);
$_SESSION['user_id'] = $user['id'];
$\_SESSION['username'] = $user['username'];
dashboard.php vérifie l’authentification :

````php
if (!isset($\_SESSION['user_id'])) {
header('Location: login.php');
exit;
}
`````

logout.php détruit proprement la session et redirige vers login.php.

### 4. Protection CSRF (register + login)

Fichier csrf.php :

```php
function generate_csrf_token(): string { /_ ... _/ }
function verify_csrf_token(?string $token): bool { /_ ... _/ }
```

Formulaires (register.php, login.php) :

```html
<input
  type="hidden"
  name="csrf_token"
  value="<?= htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8') ?>"
/>
```

Vérification côté serveur :

```php
if (!verify_csrf_token($\_POST['csrf_token'] ?? null)) {
$errors[] = "Token CSRF invalide, veuillez recharger la page.";
}
```

### 5. Politique de mot de passe (serveur)

Le mot de passe doit :

faire au moins 10 caractères,
contenir au moins une majuscule,
contenir au moins une minuscule,
contenir au moins un chiffre,
contenir au moins un caractère spécial.
Validation dans register.php :

```php
if (strlen($password) < 10) { ... }
if (!preg_match('/[A-Z]/', $password)) { ... }
if (!preg_match('/[a-z]/', $password)) { ... }
if (!preg_match('/\d/', $password)) { ... }
if (!preg_match('/[^A-Za-z0-9]/', $password)) { ... }
```

### 6. Validation côté client (JavaScript)

Fichier assets/js/validation.js :

applique la même politique de mot de passe côté client,
affiche les erreurs dans un bloc .errors-js (couleur différente),
bloque l’envoi du formulaire tant que le mot de passe ne respecte pas les règles.
Cette validation est un confort utilisateur.
La sécurité réelle est assurée par la validation côté serveur (PHP), qui reste active même si JavaScript est désactivé ou contourné.

### 7. Messages d’erreur neutres et UI

En cas de login raté : message générique "Identifiants invalides." pour ne pas indiquer si l’email existe ou non.
Tous les messages d’erreur sont échappés avec htmlspecialchars.

🧪 Tests réalisés (mode futur pentester)
Test CSRF :
Modification manuelle du champ csrf_token dans les DevTools → rejet côté serveur.
Test validation client :
Mot de passe faible → erreurs JS (bloc orange, .errors-js).
Bypass JS via la console :

```js
const form = document.querySelector("form");
form.submit();
```

// envoie le formulaire sans passer par le listener "submit"
→ le backend PHP continue à bloquer le formulaire.
Test accès direct à la page protégée :
Accès direct à dashboard.php sans session → redirection vers login.php.

### 8. Rate limiting sur [login.php](cci:7://file:///c:/wamp64/www/SecureAuth/login.php:0:0-0:0)

Pour limiter les attaques par force brute, un **rate limiting simple** est implémenté :

- Compteur de tentatives dans `$_SESSION['login_attempts']`
- Timestamp de la dernière tentative dans `$_SESSION['login_last_attempt']`
- Au‑delà de **5 tentatives** ratées en moins de **60 secondes** :
  - le serveur renvoie directement un message :
    `Trop de tentatives. Réessayez dans X secondes.`
  - aucune nouvelle tentative n’est traitée tant que le délai n’est pas écoulé.
    Extrait de code :

```php
if (!isset($_SESSION['login_attempts'])) {
    $_SESSION['login_attempts'] = 0;
}
if (!isset($_SESSION['login_last_attempt'])) {
    $_SESSION['login_last_attempt'] = time();
}
$maxAttempts    = 5;
$lockoutSeconds = 60;
$now = time();
$remainingLock = 0;
if ($_SESSION['login_attempts'] >= $maxAttempts) {
    $elapsed = $now - $_SESSION['login_last_attempt'];
    if ($elapsed < $lockoutSeconds) {
        $remainingLock = $lockoutSeconds - $elapsed;
    } else {
        $_SESSION['login_attempts'] = 0;
        $_SESSION['login_last_attempt'] = $now;
    }
}
if ($remainingLock > 0) {
    $errors[] = "Trop de tentatives. Réessayez dans {$remainingLock} secondes.";
}
```

Et lors de chaque POST :

````php
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $remainingLock === 0) {
    $_SESSION['login_attempts']++;
    $_SESSION['login_last_attempt'] = time();
    // ... logique de login ...
}
En cas de succès, le compteur est réinitialisé :

```php
if ($user && password_verify($password, $user['password_hash'])) {
    $_SESSION['login_attempts'] = 0;
    $_SESSION['login_last_attempt'] = time();
    // suite du login...
}
````

## 9. Journalisation des tentatives de connexion

Un fichier `logs/login.log` est créé pour enregistrer les tentatives de connexion avec la date, l'heure, l'IP, l'email et le statut (SUCCESS / FAIL).

### 10. Page de profil utilisateur ([profile.php](cci:7://file:///c:/wamp64/www/SecureAuth/profile.php:0:0-0:0))

Une page de profil permet à l’utilisateur connecté de :

- Consulter ses informations :
  - email,
  - nom d’utilisateur (`username`),
  - date de création du compte.
- Modifier son `username` de manière sécurisée.
  Caractéristiques de sécurité :
- Accès protégé par session :
  - redirection vers [login.php](cci:7://file:///c:/wamp64/www/SecureAuth/login.php:0:0-0:0) si `$_SESSION['user_id']` n’est pas défini.
- Récupération des infos depuis la BDD via PDO :
  ```php
  $stmt = $pdo->prepare("SELECT email, username, created_at FROM users WHERE id = :id");
  $stmt->execute(['id' => $userId]);
  $user = $stmt->fetch();
  Protection CSRF sur le formulaire :
  ```

```php
$csrf_token = generate_csrf_token();
html
<input type="hidden" name="csrf_token"
       value="<?= htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8') ?>">
php
if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
    $errors[] = "Token CSRF invalide, veuillez recharger la page.";
}
Validation du username côté serveur :
php
if (strlen($newUsername) < 3 || strlen($newUsername) > 50) {
    $errors[] = "Le nom d'utilisateur doit faire entre 3 et 50 caractères.";
}
Mise à jour en BDD et dans la session :
php
$stmt = $pdo->prepare("UPDATE users SET username = :username WHERE id = :id");
$stmt->execute([
    'username' => $newUsername,
    'id'       => $userId,
]);
$_SESSION['username'] = $newUsername;
```

### 11. Changement de mot de passe ([change_password.php](cci:7://file:///c:/wamp64/www/SecureAuth/change_password.php:0:0-0:0))

Une page dédiée permet à l’utilisateur connecté de changer son mot de passe.
Fonctionnement :

- Accessible uniquement si `$_SESSION['user_id']` est défini, sinon redirection vers [login.php](cci:7://file:///c:/wamp64/www/SecureAuth/login.php:0:0-0:0).
- Formulaire avec :
  - ancien mot de passe (`current_password`),
  - nouveau mot de passe (`new_password`),
  - confirmation du nouveau mot de passe (`new_password_confirm`).
    Sécurité :
- **Vérification de l’ancien mot de passe** :
  ```php
  $stmt = $pdo->prepare("SELECT password_hash FROM users WHERE id = :id");
  $stmt->execute(['id' => $userId]);
  $user = $stmt->fetch();
  if (!$user || !password_verify($current_password, $user['password_hash'])) {
      $errors[] = "Ancien mot de passe incorrect.";
  }
  ```
  Politique de mot de passe identique à l’inscription
  (longueur ≥ 10, majuscule, minuscule, chiffre, caractère spécial) appliquée au nouveau mot de passe.
  Confirmation du nouveau mot de passe :

```php
if ($new_password !== $new_password_confirm) {
    $errors[] = "Les nouveaux mots de passe ne correspondent pas.";
}
```

Mise à jour sécurisée en base :

```php
$new_hash = password_hash($new_password, PASSWORD_DEFAULT);
$stmt = $pdo->prepare("UPDATE users SET password_hash = :hash WHERE id = :id");
$stmt->execute([
    'hash' => $new_hash,
    'id'   => $userId,
]);
```

Protection CSRF sur le formulaire grâce à csrf.php.
Un lien vers cette page est ajouté sur profile.php :

````html
<a href="change_password.php">Changer mon mot de passe</a> ```
````

### 12. Page de visualisation des logs (`logs_view.php`)

Accessible uniquement à l’admin (user_id = 1).  
Affiche le contenu de `logs/login.log` dans une interface simple pour
analyser les tentatives de connexion (IP, date/heure, succès/échec).
