<?php
include('includes/db_config.php');
include('includes/header.php');

$message = '';

// --- Logique de Traitement du Formulaire ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_asset'])) {
    $tag_number = strtoupper($_POST['tag_number']); // Mettre en majuscules pour standardisation
    $asset_type = $_POST['asset_type'];
    $manufacturer = $_POST['manufacturer'];
    $model = $_POST['model'];
    $serial_number = $_POST['serial_number'];
    $purchase_date = $_POST['purchase_date'];

    try {
        $sql = "INSERT INTO assets (tag_number, asset_type, manufacturer, model, serial_number, purchase_date, status) 
                VALUES (:tag_number, :asset_type, :manufacturer, :model, :serial_number, :purchase_date, 'Stock')";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':tag_number' => $tag_number,
            ':asset_type' => $asset_type,
            ':manufacturer' => $manufacturer,
            ':model' => $model,
            ':serial_number' => $serial_number,
            ':purchase_date' => $purchase_date
        ]);
        $message = '<div class="alert alert-success" role="alert">Actif ' . htmlspecialchars($tag_number) . ' ('.$asset_type.') ajouté en stock avec succès !</div>';
    } catch (PDOException $e) {
        if ($e->getCode() == '23000') {
            $message = '<div class="alert alert-danger" role="alert">Erreur : Le numéro de TAG ou le numéro de série est déjà utilisé.</div>';
        } else {
            $message = '<div class="alert alert-danger" role="alert">Erreur lors de l\'ajout de l\'actif : ' . $e->getMessage() . '</div>';
        }
    }
}

// --- Récupération des Actifs avec le Nom de l'Utilisateur Attribué ---
$sql_assets = "
    SELECT 
        a.asset_id, a.tag_number, a.asset_type, a.manufacturer, a.model, a.status, a.serial_number, a.purchase_date,
        u.first_name, u.last_name
    FROM assets a
    LEFT JOIN users u ON a.assigned_user_id = u.user_id
    ORDER BY a.tag_number ASC";

$assets_stmt = $pdo->query($sql_assets);
$assets = $assets_stmt->fetchAll();
?>

<h2 class="mb-4">Inventaire des Actifs IT (EF1)</h2>

<?php echo $message; ?>

<div class="row">
    <div class="col-md-4">
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-secondary text-white">Ajouter un Nouvel Actif</div>
            <div class="card-body">
                <form method="POST">
                    <div class="mb-3">
                        <label for="tag_number" class="form-label">Numéro de TAG (ex: IT-PC-001)</label>
                        <input type="text" class="form-control" id="tag_number" name="tag_number" required>
                    </div>
                    <div class="mb-3">
                        <label for="asset_type" class="form-label">Type d'Actif</label>
                        <select class="form-select" id="asset_type" name="asset_type" required>
                            <option value="PC">PC / Ordinateur Portable</option>
                            <option value="Phone">Téléphone Mobile</option>
                            <option value="Monitor">Écran</option>
                            <option value="Software">Licence Logiciel</option>
                            <option value="Other">Autre</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="manufacturer" class="form-label">Fabricant</label>
                        <input type="text" class="form-control" id="manufacturer" name="manufacturer">
                    </div>
                    <div class="mb-3">
                        <label for="model" class="form-label">Modèle</label>
                        <input type="text" class="form-control" id="model" name="model">
                    </div>
                    <div class="mb-3">
                        <label for="serial_number" class="form-label">Numéro de Série</label>
                        <input type="text" class="form-control" id="serial_number" name="serial_number" required>
                    </div>
                     <div class="mb-3">
                        <label for="purchase_date" class="form-label">Date d'Achat</label>
                        <input type="date" class="form-control" id="purchase_date" name="purchase_date">
                    </div>
                    <button type="submit" name="add_asset" class="btn btn-primary w-100">Ajouter l'Actif</button>
                </form>
            </div>
        </div>
    </div>
    
    <div class="col-md-8">
        <h3>Inventaire Complet (<?php echo count($assets); ?> éléments)</h3>
        <form id="filterForm">
            <div class="input-group mb-3">
                <input type="text" class="form-control" id="searchInventory" placeholder="Rechercher par TAG, Modèle, ou Utilisateur...">
                <button class="btn btn-primary" type="submit" id="filterButton">
                    <i class="fas fa-search me-1"></i> Filtrer
                </button>
            </div>
        </form>
        <table class="table table-striped table-hover table-sm" id="assetsTable">
            <thead class="table-dark">
                <tr>
                    <th>TAG</th>
                    <th>Type</th>
                    <th>Modèle</th>
                    <th>Statut</th>
                    <th>Attribué à</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($assets as $asset): ?>
                <tr>
                    <td><?php echo htmlspecialchars($asset['tag_number']); ?></td>
                    <td><?php echo htmlspecialchars($asset['asset_type']); ?></td>
                    <td><?php echo htmlspecialchars($asset['manufacturer']) . ' ' . htmlspecialchars($asset['model']); ?></td>
                    <td>
                        <?php 
                            $badge_class = match($asset['status']) {
                                'Stock' => 'bg-success',
                                'Attributed' => 'bg-info',
                                'Repair' => 'bg-warning',
                                'Retired' => 'bg-danger',
                                default => 'bg-secondary',
                            };
                        ?>
                        <span class="badge <?php echo $badge_class; ?>"><?php echo htmlspecialchars($asset['status']); ?></span>
                    </td>
                    <td>
                        <?php 
                        if (isset($asset['first_name']) && $asset['first_name'] !== NULL): 
                        ?>
                            <?php echo htmlspecialchars($asset['first_name']) . ' ' . htmlspecialchars($asset['last_name']); ?>
                        <?php else: ?>
                            —
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($assets)): ?>
                    <tr><td colspan="5" class="text-center">Aucun actif enregistré dans l'inventaire.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include('includes/footer.php'); ?>