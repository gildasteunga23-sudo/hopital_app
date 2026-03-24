<?php
require_once '../../includes/auth.php';
requireRole('infirmier');

global $pdo;

$protocol_id = $_GET['id'] ?? 0;

$stmt = $pdo->prepare("
    SELECT cp.*, p.first_name, p.last_name, p.unique_id, c.id as consultation_id
    FROM care_protocols cp
    JOIN consultations c ON cp.consultation_id = c.id
    JOIN patients p ON c.patient_id = p.id
    WHERE cp.id = ?
");
$stmt->execute([$protocol_id]);
$protocol = $stmt->fetch();

if (!$protocol) {
    die("Protocole non trouvé");
}

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $status = $_POST['status'] ?? '';
    $notes = $_POST['notes'] ?? '';
    
    try {
        $stmt = $pdo->prepare("
            UPDATE care_protocols 
            SET status = ?, validated_by_infirmier = ?, validated_at = NOW()
            WHERE id = ?
        ");
        $stmt->execute([$status, $_SESSION['user_id'], $protocol_id]);
        
        $success = "Protocole de soins mis à jour avec succès!";
        
        // Rediriger après 2 secondes
        header("refresh:2;url=index.php");
        
    } catch (Exception $e) {
        $error = "Erreur: " . $e->getMessage();
    }
}
?>
<?php include '../../includes/header.php'; ?>

<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card shadow">
            <div class="card-header bg-success text-white">
                <h5 class="mb-0"><i class="fas fa-notes-medical"></i> Protocole de soins</h5>
            </div>
            <div class="card-body">
                <?php if ($success): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle"></i> <?php echo $success; ?>
                        <br><a href="index.php" class="btn btn-sm btn-primary mt-2">Retour</a>
                    </div>
                <?php else: ?>
                    
                    <div class="alert alert-info">
                        <strong>Patient:</strong> <?php echo htmlspecialchars($protocol['first_name'] . ' ' . $protocol['last_name']); ?><br>
                        <strong>ID Patient:</strong> <?php echo htmlspecialchars($protocol['unique_id']); ?>
                    </div>
                    
                    <div class="card mb-3">
                        <div class="card-body">
                            <h6>Description du protocole:</h6>
                            <p><?php echo nl2br(htmlspecialchars($protocol['description'])); ?></p>
                        </div>
                    </div>
                    
                    <form method="POST" action="">
                        <div class="mb-3">
                            <label class="form-label">Statut du protocole</label>
                            <select name="status" class="form-select" required>
                                <option value="completed" <?php echo $protocol['status'] == 'completed' ? 'selected' : ''; ?>>
                                    <i class="fas fa-check"></i> Terminé
                                </option>
                                <option value="in_progress" <?php echo $protocol['status'] == 'in_progress' ? 'selected' : ''; ?>>
                                    <i class="fas fa-spinner"></i> En cours
                                </option>
                                <option value="pending" <?php echo $protocol['status'] == 'pending' ? 'selected' : ''; ?>>
                                    <i class="fas fa-clock"></i> En attente
                                </option>
                            </select>
                        </div>
                        
                        <div class="d-flex justify-content-between">
                            <a href="index.php" class="btn btn-secondary">
                                <i class="fas fa-arrow-left"></i> Retour
                            </a>
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Valider
                            </button>
                        </div>
                    </form>
                    
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>