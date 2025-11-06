<?php
include('includes/db_config.php');

// Récupération de l'historique complet avec jointures pour les noms
$sql_history = "
    SELECT 
        h.action_date, h.action_type, h.notes,
        a.tag_number, a.asset_type, a.manufacturer,
        u.first_name, u.last_name
    FROM history h
    JOIN assets a ON h.asset_id = a.asset_id
    LEFT JOIN users u ON h.user_id = u.user_id
    ORDER BY h.action_date DESC
";

$history_stmt = $pdo->query($sql_history);
$history_logs = $history_stmt->fetchAll();

include('includes/header.php');
?>

<h2 class="mb-4"><i class="fas fa-history me-2"></i> Historique des Mouvements (Audit)</h2>

<?php if (empty($history_logs)): ?>
    <div class="alert alert-info" role="alert">
        Aucun mouvement n'a encore été enregistré (Attribution, Restitution, etc.).
    </div>
<?php else: ?>

<p class="text-muted">Cet écran permet de suivre le cycle de vie complet des actifs.</p>

<div class="table-responsive">
    <table class="table table-striped table-hover table-sm">
        <thead class="table-dark">
            <tr>
                <th>Date / Heure</th>
                <th>Type d'Action</th>
                <th>Actif (TAG)</th>
                <th>Acteur / Utilisateur Affecté</th>
                <th>Notes</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($history_logs as $log): 
                $icon_class = match($log['action_type']) {
                    'Attribution' => 'text-success fas fa-arrow-alt-circle-right',
                    'Restitution' => 'text-warning fas fa-arrow-alt-circle-left',
                    default => 'text-secondary fas fa-circle',
                };
            ?>
            <tr>
                <td><?php echo date('d/m/Y H:i', strtotime($log['action_date'])); ?></td>
                
                <td>
                    <i class="<?php echo $icon_class; ?> me-1"></i> 
                    <strong><?php echo htmlspecialchars($log['action_type']); ?></strong>
                </td>
                
                <td>
                    <span class="badge bg-primary me-1"><?php echo htmlspecialchars($log['asset_type']); ?></span>
                    <?php echo htmlspecialchars($log['tag_number']); ?>
                </td>
                
                <td>
                    <?php if ($log['first_name']): ?>
                        <?php echo htmlspecialchars($log['last_name']) . ' ' . htmlspecialchars($log['first_name']); ?>
                    <?php else: ?>
                        <span class="text-muted">— Non spécifié —</span>
                    <?php endif; ?>
                </td>

                <td><?php echo nl2br(htmlspecialchars($log['notes'])); ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php endif; ?>

<?php include('includes/footer.php'); ?>