<?php
require_once '../../includes/auth.php';
requireRole('accueil');

global $pdo;

$patient_id = $_GET['patient_id'] ?? 0;
$patient = $pdo->prepare("SELECT * FROM patients WHERE id = ?");
$patient->execute([$patient_id]);
$patient = $patient->fetch();

if (!$patient) {
    die("Patient non trouvé");
}

// Récupérer les services actifs
$services = $pdo->query("SELECT * FROM services WHERE is_active = 1 ORDER BY name")->fetchAll();

$selected_services = $_POST['services'] ?? [];
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['generate_voucher'])) {
    if (empty($selected_services)) {
        $error = 'Veuillez sélectionner au moins un service';
    } else {
        try {
            $pdo->beginTransaction();
            
            // Générer un numéro de bon unique
            $voucher_number = 'BON' . date('Ymd') . '-' . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
            
            // Calculer le montant total
            $total = 0;
            $service_details = [];
            foreach ($services as $service) {
                if (in_array($service['id'], $selected_services)) {
                    $total += $service['price'];
                    $service_details[$service['id']] = $service;
                }
            }
            
            // Créer le bon de service
            $stmt = $pdo->prepare("INSERT INTO service_vouchers (voucher_number, patient_id, total_amount, status, created_by) 
                                   VALUES (?, ?, ?, 'pending', ?)");
            $stmt->execute([$voucher_number, $patient_id, $total, $_SESSION['user_id']]);
            $voucher_id = $pdo->lastInsertId();
            
            // Ajouter les lignes du bon
            foreach ($selected_services as $service_id) {
                $service = $service_details[$service_id];
                $stmt = $pdo->prepare("INSERT INTO voucher_items (voucher_id, service_id, price) VALUES (?, ?, ?)");
                $stmt->execute([$voucher_id, $service_id, $service['price']]);
            }
            
            // Créer la facture associée
            $invoice_number = 'FAC' . date('Ymd') . '-' . str_pad($voucher_id, 4, '0', STR_PAD_LEFT);
            $stmt = $pdo->prepare("INSERT INTO invoices (voucher_id, invoice_number, total_amount) VALUES (?, ?, ?)");
            $stmt->execute([$voucher_id, $invoice_number, $total]);
            
            $pdo->commit();
            
            $success = "Bon de service généré avec succès! Numéro: $voucher_number";
            $_SESSION['last_voucher'] = $voucher_id;
            
            // Rediriger vers l'impression
            header("Location: imprimer_bon.php?voucher_id=$voucher_id");
            exit;
            
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = "Erreur: " . $e->getMessage();
        }
    }
}
?>
<?php include '../../includes/header.php'; ?>

<div class="row">
    <div class="col-md-4">
        <div class="card shadow mb-4">
            <div class="card-header bg-info text-white">
                <h5 class="mb-0"><i class="fas fa-user"></i> Informations patient</h5>
            </div>
            <div class="card-body">
                <p><strong>ID:</strong> <?php echo htmlspecialchars($patient['unique_id']); ?></p>
                <p><strong>Nom:</strong> <?php echo htmlspecialchars($patient['first_name'] . ' ' . $patient['last_name']); ?></p>
                <p><strong>Téléphone:</strong> <?php echo htmlspecialchars($patient['phone'] ?? '-'); ?></p>
                <a href="index.php" class="btn btn-secondary btn-sm">
                    <i class="fas fa-search"></i> Changer de patient
                </a>
            </div>
        </div>
    </div>
    
    <div class="col-md-8">
        <div class="card shadow">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0"><i class="fas fa-receipt"></i> Générer un bon de service</h5>
            </div>
            <div class="card-body">
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <form method="POST" action="">
                    <div class="mb-3">
                        <label class="form-label"><strong>Sélectionner les services</strong></label>
                        <div class="row">
                            <?php foreach($services as $service): ?>
                                <div class="col-md-6 mb-2">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="services[]" 
                                               value="<?php echo $service['id']; ?>" id="service_<?php echo $service['id']; ?>">
                                        <label class="form-check-label" for="service_<?php echo $service['id']; ?>">
                                            <?php echo htmlspecialchars($service['name']); ?> - 
                                            <strong><?php echo number_format($service['price'], 0, ',', ' '); ?> FCFA</strong>
                                        </label>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i> Le patient pourra réduire sa sélection en caisse si nécessaire.
                    </div>
                    
                    <div class="d-flex justify-content-between">
                        <a href="index.php" class="btn btn-secondary">
                            <i class="fas fa-times"></i> Annuler
                        </a>
                        <button type="submit" name="generate_voucher" class="btn btn-primary">
                            <i class="fas fa-print"></i> Générer le bon de service
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>