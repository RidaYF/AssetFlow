<?php

?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AssetFlow - Gestion des Actifs IT</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer" />
</head>
<body>
    <header>
        <nav class="navbar navbar-expand-lg navbar-dark bg-primary fixed-top shadow">
            <div class="container-fluid">
                <a class="navbar-brand" href="index.php">
                    <i class="fas fa-cubes me-2"></i> AssetFlow
                </a>
                <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                    <span class="navbar-toggler-icon"></span>
                </button>
                <div class="collapse navbar-collapse" id="navbarNav">
                    <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                        <li class="nav-item">
                            <a class="nav-link" href="index.php"><i class="fas fa-chart-line me-1"></i> Tableau de Bord</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="inventaire.php"><i class="fas fa-laptop me-1"></i> Inventaire Actifs</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="utilisateurs.php"><i class="fas fa-users me-1"></i> Utilisateurs</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="history.php"><i class="fas fa-history me-1"></i> Historique</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="asset_status.php"><i class="fas fa-tools me-1"></i> Statuts/Réforme</a>
                        </li>
                    </ul>
                    <div class="d-flex">
                        <a href="attribution.php" class="btn btn-sm btn-info text-white me-2">
                            <i class="fas fa-plus me-1"></i> Attribuer
                        </a>
                        <a href="restitution.php" class="btn btn-sm btn-warning text-dark">
                            <i class="fas fa-undo me-1"></i> Restituer
                        </a>
                    </div>
                </div>
            </div>
        </nav>
    </header>
    <div class="container"></div>