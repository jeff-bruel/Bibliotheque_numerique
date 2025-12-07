<?php
session_start();
require_once 'connexion.php';

// Vérifier si l'utilisateur est connecté et est un admin
if (!isset($_SESSION['user_role']) || ($_SESSION['user_role'] !== 'admin' && $_SESSION['user_role'] !== 'superadmin')) {
    header('Location: login.php');
    exit();
}

$message = "";
$messageType = "";

// Traitement de la réinitialisation de mot de passe
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['reset_password'])) {
    $reset_id = $_POST['reset_id'];
    $new_password = $_POST['new_password'];
    
    if (!empty($new_password)) {
        // Récupérer les informations de la demande
        $stmt = $connexion->prepare("SELECT user_id FROM password_resets WHERE id = ? AND used = FALSE AND expires_at > NOW()");
        $stmt->bind_param("i", $reset_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $reset = $result->fetch_assoc();
            $user_id = $reset['user_id'];
            
            // Mettre à jour le mot de passe
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            $stmt = $connexion->prepare("UPDATE users SET password = ? WHERE id = ?");
            $stmt->bind_param("si", $hashed_password, $user_id);
            
            if ($stmt->execute()) {
                // Marquer la demande comme utilisée
                $stmt = $connexion->prepare("UPDATE password_resets SET used = TRUE WHERE id = ?");
                $stmt->bind_param("i", $reset_id);
                $stmt->execute();
                
                $message = "Mot de passe réinitialisé avec succès !";
                $messageType = "success";
            } else {
                $message = "Erreur lors de la mise à jour du mot de passe.";
                $messageType = "error";
            }
        } else {
            $message = "Demande de réinitialisation invalide ou expirée.";
            $messageType = "error";
        }
        $stmt->close();
    } else {
        $message = "Le mot de passe ne peut pas être vide !";
        $messageType = "error";
    }
}

// Récupérer toutes les demandes de réinitialisation en attente
$query = "SELECT pr.id, pr.token, pr.expires_at, pr.created_at, u.nom, u.prenom, u.email 
          FROM password_resets pr 
          JOIN users u ON pr.user_id = u.id 
          WHERE pr.used = FALSE 
          ORDER BY pr.created_at DESC";
$result = $connexion->query($query);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Gestion des Réinitialisations - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body>
    <div class="d-flex" id="wrapper">
        <!-- Sidebar -->
        <div class="bg-dark border-end" id="sidebar-wrapper">
            <div class="sidebar-heading text-white py-4 px-3">
                <h5>Bibliothèque Admin</h5>
            </div>
            <div class="list-group list-group-flush">
                <a href="dashboard_admin.php" class="list-group-item list-group-item-action bg-dark text-white">
                    <i class="bi bi-speedometer2"></i> Tableau de Bord
                </a>
                <a href="manage_resources.php" class="list-group-item list-group-item-action bg-dark text-white">
                    <i class="bi bi-book"></i> Gestion des Ressources
                </a>
                <a href="manage_users.php" class="list-group-item list-group-item-action bg-dark text-white">
                    <i class="bi bi-people"></i> Gestion des Utilisateurs
                </a>
                <a href="manage_access.php" class="list-group-item list-group-item-action bg-dark text-white">
                    <i class="bi bi-shield-lock"></i> Sécurité et Accès
                </a>
                <a href="manage_password_resets.php" class="list-group-item list-group-item-action bg-secondary text-white">
                    <i class="bi bi-key"></i> Réinitialisations
                </a>
            </div>
        </div>

        <!-- Page Content -->
        <div id="page-content-wrapper" class="flex-fill">
            <nav class="navbar navbar-expand-lg navbar-light bg-light border-bottom">
                <div class="container-fluid">
                    <h4 class="mb-0">Gestion des Réinitialisations de Mot de Passe</h4>
                </div>
            </nav>

            <div class="container-fluid py-4">
                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $messageType === 'success' ? 'success' : 'danger'; ?> alert-dismissible fade show">
                        <?php echo htmlspecialchars($message); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <div class="card">
                    <div class="card-header">
                        <h5>Demandes de Réinitialisation en Attente</h5>
                    </div>
                    <div class="card-body">
                        <?php if ($result->num_rows > 0): ?>
                            <div class="table-responsive">
                                <table class="table table-striped">
                                    <thead>
                                        <tr>
                                            <th>Utilisateur</th>
                                            <th>Email</th>
                                            <th>Code</th>
                                            <th>Date de demande</th>
                                            <th>Expire le</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php while ($row = $result->fetch_assoc()): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($row['prenom'] . ' ' . $row['nom']); ?></td>
                                                <td><?php echo htmlspecialchars($row['email']); ?></td>
                                                <td><code><?php echo substr($row['token'], 0, 8); ?></code></td>
                                                <td><?php echo date('d/m/Y H:i', strtotime($row['created_at'])); ?></td>
                                                <td>
                                                    <?php 
                                                    $expires = strtotime($row['expires_at']);
                                                    $now = time();
                                                    if ($expires < $now): 
                                                    ?>
                                                        <span class="badge bg-danger">Expiré</span>
                                                    <?php else: ?>
                                                        <span class="badge bg-success"><?php echo date('d/m/Y H:i', $expires); ?></span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <?php if ($expires >= $now): ?>
                                                        <button class="btn btn-sm btn-primary" onclick="showResetModal(<?php echo $row['id']; ?>, '<?php echo htmlspecialchars($row['prenom'] . ' ' . $row['nom']); ?>')">
                                                            <i class="bi bi-key"></i> Réinitialiser
                                                        </button>
                                                    <?php else: ?>
                                                        <span class="text-muted">Expiré</span>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endwhile; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <p class="text-muted">Aucune demande de réinitialisation en attente.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal de réinitialisation -->
    <div class="modal fade" id="resetModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Réinitialiser le mot de passe</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <p>Réinitialiser le mot de passe pour : <strong id="user-name"></strong></p>
                        <input type="hidden" id="reset-id" name="reset_id">
                        <div class="mb-3">
                            <label for="new-password" class="form-label">Nouveau mot de passe</label>
                            <input type="password" class="form-control" id="new-password" name="new_password" required minlength="6">
                            <div class="form-text">Le mot de passe doit contenir au moins 6 caractères.</div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" name="reset_password" class="btn btn-primary">Réinitialiser</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function showResetModal(resetId, userName) {
            document.getElementById('reset-id').value = resetId;
            document.getElementById('user-name').textContent = userName;
            new bootstrap.Modal(document.getElementById('resetModal')).show();
        }
    </script>

    <style>
        #wrapper {
            display: flex;
            width: 100%;
        }
        #sidebar-wrapper {
            width: 250px;
        }
        #page-content-wrapper {
            flex: 1;
        }
    </style>
</body>
</html>