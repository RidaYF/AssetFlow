<?php
include('includes/db_config.php');
include('includes/header.php');

$message = '';

// --- Logique de Traitement du Formulaire ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['assign_asset'])) {
    $asset_id = $_POST['asset_id'];
    $user_id = $_POST['user_id'];
    
    // Vérification de base (à renforcer côté client avec JS)
    if (empty($asset_id) || empty($user_id)) {
        $message = '<div class="alert alert-danger" role="alert">Veuillez sélectionner à la fois un actif et un utilisateur.</div>';
    } else {
        try {
            // Démarrage d'une transaction pour assurer que les deux mises à jour réussissent ou échouent ensemble
            $pdo->beginTransaction();

            // 1. MISE À JOUR de la table assets
            $sql_update_asset = "UPDATE assets 
                                 SET assigned_user_id = :user_id, status = 'Attributed' 
                                 WHERE asset_id = :asset_id AND status = 'Stock'"; 
            // On vérifie le statut 'Stock' pour éviter d'attribuer deux fois le même actif
            
            $stmt_asset = $pdo->prepare($sql_update_asset);
            $stmt_asset->execute([
                ':user_id' => $user_id,
                ':asset_id' => $asset_id
            ]);

            if ($stmt_asset->rowCount() === 0) {
                 // Si l'actif n'a pas été mis à jour (car il n'était pas en stock)
                 throw new Exception("L'actif n'était pas disponible en stock ou l'ID est invalide.");
            }

            // 2. ENREGISTREMENT de l'HISTORIQUE (Traçabilité)
            $sql_insert_history = "INSERT INTO history (asset_id, user_id, action_type) 
                                   VALUES (:asset_id, :user_id, 'Attribution')";
            $stmt_history = $pdo->prepare($sql_insert_history);
            $stmt_history->execute([
                ':asset_id' => $asset_id,
                ':user_id' => $user_id
            ]);

            // 3. Validation de la transaction
            $pdo->commit();
            $message = '<div class="alert alert-success" role="alert">Actif attribué avec succès ! (Pensez à vérifier l\'inventaire)</div>';

        } catch (Exception $e) {
            // En cas d'erreur, annuler toutes les opérations
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $message = '<div class="alert alert-danger" role="alert">Erreur lors de l\'attribution : ' . $e->getMessage() . '</div>';
        }
    }
}

// --- Récupération des listes déroulantes ---

// Actifs en Stock (disponibles pour l'attribution)
$assets_stmt = $pdo->query("SELECT asset_id, tag_number, manufacturer, model, asset_type 
                            FROM assets 
                            WHERE status = 'Stock' 
                            ORDER BY tag_number ASC");
$available_assets = $assets_stmt->fetchAll();

// Utilisateurs Actifs (pour recevoir l'actif)
$users_stmt = $pdo->query("SELECT user_id, first_name, last_name, employee_id FROM users WHERE status = 'Actif' ORDER BY last_name ASC");
$active_users = $users_stmt->fetchAll();

// Si aucune donnée n'est disponible
if (empty($available_assets)) {
    $message = '<div class="alert alert-warning" role="alert">Aucun actif en **Stock** disponible pour l\'attribution. Veuillez en ajouter via la page Inventaire.</div>';
}
if (empty($active_users)) {
    $message .= '<div class="alert alert-warning" role="alert">Aucun utilisateur **Actif** trouvé. Veuillez ajouter des utilisateurs via la page Utilisateurs.</div>';
}
?>

<h2 class="mb-4">📝 Attribution d'un Actif (EF2)</h2>

<?php echo $message; ?>

<div class="row justify-content-center">
    <div class="col-md-6">
        <div class="card shadow-lg">
            <div class="card-header bg-primary text-white">Sélection de l'Actif et de l'Utilisateur</div>
            <div class="card-body">
                <form method="POST">
                    
                    <div class="mb-3">
                        <label for="asset_id" class="form-label">Actif à Attribuer (Statut: Stock)</label>
                        <select class="form-select" id="asset_id" name="asset_id" required <?php echo empty($available_assets) ? 'disabled' : ''; ?>>
                            <option value="">Sélectionner un actif...</option>
                            <?php foreach ($available_assets as $asset): ?>
                                <option value="<?php echo $asset['asset_id']; ?>">
                                    <?php echo htmlspecialchars($asset['tag_number']); ?> - <?php echo htmlspecialchars($asset['manufacturer']); ?> (<?php echo htmlspecialchars($asset['asset_type']); ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <div class="form-text">Seuls les actifs ayant le statut "Stock" apparaissent ici.</div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="user_id" class="form-label">Utilisateur Destinataire</label>
                        <select class="form-select" id="user_id" name="user_id" required <?php echo empty($active_users) ? 'disabled' : ''; ?>>
                            <option value="">Sélectionner un utilisateur...</option>
                            <?php foreach ($active_users as $user): ?>
                                <option value="<?php echo $user['user_id']; ?>">
                                    <?php echo htmlspecialchars($user['last_name']) . ' ' . htmlspecialchars($user['first_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <div class="form-text">Seuls les utilisateurs "Actifs" apparaissent ici.</div>
                    </div>
                    
                    <button type="submit" name="assign_asset" class="btn btn-success w-100" <?php echo empty($available_assets) || empty($active_users) ? 'disabled' : ''; ?>>
                        ✅ Confirmer l'Attribution
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include('includes/footer.php'); ?>