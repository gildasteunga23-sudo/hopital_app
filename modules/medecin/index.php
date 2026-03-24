<?php
require_once '../../includes/auth.php';
requireRole('medecin');

global $pdo;

// Récupérer les patients en attente et en traitement pour ce médecin
$waiting = $pdo->prepare("
    SELECT c.*, p.first_name, p.last_name, p.unique_id, p.birth_date
    FROM consultations c
    JOIN patients p ON c.patient_id = p.id
    WHERE c.status = 'waiting'
    ORDER BY c.date_consultation ASC
");
$waiting->execute();
$waiting = $waiting->fetchAll();

$in_progress = $pdo->prepare("
    SELECT c.*, p.first_name, p.last_name, p.unique_id, p.birth_date
    FROM consultations c
    JOIN patients p ON c.patient_id = p.id
    WHERE c.status = 'in_progress' AND c.medecin_id = ?
    ORDER BY c.date_consultation ASC
");
$in_progress->execute([$_SESSION['user_id']]);
$in_progress = $in_progress->fetchAll();

// Récupérer les bons de service pour consultation générale
$vouchers = $pdo->prepare("
    SELECT v.*, p.first_name, p.last_name, p.unique_id
    FROM service_vouchers v
    JOIN patients p ON v.patient_id = p.id
    WHERE v.status = 'paid' 
    AND NOT EXISTS (SELECT 1 FROM consultations c WHERE c.voucher_id = v.id)
    ORDER BY v.created_at DESC
");
$vouchers->execute();
$vouchers = $vouchers->fetchAll();
?>
<?php include '../../includes/header.php'; ?>

<div class="row">
    <div class="col-md-4 mb-4">
        <div class="card shadow">
            <div class="card-header bg-warning text-white">
                <h5 class="mb-0"><i class="fas fa-hourglass-half"></i> En attente</h5>
                <span class="badge bg-light text-dark"><?php echo count($waiting); ?></span>
            </div>
            <div class="card-body">
                <?php if(empty($waiting)): ?>
                    <p class="text-muted text-center">Aucun patient en attente</p>
                <?php else: ?>
                    <div class="list-group">
                        <?php foreach($waiting as $patient): ?>
                            <div class="list-group-item">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="mb-0"><?php echo htmlspecialchars($patient['first_name'] . ' ' . $patient['last_name']); ?></h6>
                                        <small class="text-muted">ID: <?php echo $patient['unique_id']; ?></small>
                                    </div>
                                    <a href="consultation.php?id=<?php echo $patient['id']; ?>" class="btn btn-sm btn-primary">
                                        <i class="fas fa-stethoscope"></i> Prendre en charge
                                    </a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <div class="col-md-4 mb-4">
        <div class="card shadow">
            <div class="card-header bg-info text-white">
                <h5 class="mb-0"><i class="fas fa-user-md"></i> En traitement</h5>
                <span class="badge bg-light text-dark"><?php echo count($in_progress); ?></span>
            </div>
            <div class="card-body">
                <?php if(empty($in_progress)): ?>
                    <p class="text-muted text-center">Aucun patient en traitement</p>
                <?php else: ?>
                    <div class="list-group">
                        <?php foreach($in_progress as $patient): ?>
                            <div class="list-group-item">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="mb-0"><?php echo htmlspecialchars($patient['first_name'] . ' ' . $patient['last_name']); ?></h6>
                                        <small class="text-muted">Depuis: <?php echo date('H:i', strtotime($patient['date_consultation'])); ?></small>
                                    </div>
                                    <a href="consultation.php?id=<?php echo $patient['id']; ?>" class="btn btn-sm btn-success">
                                        <i class="fas fa-edit"></i> Continuer
                                    </a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <div class="col-md-4 mb-4">
        <div class="card shadow">
            <div class="card-header bg-success text-white">
                <h5 class="mb-0"><i class="fas fa-receipt"></i> Bons payés</h5>
            </div>
            <div class="card-body">
                <?php if(empty($vouchers)): ?>
                    <p class="text-muted text-center">Aucun bon payé en attente</p>
                <?php else: ?>
                    <div class="list-group">
                        <?php foreach($vouchers as $voucher): ?>
                            <div class="list-group-item">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="mb-0"><?php echo htmlspecialchars($voucher['first_name'] . ' ' . $voucher['last_name']); ?></h6>
                                        <small class="text-muted">Bon: <?php echo $voucher['voucher_number']; ?></small>
                                    </div>
                                    <a href="nouvelle_consultation.php?voucher_id=<?php echo $voucher['id']; ?>" class="btn btn-sm btn-primary">
                                        <i class="fas fa-plus"></i> Nouvelle consultation
                                    </a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>