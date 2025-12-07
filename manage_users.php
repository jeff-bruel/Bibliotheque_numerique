<?php
session_start();
include 'connexion.php';

// Vérifier si l'utilisateur est connecté et est un admin
if (!isset($_SESSION['user_role']) || ($_SESSION['user_role'] !== 'admin' && $_SESSION['user_role'] !== 'superadmin')) {
    header('Location: login.php');
    exit();
}

$nom = $_SESSION['user_nom'];
$prenom = $_SESSION['user_prenom'];
$message = "";

// Traitement des actions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'create':
                $nom_user = $_POST['nom'];
                $prenom_user = $_POST['prenom'];
                $email = $_POST['email'];
                $role = $_POST['role'];
                $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
                
                $stmt = $connexion->prepare("INSERT INTO users (nom, prenom, email, password, role, date_creation) VALUES (?, ?, ?, ?, ?, NOW())");
                $stmt->bind_param("ssss", $nom_user, $prenom_user, $email, $password, $role);
                
                if ($stmt->execute()) {
                    $message = "<div class='alert alert-success'>Utilisateur créé avec succès!</div>";
                } else {
                    $message = "<div class='alert alert-danger'>Erreur lors de la création de l'utilisateur.</div>";
                }
                $stmt->close();
                break;
                
            case 'toggle_status':
                $id = $_POST['id'];
                $current_status = $_POST['current_status'];
                $new_status = ($current_status == 'actif') ? 'bloque' : 'actif';
                
                $stmt = $connexion->prepare("UPDATE users SET statut = ? WHERE id = ?");
                $stmt->bind_param("si", $new_status, $id);
                
                if ($stmt->execute()) {
                    $action_text = ($new_status == 'bloque') ? 'bloqué' : 'débloqué';
                    $message = "<div class='alert alert-success'>Utilisateur $action_text avec succès!</div>";
                } else {
                    $message = "<div class='alert alert-danger'>Erreur lors de la modification du statut.</div>";
                }
                $stmt->close();
                break;
                
            case 'edit':
                $id = $_POST['id'];
                $nom_user = $_POST['nom'];
                $prenom_user = $_POST['prenom'];
                $email = $_POST['email'];
                $role = $_POST['role'];
                
                $stmt = $connexion->prepare("UPDATE users SET nom=?, prenom=?, email=?, role=? WHERE id=?");
                $stmt->bind_param("ssssi", $nom_user, $prenom_user, $email, $role, $id);
                
                if ($stmt->execute()) {
                    $message = "<div class='alert alert-success'>Utilisateur modifié avec succès!</div>";
                } else {
                    $message = "<div class='alert alert-danger'>Erreur lors de la modification.</div>";
                }
                $stmt->close();
                break;
        }
    }
}

// Récupérer tous les utilisateurs
$result = $connexion->query("SELECT *, DATE(date_creation) as date_creation_format FROM users ORDER BY date_creation DESC");
$users = $result->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Gestion des Utilisateurs - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body>
    <div class="d-flex" id="wrapper">
        <!-- Sidebar -->
        <div class="bg-dark border-end" id="sidebar-wrapper">
            <div class="sidebar-heading text-white py-4 px-3">
                <h5>Bibliothèque Admin</h5>
                <small>Bienvenue <?php echo htmlspecialchars($prenom . ' ' . $nom); ?></small>
            </div>
            <div class="list-group list-group-flush">
                <a href="dashboard_admin.php" class="list-group-item list-group-item-action bg-dark text-white">
                    <i class="bi bi-house"></i> Tableau de Bord
                </a>
                <a href="manage_resources.php" class="list-group-item list-group-item-action bg-dark text-white">
                    <i class="bi bi-book"></i> Gestion des Ressources
                </a>
                <a href="manage_users.php" class="list-group-item list-group-item-action bg-secondary text-white">
                    <i class="bi bi-people"></i> Gestion des Utilisateurs
                </a>
                <a href="manage_access.php" class="list-group-item list-group-item-action bg-dark text-white">
                    <i class="bi bi-shield-lock"></i> Sécurité et Accès
                </a>
                <a href="view_statistics.php" class="list-group-item list-group-item-action bg-dark text-white">
                    <i class="bi bi-graph-up"></i> Statistiques
                </a>
                <a href="system_config.php" class="list-group-item list-group-item-action bg-dark text-white">
                    <i class="bi bi-gear"></i> Configuration Système
                </a>
                <a href="monitor_messages.php" class="list-group-item list-group-item-action bg-dark text-white">
                    <i class="bi bi-chat-dots"></i> Messages Prof/Étudiant
                </a>
                <hr class="text-white">
                <a href="profile_admin.php" class="list-group-item list-group-item-action bg-dark text-white">
                    <i class="bi bi-person-circle"></i> Mon Profil
                </a>
                <a href="logout.php" class="list-group-item list-group-item-action bg-dark text-danger">
                    <i class="bi bi-box-arrow-right"></i> Déconnexion
                </a>
            </div>
        </div>

        <!-- Page Content -->
        <div id="page-content-wrapper" class="w-100">
            <nav class="navbar navbar-expand-lg navbar-light bg-light border-bottom">
                <div class="container-fluid">
                    <div class="d-flex align-items-center">
                        <a href="dashboard_admin.php" class="btn btn-outline-secondary me-3" title="Retour au tableau de bord">
                            <i class="bi bi-arrow-left"></i> Retour
                        </a>
                        <h4 class="mb-0">Gestion des Utilisateurs</h4>
                    </div>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addUserModal">
                        <i class="bi bi-person-plus"></i> Créer un Utilisateur
                    </button>
                </div>
            </nav>

            <div class="container-fluid p-4">
                <?php echo $message; ?>
                
                <div class="card">
                    <div class="card-header">
                        <h5><i class="bi bi-people"></i> Liste des Utilisateurs</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped table-hover">
                                <thead class="table-dark">
                                    <tr>
                                        <th>ID</th>
                                        <th>Nom</th>
                                        <th>Prénom</th>
                                        <th>Email</th>
                                        <th>Rôle</th>
                                        <th>Statut</th>
                                        <th>Date création</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($users as $user): ?>
                                    <tr>
                                        <td><?php echo $user['id']; ?></td>
                                        <td><?php echo htmlspecialchars($user['nom']); ?></td>
                                        <td><?php echo htmlspecialchars($user['prenom']); ?></td>
                                        <td><?php echo htmlspecialchars($user['email']); ?></td>
                                        <td>
                                            <span class="badge bg-<?php echo ($user['role'] == 'admin') ? 'danger' : (($user['role'] == 'professeur') ? 'warning' : 'info'); ?>">
                                                <?php echo ucfirst($user['role']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="badge bg-<?php echo (isset($user['statut']) && $user['statut'] == 'actif') ? 'success' : 'secondary'; ?>">
                                                <?php echo isset($user['statut']) ? ucfirst($user['statut']) : 'Non défini'; ?>
                                            </span>
                                        </td>
                                        <td><?php echo $user['date_creation_format']; ?></td>
                                        <td>
                                            <button class="btn btn-sm btn-info" onclick="viewUserActivity(<?php echo $user['id']; ?>)" title="Voir activités">
                                                <i class="bi bi-eye"></i>
                                            </button>
                                            <button class="btn btn-sm btn-warning" onclick="editUser(<?php echo $user['id']; ?>, '<?php echo addslashes($user['nom']); ?>', '<?php echo addslashes($user['prenom']); ?>', '<?php echo addslashes($user['email']); ?>', '<?php echo $user['role']; ?>')" title="Modifier">
                                                <i class="bi bi-pencil"></i>
                                            </button>
                                            <button class="btn btn-sm btn-<?php echo (isset($user['statut']) && $user['statut'] == 'actif') ? 'danger' : 'success'; ?>" onclick="toggleUserStatus(<?php echo $user['id']; ?>, '<?php echo isset($user['statut']) ? $user['statut'] : 'inactif'; ?>')" title="<?php echo (isset($user['statut']) && $user['statut'] == 'actif') ? 'Bloquer' : 'Débloquer'; ?>">
                                                <i class="bi bi-<?php echo (isset($user['statut']) && $user['statut'] == 'actif') ? 'lock' : 'unlock'; ?>"></i>
                                            </button>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Créer Utilisateur -->
    <div class="modal fade" id="addUserModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Créer un Utilisateur</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="add">
                        <div class="mb-3">
                            <label class="form-label">Nom</label>
                            <input type="text" class="form-control" name="nom" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Prénom</label>
                            <input type="text" class="form-control" name="prenom" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" class="form-control" name="email" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Mot de passe</label>
                            <input type="password" class="form-control" name="password" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Rôle</label>
                            <select class="form-control" name="role" required>
                                <option value="">Sélectionner un rôle</option>
                                <option value="etudiant">Étudiant</option>
                                <option value="professeur">Professeur</option>
                                <option value="admin">Administrateur</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn btn-primary">Créer</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Modifier Utilisateur -->
    <div class="modal fade" id="editUserModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Modifier l'Utilisateur</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="edit">
                        <input type="hidden" name="id" id="edit_id">
                        <div class="mb-3">
                            <label class="form-label">Nom</label>
                            <input type="text" class="form-control" name="nom" id="edit_nom" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Prénom</label>
                            <input type="text" class="form-control" name="prenom" id="edit_prenom" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" class="form-control" name="email" id="edit_email" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Rôle</label>
                            <select class="form-control" name="role" id="edit_role" required>
                                <option value="etudiant">Étudiant</option>
                                <option value="professeur">Professeur</option>
                                <option value="admin">Administrateur</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn btn-warning">Modifier</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function editUser(id, nom, prenom, email, role) {
            document.getElementById('edit_id').value = id;
            document.getElementById('edit_nom').value = nom;
            document.getElementById('edit_prenom').value = prenom;
            document.getElementById('edit_email').value = email;
            document.getElementById('edit_role').value = role;
            new bootstrap.Modal(document.getElementById('editUserModal')).show();
        }

        function toggleUserStatus(id, currentStatus) {
            const action = (currentStatus === 'actif') ? 'bloquer' : 'débloquer';
            if (confirm(`Êtes-vous sûr de vouloir ${action} cet utilisateur ?`)) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="action" value="toggle_status">
                    <input type="hidden" name="id" value="${id}">
                    <input type="hidden" name="current_status" value="${currentStatus}">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }

        function viewUserActivity(id) {
            // Redirection vers une page d'activité de l'utilisateur
            window.open(`user_activity.php?id=${id}`, '_blank');
        }
    </script>

    <style>
        #sidebar-wrapper { width: 250px; }
    </style>
</body>
</html>