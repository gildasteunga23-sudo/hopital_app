<?php
require_once '../../includes/auth.php';
requireRole('infirmier');

global $pdo;

$consultation_id = $_GET['consultation_id'] ?? 0;

// Récupérer les informations de la consultation
$stmt = $pdo->prepare("
    SELECT c.*, p.first_name, p.last_name, p.unique_id, p.birth_date
    FROM consultations c
    JOIN patients p ON c.patient_id = p.id
    WHERE c.id = ?
");
$stmt->execute([$consultation_id]);
$consultation = $stmt->fetch();

if (!$consultation) {
    die("Consultation non trouvée");
}

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tension = $_POST['tension'] ?? '';
    $pouls = $_POST['pouls'] ?? null;
    $temperature = $_POST['temperature'] ?? null;
    $poids = $_POST['poids'] ?? null;
    $taille = $_POST['taille'] ?? null;
    $oxygen = $_POST['oxygen'] ?? null;
    $notes = $_POST['notes'] ?? '';
    
    try {
        $stmt = $pdo->prepare("
            INSERT INTO vital_signs (patient_id, taken_by, taken_by_role, tension, pouls, temperature, poids, taille, oxygen_saturation, notes)
            VALUES (?, ?, 'infirmier', ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $consultation['patient_id'],
            $_SESSION['user_id'],
            $tension,
            $pouls,
            $temperature,
            $poids,
            $taille,
            $oxygen,
            $notes
        ]);
        
        $success = "Constantes vitales enregistrées avec succès!";
        
    } catch (Exception $e) {
        $error = "Erreur: " . $e->getMessage();
    }
}

// Récupérer les dernières constantes
$last_vitals = $pdo->prepare("
    SELECT * FROM vital_signs 
    WHERE patient_id = ? 
    ORDER BY taken_at DESC LIMIT 5
");
$last_vitals->execute([$consultation['patient_id']]);
$last_vitals = $last_vitals->fetchAll();
?>
<?php include '../../includes/header.php'; ?>

<div class="row">
    <div class="col-md-6">
        <div class="card shadow">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0"><i class="fas fa-heartbeat"></i> Prise des constantes vitales</h5>
            </div>
            <div class="card-body">
                <div class="alert alert-info">
                    <strong>Patient:</strong> <?php echo htmlspecialchars($consultation['first_name'] . ' ' . $consultation['last_name']); ?><br>
                    <strong>ID:</strong> <?php echo htmlspecialchars($consultation['unique_id']); ?>
                </div>
                
                <?php if ($success): ?>
                    <div class="alert alert-success"><?php echo $success; ?></div>
                <?php endif; ?>
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <form method="POST" action="">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="tension" class="form-label">Tension artérielle (mmHg)</label>
                            <input type="text" class="form-control" id="tension" name="tension" placeholder="ex: 120/80">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="pouls" class="form-label">Pouls (bpm)</label>
                            <input type="number" class="form-control" id="pouls" name="pouls">
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="temperature" class="form-label">Température (°C)</label>
                            <input type="number" step="0.1" class="form-control" id="temperature" name="temperature">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="oxygen" class="form-label">Saturation O2 (%)</label>
                            <input type="number" class="form-control" id="oxygen" name="oxygen">
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="poids" class="form-label">Poids (kg)</label>
                            <input type="number" step="0.1" class="form-control" id="poids" name="poids">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="taille" class="form-label">Taille (cm)</label>
                            <input type="number" step="0.1" class="form-control" id="taille" name="taille">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="notes" class="form-label">Notes / Observations</label>
                        <textarea class="form-control" id="notes" name="notes" rows="3"></textarea>
                    </div>
                    
                    <div class="d-flex justify-content-between">
                        <a href="index.php" class="btn btn-secondary">
                            <i class="fas fa-arrow-left"></i> Retour
                        </a>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Enregistrer
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <div class="col-md-6">
        <div class="card shadow">
            <div class="card-header bg-info text-white">
                <h5 class="mb-0"><i class="fas fa-history"></i> Historique des constantes</h5>
            </div>
            <div class="card-body">
                <?php if(empty($last_vitals)): ?>
                    <p class="text-muted text-center">Aucun historique disponible</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>TA</th>
                                    <th>Pouls</th>
                                    <th>T°</th>
                                    <th>SpO2</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($last_vitals as $vital): ?>
                                <tr>
                                    <td><?php echo date('d/m/Y H:i', strtotime($vital['taken_at'])); ?></td>
                                    <td><?php echo $vital['tension'] ?? '-'; ?></td>
                                    <td><?php echo $vital['pouls'] ?? '-'; ?></td>
                                    <td><?php echo $vital['temperature'] ?? '-'; ?></td>
                                    <td><?php echo $vital['oxygen_saturation'] ?? '-'; ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>