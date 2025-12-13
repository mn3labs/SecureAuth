<?php
require_once __DIR__ . '/db.php';

$stmt = $pdo->query('SELECT COUNT(*) AS total_users FROM users');
$row = $stmt->fetch();

echo 'Connexion OK. Nombre d\'utilisateurs : ' . $row['total_users'];
