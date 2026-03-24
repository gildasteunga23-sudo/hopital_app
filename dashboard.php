<?php
require_once 'includes/auth.php';
redirectIfNotAuthenticated();

$user_role = $_SESSION['user_role'];
$user_name = $_SESSION['user_name'];
?>
<?php include 'includes/header.php'; ?>

<div class="row">
    <div class="col-12">
        <div class="card shadow mb-4">
            <div class="card-header bg-primary text-white">
                <h4 class="mb-0"><i class="fas fa-tachometer-alt"></i> Tableau de bord</h4>
            </div>
            <div class="card-body">
                <h3>Bonjour, <?php echo htmlspecialchars($user_name); ?> !</h3>
                <p class="text-muted">Rôle : <?php echo ucfirst($user_role); ?></p>
                <p>Bienvenue dans le système de gestion des consultations de l'hôpital.</p>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <?php if ($user_role == 'accueil' || $user_role == 'admin'): ?>
    <div class="col-md-3 mb-4">
        <div class="card text-white bg-info shadow">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h5 class="card-title">Accueil</h5>
                        <p class="card-text">Gestion des patients et bons de service</p>
                        <a href="/hospital_app/modules/accueil/" class="btn btn-light btn-sm">Accéder</a>
                    </div>
                    <i class="fas fa-door-open fa-3x opacity-50"></i>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
    
    <?php if ($user_role == 'caisse' || $user_role == 'admin'): ?>
    <div class="col-md-3 mb-4">
        <div class="card text-white bg-success shadow">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h5 class="card-title">Caisse</h5>
                        <p class="card-text">Validation des paiements et factures</p>
                        <a href="/hospital_app/modules/caisse/" class="btn btn-light btn-sm">Accéder</a>
                    </div>
                    <i class="fas fa-cash-register fa-3x opacity-50"></i>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
    
    <?php if ($user_role == 'infirmier' || $user_role == 'admin'): ?>
    <div class="col-md-3 mb-4">
        <div class="card text-white bg-warning shadow">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h5 class="card-title">Infirmier</h5>
                        <p class="card-text">Constantes vitales et protocoles de soins</p>
                        <a href="/hospital_app/modules/infirmier/" class="btn btn-light btn-sm">Accéder</a>
                    </div>
                    <i class="fas fa-heartbeat fa-3x opacity-50"></i>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
    
    <?php if ($user_role == 'medecin' || $user_role == 'admin'): ?>
    <div class="col-md-3 mb-4">
        <div class="card text-white bg-danger shadow">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h5 class="card-title">Médecin</h5>
                        <p class="card-text">Consultations, ordonnances et examens</p>
                        <a href="/hospital_app/modules/medecin/" class="btn btn-light btn-sm">Accéder</a>
                    </div>
                    <i class="fas fa-stethoscope fa-3x opacity-50"></i>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>