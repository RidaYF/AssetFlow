<?php
include('includes/db_config.php');
include('includes/header.php');

$message = '';

// --- Logique de Traitement du Formulaire ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $asset_id = $_POST['asset_id'];
    $new_status = $_POST['new_status'];
    $notes = $_POST['notes'];

    if (empty($asset_id) || empty($new_status)) {
        $message = '<div class="alert alert-danger" role="alert">Veuillez sélectionner un actif et un nouveau statut.</div>';
    } else {
        try {
            // Démarrage d'une transaction
            $pdo->beginTransaction();

            // 1. Récupérer l'ID de l'utilisateur qui avait l'actif, si besoin pour l'historique
            // Nous récupérons aussi l'ancien statut
            $sql_get_info = "SELECT assigned_user_id, status FROM assets WHERE asset_id = :asset_id";
            $stmt_get_info = $pdo->prepare($sql_get_info);
            $stmt_get_info->execute([':asset_id' => $asset_id]);
            $asset_info = $stmt_get_info->fetch(PDO::FETCH_ASSOC);

            if (!$asset_info) {
                 throw new Exception("Actif introuvable.");
            }
            $assigned_user_id = $asset_info['assigned_user_id'];
            $old_status = $asset_info['status'];
            
            $update_user_id = $assigned_user_id;
            
            // Si le nouvel statut est 'Repair' ou 'Retired', nous devons libérer l'actif si nécessaire
            $clear_user_sql = "";
            if ($new_status == 'Repair' || $new_status == 'Retired') {
                 // Si l'actif était Attribué, on le libère (assigned_user_id = NULL)
                 $clear_user_sql = ", assigned_user_id = NULL";
                 // Pour l'historique, on enregistre que c'était cet utilisateur qui le rendait pour réparation/réforme
                 if ($old_status != 'Attributed') {
                     // Si l'actif n'était pas attribué (il était en Stock par exemple), l'utilisateur concerné est NULL
                     $update_user_id = NULL; 
                 }
            }


            // 2. MISE À JOUR de la table assets
            $sql_update_asset = "UPDATE assets 
                                 SET status = :new_status {$clear_user_sql}
                                 WHERE asset_id = :asset_id";
            
            $stmt_asset = $pdo->prepare($sql_update_asset);
            $stmt_asset->execute([
                ':new_status' => $new_status,
                ':asset_id' => $asset_id
            ]);

            // 3. ENREGISTREMENT de l'HISTORIQUE (Traçabilité)
            $action_type = "Statut: {$old_status} -> {$new_status}";
            $sql_insert_history = "INSERT INTO history (asset_id, user_id, action_type, notes) 
                                   VALUES (:asset_id, :user_id, :action_type, :notes)";
            $stmt_history = $pdo->prepare($sql_insert_history);
            $stmt_history->execute([
                ':asset_id' => $asset_id,
                ':user_id' => $update_user_id, // Utilisateur qui le détenait ou NULL
                ':action_type' => $action_type,
                ':notes' => $notes
            ]);

            // 4. Validation de la transaction
            $pdo->commit();
            $message = '<div class="alert alert-success" role="alert">Statut de l\'actif mis à jour avec succès à : <strong>' . htmlspecialchars($new_status) . '</strong> !</div>';

        } catch (Exception $e) {
            // En cas d'erreur, annuler toutes les opérations
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $message = '<div class="alert alert-danger" role="alert">Erreur lors de la mise à jour : ' . $e->getMessage() . '</div>';
        }
    }
}

// --- Récupération des Actifs pour la liste déroulante ---
$assets_stmt = $pdo->query("SELECT asset_id, tag_number, manufacturer, model, status
                            FROM assets
                            ORDER BY tag_number ASC");
$all_assets = $assets_stmt->fetchAll();
?>

<h2 class="mb-4"><i class="fas fa-tools me-2"></i> Gestion des Statuts Avancés</h2>

<?php echo $message; ?>

<div class="row justify-content-center">
    <div class="col-md-6">
        <div class="card shadow-lg">
            <div class="card-header bg-dark text-white">Changer le Statut d'un Actif</div>
            <div class="card-body">
                <form method="POST">
                    
                    <div class="mb-3">
                        <label for="asset_id" class="form-label">Actif à Mettre à Jour</label>
                        <select class="form-select" id="asset_id" name="asset_id" required>
                            <option value="">Sélectionner un actif...</option>
                            <?php foreach ($all_assets as $asset): ?>
                                <option value="<?php echo $asset['asset_id']; ?>">
                                    <?php echo htmlspecialchars($asset['tag_number']); ?> (Statut Actuel: <?php echo htmlspecialchars($asset['status']); ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="new_status" class="form-label">Nouveau Statut</label>
                        <select class="form-select" id="new_status" name="new_status" required>
                            <option value="">Sélectionner le statut cible...</option>
                            <option value="Stock">Stock (Remettre en stock, si erreur)</option>
                            <option value="Attributed">Attribué (À éviter : utiliser la page attribution.php)</option>
                            <option value="Repair">Réparation / Maintenance (Statut temporaire)</option>
                            <option value="Retired">Réformé / Mis au Rebut (Fin de vie)</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="notes" class="form-label">Justification / Notes</label>
                        <textarea class="form-control" id="notes" name="notes" rows="3" required></textarea>
                        <div class="form-text">Ex: "Écran cassé, envoi en SAV" ou "Réforme suite à l'achat d'un nouveau PC."</div>
                    </div>
                    
                    <button type="submit" name="update_status" class="btn btn-dark w-100">
                        <i class="fas fa-sync me-1"></i> Mettre à Jour le Statut
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include('includes/footer.php'); ?>