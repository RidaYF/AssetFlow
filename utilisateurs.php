<?php
include('includes/db_config.php');
include('includes/header.php');

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_user'])) {
    // Utilisation de l'opérateur de fusion null (??) pour éviter les Undefined array key warnings
    $first_name = $_POST['first_name'] ?? '';
    $last_name = $_POST['last_name'] ?? '';
    $employee_id = $_POST['employee_id'] ?? ''; // <-- CORRECTION: Remplacement de 'matricule'
    $department = $_POST['department'] ?? '';
    $job_title = $_POST['job_title'] ?? ''; // <-- Ajout de job_title (présent dans la DB)
    
    // Le statut par défaut est 'Actif' dans la DB, mais on peut le rendre explicite pour l'insertion
    $status = 'Actif'; 

    try {
        // CORRECTION 1: Remplacement de matricule et is_active (remplacé par status)
        $sql = "INSERT INTO users (first_name, last_name, employee_id, department, job_title, status) 
                VALUES (:first_name, :last_name, :employee_id, :department, :job_title, :status)";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':first_name' => $first_name,
            ':last_name' => $last_name,
            ':employee_id' => $employee_id, // <-- CORRECTION: Utilisation de employee_id
            ':department' => $department,
            ':job_title' => $job_title, // Ajout de job_title
            ':status' => $status
        ]);
        
        $message = '<div class="alert alert-success" role="alert">Employé ' . htmlspecialchars($first_name) . ' ' . htmlspecialchars($last_name) . ' ajouté avec succès !</div>';
        
    } catch (PDOException $e) {
        if ($e->getCode() == '23000') {
            $message = '<div class="alert alert-danger" role="alert">Erreur : Le matricule est déjà utilisé.</div>';
        } else {
            // Affiche l'erreur complète pour le débogage si l'erreur n'est pas la clé unique
            $message = '<div class="alert alert-danger" role="alert">Erreur lors de l\'ajout de l\'employé : ' . $e->getMessage() . '</div>';
        }
    }
}

// CORRECTION 2: Mise à jour de la requête SELECT
$users_stmt = $pdo->query("SELECT user_id, first_name, last_name, employee_id, department, job_title, status 
                            FROM users 
                            ORDER BY last_name ASC");
$users = $users_stmt->fetchAll();
?>

<h2 class="mb-4">Gestion des Utilisateurs (EF3)</h2>

<?php echo $message; ?>

<div class="row">
    <div class="col-md-4">
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-secondary text-white">Ajouter un Nouvel Employé</div>
            <div class="card-body">
                <form method="POST">
                    <div class="mb-3">
                        <label for="last_name" class="form-label">Nom</label>
                        <input type="text" class="form-control" id="last_name" name="last_name" required>
                    </div>
                    <div class="mb-3">
                        <label for="first_name" class="form-label">Prénom</label>
                        <input type="text" class="form-control" id="first_name" name="first_name" required>
                    </div>
                    <div class="mb-3">
                        <label for="employee_id" class="form-label">Matricule (Tag RH)</label>
                        <input type="text" class="form-control" id="employee_id" name="employee_id" required> 
                    </div>
                     <div class="mb-3">
                        <label for="job_title" class="form-label">Titre du Poste</label>
                        <input type="text" class="form-control" id="job_title" name="job_title">
                    </div>
                    <div class="mb-3">
                        <label for="department" class="form-label">Département</label>
                        <input type="text" class="form-control" id="department" name="department" required>
                    </div>
                    <button type="submit" name="add_user" class="btn btn-primary w-100">Ajouter l'Employé</button>
                </form>
            </div>
        </div>
    </div>
    
    <div class="col-md-8">
        <h3>Liste des Utilisateurs Actifs (<?php echo count(array_filter($users, fn($u) => $u['status'] == 'Actif')); ?>)</h3>
        <table class="table table-striped table-hover">
            <thead class="table-dark">
                <tr>
                    <th>Nom Complet</th>
                    <th>Département</th>
                    <th>Matricule</th>
                    <th>Statut</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $user): ?>
                <tr class="<?php echo ($user['status'] == 'Inactif') ? 'table-danger' : ''; ?>">
                    <td><?php echo htmlspecialchars($user['last_name']) . ' ' . htmlspecialchars($user['first_name']); ?></td>
                    <td><?php echo htmlspecialchars($user['department']); ?></td>
                    <td><?php echo htmlspecialchars($user['employee_id']); ?></td>
                    <td>
                        <?php if ($user['status'] == 'Actif'): ?>
                            <span class="badge bg-success">Actif</span>
                        <?php else: ?>
                            <span class="badge bg-danger">Inactif</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($users)): ?>
                    <tr><td colspan="4" class="text-center">Aucun utilisateur enregistré.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include('includes/footer.php'); ?>