<?php
include('includes/db_config.php');
include('includes/header.php');

$message = '';

// --- Logique de Traitement du Formulaire ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['return_asset'])) {
    $asset_id = $_POST['asset_id'];
    $notes = $_POST['notes'];
    
    if (empty($asset_id)) {
        $message = '<div class="alert alert-danger" role="alert">Veuillez sélectionner l\'actif à restituer.</div>';
    } else {
        try {
            // Démarrage d'une transaction
            $pdo->beginTransaction();

            // 1. Récupérer l'ID de l'utilisateur qui avait l'actif pour l'historique
            $sql_get_user = "SELECT assigned_user_id FROM assets WHERE asset_id = :asset_id";
            $stmt_get_user = $pdo->prepare($sql_get_user);
            $stmt_get_user->execute([':asset_id' => $asset_id]);
            $assigned_user_id = $stmt_get_user->fetchColumn();


            // 2. MISE À JOUR de la table assets (Retour en stock)
            $sql_update_asset = "UPDATE assets 
                                 SET assigned_user_id = NULL, status = 'Stock' 
                                 WHERE asset_id = :asset_id AND status = 'Attributed'"; 
            
            $stmt_asset = $pdo->prepare($sql_update_asset);
            $stmt_asset->execute([':asset_id' => $asset_id]);

            if ($stmt_asset->rowCount() === 0) {
                 throw new Exception("L'actif n'était pas marqué comme 'Attribué' ou l'ID est invalide.");
            }

            // 3. ENREGISTREMENT de l'HISTORIQUE (Traçabilité)
            $sql_insert_history = "INSERT INTO history (asset_id, user_id, action_type, notes) 
                                   VALUES (:asset_id, :user_id, 'Restitution', :notes)";
            $stmt_history = $pdo->prepare($sql_insert_history);
            $stmt_history->execute([
                ':asset_id' => $asset_id,
                ':user_id' => $assigned_user_id,
                ':notes' => $notes
            ]);

            // 4. Validation de la transaction
            $pdo->commit();
            $message = '<div class="alert alert-success" role="alert">Actif restitué et remis en stock avec succès !</div>';

        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $message = '<div class="alert alert-danger" role="alert">Erreur lors de la restitution : ' . $e->getMessage() . '</div>';
        }
    }
}

// --- Récupération des listes déroulantes (Actifs Attribués seulement) ---

$sql_assigned_assets = "
    SELECT 
        a.asset_id, a.tag_number, a.manufacturer, a.model, a.asset_type,
        u.first_name, u.last_name
    FROM assets a
    JOIN users u ON a.assigned_user_id = u.user_id
    WHERE a.status = 'Attributed'
    ORDER BY a.tag_number ASC";

$assets_stmt = $pdo->query($sql_assigned_assets);
$assigned_assets = $assets_stmt->fetchAll();

// Si aucune donnée n'est disponible
if (empty($assigned_assets) && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    $message .= '<div class="alert alert-warning" role="alert">Aucun actif n\'est actuellement **Attribué**. Aucune restitution possible.</div>';
}
?>

<h2 class="mb-4">🔄 Restitution d'un Actif</h2>

<?php echo $message; ?>

<div class="row justify-content-center">
    <div class="col-md-6">
        <div class="card shadow-lg">
            <div class="card-header bg-warning text-dark">Sélection de l'Actif à Récupérer</div>
            <div class="card-body">
                <form method="POST">
                    
                    <div class="mb-3">
                        <label for="asset_id" class="form-label">Actif Attribué à Restituer</label>
                        <select class="form-select" id="asset_id" name="asset_id" required <?php echo empty($assigned_assets) ? 'disabled' : ''; ?>>
                            <option value="">Sélectionner un actif...</option>
                            <?php foreach ($assigned_assets as $asset): ?>
                                <option value="<?php echo $asset['asset_id']; ?>">
                                    <?php echo htmlspecialchars($asset['tag_number']); ?> - Attribué à <?php echo htmlspecialchars($asset['last_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <div class="form-text">Seuls les actifs ayant le statut "Attribué" apparaissent ici.</div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="notes" class="form-label">Notes de Restitution (État, accessoires)</label>
                        <textarea class="form-control" id="notes" name="notes" rows="3"></textarea>
                    </div>
                    
                    <button type="submit" name="return_asset" class="btn btn-warning w-100" <?php echo empty($assigned_assets) ? 'disabled' : ''; ?>>
                        ⬇️ Confirmer la Restitution
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include('includes/footer.php'); ?>