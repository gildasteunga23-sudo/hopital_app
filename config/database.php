<?php
// =============================================
// CONFIGURATION BASE DE DONNÉES
// =============================================

define('DB_HOST', 'localhost');
define('DB_NAME', 'hospital_app');
define('DB_USER', 'root');
define('DB_PASS', '');

// Activation des erreurs pour le développement
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Démarrer la session
session_start();

// Connexion à la base de données
try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );
} catch(PDOException $e) {
    die("Erreur de connexion : " . $e->getMessage());
}

// Fonction pour vérifier si l'utilisateur est connecté
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// Fonction pour vérifier le rôle
function hasRole($role) {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === $role;
}

// Fonction pour rediriger si non connecté
function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: /hospital_app/login.php');
        exit;
    }
}

// Fonction pour rediriger si rôle incorrect
function requireRole($role) {
    requireLogin();
    if (!hasRole($role) && !hasRole('admin')) {
        die("Accès non autorisé. Vous devez être " . $role . " pour accéder à cette page.");
    }
}

// Fonction pour générer un numéro unique
function generateUniqueNumber($prefix) {
    global $pdo;
    $number = $prefix . date('Ymd') . '-' . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
    return $number;
}
?>