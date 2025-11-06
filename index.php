<?php
include('includes/db_config.php'); 

$stmt_total = $pdo->query("SELECT COUNT(*) FROM assets");
$total_assets = $stmt_total->fetchColumn();

$stmt_stock = $pdo->query("SELECT COUNT(*) FROM assets WHERE status = 'Stock'");
$total_in_stock = $stmt_stock->fetchColumn();

$stmt_assigned = $pdo->query("SELECT COUNT(*) FROM assets WHERE status = 'Attributed'");
$total_assigned = $stmt_assigned->fetchColumn();

$stmt_active_users = $pdo->query("SELECT COUNT(*) FROM users WHERE status = 'Actif'"); 
$active_users = $stmt_active_users->fetchColumn();
include('includes/header.php'); 
?>

<h2 class="mb-4">Tableau de Bord (Gouvernance)</h2>

<div class="row">
    <div class="col-md-3 mb-4">
        <div class="card text-white bg-primary">
            <div class="card-body">
                <h5 class="card-title">Actifs Totaux</h5>
                <p class="card-text fs-2"><?php echo $total_assets; ?></p>
            </div>
        </div>
    </div>
    
    <div class="col-md-3 mb-4">
        <div class="card text-white bg-success">
            <div class="card-body">
                <h5 class="card-title">Actifs Prêts au Stock</h5>
                <p class="card-text fs-2"><?php echo $total_in_stock; ?></p> 
            </div>
        </div>
    </div>
    
    <div class="col-md-3 mb-4">
        <div class="card text-white bg-info">
            <div class="card-body">
                <h5 class="card-title">Actifs Attribués</h5>
                <p class="card-text fs-2"><?php echo $total_assigned; ?></p>
            </div>
        </div>
    </div>
    
    <div class="col-md-3 mb-4">
        <div class="card text-white bg-secondary">
            <div class="card-body">
                <h5 class="card-title">Employés Actifs</h5>
                <p class="card-text fs-2"><?php echo $active_users; ?></p>
            </div>
        </div>
    </div>
</div>


<?php
include('includes/footer.php');
?>