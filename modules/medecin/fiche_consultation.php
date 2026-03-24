<?php
require_once '../../includes/auth.php';
requireRole('medecin');

global $pdo;

$consultation_id = $_GET['id'] ?? 0;

// Récupérer toutes les données de la consultation
$stmt = $pdo->prepare("
    SELECT c.*, p.first_name, p.last_name, p.unique_id, p.birth_date, p.phone, p.address
    FROM consultations c
    JOIN patients p ON c.patient_id = p.id
    WHERE c.id = ?
");
$stmt->execute([$consultation_id]);
$consultation = $stmt->fetch();

if (!$consultation) {
    die("Consultation non trouvée");
}

// Récupérer les constantes
$vitals = $pdo->prepare("
    SELECT * FROM vital_signs 
    WHERE patient_id = ? 
    ORDER BY taken_at DESC
");
$vitals->execute([$consultation['patient_id']]);
$vitals = $vitals->fetchAll();

// Récupérer les prescriptions
$prescriptions = $pdo->prepare("
    SELECT pr.*, pi.* 
    FROM prescriptions pr
    LEFT JOIN prescription_items pi ON pr.id = pi.prescription_id
    WHERE pr.consultation_id = ?
    ORDER BY pr.created_at DESC
");
$prescriptions->execute([$consultation_id]);
$prescriptions = $prescriptions->fetchAll();

// Récupérer les examens
$exams = $pdo->prepare("
    SELECT * FROM examinations 
    WHERE consultation_id = ?
    ORDER BY created_at DESC
");
$exams->execute([$consultation_id]);
$exams = $exams->fetchAll();

// Récupérer les protocoles
$protocols = $pdo->prepare("
    SELECT * FROM care_protocols 
    WHERE consultation_id = ?
    ORDER BY created_at DESC
");
$protocols->execute([$consultation_id]);
$protocols = $protocols->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fiche de Consultation - <?php echo $consultation['first_name'] . ' ' . $consultation['last_name']; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        @media print {
            .no-print { display: none; }
            body { padding: 0; margin: 0; }
            .card { border: none; box-shadow: none; }
        }
        .header {
            text-align: center;
            border-bottom: 2px solid #333;
            margin-bottom: 20px;
            padding-bottom: 10px;
        }
        .section-title {
            background-color: #f8f9fa;
            padding: 5px 10px;
            margin: 15px 0 10px 0;
            border-left: 4px solid #007bff;
        }
    </style>
</head>
<body>
    <div class="container mt-4">
        <div class="no-print text-end mb-3">
            <button onclick="window.print()" class="btn btn-primary">
                <i class="fas fa-print"></i> Imprimer
            </button>
            <a href="consultation.php?id=<?php echo $consultation_id; ?>" class="btn btn-secondary">
                Retour
            </a>
        </div>
        
        <div class="card">
            <div class="card-body">
                <div class="header">
                    <h2>HÔPITAL GÉNÉRAL</h2>
                    <h4>FICHE DE CONSULTATION MÉDICALE</h4>
                    <p>Date: <?php echo date('d/m/Y H:i', strtotime($consultation['date_consultation'])); ?></p>
                </div>
                
                <!-- Informations patient -->
                <div class="section-title">
                    <strong>INFORMATIONS PATIENT</strong>
                </div>
                <div class="row">
                    <div class="col-md-6">
                        <p><strong>Nom:</strong> <?php echo strtoupper($consultation['last_name']); ?></p>
                        <p><strong>Prénom:</strong> <?php echo $consultation['first_name']; ?></p>
                        <p><strong>ID Patient:</strong> <?php echo $consultation['unique_id']; ?></p>
                    </div>
                    <div class="col-md-6">
                        <p><strong>Date naissance:</strong> <?php echo $consultation['birth_date'] ?? 'Non renseignée'; ?></p>
                        <p><strong>Téléphone:</strong> <?php echo $consultation['phone'] ?? 'Non renseigné'; ?></p>
                        <p><strong>Adresse:</strong> <?php echo $consultation['address'] ?? 'Non renseignée'; ?></p>
                    </div>
                </div>
                
                <!-- Constantes vitales -->
                <div class="section-title">
                    <strong>CONSTANTES VITALES</strong>
                </div>
                <?php if(empty($vitals)): ?>
                    <p>Aucune constante enregistrée</p>
                <?php else: ?>
                    <table class="table table-bordered">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>TA</th>
                                <th>Pouls</th>
                                <th>T°</th>
                                <th>Poids</th>
                                <th>Taille</th>
                                <th>SpO2</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($vitals as $v): ?>
                            <tr>
                                <td><?php echo date('d/m/Y H:i', strtotime($v['taken_at'])); ?></td>
                                <td><?php echo $v['tension'] ?? '-'; ?></td>
                                <td><?php echo $v['pouls'] ?? '-'; ?></td>
                                <td><?php echo $v['temperature'] ?? '-'; ?></td>
                                <td><?php echo $v['poids'] ?? '-'; ?> kg</td>
                                <td><?php echo $v['taille'] ?? '-'; ?> cm</td>
                                <td><?php echo $v['oxygen_saturation'] ?? '-'; ?>%</td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
                
                <!-- Consultation -->
                <div class="section-title">
                    <strong>CONSULTATION</strong>
                </div>
                <p><strong>Motif:</strong> <?php echo nl2br($consultation['motif'] ?? 'Non renseigné'); ?></p>
                <p><strong>Diagnostique:</strong> <?php echo nl2br($consultation['diagnostique'] ?? 'Non renseigné'); ?></p>
                
                <!-- Ordonnances -->
                <div class="section-title">
                    <strong>ORDONNANCES</strong>
                </div>
                <?php if(empty($prescriptions)): ?>
                    <p>Aucune ordonnance prescrite</p>
                <?php else: ?>
                    <?php 
                    $current_prescription = null;
                    foreach($prescriptions as $presc):
                        if($current_prescription != $presc['prescription_id']):
                            if($current_prescription): ?>
                                </ul>
                            <?php endif; ?>
                            <div class="mt-3">
                                <strong>Ordonnance du <?php echo date('d/m/Y H:i', strtotime($presc['created_at'])); ?></strong>
                                <ul>
                            <?php 
                            $current_prescription = $presc['prescription_id'];
                        endif;
                        if($presc['medication_name']):
                    ?>
                            <li>
                                <strong><?php echo $presc['medication_name']; ?></strong>
                                <?php if($presc['dosage']): ?> - <?php echo $presc['dosage']; ?><?php endif; ?>
                                <?php if($presc['frequency']): ?> - <?php echo $presc['frequency']; ?><?php endif; ?>
                                <?php if($presc['duration']): ?> - Pendant <?php echo $presc['duration']; ?><?php endif; ?>
                                <?php if($presc['notes']): ?><br><small class="text-muted">Note: <?php echo $presc['notes']; ?></small><?php endif; ?>
                            </li>
                    <?php 
                        endif;
                    endforeach; 
                    if($current_prescription): ?>
                                </ul>
                            </div>
                    <?php endif; ?>
                <?php endif; ?>
                
                <!-- Examens -->
                <div class="section-title">
                    <strong>EXAMENS DEMANDÉS</strong>
                </div>
                <?php if(empty($exams)): ?>
                    <p>Aucun examen demandé</p>
                <?php else: ?>
                    <ul>
                        <?php foreach($exams as $exam): ?>
                        <li>
                            <strong><?php echo $exam['type_examen']; ?></strong>
                            <?php if($exam['instructions']): ?> - <?php echo $exam['instructions']; ?><?php endif; ?>
                            <span class="badge bg-<?php echo $exam['status'] == 'completed' ? 'success' : 'warning'; ?>">
                                <?php echo $exam['status']; ?>
                            </span>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
                
                <!-- Protocoles de soins -->
                <div class="section-title">
                    <strong>PROTOCOLES DE SOINS</strong>
                </div>
                <?php if(empty($protocols)): ?>
                    <p>Aucun protocole prescrit</p>
                <?php else: ?>
                    <ul>
                        <?php foreach($protocols as $protocol): ?>
                        <li>
                            <?php echo $protocol['description']; ?>
                            <span class="badge bg-<?php echo $protocol['status'] == 'completed' ? 'success' : ($protocol['status'] == 'in_progress' ? 'info' : 'warning'); ?>">
                                <?php echo $protocol['status']; ?>
                            </span>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
                
                <div class="mt-5 pt-5">
                    <div class="row">
                        <div class="col-6 text-center">
                            <hr>
                            <small>Signature du patient</small>
                        </div>
                        <div class="col-6 text-center">
                            <hr>
                            <small>Signature du médecin</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>