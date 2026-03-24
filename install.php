<?php
// install.php - Hachage des mots de passe
require_once 'config/database.php';

echo "<!DOCTYPE html>
<html lang='fr'>
<head>
    <meta charset='UTF-8'>
    <title>Installation - Hôpital</title>
    <link href='https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css' rel='stylesheet'>
</head>
<body>
<div class='container mt-5'>
    <div class='card shadow'>
        <div class='card-header bg-primary text-white'>
            <h4>🔧 Installation de l'application</h4>
        </div>
        <div class='card-body'>";

try {
    // Récupérer tous les utilisateurs
    $stmt = $pdo->query("SELECT id, username, password FROM users");
    $users = $stmt->fetchAll();
    
    if (count($users) == 0) {
        echo "<div class='alert alert-danger'>❌ Aucun utilisateur trouvé. Importe d'abord database.sql</div>";
    } else {
        $updated = 0;
        $already = 0;
        
        foreach ($users as $user) {
            // Vérifier si le mot de passe est déjà haché
            if (strlen($user['password']) == 60 && substr($user['password'], 0, 3) === '$2y') {
                echo "<div class='alert alert-info'>⏭️ Déjà haché: <strong>" . $user['username'] . "</strong></div>";
                $already++;
            } else {
                // Hacher le mot de passe
                $hashed = password_hash($user['password'], PASSWORD_DEFAULT);
                
                // Mettre à jour
                $update = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
                $update->execute([$hashed, $user['id']]);
                $updated++;
                
                echo "<div class='alert alert-success'>✅ Haché: <strong>" . $user['username'] . "</strong> (password123)</div>";
            }
        }
        
        echo "<hr>";
        echo "<div class='alert alert-success'>";
        echo "<strong>✅ Installation terminée!</strong><br>";
        echo "$updated utilisateur(s) haché(s), $already déjà haché(s).";
        echo "</div>";
        
        echo "<h5>🔐 Comptes de test:</h5>";
        echo "<ul>";
        echo "<li><strong>accueil1</strong> / password123</li>";
        echo "<li><strong>caisse1</strong> / password123</li>";
        echo "<li><strong>infirmier1</strong> / password123</li>";
        echo "<li><strong>medecin1</strong> / password123</li>";
        echo "<li><strong>admin1</strong> / password123</li>";
        echo "</ul>";
        
        echo "<a href='login.php' class='btn btn-primary'>🔑 Se connecter</a>";
        echo " <a href='dashboard.php' class='btn btn-secondary'>📊 Tableau de bord</a>";
    }
    
} catch (PDOException $e) {
    echo "<div class='alert alert-danger'>❌ Erreur: " . $e->getMessage() . "</div>";
}

echo "
        </div>
    </div>
</div>
</body>
</html>";
?>