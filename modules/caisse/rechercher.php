<?php
require_once '../../includes/auth.php';
requireRole('caisse');

global $pdo;

$search = $_GET['search'] ?? '';
$results = [];

if (!empty($search)) {
    $stmt = $pdo->prepare("
        SELECT i.*, v.voucher_number, v.total_amount, p.first_name, p.last_name, p.unique_id as patient_unique_id
        FROM invoices i
        JOIN service_vouchers v ON i.voucher_id = v.id
        JOIN patients p ON v.patient_id = p.id
        WHERE v.voucher_number LIKE ? OR p.first_name LIKE ? OR p.last_name LIKE ? OR p.unique_id LIKE ?
        ORDER BY i.created_at DESC
    ");
    $search_param = "%$search%";
    $stmt->execute([$search_param, $search_param, $search_param, $search_param]);
    $results = $stmt->fetchAll();
}
?>
<?php include '../../includes/header.php'; ?>

<div class="row">
    <div class="col-12">
        <div class="card shadow">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0"><i class="fas fa-search"></i> Rechercher une facture</h5>
            </div>
            <div class="card-body">
                <form method="GET" action="" class="mb-4">
                    <div class="input-group">
                        <input type="text" name="search" class="form-control form-control-lg" 
                               placeholder="Rechercher par numéro de bon, nom du patient ou ID patient..." 
                               value="<?php echo htmlspecialchars($search); ?>">
                        <button type="submit" class="btn btn-primary btn-lg">
                            <i class="fas fa-search"></i> Rechercher
                        </button>
                    </div>
                </form>
                
                <?php if (!empty($search)): ?>
                    <h6>Résultats pour : "<?php echo htmlspecialchars($search); ?>"</h6>
                    
                    <div class="table-responsive mt-3">
                        <table class="table table-hover">
                            <thead>
                                 <tr>
                                    <th>N° Facture</th>
                                    <th>N° Bon</th>
                                    <th>Patient</th>
                                    <th>ID Patient</th>
                                    <th>Montant total</th>
                                    <th>Payé</th>
                                    <th>Statut</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($results as $row): ?>
                                    <?php $remaining = $row['total_amount'] - $row['paid_amount']; ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($row['invoice_number']); ?></td>
                                        <td><?php echo htmlspecialchars($row['voucher_number']); ?></td>
                                        <td><?php echo htmlspecialchars($row['first_name'] . ' ' . $row['last_name']); ?></td>
                                        <td><?php echo htmlspecialchars($row['patient_unique_id']); ?></td>
                                        <td><?php echo number_format($row['total_amount'], 0, ',', ' '); ?> F</td>
                                        <td><?php echo number_format($row['paid_amount'], 0, ',', ' '); ?> F</td>
                                        <td>
                                            <?php if($row['payment_status'] == 'paid'): ?>
                                                <span class="badge bg-success">Payé</span>
                                            <?php elseif($row['payment_status'] == 'partial'): ?>
                                                <span class="badge bg-warning">Partiel</span>
                                            <?php else: ?>
                                                <span class="badge bg-danger">Impayé</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if($row['payment_status'] != 'paid'): ?>
                                                <a href="valider_paiement.php?id=<?php echo $row['id']; ?>" class="btn btn-sm btn-success">
                                                    <i class="fas fa-check"></i> Payer
                                                </a>
                                            <?php else: ?>
                                                <button class="btn btn-sm btn-secondary" disabled>
                                                    <i class="fas fa-check-circle"></i> Payé
                                                </button>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php if(empty($results)): ?>
                                    <tr>
                                        <td colspan="8" class="text-center text-muted">Aucun résultat trouvé</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>