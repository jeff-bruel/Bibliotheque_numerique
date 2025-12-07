<?php
// dashboard_admin.php

session_start();
require_once 'connexion.php';

// Vérifier si l'utilisateur est connecté et est un admin
if (!isset($_SESSION['user_role']) || ($_SESSION['user_role'] !== 'admin' && $_SESSION['user_role'] !== 'superadmin')) {
    header('Location: login.php');
    exit();
}

$nom = $_SESSION['user_nom'];
$prenom = $_SESSION['user_prenom'];

// Récupérer les statistiques réelles de la base de données
$stats = [];

// Compter les utilisateurs
$result = $connexion->query("SELECT COUNT(*) as total FROM users");
$stats['users'] = $result->fetch_assoc()['total'] ?? 0;

// Compter les documents
$result = $connexion->query("SELECT COUNT(*) as total FROM documents");
$stats['documents'] = $result->fetch_assoc()['total'] ?? 0;

// Compter les messages (si table existe)
$result = $connexion->query("SHOW TABLES LIKE 'messages'");
if ($result->num_rows > 0) {
    $result = $connexion->query("SELECT COUNT(*) as total FROM messages");
    $stats['messages'] = $result->fetch_assoc()['total'] ?? 0;
} else {
    $stats['messages'] = 0;
}

// Compter les connexions aujourd'hui (si table logs existe)
$result = $connexion->query("SHOW TABLES LIKE 'user_logs'");
if ($result->num_rows > 0) {
    $result = $connexion->query("SELECT COUNT(*) as total FROM user_logs WHERE DATE(login_time) = CURDATE()");
    $stats['connections'] = $result->fetch_assoc()['total'] ?? 0;
} else {
    $stats['connections'] = 0;
}

// Données pour les graphiques (derniers 7 jours)
$chartData = [];
for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $chartData['labels'][] = date('M j', strtotime($date));
    
    // Activité utilisateurs (connexions par jour)
    if ($result = $connexion->query("SHOW TABLES LIKE 'user_logs'")) {
        if ($result->num_rows > 0) {
            $result = $connexion->query("SELECT COUNT(*) as total FROM user_logs WHERE DATE(login_time) = '$date'");
            $chartData['activity'][] = $result->fetch_assoc()['total'] ?? 0;
        } else {
            $chartData['activity'][] = 0;
        }
    } else {
        $chartData['activity'][] = 0;
    }
}

// Données pour le graphique en barres (derniers 6 mois)
$barData = [];
for ($i = 5; $i >= 0; $i--) {
    $month = date('Y-m', strtotime("-$i months"));
    $barData['labels'][] = date('F', strtotime($month));
    
    // Documents ajoutés par mois
    $result = $connexion->query("SELECT COUNT(*) as total FROM documents WHERE DATE_FORMAT(date_creation, '%Y-%m') = '$month'");
    $barData['downloads'][] = $result->fetch_assoc()['total'] ?? 0;
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard - Bibliothèque Numérique</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="stylesheet" href="css/notifications.css">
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
                <a href="dashboard_admin.php" class="list-group-item list-group-item-action bg-secondary text-white">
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
                <a href="#" onclick="showVueEnsemble()" class="list-group-item list-group-item-action bg-dark text-white">
                    <i class="bi bi-eye"></i> Voir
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
        <div id="page-content-wrapper" class="flex-fill">
            <nav class="navbar navbar-expand-lg navbar-light bg-light border-bottom">
                <div class="container-fluid">
                    <h4 class="mb-0">Tableau de Bord Administrateur</h4>
                    <div class="dropdown">
                        <button class="btn btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown">
                            <i class="bi bi-person-circle"></i> <?php echo htmlspecialchars($prenom); ?>
                        </button>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="profile_admin.php"><i class="bi bi-person"></i> Mon Profil</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item text-danger" href="logout.php"><i class="bi bi-box-arrow-right"></i> Déconnexion</a></li>
                        </ul>
                    </div>
                </div>
            </nav>

            <div class="container-fluid py-4" id="main-content">
                <!-- Statistiques rapides -->
                <div class="row mb-4">
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="card border-left-primary shadow h-100 py-2">
                            <div class="card-body">
                                <div class="row no-gutters align-items-center">
                                    <div class="col mr-2">
                                        <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">Utilisateurs Totaux</div>
                                        <div class="h5 mb-0 font-weight-bold text-gray-800" id="users-count"><?php echo $stats['users']; ?></div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="bi bi-people fa-2x text-gray-300"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="card border-left-success shadow h-100 py-2">
                            <div class="card-body">
                                <div class="row no-gutters align-items-center">
                                    <div class="col mr-2">
                                        <div class="text-xs font-weight-bold text-success text-uppercase mb-1">Documents</div>
                                        <div class="h5 mb-0 font-weight-bold text-gray-800" id="documents-count"><?php echo $stats['documents']; ?></div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="bi bi-book fa-2x text-gray-300"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="card border-left-info shadow h-100 py-2">
                            <div class="card-body">
                                <div class="row no-gutters align-items-center">
                                    <div class="col mr-2">
                                        <div class="text-xs font-weight-bold text-info text-uppercase mb-1">Messages</div>
                                        <div class="h5 mb-0 font-weight-bold text-gray-800" id="messages-count"><?php echo $stats['messages']; ?></div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="bi bi-chat-dots fa-2x text-gray-300"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="card border-left-warning shadow h-100 py-2">
                            <div class="card-body">
                                <div class="row no-gutters align-items-center">
                                    <div class="col mr-2">
                                        <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">Connexions Aujourd'hui</div>
                                        <div class="h5 mb-0 font-weight-bold text-gray-800" id="connections-count"><?php echo $stats['connections']; ?></div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="bi bi-graph-up fa-2x text-gray-300"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Graphiques -->
                <div class="row">
                    <div class="col-xl-8 col-lg-7">
                        <div class="card shadow mb-4">
                            <div class="card-header py-3">
                                <h6 class="m-0 font-weight-bold text-primary">Activité des Utilisateurs</h6>
                            </div>
                            <div class="card-body">
                                <canvas id="lineChart" width="400" height="200"></canvas>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-4 col-lg-5">
                        <div class="card shadow mb-4">
                            <div class="card-header py-3">
                                <h6 class="m-0 font-weight-bold text-primary">Documents Ajoutés</h6>
                            </div>
                            <div class="card-body">
                                <canvas id="barChart" width="400" height="200"></canvas>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/notifications.js"></script>
    <script>
        // Vérifier que le DOM est chargé avant d'initialiser
        document.addEventListener('DOMContentLoaded', function() {
            // Initialiser le système de notifications
            let notifications;
            try {
                notifications = new NotificationSystem();
            } catch (error) {
                console.error('Erreur lors de l\'initialisation des notifications:', error);
            }

            // Fonction pour la vue d'ensemble
            window.showVueEnsemble = function() {
                try {
                    const content = `
                        <div class="container-fluid py-4">
                            <h2><i class="bi bi-eye"></i> Vue d'ensemble</h2>
                            <div class="row">
                                <div class="col-12">
                                    <div class="card">
                                        <div class="card-header">
                                            <h5>Résumé des activités système</h5>
                                        </div>
                                        <div class="card-body">
                                            <div class="table-responsive">
                                                <table class="table table-striped">
                                                    <thead>
                                                        <tr>
                                                            <th>Module</th>
                                                            <th>Statut</th>
                                                            <th>Dernière activité</th>
                                                            <th>Actions</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        <tr>
                                                            <td><i class="bi bi-people"></i> Utilisateurs</td>
                                                            <td><span class="badge bg-success">Actif</span></td>
                                                            <td>Il y a 5 min</td>
                                                            <td><a href="manage_users.php" class="btn btn-sm btn-primary">Gérer</a></td>
                                                        </tr>
                                                        <tr>
                                                            <td><i class="bi bi-book"></i> Ressources</td>
                                                            <td><span class="badge bg-success">Actif</span></td>
                                                            <td>Il y a 1h</td>
                                                            <td><a href="manage_resources.php" class="btn btn-sm btn-primary">Gérer</a></td>
                                                        </tr>
                                                        <tr>
                                                            <td><i class="bi bi-shield-lock"></i> Sécurité</td>
                                                            <td><span class="badge bg-warning">Attention</span></td>
                                                            <td>Il y a 2h</td>
                                                            <td><a href="manage_access.php" class="btn btn-sm btn-warning">Vérifier</a></td>
                                                        </tr>
                                                    </tbody>
                                                </table>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="row mt-4">
                                <div class="col-12">
                                    <button onclick="loadDashboard()" class="btn btn-primary">
                                        <i class="bi bi-arrow-left"></i> Retour au tableau de bord
                                    </button>
                                </div>
                            </div>
                        </div>
                    `;
                    
                    const pageContentWrapper = document.getElementById('page-content-wrapper');
                    if (pageContentWrapper) {
                        pageContentWrapper.innerHTML = `
                            <nav class="navbar navbar-expand-lg navbar-light bg-light border-bottom">
                                <div class="container-fluid">
                                    <h4 class="mb-0">Vue d'ensemble</h4>
                                </div>
                            </nav>
                            ${content}
                        `;
                    } else {
                        console.error('Élément page-content-wrapper non trouvé');
                    }
                } catch (error) {
                    console.error('Erreur dans showVueEnsemble:', error);
                    alert('Une erreur s\'est produite lors de l\'affichage de la vue d\'ensemble.');
                }
            };

            window.loadDashboard = function() {
                location.reload();
            };

            // Fonction pour actualiser les statistiques
            function refreshStats() {
                fetch('get_stats.php')
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            document.getElementById('users-count').textContent = data.stats.users;
                            document.getElementById('documents-count').textContent = data.stats.documents;
                            document.getElementById('messages-count').textContent = data.stats.messages;
                            document.getElementById('connections-count').textContent = data.stats.connections;
                            
                            // Mettre à jour les graphiques
                            updateCharts(data.chartData, data.barData);
                        }
                    })
                    .catch(error => {
                        console.error('Erreur lors de l\'actualisation des statistiques:', error);
                    });
            }

            // Actualiser les statistiques toutes les 30 secondes
            setInterval(refreshStats, 30000);

            // Line Chart avec données dynamiques
            const ctxLine = document.getElementById('lineChart').getContext('2d');
            const lineChart = new Chart(ctxLine, {
                type: 'line',
                data: {
                    labels: <?php echo json_encode($chartData['labels']); ?>,
                    datasets: [{
                        label: 'Connexions',
                        data: <?php echo json_encode($chartData['activity']); ?>,
                        fill: true,
                        borderColor: 'rgba(78, 115, 223, 1)',
                        backgroundColor: 'rgba(78, 115, 223, 0.2)'
                    }]
                },
                options: {
                    responsive: true,
                    scales: {
                        y: {
                            beginAtZero: true
                        }
                    }
                }
            });

            // Bar Chart avec données dynamiques
            const ctxBar = document.getElementById('barChart').getContext('2d');
            const barChart = new Chart(ctxBar, {
                type: 'bar',
                data: {
                    labels: <?php echo json_encode($barData['labels']); ?>,
                    datasets: [{
                        label: 'Documents ajoutés',
                        data: <?php echo json_encode($barData['downloads']); ?>,
                        backgroundColor: 'rgba(78, 115, 223, 1)'
                    }]
                },
                options: {
                    responsive: true,
                    scales: {
                        y: {
                            beginAtZero: true
                        }
                    }
                }
            });

            function updateCharts(chartData, barData) {
                lineChart.data.labels = chartData.labels;
                lineChart.data.datasets[0].data = chartData.activity;
                lineChart.update();

                barChart.data.labels = barData.labels;
                barChart.data.datasets[0].data = barData.downloads;
                barChart.update();
            }
        });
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
        .border-left-primary {
            border-left: 0.25rem solid #4e73df !important;
        }
        .border-left-success {
            border-left: 0.25rem solid #1cc88a !important;
        }
        .border-left-info {
            border-left: 0.25rem solid #36b9cc !important;
        }
        .border-left-warning {
            border-left: 0.25rem solid #f6c23e !important;
        }
    </style>
</body>
</html>
