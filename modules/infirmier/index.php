<?php
require_once '../../includes/auth.php';
requireRole('infirmier');

global $pdo;

// Récupérer les patients en attente de consultation
$waiting_patients = $pdo->query("
    SELECT c.*, p.first_name, p.last_name, p.unique_id, p.birth_date
    FROM consultations c
    JOIN patients p ON c.patient_id = p.id
    WHERE c.status = 'waiting'
    ORDER BY c.date_consultation ASC
")->fetchAll();

// Récupérer les patients en traitement
$in_progress = $pdo->query("
    SELECT c.*, p.first_name, p.last_name, p.unique_id, u.full_name as medecin_name
    FROM consultations c
    JOIN patients p ON c.patient_id = p.id
    JOIN users u ON c.medecin_id = u.id
    WHERE c.status = 'in_progress'
    ORDER BY c.date_consultation ASC
")->fetchAll();

// Récupérer les protocoles de soins à effectuer
$protocols = $pdo->query("
    SELECT cp.*, p.first_name, p.last_name, p.unique_id, c.id as consultation_id
    FROM care_protocols cp
    JOIN consultations c ON cp.consultation_id = c.id
    JOIN patients p ON c.patient_id = p.id
    WHERE cp.status IN ('pending', 'in_progress')
    ORDER BY cp.created_at ASC
")->fetchAll();
?>
<?php include '../../includes/header.php'; ?>

<div class="row">
    <div class="col-md-6 mb-4">
        <div class="card shadow">
            <div class="card-header bg-warning text-white">
                <h5 class="mb-0"><i class="fas fa-clock"></i> Salle d'attente</h5>
            </div>
            <div class="card-body">
                <?php if(empty($waiting_patients)): ?>
                    <p class="text-muted text-center">Aucun patient en attente</p>
                <?php else: ?>
                    <div class="list-group">
                        <?php foreach($waiting_patients as $patient): ?>
                            <div class="list-group-item">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="mb-0"><?php echo htmlspecialchars($patient['first_name'] . ' ' . $patient['last_name']); ?></h6>
                                        <small class="text-muted">ID: <?php echo htmlspecialchars($patient['unique_id']); ?></small>
                                    </div>
                                    <a href="constantes.php?consultation_id=<?php echo $patient['id']; ?>" class="btn btn-sm btn-primary">
                                        <i class="fas fa-heartbeat"></i> Prendre constantes
                                    </a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <div class="col-md-6 mb-4">
        <div class="card shadow">
            <div class="card-header bg-info text-white">
                <h5 class="mb-0"><i class="fas fa-stethoscope"></i> Patients en traitement</h5>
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
                                        <small class="text-muted">
                                            Médecin: <?php echo htmlspecialchars($patient['medecin_name']); ?>
                                        </small>
                                    </div>
                                    <a href="constantes.php?consultation_id=<?php echo $patient['id']; ?>" class="btn btn-sm btn-outline-primary">
                                        <i class="fas fa-heartbeat"></i> Constantes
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

<div class="row">
    <div class="col-12">
        <div class="card shadow">
            <div class="card-header bg-success text-white">
                <h5 class="mb-0"><i class="fas fa-notes-medical"></i> Protocoles de soins à effectuer</h5>
            </div>
            <div class="card-body">
                <?php if(empty($protocols)): ?>
                    <p class="text-muted text-center">Aucun protocole de soins en attente</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Patient</th>
                                    <th>Protocole</th>
                                    <th>Statut</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($protocols as $protocol): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($protocol['first_name'] . ' ' . $protocol['last_name']); ?></td>
                                        <td><?php echo htmlspecialchars($protocol['description']); ?></td>
                                        <td>
                                            <?php if($protocol['status'] == 'pending'): ?>
                                                <span class="badge bg-warning">En attente</span>
                                            <?php else: ?>
                                                <span class="badge bg-info">En cours</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <a href="protocoles.php?id=<?php echo $protocol['id']; ?>" class="btn btn-sm btn-success">
                                                <i class="fas fa-check-circle"></i> Valider
                                            </a>
                                        </td>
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