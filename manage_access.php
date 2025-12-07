<?php
session_start();

// Check if user is admin or superadmin
if (!isset($_SESSION['user_role']) || ($_SESSION['user_role'] !== 'admin' && $_SESSION['user_role'] !== 'superadmin')) {
    header("Location: login.php");
    exit();
}

include 'connexion.php';

$message = "";
$messageType = "";

// Handle password reset
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['reset_password'])) {
    $user_id = $_POST['user_id'];
    $new_password = $_POST['new_password'];
    
    if (!empty($new_password)) {
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        
        $stmt = $connexion->prepare("UPDATE users SET mot_de_passe = ? WHERE id = ?");
        $stmt->bind_param("si", $hashed_password, $user_id);
        
        if ($stmt->execute()) {
            $message = "Password updated successfully!";
            $messageType = "success";
        } else {
            $message = "Error updating password: " . $connexion->error;
            $messageType = "error";
        }
        $stmt->close();
    } else {
        $message = "Password cannot be empty!";
        $messageType = "error";
    }
}

// Handle user blocking/unblocking
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['toggle_status'])) {
    $user_id = $_POST['user_id'];
    $current_status = $_POST['current_status'];
    $new_status = ($current_status == 'active') ? 'blocked' : 'active';
    
    $stmt = $connexion->prepare("UPDATE users SET statut = ? WHERE id = ?");
    $stmt->bind_param("si", $new_status, $user_id);
    
    if ($stmt->execute()) {
        $action = ($new_status == 'blocked') ? 'blocked' : 'unblocked';
        $message = "User successfully $action!";
        $messageType = "success";
    } else {
        $message = "Error updating user status: " . $connexion->error;
        $messageType = "error";
    }
    $stmt->close();
}

// Get all users
$users_query = "SELECT id, nom, prenom, email, role, statut, date_creation FROM users ORDER BY date_creation DESC";
$users_result = $connexion->query($users_query);
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>Manage Access - Admin Dashboard</title>
    <meta content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" name="viewport">
    <link rel="stylesheet" href="dist/css/AdminLTE.min.css">
    <link rel="stylesheet" href="dist/css/skins/skin-blue.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.5.0/css/font-awesome.min.css">
    <style>
        .content-wrapper {
            margin-left: 0;
            padding: 20px;
        }
        .user-table {
            background: white;
            border-radius: 5px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .status-active {
            color: #00a65a;
            font-weight: bold;
        }
        .status-blocked {
            color: #dd4b39;
            font-weight: bold;
        }
        .btn-sm {
            padding: 5px 10px;
            font-size: 12px;
        }
        .alert {
            padding: 15px;
            margin-bottom: 20px;
            border: 1px solid transparent;
            border-radius: 4px;
        }
        .alert-success {
            color: #3c763d;
            background-color: #dff0d8;
            border-color: #d6e9c6;
        }
        .alert-error {
            color: #a94442;
            background-color: #f2dede;
            border-color: #ebccd1;
        }
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.4);
        }
        .modal-content {
            background-color: #fefefe;
            margin: 15% auto;
            padding: 20px;
            border: 1px solid #888;
            width: 400px;
            border-radius: 5px;
        }
        .close {
            color: #aaa;
            float: right;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
        }
        .close:hover {
            color: black;
        }
    </style>
</head>
<body class="hold-transition skin-blue sidebar-mini">
    <div class="wrapper">
        <div class="content-wrapper">
            <section class="content-header">
                <h1>
                    Manage User Access
                    <small>Control user passwords and access permissions</small>
                </h1>
                <div style="margin-top: 15px;">
                    <a href="dashboard_admin.php" class="btn btn-default">
                        <i class="fa fa-arrow-left"></i> Back to Dashboard
                    </a>
                </div>
            </section>

            <section class="content">
                <?php if (!empty($message)): ?>
                    <div class="alert alert-<?php echo $messageType; ?>">
                        <?php echo htmlspecialchars($message); ?>
                    </div>
                <?php endif; ?>

                <div class="card shadow-lg border-0 table-modern">
                    <div class="card-header bg-gradient-primary text-white border-0">
                        <div class="d-flex justify-content-between align-items-center">
                            <h5 class="m-0 font-weight-bold">
                                <i class="fas fa-shield-alt me-2"></i> 
                                Gestion des Accès Utilisateurs
                                <span class="badge bg-light text-primary ms-2"><?php echo $users_result->num_rows; ?></span>
                            </h5>
                            <div class="d-flex gap-2">
                                <input type="text" class="form-control form-control-sm" id="searchUsers" placeholder="Rechercher un utilisateur..." style="width: 250px;">
                                <button class="btn btn-light btn-sm" onclick="refreshUsers()">
                                    <i class="fas fa-sync-alt"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0 modern-table" id="usersTable">
                                <thead class="table-dark">
                                    <tr>
                                        <th class="border-0">
                                            <div class="d-flex align-items-center">
                                                <i class="fas fa-user me-2"></i> Utilisateur
                                                <i class="fas fa-sort ms-1 text-muted sort-icon" style="font-size: 0.8em; cursor: pointer;"></i>
                                            </div>
                                        </th>
                                        <th class="border-0">
                                            <div class="d-flex align-items-center">
                                                <i class="fas fa-envelope me-2"></i> Email
                                                <i class="fas fa-sort ms-1 text-muted sort-icon" style="font-size: 0.8em; cursor: pointer;"></i>
                                            </div>
                                        </th>
                                        <th class="border-0">
                                            <div class="d-flex align-items-center">
                                                <i class="fas fa-user-tag me-2"></i> Rôle
                                                <i class="fas fa-sort ms-1 text-muted sort-icon" style="font-size: 0.8em; cursor: pointer;"></i>
                                            </div>
                                        </th>
                                        <th class="border-0">
                                            <div class="d-flex align-items-center">
                                                <i class="fas fa-circle me-2"></i> Statut
                                                <i class="fas fa-sort ms-1 text-muted sort-icon" style="font-size: 0.8em; cursor: pointer;"></i>
                                            </div>
                                        </th>
                                        <th class="border-0">
                                            <div class="d-flex align-items-center">
                                                <i class="fas fa-calendar-plus me-2"></i> Inscription
                                                <i class="fas fa-sort ms-1 text-muted sort-icon" style="font-size: 0.8em; cursor: pointer;"></i>
                                            </div>
                                        </th>
                                        <th class="border-0 text-center">
                                            <i class="fas fa-cogs me-2"></i> Actions
                                        </th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($user = $users_result->fetch_assoc()): ?>
                                        <tr class="table-row-hover">
                                            <td class="align-middle">
                                                <div class="d-flex align-items-center">
                                                    <div class="user-avatar me-3">
                                                        <div class="avatar-circle bg-<?php echo ($user['role'] == 'admin' || $user['role'] == 'superadmin') ? 'danger' : ($user['role'] == 'professeur' ? 'warning' : 'info'); ?>">
                                                            <i class="fas fa-<?php echo ($user['role'] == 'admin' ? 'shield-alt' : ($user['role'] == 'professeur' ? 'chalkboard-teacher' : 'user-graduate')); ?> text-white"></i>
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <div class="fw-bold text-dark"><?php echo htmlspecialchars($user['nom'] . ' ' . $user['prenom']); ?></div>
                                                        <small class="text-muted">ID: <?php echo $user['id']; ?></small>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="align-middle">
                                                <div class="d-flex align-items-center">
                                                    <i class="fas fa-envelope text-muted me-2"></i>
                                                    <span><?php echo htmlspecialchars($user['email']); ?></span>
                                                </div>
                                            </td>
                                            <td class="align-middle">
                                                <span class="badge bg-<?php echo ($user['role'] == 'admin' || $user['role'] == 'superadmin') ? 'danger' : ($user['role'] == 'professeur' ? 'warning' : 'info'); ?> rounded-pill px-3 py-2">
                                                    <i class="fas fa-<?php echo ($user['role'] == 'admin' ? 'shield-alt' : ($user['role'] == 'professeur' ? 'chalkboard-teacher' : 'user-graduate')); ?> me-1"></i>
                                                    <?php echo ucfirst($user['role']); ?>
                                                </span>
                                            </td>
                                            <td class="align-middle">
                                                <span class="status-badge status-<?php echo $user['statut']; ?>">
                                                    <i class="fas fa-<?php echo ($user['statut'] == 'active') ? 'check-circle' : 'times-circle'; ?> me-1"></i>
                                                    <?php echo ucfirst($user['statut']); ?>
                                                </span>
                                            </td>
                                            <td class="align-middle">
                                                <div class="text-dark fw-medium"><?php echo date('d/m/Y', strtotime($user['date_creation'])); ?></div>
                                                <small class="text-muted"><?php echo date('H:i', strtotime($user['date_creation'])); ?></small>
                                            </td>
                                            <td class="align-middle text-center">
                                                <div class="btn-group" role="group">
                                                    <button class="btn btn-sm btn-outline-primary rounded-pill me-1" onclick="openPasswordModal(<?php echo $user['id']; ?>, '<?php echo htmlspecialchars($user['nom'] . ' ' . $user['prenom']); ?>')" title="Réinitialiser mot de passe">
                                                        <i class="fas fa-key"></i>
                                                    </button>
                                                    <button class="btn btn-sm btn-outline-<?php echo ($user['statut'] == 'active') ? 'warning' : 'success'; ?> rounded-pill" onclick="toggleUserStatus(<?php echo $user['id']; ?>, '<?php echo $user['statut']; ?>')" title="<?php echo ($user['statut'] == 'active') ? 'Bloquer' : 'Débloquer'; ?>">
                                                        <i class="fas fa-<?php echo ($user['statut'] == 'active') ? 'ban' : 'check'; ?>"></i>
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                        
                        <!-- Footer avec statistiques -->
                        <div class="card-footer bg-light border-0">
                            <div class="d-flex justify-content-between align-items-center">
                                <div class="text-muted">
                                    <small>Total: <?php echo $users_result->num_rows; ?> utilisateur(s)</small>
                                </div>
                                <div class="d-flex gap-2">
                                    <button class="btn btn-sm btn-outline-secondary" onclick="refreshUsers()">
                                        <i class="fas fa-sync-alt"></i> Actualiser
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Bouton retour stylisé -->
                <div class="mt-4 text-center">
                    <a href="dashboard_admin.php" class="btn btn-lg btn-gradient-primary shadow-lg btn-return">
                        <i class="fas fa-arrow-left-circle me-2"></i>
                        Retour au Tableau de Bord
                    </a>
                </div>
                
                <style>
                /* Styles pour le tableau moderne */
                .table-modern {
                    border-radius: 15px;
                    overflow: hidden;
                    transition: all 0.3s ease;
                }
                
                .bg-gradient-primary {
                    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                }
                
                .modern-table thead th {
                    background: linear-gradient(135deg, #2c3e50 0%, #34495e 100%);
                    color: white;
                    font-weight: 600;
                    text-transform: uppercase;
                    font-size: 0.85em;
                    letter-spacing: 0.5px;
                    padding: 15px 12px;
                }
                
                .table-row-hover:hover {
                    background: linear-gradient(135deg, #f8f9ff 0%, #e3f2fd 100%);
                    transform: scale(1.01);
                    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
                    border-radius: 8px;
                }
                
                .user-avatar {
                    display: flex;
                    align-items: center;
                    justify-content: center;
                }
                
                .avatar-circle {
                    width: 40px;
                    height: 40px;
                    border-radius: 50%;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    font-size: 1.1em;
                }
                
                .status-badge {
                    padding: 6px 12px;
                    border-radius: 20px;
                    font-weight: 500;
                    font-size: 0.85em;
                }
                
                .status-active {
                    background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
                    color: white;
                }
                
                .status-blocked {
                    background: linear-gradient(135deg, #dc3545 0%, #fd7e14 100%);
                    color: white;
                }
                
                .btn-return {
                    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                    border: none;
                    color: white;
                    transition: all 0.3s ease;
                    text-decoration: none;
                }
                
                .btn-return:hover {
                    transform: translateY(-3px);
                    box-shadow: 0 10px 25px rgba(102, 126, 234, 0.4);
                    color: white;
                    text-decoration: none;
                }
                
                .sort-icon:hover {
                    color: #007bff !important;
                    transform: scale(1.2);
                }
                
                /* Animation d'entrée */
                @keyframes fadeInUp {
                    from {
                        opacity: 0;
                        transform: translateY(20px);
                    }
                    to {
                        opacity: 1;
                        transform: translateY(0);
                    }
                }
                
                .table-row-hover {
                    animation: fadeInUp 0.5s ease forwards;
                }
                </style>
            </section>
        </div>
    </div>

    <!-- Password Reset Modal -->
    <div id="passwordModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closePasswordModal()">&times;</span>
            <h3>Reset Password</h3>
            <form method="POST">
                <input type="hidden" id="modal_user_id" name="user_id">
                <div class="form-group">
                    <label>User:</label>
                    <p id="modal_user_name" style="font-weight: bold;"></p>
                </div>
                <div class="form-group">
                    <label for="new_password">New Password:</label>
                    <input type="password" id="new_password" name="new_password" class="form-control" required minlength="6">
                    <small class="text-muted">Minimum 6 characters</small>
                </div>
                <div class="form-group" style="margin-top: 20px;">
                    <button type="submit" name="reset_password" class="btn btn-primary">
                        <i class="fa fa-save"></i> Update Password
                    </button>
                    <button type="button" class="btn btn-default" onclick="closePasswordModal()">
                        Cancel
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openPasswordModal(userId, userName) {
            document.getElementById('modal_user_id').value = userId;
            document.getElementById('modal_user_name').textContent = userName;
            document.getElementById('new_password').value = '';
            document.getElementById('passwordModal').style.display = 'block';
        }

        function closePasswordModal() {
            document.getElementById('passwordModal').style.display = 'none';
        }

        // Close modal when clicking outside of it
        window.onclick = function(event) {
            var modal = document.getElementById('passwordModal');
            if (event.target == modal) {
                modal.style.display = 'none';
            }
        }
    </script>
</body>
</html>

<?php
$connexion->close();
?>