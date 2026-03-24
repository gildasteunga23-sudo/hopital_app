<?php
require_once '../../includes/auth.php';
requireRole('accueil');

global $pdo;

// Récupérer les services actifs
$services = $pdo->query("SELECT * FROM services WHERE is_active = 1 ORDER BY name")->fetchAll();

// Récupérer les patients récents
$patients = $pdo->query("SELECT * FROM patients ORDER BY created_at DESC LIMIT 10")->fetchAll();
?>
<?php include '../../includes/header.php'; ?>

<div class="row">
    <div class="col-md-4">
        <div class="card shadow mb-4">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0"><i class="fas fa-search"></i> Rechercher un patient</h5>
            </div>
            <div class="card-body">
                <form method="GET" action="rechercher_patient.php" class="search-box">
                    <div class="input-group">
                        <input type="text" name="search" class="form-control" placeholder="Nom, prénom ou téléphone...">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-search"></i>
                        </button>
                    </div>
                </form>
                <hr>
                <a href="creer_patient.php" class="btn btn-success w-100">
                    <i class="fas fa-user-plus"></i> Nouveau patient
                </a>
            </div>
        </div>
        
        <div class="card shadow">
            <div class="card-header bg-info text-white">
                <h5 class="mb-0"><i class="fas fa-concierge-bell"></i> Services disponibles</h5>
            </div>
            <div class="card-body">
                <div class="list-group">
                    <?php foreach($services as $service): ?>
                        <div class="list-group-item d-flex justify-content-between align-items-center">
                            <?php echo htmlspecialchars($service['name']); ?>
                            <span class="badge bg-primary rounded-pill">
                                <?php echo number_format($service['price'], 0, ',', ' '); ?> FCFA
                            </span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-8">
        <div class="card shadow">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0"><i class="fas fa-users"></i> Patients récents</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>ID Unique</th>
                                <th>Nom complet</th>
                                <th>Téléphone</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($patients as $patient): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($patient['unique_id']); ?></td>
                                <td><?php echo htmlspecialchars($patient['first_name'] . ' ' . $patient['last_name']); ?></td>
                                <td><?php echo htmlspecialchars($patient['phone'] ?? '-'); ?></td>
                                <td>
                                    <a href="generer_bon.php?patient_id=<?php echo $patient['id']; ?>" class="btn btn-sm btn-primary">
                                        <i class="fas fa-receipt"></i> Bon de service
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>