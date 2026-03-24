<!-- <?php
require_once '../../includes/auth.php';
requireRole('caisse');

// global $pdo; 

// Récupérer les factures en attente
// $invoices = $pdo->query("
//     SELECT i.*, v.voucher_number, v.total_amount, p.first_name, p.last_name, p.unique_id as patient_unique_id
//     FROM invoices i
//     JOIN service_vouchers v ON i.voucher_id = v.id
//     JOIN patients p ON v.patient_id = p.id
//     WHERE i.payment_status = 'unpaid' OR i.payment_status = 'partial'
//     ORDER BY i.created_at DESC
// ")->fetchAll();

// Statistiques
// $stats = $pdo->query("
//     SELECT 
//         COUNT(CASE WHEN payment_status = 'unpaid' THEN 1 END) as pending,
//         SUM(CASE WHEN payment_status = 'unpaid' THEN total_amount - paid_amount ELSE 0 END) as pending_amount
//     FROM invoices
// ")->fetch();
// ?>
// <?php include '../../includes/header.php'; ?>

// <div class="row">
//     <div class="col-md-3 mb-4">
//         <div class="card text-white bg-warning shadow">
//             <div class="card-body">
//                 <div class="d-flex justify-content-between">
//                     <div>
//                         <h6 class="card-title">Factures en attente</h6>
//                         <h2><?php echo $stats['pending']; ?></h2>
//                     </div>
//                     <i class="fas fa-clock fa-3x opacity-50"></i>
//                 </div>
//             </div>
//         </div>
//     </div>
//     <div class="col-md-3 mb-4">
//         <div class="card text-white bg-info shadow">
//             <div class="card-body">
//                 <div class="d-flex justify-content-between">
//                     <div>
//                         <h6 class="card-title">Montant total dû</h6>
//                         <h2><?php echo number_format($stats['pending_amount'], 0, ',', ' '); ?> F</h2>
//                     </div>
//                     <i class="fas fa-money-bill-wave fa-3x opacity-50"></i>
//                 </div>
//             </div>
//         </div>
//     </div>
//     <div class="col-md-6 mb-4">
//         <div class="card shadow">
//             <div class="card-body">
//                 <form method="GET" action="rechercher.php" class="search-box">
//                     <div class="input-group">
//                         <input type="text" name="search" class="form-control" placeholder="Rechercher par numéro de bon ou nom du patient...">
//                         <button type="submit" class="btn btn-primary">
//                             <i class="fas fa-search"></i> Rechercher
//                         </button>
//                     </div>
//                 </form>
//             </div>
//         </div>
//     </div>
// </div>

// <div class="card shadow">
//     <div class="card-header bg-success text-white">
//         <h5 class="mb-0"><i class="fas fa-receipt"></i> Factures en attente de paiement</h5>
//     </div>
//     <div class="card-body">
//         <div class="table-responsive">
//             <table class="table table-hover">
//                 <thead>
//                     <tr>
//                         <th>N° Facture</th>
//                         <th>N° Bon</th>
//                         <th>Patient</th>
//                         <th>Montant total</th>
//                         <th>Déjà payé</th>
//                         <th>Reste à payer</th>
//                         <th>Actions</th>
//                     </tr>
//                 </thead>
//                 <tbody>
//                     <?php foreach($invoices as $invoice): ?>
//                         <?php $remaining = $invoice['total_amount'] - $invoice['paid_amount']; ?>
//                         <tr>
//                             <td><?php echo htmlspecialchars($invoice['invoice_number']); ?></td>
//                             <td><?php echo htmlspecialchars($invoice['voucher_number']); ?></td>
//                             <td><?php echo htmlspecialchars($invoice['first_name'] . ' ' . $invoice['last_name']); ?></td>
//                             <td><?php echo number_format($invoice['total_amount'], 0, ',', ' '); ?> F</td>
//                             <td><?php echo number_format($invoice['paid_amount'], 0, ',', ' '); ?> F</td>
//                             <td class="fw-bold text-danger"><?php echo number_format($remaining, 0, ',', ' '); ?> F</td>
//                             <td>
//                                 <a href="valider_paiement.php?id=<?php echo $invoice['id']; ?>" class="btn btn-sm btn-success">
//                                     <i class="fas fa-check-circle"></i> Valider paiement
//                                 </a>
//                             </td>
//                         </tr>
//                     <?php endforeach; ?>
//                 </tbody>
//             </table>
//         </div>
//     </div>
// </div>

<!-- <?php include '../../includes/footer.php'; ?> -->





<?php
require_once '../../includes/auth.php';
requireRole('caisse');

global $pdo;

// Récupérer les factures en attente
$invoices = $pdo->query("
    SELECT i.*, v.voucher_number, v.total_amount, p.first_name, p.last_name, p.unique_id as patient_unique_id
    FROM invoices i
    JOIN service_vouchers v ON i.voucher_id = v.id
    JOIN patients p ON v.patient_id = p.id
    WHERE i.payment_status = 'unpaid' OR i.payment_status = 'partial'
    ORDER BY i.created_at DESC
")->fetchAll();

// Statistiques
$stats = $pdo->query("
    SELECT 
        COUNT(CASE WHEN payment_status = 'unpaid' THEN 1 END) as pending,
        SUM(CASE WHEN payment_status = 'unpaid' THEN total_amount - paid_amount ELSE 0 END) as pending_amount
    FROM invoices
")->fetch();

// ✅ Correction: Vérifier si les valeurs sont NULL
$pending = $stats['pending'] ?? 0;
$pending_amount = $stats['pending_amount'] ?? 0;
?>
<?php include '../../includes/header.php'; ?>

<div class="row">
    <div class="col-md-3 mb-4">
        <div class="card text-white bg-warning shadow">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h6 class="card-title">Factures en attente</h6>
                        <h2><?php echo $pending; ?></h2>
                    </div>
                    <i class="fas fa-clock fa-3x opacity-50"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3 mb-4">
        <div class="card text-white bg-info shadow">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h6 class="card-title">Montant total dû</h6>
                        <h2><?php echo number_format($pending_amount, 0, ',', ' '); ?> F</h2>
                    </div>
                    <i class="fas fa-money-bill-wave fa-3x opacity-50"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-6 mb-4">
        <div class="card shadow">
            <div class="card-body">
                <form method="GET" action="rechercher.php" class="search-box">
                    <div class="input-group">
                        <input type="text" name="search" class="form-control" placeholder="Rechercher par numéro de bon ou nom du patient...">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-search"></i> Rechercher
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="card shadow">
    <div class="card-header bg-success text-white">
        <h5 class="mb-0"><i class="fas fa-receipt"></i> Factures en attente de paiement</h5>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>N° Facture</th>
                        <th>N° Bon</th>
                        <th>Patient</th>
                        <th>Montant total</th>
                        <th>Déjà payé</th>
                        <th>Reste à payer</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(empty($invoices)): ?>
                        <tr>
                            <td colspan="7" class="text-center text-muted">Aucune facture en attente</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach($invoices as $invoice): ?>
                            <?php $remaining = $invoice['total_amount'] - $invoice['paid_amount']; ?>
                            <tr>
                                <td><?php echo htmlspecialchars($invoice['invoice_number']); ?></td>
                                <td><?php echo htmlspecialchars($invoice['voucher_number']); ?></td>
                                <td><?php echo htmlspecialchars($invoice['first_name'] . ' ' . $invoice['last_name']); ?></td>
                                <td><?php echo number_format($invoice['total_amount'], 0, ',', ' '); ?> F</td>
                                <td><?php echo number_format($invoice['paid_amount'], 0, ',', ' '); ?> F</td>
                                <td class="fw-bold text-danger"><?php echo number_format($remaining, 0, ',', ' '); ?> F</td>
                                <td>
                                    <a href="valider_paiement.php?id=<?php echo $invoice['id']; ?>" class="btn btn-sm btn-success">
                                        <i class="fas fa-check-circle"></i> Valider paiement
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>