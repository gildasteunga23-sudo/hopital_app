<?php
require_once '../../includes/auth.php';
requireRole('medecin');

global $pdo;

$consultation_id = $_GET['id'] ?? 0;

// Récupérer la consultation
$stmt = $pdo->prepare("
    SELECT c.*, p.first_name, p.last_name, p.unique_id, p.birth_date, p.phone
    FROM consultations c
    JOIN patients p ON c.patient_id = p.id
    WHERE c.id = ?
");
$stmt->execute([$consultation_id]);
$consultation = $stmt->fetch();

if (!$consultation) {
    die("Consultation non trouvée");
}

// Si la consultation est en attente, la passer en cours
if ($consultation['status'] == 'waiting') {
    $stmt = $pdo->prepare("UPDATE consultations SET status = 'in_progress', medecin_id = ? WHERE id = ?");
    $stmt->execute([$_SESSION['user_id'], $consultation_id]);
    $consultation['status'] = 'in_progress';
}

// Récupérer les constantes vitales récentes
$vitals = $pdo->prepare("
    SELECT * FROM vital_signs 
    WHERE patient_id = ? 
    ORDER BY taken_at DESC LIMIT 1
");
$vitals->execute([$consultation['patient_id']]);
$vitals = $vitals->fetch();

// Récupérer les ordonnances existantes
$prescriptions = $pdo->prepare("
    SELECT p.*, pr.created_at 
    FROM prescriptions pr
    JOIN consultations c ON pr.consultation_id = c.id
    WHERE c.patient_id = ?
    ORDER BY pr.created_at DESC LIMIT 5
");
$prescriptions->execute([$consultation['patient_id']]);
$prescriptions = $prescriptions->fetchAll();

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $motif = $_POST['motif'] ?? '';
    $diagnostique = $_POST['diagnostique'] ?? '';
    $action = $_POST['action'] ?? '';
    
    try {
        if ($action == 'save') {
            // Sauvegarder la consultation
            $stmt = $pdo->prepare("
                UPDATE consultations 
                SET motif = ?, diagnostique = ?, status = 'completed'
                WHERE id = ?
            ");
            $stmt->execute([$motif, $diagnostique, $consultation_id]);
            $success = "Consultation enregistrée avec succès!";
            
        } elseif ($action == 'prescription') {
            // Créer une ordonnance
            $stmt = $pdo->prepare("
                INSERT INTO prescriptions (consultation_id, created_by)
                VALUES (?, ?)
            ");
            $stmt->execute([$consultation_id, $_SESSION['user_id']]);
            $prescription_id = $pdo->lastInsertId();
            
            // Rediriger vers la page d'ajout de médicaments
            header("Location: ordonnance.php?id=$prescription_id&consultation_id=$consultation_id");
            exit;
            
        } elseif ($action == 'exam') {
            // Ajouter un examen
            $type_examen = $_POST['type_examen'] ?? '';
            $instructions = $_POST['instructions'] ?? '';
            
            $stmt = $pdo->prepare("
                INSERT INTO examinations (consultation_id, type_examen, instructions)
                VALUES (?, ?, ?)
            ");
            $stmt->execute([$consultation_id, $type_examen, $instructions]);
            $success = "Examen ajouté avec succès!";
            
        } elseif ($action == 'protocol') {
            // Ajouter un protocole de soins
            $protocol_desc = $_POST['protocol_desc'] ?? '';
            
            $stmt = $pdo->prepare("
                INSERT INTO care_protocols (consultation_id, description, created_by)
                VALUES (?, ?, ?)
            ");
            $stmt->execute([$consultation_id, $protocol_desc, $_SESSION['user_id']]);
            $success = "Protocole de soins ajouté avec succès!";
        }
        
        // Rafraîchir les données
        $stmt = $pdo->prepare("SELECT * FROM consultations WHERE id = ?");
        $stmt->execute([$consultation_id]);
        $consultation = $stmt->fetch();
        
    } catch (Exception $e) {
        $error = "Erreur: " . $e->getMessage();
    }
}
?>
<?php include '../../includes/header.php'; ?>

<div class="row">
    <div class="col-md-4">
        <div class="card shadow mb-4">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0"><i class="fas fa-user"></i> Patient</h5>
            </div>
            <div class="card-body">
                <h4><?php echo htmlspecialchars($consultation['first_name'] . ' ' . $consultation['last_name']); ?></h4>
                <p class="text-muted">ID: <?php echo $consultation['unique_id']; ?></p>
                <p><strong>Date naissance:</strong> <?php echo $consultation['birth_date'] ?? 'Non renseignée'; ?></p>
                <p><strong>Téléphone:</strong> <?php echo $consultation['phone'] ?? 'Non renseigné'; ?></p>
            </div>
        </div>
        
        <?php if($vitals): ?>
        <div class="card shadow mb-4">
            <div class="card-header bg-info text-white">
                <h5 class="mb-0"><i class="fas fa-heartbeat"></i> Constantes vitales</h5>
            </div>
            <div class="card-body">
                <div class="row text-center">
                    <div class="col-6 mb-2">
                        <small class="text-muted">TA</small>
                        <h6><?php echo $vitals['tension'] ?? '-'; ?></h6>
                    </div>
                    <div class="col-6 mb-2">
                        <small class="text-muted">Pouls</small>
                        <h6><?php echo $vitals['pouls'] ?? '-'; ?> bpm</h6>
                    </div>
                    <div class="col-6 mb-2">
                        <small class="text-muted">Température</small>
                        <h6><?php echo $vitals['temperature'] ?? '-'; ?> °C</h6>
                    </div>
                    <div class="col-6 mb-2">
                        <small class="text-muted">SpO2</small>
                        <h6><?php echo $vitals['oxygen_saturation'] ?? '-'; ?> %</h6>
                    </div>
                </div>
                <small class="text-muted">Prise le: <?php echo date('d/m/Y H:i', strtotime($vitals['taken_at'])); ?></small>
            </div>
        </div>
        <?php endif; ?>
    </div>
    
    <div class="col-md-8">
        <div class="card shadow">
            <div class="card-header bg-success text-white">
                <h5 class="mb-0"><i class="fas fa-stethoscope"></i> Consultation médicale</h5>
            </div>
            <div class="card-body">
                <?php if ($success): ?>
                    <div class="alert alert-success"><?php echo $success; ?></div>
                <?php endif; ?>
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <form method="POST" action="">
                    <div class="mb-3">
                        <label for="motif" class="form-label">Motif de la consultation</label>
                        <textarea class="form-control" id="motif" name="motif" rows="3"><?php echo htmlspecialchars($consultation['motif'] ?? ''); ?></textarea>
                    </div>
                    <div class="mb-3">
                        <label for="diagnostique" class="form-label">Diagnostique</label>
                        <textarea class="form-control" id="diagnostique" name="diagnostique" rows="3"><?php echo htmlspecialchars($consultation['diagnostique'] ?? ''); ?></textarea>
                    </div>
                    
                    <div class="d-flex justify-content-between mb-4">
                        <button type="submit" name="action" value="save" class="btn btn-primary">
                            <i class="fas fa-save"></i> Enregistrer consultation
                        </button>
                        <a href="index.php" class="btn btn-secondary">
                            <i class="fas fa-arrow-left"></i> Retour
                        </a>
                    </div>
                </form>
                
                <hr>
                
                <div class="row">
                    <div class="col-md-4 mb-2">
                        <form method="POST" action="">
                            <button type="submit" name="action" value="prescription" class="btn btn-outline-primary w-100">
                                <i class="fas fa-prescription"></i> Ordonnance
                            </button>
                        </form>
                    </div>
                    <div class="col-md-4 mb-2">
                        <button type="button" class="btn btn-outline-info w-100" data-bs-toggle="modal" data-bs-target="#examModal">
                            <i class="fas fa-microscope"></i> Demander examen
                        </button>
                    </div>
                    <div class="col-md-4 mb-2">
                        <button type="button" class="btn btn-outline-success w-100" data-bs-toggle="modal" data-bs-target="#protocolModal">
                            <i class="fas fa-hand-holding-heart"></i> Protocole de soins
                        </button>
                    </div>
                </div>
            </div>
        </div>
        
        <?php if(!empty($prescriptions)): ?>
        <div class="card shadow mt-4">
            <div class="card-header bg-secondary text-white">
                <h5 class="mb-0"><i class="fas fa-prescription-bottle"></i> Historique des ordonnances</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead>
                            <tr><th>Date</th><th>Action</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach($prescriptions as $presc): ?>
                            <tr>
                                <td><?php echo date('d/m/Y H:i', strtotime($presc['created_at'])); ?></td>
                                <td>
                                    <a href="ordonnance.php?id=<?php echo $presc['id']; ?>&consultation_id=<?php echo $consultation_id; ?>" class="btn btn-sm btn-info">
                                        Voir détail
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Modal Examen -->
<div class="modal fade" id="examModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="">
                <div class="modal-header bg-info text-white">
                    <h5 class="modal-title">Demander un examen</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="action" value="exam">
                    <div class="mb-3">
                        <label for="type_examen" class="form-label">Type d'examen</label>
                        <input type="text" class="form-control" id="type_examen" name="type_examen" required>
                    </div>
                    <div class="mb-3">
                        <label for="instructions" class="form-label">Instructions / Préparation</label>
                        <textarea class="form-control" id="instructions" name="instructions" rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-info">Ajouter l'examen</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Protocole de soins -->
<div class="modal fade" id="protocolModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="">
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title">Protocole de soins</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="action" value="protocol">
                    <div class="mb-3">
                        <label for="protocol_desc" class="form-label">Description du protocole</label>
                        <textarea class="form-control" id="protocol_desc" name="protocol_desc" rows="4" required></textarea>
                        <small class="text-muted">Ce protocole sera visible par l'infirmier qui devra l'exécuter</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-success">Ajouter le protocole</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>