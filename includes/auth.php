<?php
// =============================================
// FICHIER D'AUTHENTIFICATION
// =============================================

require_once __DIR__ . '/../config/database.php';

// Vérifier si l'utilisateur est connecté
function isAuthenticated() {
    return isset($_SESSION['user_id']);
}

// Vérifier le rôle
function checkRole($allowedRoles) {
    if (!isAuthenticated()) {
        return false;
    }
    
    if (is_array($allowedRoles)) {
        return in_array($_SESSION['user_role'], $allowedRoles);
    }
    
    return $_SESSION['user_role'] === $allowedRoles;
}

// Authentifier l'utilisateur
function authenticateUser($username, $password) {
    global $pdo;
    
    $stmt = $pdo->prepare("SELECT * FROM users WHERE (username = ? OR email = ?) AND is_active = 1");
    $stmt->execute([$username, $username]);
    $user = $stmt->fetch();
    
    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['full_name'];
        $_SESSION['user_username'] = $user['username'];
        $_SESSION['user_role'] = $user['role'];
        $_SESSION['user_email'] = $user['email'];
        return true;
    }
    
    return false;
}

// Déconnecter l'utilisateur
function logoutUser() {
    session_destroy();
    return true;
}

// Rediriger si non connecté
function redirectIfNotAuthenticated($redirectUrl = '/hospital_app/login.php') {
    if (!isAuthenticated()) {
        header("Location: $redirectUrl");
        exit;
    }
}

// Rediriger si rôle non autorisé
function redirectIfNotRole($allowedRoles, $redirectUrl = '/hospital_app/dashboard.php') {
    redirectIfNotAuthenticated();
    
    if (!checkRole($allowedRoles)) {
        header("Location: $redirectUrl");
        exit;
    }
}
?>