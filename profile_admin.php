<?php
session_start();
include 'connexion.php';

// Vérifier si l'utilisateur est connecté et est un admin
if (!isset($_SESSION['user_role']) || ($_SESSION['user_role'] !== 'admin' && $_SESSION['user_role'] !== 'superadmin')) {
    header('Location: login.php');
    exit();
}

$message = "";
$user_id = $_SESSION['user_id'];

// Traitement de la mise à jour du profil
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['update_profile'])) {
        $nom = $_POST['nom'];
        $prenom = $_POST['prenom'];
        $email = $_POST['email'];
        
        $stmt = $connexion->prepare("UPDATE users SET nom = ?, prenom = ?, email = ? WHERE id = ?");
        $stmt->bind_param("sssi", $nom, $prenom, $email, $user_id);
        
        if ($stmt->execute()) {
            $_SESSION['user_nom'] = $nom;
            $_SESSION['user_prenom'] = $prenom;
            $message = "<div class='alert alert-success'>Profil mis à jour avec succès!</div>";
        } else {
            $message = "<div class='alert alert-danger'>Erreur lors de la mise à jour du profil.</div>";
        }
        $stmt->close();
    }
    
    if (isset($_POST['change_password'])) {
        $current_password = $_POST['current_password'];
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];
        
        // Vérifier le mot de passe actuel
        $stmt = $connexion->prepare("SELECT password FROM users WHERE id = ?");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();
        
        if (password_verify($current_password, $user['password'])) {
            if ($new_password === $confirm_password) {
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                $stmt = $connexion->prepare("UPDATE users SET password = ? WHERE id = ?");
                $stmt->bind_param("si", $hashed_password, $user_id);
                
                if ($stmt->execute()) {
                    $message = "<div class='alert alert-success'>Mot de passe changé avec succès!</div>";
                } else {
                    $message = "<div class='alert alert-danger'>Erreur lors du changement de mot de passe.</div>";
                }
            } else {
                $message = "<div class='alert alert-danger'>Les nouveaux mots de passe ne correspondent pas.</div>";
            }
        } else {
            $message = "<div class='alert alert-danger'>Mot de passe actuel incorrect.</div>";
        }
        $stmt->close();
    }
}

// Récupérer les informations de l'utilisateur
$stmt = $connexion->prepare("SELECT * FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user_info = $result->fetch_assoc();
$stmt->close();

$nom = $_SESSION['user_nom'];
$prenom = $_SESSION['user_prenom'];
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Mon Profil - Admin</title>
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
                <a href="profile_admin.php" class="list-group-item list-group-item-action bg-secondary text-white">
                    <i class="bi bi-person-circle"></i> Mon Profil
                </a>
                <a href="logout.php" class="list-group-item list-group-item-action bg-dark text-danger">
                    <i class="bi bi-box-arrow-right"></i> Déconnexion
                </a>
            </div>
        </div>

        <!-- Page Content -->
        <div id="page-content-wrapper" class="flex-fill">
            <nav class="navbar navbar-expand-lg navbar-light bg-light border-bottom">
                <div class="container-fluid">
                    <h4 class="mb-0">Mon Profil</h4>
                </div>
            </nav>

            <div class="container-fluid py-4">
                <?php echo $message; ?>
                
                <div class="row">
                    <div class="col-lg-6">
                        <div class="card shadow mb-4">
                            <div class="card-header">
                                <h6 class="m-0 font-weight-bold text-primary">Informations Personnelles</h6>
                            </div>
                            <div class="card-body">
                                <form method="POST">
                                    <div class="mb-3">
                                        <label class="form-label">Nom</label>
                                        <input type="text" class="form-control" name="nom" value="<?php echo htmlspecialchars($user_info['nom']); ?>" required>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Prénom</label>
                                        <input type="text" class="form-control" name="prenom" value="<?php echo htmlspecialchars($user_info['prenom']); ?>" required>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Email</label>
                                        <input type="email" class="form-control" name="email" value="<?php echo htmlspecialchars($user_info['email']); ?>" required>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Rôle</label>
                                        <input type="text" class="form-control" value="<?php echo ucfirst($user_info['role']); ?>" readonly>
                                    </div>
                                    <button type="submit" name="update_profile" class="btn btn-primary">
                                        <i class="bi bi-check-circle"></i> Mettre à jour
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-lg-6">
                        <div class="card shadow mb-4">
                            <div class="card-header">
                                <h6 class="m-0 font-weight-bold text-primary">Changer le Mot de Passe</h6>
                            </div>
                            <div class="card-body">
                                <form method="POST">
                                    <div class="mb-3">
                                        <label class="form-label">Mot de passe actuel</label>
                                        <input type="password" class="form-control" name="current_password" required>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Nouveau mot de passe</label>
                                        <input type="password" class="form-control" name="new_password" required>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Confirmer le nouveau mot de passe</label>
                                        <input type="password" class="form-control" name="confirm_password" required>
                                    </div>
                                    <button type="submit" name="change_password" class="btn btn-warning">
                                        <i class="bi bi-key"></i> Changer le mot de passe
                                    </button>
                                </form>
                            </div>
                        </div>
                        
                        <div class="card shadow">
                            <div class="card-header">
                                <h6 class="m-0 font-weight-bold text-primary">Informations du Compte</h6>
                            </div>
                            <div class="card-body">
                                <p><strong>Date de création:</strong> <?php echo $user_info['date_creation']; ?></p>
                                <p><strong>Statut:</strong> 
                                    <span class="badge bg-<?php echo $user_info['statut'] == 'actif' ? 'success' : 'danger'; ?>">
                                        <?php echo ucfirst($user_info['statut']); ?>
                                    </span>
                                </p>
                                <p><strong>ID Utilisateur:</strong> <?php echo $user_info['id']; ?></p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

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