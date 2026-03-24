<?php
require_once '../../includes/auth.php';
requireRole('medecin');

global $pdo;

$prescription_id = $_GET['id'] ?? 0;
$consultation_id = $_GET['consultation_id'] ?? 0;

// Récupérer la prescription
$stmt = $pdo->prepare("
    SELECT pr.*, c.patient_id, p.first_name, p.last_name
    FROM prescriptions pr
    JOIN consultations c ON pr.consultation_id = c.id
    JOIN patients p ON c.patient_id = p.id
    WHERE pr.id = ?
");
$stmt->execute([$prescription_id]);
$prescription = $stmt->fetch();

if (!$prescription) {
    die("Ordonnance non trouvée");
}

// Récupérer les médicaments déjà ajoutés
$items = $pdo->prepare("
    SELECT * FROM prescription_items 
    WHERE prescription_id = ?
    ORDER BY id
");
$items->execute([$prescription_id]);
$items = $items->fetchAll();

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $medication = $_POST['medication'] ?? '';
    $dosage = $_POST['dosage'] ?? '';
    $frequency = $_POST['frequency'] ?? '';
    $duration = $_POST['duration'] ?? '';
    $notes = $_POST['notes'] ?? '';
    
    if (empty($medication)) {
        $error = "Le nom du médicament est obligatoire";
    } else {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO prescription_items (prescription_id, medication_name, dosage, frequency, duration, notes)
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$prescription_id, $medication, $dosage, $frequency, $duration, $notes]);
            $success = "Médicament ajouté avec succès!";
            
            // Rafraîchir la liste
            $items = $pdo->prepare("SELECT * FROM prescription_items WHERE prescription_id = ?");
            $items->execute([$prescription_id]);
            $items = $items->fetchAll();
            
        } catch (Exception $e) {
            $error = "Erreur: " . $e->getMessage();
        }
    }
}
?>
<?php include '../../includes/header.php'; ?>

<div class="row">
    <div class="col-md-6">
        <div class="card shadow">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0"><i class="fas fa-prescription"></i> Ordonnance médicale</h5>
            </div>
            <div class="card-body">
                <div class="alert alert-info">
                    <strong>Patient:</strong> <?php echo htmlspecialchars($prescription['first_name'] . ' ' . $prescription['last_name']); ?>
                </div>
                
                <?php if ($success): ?>
                    <div class="alert alert-success"><?php echo $success; ?></div>
                <?php endif; ?>
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <form method="POST" action="">
                    <div class="mb-3">
                        <label for="medication" class="form-label">Médicament *</label>
                        <input type="text" class="form-control" id="medication" name="medication" required>
                    </div>
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label for="dosage" class="form-label">Dosage</label>
                            <input type="text" class="form-control" id="dosage" name="dosage" placeholder="ex: 500mg">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="frequency" class="form-label">Fréquence</label>
                            <input type="text" class="form-control" id="frequency" name="frequency" placeholder="ex: 2x/jour">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="duration" class="form-label">Durée</label>
                            <input type="text" class="form-control" id="duration" name="duration" placeholder="ex: 7 jours">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="notes" class="form-label">Notes / Instructions</label>
                        <textarea class="form-control" id="notes" name="notes" rows="2"></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Ajouter le médicament
                    </button>
                </form>
            </div>
        </div>
    </div>
    
    <div class="col-md-6">
        <div class="card shadow">
            <div class="card-header bg-success text-white">
                <h5 class="mb-0"><i class="fas fa-list"></i> Liste des médicaments</h5>
            </div>
            <div class="card-body">
                <?php if(empty($items)): ?>
                    <p class="text-muted text-center">Aucun médicament ajouté pour le moment</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>Médicament</th>
                                    <th>Dosage</th>
                                    <th>Fréquence</th>
                                    <th>Durée</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($items as $item): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($item['medication_name']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($item['dosage'] ?? '-'); ?></td>
                                    <td><?php echo htmlspecialchars($item['frequency'] ?? '-'); ?></td>
                                    <td><?php echo htmlspecialchars($item['duration'] ?? '-'); ?></td>
                                </tr>
                                <?php if($item['notes']): ?>
                                <tr class="table-light">
                                    <td colspan="4"><small class="text-muted">Note: <?php echo htmlspecialchars($item['notes']); ?></small></td>
                                </tr>
                                <?php endif; ?>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
                
                <hr>
                <div class="d-flex justify-content-between">
                    <a href="consultation.php?id=<?php echo $consultation_id; ?>" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Retour consultation
                    </a>
                    <button onclick="window.print()" class="btn btn-info">
                        <i class="fas fa-print"></i> Imprimer ordonnance
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>