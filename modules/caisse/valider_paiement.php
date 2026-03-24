<?php
require_once '../../includes/auth.php';
requireRole('caisse');

global $pdo;

$invoice_id = $_GET['id'] ?? 0;
$step = $_GET['step'] ?? 1;

// Récupérer les informations de la facture
$stmt = $pdo->prepare("
    SELECT i.*, v.voucher_number, v.total_amount, p.first_name, p.last_name, p.unique_id
    FROM invoices i
    JOIN service_vouchers v ON i.voucher_id = v.id
    JOIN patients p ON v.patient_id = p.id
    WHERE i.id = ?
");
$stmt->execute([$invoice_id]);
$invoice = $stmt->fetch();

if (!$invoice) {
    die("Facture non trouvée");
}

$remaining = $invoice['total_amount'] - $invoice['paid_amount'];
$message = '';
$error = '';

// Traitement du paiement
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $amount = floatval($_POST['amount'] ?? 0);
    $step = $_POST['step'];
    
    if ($amount <= 0 || $amount > $remaining) {
        $error = "Montant invalide. Maximum: " . number_format($remaining, 0, ',', ' ');
    } else {
        try {
            $pdo->beginTransaction();
            
            // Mettre à jour le montant payé
            $new_paid = $invoice['paid_amount'] + $amount;
            $new_status = $new_paid >= $invoice['total_amount'] ? 'paid' : 'partial';
            
            // Mettre à jour les étapes de validation
            $validation_step = "validation_step" . $step;
            $stmt = $pdo->prepare("
                UPDATE invoices 
                SET paid_amount = ?, payment_status = ?, $validation_step = 1, paid_by = ?, paid_at = NOW()
                WHERE id = ?
            ");
            $stmt->execute([$new_paid, $new_status, $_SESSION['user_id'], $invoice_id]);
            
            // Si c'est la dernière étape, mettre à jour le statut du bon
            if ($step == 3 && $new_paid >= $invoice['total_amount']) {
                $stmt = $pdo->prepare("UPDATE service_vouchers SET status = 'paid' WHERE id = ?");
                $stmt->execute([$invoice['voucher_id']]);
            }
            
            $pdo->commit();
            
            if ($step < 3) {
                // Passer à l'étape suivante
                header("Location: valider_paiement.php?id=$invoice_id&step=" . ($step + 1));
                exit;
            } else {
                $message = "Paiement validé avec succès en 3 étapes!";
            }
            
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = "Erreur: " . $e->getMessage();
        }
    }
}

// Vérifier les étapes déjà validées
$steps_status = [
    1 => $invoice['validation_step1'],
    2 => $invoice['validation_step2'],
    3 => $invoice['validation_step3']
];
?>
<?php include '../../includes/header.php'; ?>

<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card shadow">
            <div class="card-header bg-success text-white">
                <h5 class="mb-0"><i class="fas fa-cash-register"></i> Validation du paiement - Étape <?php echo $step; ?>/3</h5>
            </div>
            <div class="card-body">
                <?php if ($message): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle"></i> <?php echo $message; ?>
                        <br><a href="index.php" class="btn btn-sm btn-primary mt-2">Retour à la liste</a>
                    </div>
                <?php else: ?>
                    
                    <?php if ($error): ?>
                        <div class="alert alert-danger"><?php echo $error; ?></div>
                    <?php endif; ?>
                    
                    <!-- Indicateur des étapes -->
                    <div class="mb-4">
                        <div class="d-flex justify-content-between">
                            <?php for($i = 1; $i <= 3; $i++): ?>
                                <div class="text-center" style="flex:1">
                                    <div class="rounded-circle bg-<?php 
                                        echo $steps_status[$i] ? 'success' : ($i < $step ? 'secondary' : ($i == $step ? 'primary' : 'light'));
                                    ?> text-white d-inline-flex justify-content-center align-items-center mb-2" 
                                         style="width: 40px; height: 40px;">
                                        <?php echo $i; ?>
                                    </div>
                                    <div class="small">
                                        Étape <?php echo $i; ?>
                                        <?php if($steps_status[$i]): ?>
                                            <i class="fas fa-check-circle text-success"></i>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endfor; ?>
                        </div>
                        <div class="progress mt-2">
                            <div class="progress-bar bg-success" style="width: <?php echo ($step-1)*33.33; ?>%"></div>
                        </div>
                    </div>
                    
                    <div class="alert alert-info">
                        <h6>Informations de la facture</h6>
                        <p class="mb-0">
                            <strong>Patient:</strong> <?php echo htmlspecialchars($invoice['first_name'] . ' ' . $invoice['last_name']); ?><br>
                            <strong>N° Bon:</strong> <?php echo htmlspecialchars($invoice['voucher_number']); ?><br>
                            <strong>Montant total:</strong> <?php echo number_format($invoice['total_amount'], 0, ',', ' '); ?> FCFA<br>
                            <strong>Déjà payé:</strong> <?php echo number_format($invoice['paid_amount'], 0, ',', ' '); ?> FCFA<br>
                            <strong class="text-danger">Reste à payer:</strong> <?php echo number_format($remaining, 0, ',', ' '); ?> FCFA
                        </p>
                    </div>
                    
                    <form method="POST" action="" onsubmit="return confirm('Confirmez-vous cette validation d\'étape ?')">
                        <input type="hidden" name="step" value="<?php echo $step; ?>">
                        
                        <?php if ($step <= 3): ?>
                            <div class="mb-3">
                                <label for="amount" class="form-label">Montant à payer pour cette étape</label>
                                <div class="input-group">
                                    <span class="input-group-text">FCFA</span>
                                    <input type="number" class="form-control" id="amount" name="amount" 
                                           value="<?php echo min($remaining, 5000); ?>" step="100" required>
                                </div>
                                <small class="text-muted">Montant maximum: <?php echo number_format($remaining, 0, ',', ' '); ?> FCFA</small>
                            </div>
                            
                            <div class="d-flex justify-content-between">
                                <a href="index.php" class="btn btn-secondary">
                                    <i class="fas fa-times"></i> Annuler
                                </a>
                                <button type="submit" class="btn btn-success">
                                    <i class="fas fa-check-circle"></i> 
                                    <?php echo $step < 3 ? 'Valider cette étape et continuer' : 'Finaliser le paiement'; ?>
                                </button>
                            </div>
                        <?php endif; ?>
                    </form>
                    
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>