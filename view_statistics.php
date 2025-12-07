<?php
session_start();

if (!isset($_SESSION['user_role']) || ($_SESSION['user_role'] !== 'admin' && $_SESSION['user_role'] !== 'superadmin')) {
    header("Location: login.php");
    exit();
}

include 'connexion.php';

// Récupérer toutes les statistiques d'activité
$stats = [];

// Statistiques des utilisateurs par rôle
$role_query = "SELECT role, COUNT(*) as count FROM users GROUP BY role";
$role_result = $connexion->query($role_query);
$stats['roles'] = [];
while ($row = $role_result->fetch_assoc()) {
    $stats['roles'][$row['role']] = $row['count'];
}

// Inscriptions par mois (12 derniers mois)
$monthly_query = "SELECT DATE_FORMAT(date_creation, '%Y-%m') as month, COUNT(*) as count 
                 FROM users 
                 WHERE date_creation >= DATE_SUB(NOW(), INTERVAL 12 MONTH) 
                 GROUP BY DATE_FORMAT(date_creation, '%Y-%m') 
                 ORDER BY month";
$monthly_result = $connexion->query($monthly_query);
$stats['monthly'] = [];
while ($row = $monthly_result->fetch_assoc()) {
    $stats['monthly'][$row['month']] = $row['count'];
}

// Statut des utilisateurs
$status_query = "SELECT statut, COUNT(*) as count FROM users GROUP BY statut";
$status_result = $connexion->query($status_query);
$stats['status'] = [];
while ($row = $status_result->fetch_assoc()) {
    $stats['status'][$row['statut']] = $row['count'];
}

// Documents par catégorie
$doc_category_query = "SELECT categorie, COUNT(*) as count FROM documents GROUP BY categorie";
$doc_category_result = $connexion->query($doc_category_query);
$stats['doc_categories'] = [];
while ($row = $doc_category_result->fetch_assoc()) {
    $stats['doc_categories'][$row['categorie']] = $row['count'];
}

// Documents par matière
$doc_matiere_query = "SELECT matiere, COUNT(*) as count FROM documents WHERE matiere IS NOT NULL GROUP BY matiere";
$doc_matiere_result = $connexion->query($doc_matiere_query);
$stats['doc_matieres'] = [];
while ($row = $doc_matiere_result->fetch_assoc()) {
    $stats['doc_matieres'][$row['matiere']] = $row['count'];
}

// Activité de téléchargement (si table existe)
$download_query = "SELECT DATE(date_telechargement) as date, COUNT(*) as count 
                  FROM telechargements 
                  WHERE date_telechargement >= DATE_SUB(NOW(), INTERVAL 30 DAY) 
                  GROUP BY DATE(date_telechargement) 
                  ORDER BY date";
$download_result = $connexion->query($download_query);
$stats['downloads'] = [];
if ($download_result) {
    while ($row = $download_result->fetch_assoc()) {
        $stats['downloads'][$row['date']] = $row['count'];
    }
}

// Messages échangés (si table existe)
$messages_query = "SELECT DATE(date_envoi) as date, COUNT(*) as count 
                  FROM messages 
                  WHERE date_envoi >= DATE_SUB(NOW(), INTERVAL 30 DAY) 
                  GROUP BY DATE(date_envoi) 
                  ORDER BY date";
$messages_result = $connexion->query($messages_query);
$stats['messages'] = [];
if ($messages_result) {
    while ($row = $messages_result->fetch_assoc()) {
        $stats['messages'][$row['date']] = $row['count'];
    }
}

// Totaux
$total_users = array_sum($stats['roles']);
$active_users = isset($stats['status']['active']) ? $stats['status']['active'] : 0;
$blocked_users = isset($stats['status']['blocked']) ? $stats['status']['blocked'] : 0;
$total_documents = array_sum($stats['doc_categories']);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>Statistiques Interactives - Bibliothèque Numérique</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chartjs-adapter-date-fns/dist/chartjs-adapter-date-fns.bundle.min.js"></script>
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .container-fluid {
            padding: 20px;
        }
        .stats-card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            padding: 25px;
            margin-bottom: 25px;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        .stats-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 40px rgba(0,0,0,0.15);
        }
        .stat-number {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
            border-radius: 15px;
            text-align: center;
            margin-bottom: 20px;
        }
        .stat-number h3 {
            margin: 0;
            font-size: 2.5em;
            font-weight: bold;
        }
        .stat-number p {
            margin: 5px 0 0 0;
            opacity: 0.9;
            font-size: 1.1em;
        }
        .chart-container {
            position: relative;
            height: 400px;
            margin: 20px 0;
        }
        .back-btn {
            background: linear-gradient(135deg, #ff6b6b 0%, #ee5a24 100%);
            border: none;
            color: white;
            padding: 12px 30px;
            border-radius: 25px;
            font-weight: 500;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
        }
        .back-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(238, 90, 36, 0.4);
            color: white;
            text-decoration: none;
        }
        .page-header {
            background: rgba(255,255,255,0.1);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 20px;
            margin-bottom: 30px;
            color: white;
        }
        .filter-buttons {
            margin-bottom: 20px;
        }
        .filter-btn {
            margin: 5px;
            border-radius: 20px;
            padding: 8px 20px;
            transition: all 0.3s ease;
        }
        .filter-btn.active {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            color: white;
        }
        .activity-indicator {
            display: inline-block;
            width: 10px;
            height: 10px;
            background: #28a745;
            border-radius: 50%;
            margin-right: 5px;
            animation: pulse 2s infinite;
        }
        @keyframes pulse {
            0% { opacity: 1; }
            50% { opacity: 0.5; }
            100% { opacity: 1; }
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <!-- En-tête -->
        <div class="page-header">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1><i class="bi bi-graph-up"></i> Statistiques Interactives</h1>
                    <p class="mb-0"><span class="activity-indicator"></span>Données en temps réel de la bibliothèque numérique</p>
                </div>
                <a href="dashboard_admin.php" class="back-btn">
                    <i class="bi bi-arrow-left"></i> Retour au Tableau de Bord
                </a>
            </div>
        </div>

        <!-- Cartes de statistiques rapides -->
        <div class="row">
            <div class="col-xl-3 col-md-6 mb-4">
                <div class="stat-number" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                    <h3><?php echo $total_users; ?></h3>
                    <p><i class="bi bi-people"></i> Utilisateurs Totaux</p>
                </div>
            </div>
            <div class="col-xl-3 col-md-6 mb-4">
                <div class="stat-number" style="background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);">
                    <h3><?php echo $active_users; ?></h3>
                    <p><i class="bi bi-check-circle"></i> Utilisateurs Actifs</p>
                </div>
            </div>
            <div class="col-xl-3 col-md-6 mb-4">
                <div class="stat-number" style="background: linear-gradient(135deg, #fc466b 0%, #3f5efb 100%);">
                    <h3><?php echo $total_documents; ?></h3>
                    <p><i class="bi bi-book"></i> Documents</p>
                </div>
            </div>
            <div class="col-xl-3 col-md-6 mb-4">
                <div class="stat-number" style="background: linear-gradient(135deg, #fdbb2d 0%, #22c1c3 100%);">
                    <h3><?php echo isset($stats['roles']['professeur']) ? $stats['roles']['professeur'] : 0; ?></h3>
                    <p><i class="bi bi-mortarboard"></i> Professeurs</p>
                </div>
            </div>
        </div>

        <!-- Filtres pour les graphiques -->
        <div class="stats-card">
            <h5><i class="bi bi-funnel"></i> Filtres d'Affichage</h5>
            <div class="filter-buttons">
                <button class="btn btn-outline-primary filter-btn active" onclick="showChart('users')">
                    <i class="bi bi-people"></i> Utilisateurs
                </button>
                <button class="btn btn-outline-success filter-btn" onclick="showChart('documents')">
                    <i class="bi bi-book"></i> Documents
                </button>
                <button class="btn btn-outline-info filter-btn" onclick="showChart('activity')">
                    <i class="bi bi-activity"></i> Activité
                </button>
                <button class="btn btn-outline-warning filter-btn" onclick="showChart('all')">
                    <i class="bi bi-grid"></i> Vue d'ensemble
                </button>
            </div>
        </div>

        <!-- Graphiques -->
        <div id="users-charts" class="chart-section">
            <div class="row">
                <div class="col-md-6">
                    <div class="stats-card">
                        <h5><i class="bi bi-pie-chart"></i> Répartition par Rôle</h5>
                        <div class="chart-container">
                            <canvas id="roleChart"></canvas>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="stats-card">
                        <h5><i class="bi bi-bar-chart"></i> Statut des Utilisateurs</h5>
                        <div class="chart-container">
                            <canvas id="statusChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
            <div class="row">
                <div class="col-12">
                    <div class="stats-card">
                        <h5><i class="bi bi-graph-up"></i> Inscriptions (12 derniers mois)</h5>
                        <div class="chart-container">
                            <canvas id="monthlyChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div id="documents-charts" class="chart-section" style="display: none;">
            <div class="row">
                <div class="col-md-6">
                    <div class="stats-card">
                        <h5><i class="bi bi-tags"></i> Documents par Catégorie</h5>
                        <div class="chart-container">
                            <canvas id="docCategoryChart"></canvas>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="stats-card">
                        <h5><i class="bi bi-book-half"></i> Documents par Matière</h5>
                        <div class="chart-container">
                            <canvas id="docMatiereChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div id="activity-charts" class="chart-section" style="display: none;">
            <div class="row">
                <div class="col-md-6">
                    <div class="stats-card">
                        <h5><i class="bi bi-download"></i> Téléchargements (30 derniers jours)</h5>
                        <div class="chart-container">
                            <canvas id="downloadChart"></canvas>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="stats-card">
                        <h5><i class="bi bi-chat"></i> Messages (30 derniers jours)</h5>
                        <div class="chart-container">
                            <canvas id="messageChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div id="all-charts" class="chart-section" style="display: none;">
            <div class="row">
                <div class="col-md-4">
                    <div class="stats-card">
                        <h5><i class="bi bi-people"></i> Utilisateurs</h5>
                        <div class="chart-container" style="height: 300px;">
                            <canvas id="allUsersChart"></canvas>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="stats-card">
                        <h5><i class="bi bi-book"></i> Documents</h5>
                        <div class="chart-container" style="height: 300px;">
                            <canvas id="allDocsChart"></canvas>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="stats-card">
                        <h5><i class="bi bi-activity"></i> Activité</h5>
                        <div class="chart-container" style="height: 300px;">
                            <canvas id="allActivityChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Données PHP converties en JavaScript
        const statsData = {
            roles: <?php echo json_encode($stats['roles']); ?>,
            status: <?php echo json_encode($stats['status']); ?>,
            monthly: <?php echo json_encode($stats['monthly']); ?>,
            docCategories: <?php echo json_encode($stats['doc_categories']); ?>,
            docMatieres: <?php echo json_encode($stats['doc_matieres']); ?>,
            downloads: <?php echo json_encode($stats['downloads']); ?>,
            messages: <?php echo json_encode($stats['messages']); ?>
        };

        // Configuration des couleurs
        const colors = {
            primary: ['#667eea', '#764ba2', '#f093fb', '#f5576c', '#4facfe', '#00f2fe'],
            gradient: {
                blue: 'linear-gradient(135deg, #667eea 0%, #764ba2 100%)',
                green: 'linear-gradient(135deg, #11998e 0%, #38ef7d 100%)',
                red: 'linear-gradient(135deg, #fc466b 0%, #3f5efb 100%)',
                orange: 'linear-gradient(135deg, #fdbb2d 0%, #22c1c3 100%)'
            }
        };

        let charts = {};

        // Fonction pour afficher/masquer les sections de graphiques
        function showChart(section) {
            // Retirer la classe active de tous les boutons
            document.querySelectorAll('.filter-btn').forEach(btn => btn.classList.remove('active'));
            
            // Ajouter la classe active au bouton cliqué
            event.target.classList.add('active');
            
            // Masquer toutes les sections
            document.querySelectorAll('.chart-section').forEach(section => {
                section.style.display = 'none';
            });
            
            // Afficher la section sélectionnée
            document.getElementById(section + '-charts').style.display = 'block';
            
            // Initialiser les graphiques de la section si nécessaire
            switch(section) {
                case 'users':
                    initUserCharts();
                    break;
                case 'documents':
                    initDocumentCharts();
                    break;
                case 'activity':
                    initActivityCharts();
                    break;
                case 'all':
                    initAllCharts();
                    break;
            }
        }

        // Initialiser les graphiques utilisateurs
        function initUserCharts() {
            if (!charts.roleChart) {
                const ctx = document.getElementById('roleChart').getContext('2d');
                charts.roleChart = new Chart(ctx, {
                    type: 'doughnut',
                    data: {
                        labels: Object.keys(statsData.roles),
                        datasets: [{
                            data: Object.values(statsData.roles),
                            backgroundColor: colors.primary,
                            borderWidth: 0
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                position: 'bottom'
                            }
                        }
                    }
                });
            }

            if (!charts.statusChart) {
                const ctx = document.getElementById('statusChart').getContext('2d');
                charts.statusChart = new Chart(ctx, {
                    type: 'bar',
                    data: {
                        labels: Object.keys(statsData.status),
                        datasets: [{
                            label: 'Nombre d\'utilisateurs',
                            data: Object.values(statsData.status),
                            backgroundColor: ['#28a745', '#dc3545'],
                            borderRadius: 10
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        scales: {
                            y: {
                                beginAtZero: true
                            }
                        }
                    }
                });
            }

            if (!charts.monthlyChart) {
                const ctx = document.getElementById('monthlyChart').getContext('2d');
                charts.monthlyChart = new Chart(ctx, {
                    type: 'line',
                    data: {
                        labels: Object.keys(statsData.monthly),
                        datasets: [{
                            label: 'Nouvelles inscriptions',
                            data: Object.values(statsData.monthly),
                            borderColor: '#667eea',
                            backgroundColor: 'rgba(102, 126, 234, 0.1)',
                            tension: 0.4,
                            fill: true,
                            pointBackgroundColor: '#667eea',
                            pointBorderColor: '#fff',
                            pointBorderWidth: 2,
                            pointRadius: 6
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        interaction: {
                            intersect: false,
                            mode: 'index'
                        },
                        scales: {
                            y: {
                                beginAtZero: true
                            }
                        }
                    }
                });
            }
        }

        // Initialiser les graphiques documents
        function initDocumentCharts() {
            if (!charts.docCategoryChart) {
                const ctx = document.getElementById('docCategoryChart').getContext('2d');
                charts.docCategoryChart = new Chart(ctx, {
                    type: 'polarArea',
                    data: {
                        labels: Object.keys(statsData.docCategories),
                        datasets: [{
                            data: Object.values(statsData.docCategories),
                            backgroundColor: colors.primary
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false
                    }
                });
            }

            if (!charts.docMatiereChart) {
                const ctx = document.getElementById('docMatiereChart').getContext('2d');
                charts.docMatiereChart = new Chart(ctx, {
                    type: 'bar',
                    data: {
                        labels: Object.keys(statsData.docMatieres),
                        datasets: [{
                            label: 'Nombre de documents',
                            data: Object.values(statsData.docMatieres),
                            backgroundColor: colors.primary,
                            borderRadius: 10
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        indexAxis: 'y',
                        scales: {
                            x: {
                                beginAtZero: true
                            }
                        }
                    }
                });
            }
        }

        // Initialiser les graphiques d'activité
        function initActivityCharts() {
            if (!charts.downloadChart) {
                const ctx = document.getElementById('downloadChart').getContext('2d');
                charts.downloadChart = new Chart(ctx, {
                    type: 'line',
                    data: {
                        labels: Object.keys(statsData.downloads),
                        datasets: [{
                            label: 'Téléchargements',
                            data: Object.values(statsData.downloads),
                            borderColor: '#28a745',
                            backgroundColor: '
                    // Ajout de statistiques d'activité de la bibliothèque
                    $library_stats = [];
                    
                    // Statistiques des téléchargements
                    $download_query = "SELECT DATE(date_creation) as date, COUNT(*) as downloads 
                                    FROM documents 
                                    WHERE date_creation >= DATE_SUB(NOW(), INTERVAL 30 DAY) 
                                    GROUP BY DATE(date_creation) 
                                    ORDER BY date";
                    $download_result = $connexion->query($download_query);
                    $library_stats['downloads'] = [];
                    while ($row = $download_result->fetch_assoc()) {
                        $library_stats['downloads'][$row['date']] = $row['downloads'];
                    }
                    
                    // Statistiques des recherches (si table existe)
                    $search_query = "SELECT DATE(search_date) as date, COUNT(*) as searches 
                                     FROM search_logs 
                                     WHERE search_date >= DATE_SUB(NOW(), INTERVAL 30 DAY) 
                                     GROUP BY DATE(search_date) 
                                     ORDER BY date";
                    $search_result = $connexion->query($search_query);
                    $library_stats['searches'] = [];
                    if ($search_result) {
                        while ($row = $search_result->fetch_assoc()) {
                            $library_stats['searches'][$row['date']] = $row['searches'];
                        }
                    }
                    
                    // Graphique interactif des activités
                    <script>
                    // Graphique d'activité de la bibliothèque
                    const activityCtx = document.getElementById('activityChart').getContext('2d');
                    const activityChart = new Chart(activityCtx, {
                        type: 'line',
                        data: {
                            labels: <?php echo json_encode(array_keys($library_stats['downloads'])); ?>,
                            datasets: [{
                                label: 'Téléchargements',
                                data: <?php echo json_encode(array_values($library_stats['downloads'])); ?>,
                                borderColor: '#4e73df',
                                backgroundColor: 'rgba(78, 115, 223, 0.1)',
                                tension: 0.4
                            }, {
                                label: 'Recherches',
                                data: <?php echo json_encode(array_values($library_stats['searches'])); ?>,
                                borderColor: '#1cc88a',
                                backgroundColor: 'rgba(28, 200, 138, 0.1)',
                                tension: 0.4
                            }]
                        },
                        options: {
                            responsive: true,
                            interaction: {
                                intersect: false,
                                mode: 'index'
                            },
                            plugins: {
                                tooltip: {
                                    callbacks: {
                                        title: function(context) {
                                            return 'Date: ' + context[0].label;
                                        }
                                    }
                                }
                            },
                            scales: {
                                y: {
                                    beginAtZero: true
                                }
                            }
                        }
                    });
                    </script>
                    data: {
                        labels: Object.keys(statsData.downloads),
                        datasets: [{
                            label: 'Téléchargements',
                            data: Object.values(statsData.downloads),
                            borderColor: '#28a745',
                            backgroundColor: '
                    data: {
                        labels: Object.keys(statsData.messages),
                        datasets: [{
                            label: 'Messages',
                            data: Object.values(statsData.messages),
                            borderColor: '#11998e',
                            backgroundColor: ['#28a745', '#dc3545'],
                            borderRadius: 10
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        indexAxis: 'y',
                        scales: {
                            x: {
                                beginAtZero: true
                            }
                        }
                    }
                });
            }
        }

        // Initialiser les graphiques d'activité
        function initActivityCharts() {
            if (!charts.downloadChart) {
                const ctx = document.getElementById('downloadChart').getContext('2d');
                charts.downloadChart = new Chart(ctx, {
                    type: 'line',
                    data: {
                        labels: Object.keys(statsData.downloads),
                        datasets: [{
                            label: 'Téléchargements',
                            data: Object.values(statsData.downloads),
                            borderColor: '#28a745',
                            backgroundColor: '
                    data: {
                        labels: Object.keys(statsData.messages),
                        datasets: [{
                            label: 'Messages',
                            data: Object.values(statsData.messages),
                            borderColor: '#11998e',
                            backgroundColor: ['#28a745', '#dc3545'],
                            borderRadius: 10
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        indexAxis: 'y',
                        scales: {
                            x: {
                                beginAtZero: true
                            }
                        }
                    }
                });
            }
        }

        // Initialiser les graphiques d'activité
        function initActivityCharts() {
            if (!charts.downloadChart) {
                const ctx = document.getElementById('downloadChart').getContext('2d');
                charts.downloadChart = new Chart(ctx, {
                    type: 'line',
                    data: {
                        labels: Object.keys(statsData.downloads),
                        datasets: [{
                            label: 'Téléchargements',
                            data: Object.values(statsData.downloads),
                            borderColor: '#28a745',
                            backgroundColor: '
                    data: {
                        labels: Object.keys(statsData.messages),
                        datasets: [{
                            label: 'Messages',
                            data: Object.values(statsData.messages),
                            borderColor: '#11998e',
                            backgroundColor: ['#28a745', '#dc3545'],
                            borderRadius: 10
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        indexAxis: 'y',
                        scales: {
                            x: {
                                beginAtZero: true
                            }
                        }
                    }
                });
            }
        }

        // Initialiser les graphiques d'activité
        function initActivityCharts() {
            if (!charts.downloadChart) {
                const ctx = document.getElementById('downloadChart').getContext('2d');
                charts.downloadChart = new Chart(ctx, {
                    type: 'line',
                    data: {
                        labels: Object.keys(statsData.downloads),
                        datasets: [{
                            label: 'Téléchargements',
                            data: Object.values(statsData.downloads),
                            borderColor: '#28a745',
                            backgroundColor: '
                    data: {
                        labels: Object.keys(statsData.messages),
                        datasets: [{
                            label: 'Messages',
                            data: Object.values(statsData.messages),
                            borderColor: '#11998e',
                            backgroundColor: ['#28a745', '#dc3545'],
                            borderRadius: 10
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        indexAxis: 'y',
                        scales: {
                            x: {
                                beginAtZero: true
                            }
                        }
                    }
                });
            }
        }

        // Initialiser les graphiques d'activité
        function initActivityCharts() {
            if (!charts.downloadChart) {
                const ctx = document.getElementById('downloadChart').getContext('2d');
                charts.downloadChart = new Chart(ctx, {
                    type: 'line',
                    data: {
                        labels: Object.keys(statsData.downloads),
                        datasets: [{
                            label: 'Téléchargements',
                            data: Object.values(statsData.downloads),
                            borderColor: '#28a745',
                            backgroundColor: '
                    data: {
                        labels: Object.keys(statsData.messages),
                        datasets: [{
                            label: 'Messages',
                            data: Object.values(statsData.messages),
                            borderColor: '#11998e',
                            backgroundColor: ['#28a745', '#dc3545'],
                            borderRadius: 10
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        indexAxis: 'y',
                        scales: {
                            x: {
                                beginAtZero: true
                            }
                        }
                    }
                });
            }
        }

        // Initialiser les graphiques d'activité
        function initActivityCharts() {
            if (!charts.downloadChart) {
                const ctx = document.getElementById('downloadChart').getContext('2d');
                charts.downloadChart = new Chart(ctx, {
                    type: 'line',
                    data: {
                        labels: Object.keys(statsData.downloads),
                        datasets: [{
                            label: 'Téléchargements',
                            data: Object.values(statsData.downloads),
                            borderColor: '#28a745',
                            backgroundColor: '
                    data: {
                        labels: Object.keys(statsData.messages),
                        datasets: [{
                            label: 'Messages',
                            data: Object.values(statsData.messages),
                            borderColor: '#11998e',
                            backgroundColor: ['#28a745', '#dc3545'],
                            borderRadius: 10
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        indexAxis: 'y',
                        scales: {
                            x: {
                                beginAtZero: true
                            }
                        }
                    }
                });
            }
        }

        // Initialiser les graphiques d'activité
        function initActivityCharts() {
            if (!charts.downloadChart) {
                const ctx = document.getElementById('downloadChart').getContext('2d');
                charts.downloadChart = new Chart(ctx, {
                    type: 'line',
                    data: {
                        labels: Object.keys(statsData.downloads),
                        datasets: [{
                            label: 'Téléchargements',
                            data: Object.values(statsData.downloads),
                            borderColor: '#28a745',
                            backgroundColor: '
                    data: {
                        labels: Object.keys(statsData.messages),
                        datasets: [{
                            label: 'Messages',
                            data: Object.values(statsData.messages),
                            borderColor: '#11998e',
                            backgroundColor: ['#28a745', '#dc3545'],
                            borderRadius: 10
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        indexAxis: 'y',
                        scales: {
                            x: {
                                beginAtZero: true
                            }
                        }
                    }
                });
            }
        }

        // Initialiser les graphiques d'activité
        function initActivityCharts() {
            if (!charts.downloadChart) {
                const ctx = document.getElementById('downloadChart').getContext('2d');
                charts.downloadChart = new Chart(ctx, {
                    type: 'line',
                    data: {
                        labels: Object.keys(statsData.downloads),
                        datasets: [{
                            label: 'Téléchargements',
                            data: Object.values(statsData.downloads),
                            borderColor: '#28a745',
                            backgroundColor: '
                    data: {
                        labels: Object.keys(statsData.messages),
                        datasets: [{
                            label: 'Messages',
                            data: Object.values(statsData.messages),
                            borderColor: '#11998e',
                            backgroundColor: ['#28a745', '#dc3545'],
                            borderRadius: 10
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        indexAxis: 'y',
                        scales: {
                            x: {
                                beginAtZero: true
                            }
                        }
                    }
                });
            }
        }

        // Initialiser les graphiques d'activité
        function initActivityCharts() {
            if (!charts.downloadChart) {
                const ctx = document.getElementById('downloadChart').getContext('2d');
                charts.downloadChart = new Chart(ctx, {
                    type: 'line',
                    data: {
                        labels: Object.keys(statsData.downloads),
                        datasets: [{
                            label: 'Téléchargements',
                            data: Object.values(statsData.downloads),
                            borderColor: '#28a745',
                            backgroundColor: '
                    data: {
                        labels: Object.keys(statsData.messages),
                        datasets: [{
                            label: 'Messages',
                            data: Object.values(statsData.messages),
                            borderColor: '#11998e',
                            backgroundColor: ['#28a745', '#dc3545'],
                            borderRadius: 10
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        indexAxis: 'y',
                        scales: {
                            x: {
                                beginAtZero: true
                            }
                        }
                    }
                });
            }
        }

        // Initialiser les graphiques d'activité
        function initActivityCharts() {
            if (!charts.downloadChart) {
                const ctx = document.getElementById('downloadChart').getContext('2d');
                charts.downloadChart = new Chart(ctx, {
                    type: 'line',
                    data: {
                        labels: Object.keys(statsData.downloads),
                        datasets: [{
                            label: 'Téléchargements',
                            data: Object.values(statsData.downloads),
                            borderColor: '#28a745',
                            backgroundColor: '
                    data: {
                        labels: Object.keys(statsData.messages),
                        datasets: [{
                            label: 'Messages',
                            data: Object.values(statsData.messages),
                            borderColor: '#11998e',
                            backgroundColor: ['#28a745', '#dc3545'],
                            borderRadius: 10
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        indexAxis: 'y',
                        scales: {
                            x: {
                                beginAtZero: true
                            }
                        }
                    }
                });
            }
        }

        // Initialiser les graphiques d'activité
        function initActivityCharts() {
            if (!charts.downloadChart) {
                const ctx = document.getElementById('downloadChart').getContext('2d');
                charts.downloadChart = new Chart(ctx, {
                    type: 'line',
                    data: {
                        labels: Object.keys(statsData.downloads),
                        datasets: [{
                            label: 'Téléchargements',
                            data: Object.values(statsData.downloads),
                            borderColor: '#28a745',
                            backgroundColor: '
                    data: {
                        labels: Object.keys(statsData.messages),
                        datasets: [{
                            label: 'Messages',
                            data: Object.values(statsData.messages),
                            borderColor: '#11998e',
                            backgroundColor: ['#28a745', '#dc3545'],
                            borderRadius: 10
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        indexAxis: 'y',
                        scales: {
                            x: {
                                beginAtZero: true
                            }
                        }
                    }
                });
            }
        }

        // Initialiser les graphiques d'activité
        function initActivityCharts() {
            if (!charts.downloadChart) {
                const ctx = document.getElementById('downloadChart').getContext('2d');
                charts.downloadChart = new Chart(ctx, {
                    type: 'line',
                    data: {
                        labels: Object.keys(statsData.downloads),
                        datasets: [{
                            label: 'Téléchargements',
                            data: Object.values(statsData.downloads),
                            borderColor: '#28a745',
                            backgroundColor: '
                    data: {
                        labels: Object.keys(statsData.messages),
                        datasets: [{
                            label: 'Messages',
                            data: Object.values(statsData.messages),
                            borderColor: '#11998e',
                            backgroundColor: ['#28a745', '#dc3545'],
                            borderRadius: 10
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        indexAxis: 'y',
                        scales: {
                            x: {
                                beginAtZero: true
                            }
                        }
                    }
                });
            }
        }

        // Initialiser les graphiques d'activité
        function initActivityCharts() {
            if (!charts.downloadChart) {
                const ctx = document.getElementById('downloadChart').getContext('2d');
                charts.downloadChart = new Chart(ctx, {
                    type: 'line',
                    data: {
                        labels: Object.keys(statsData.downloads),
                        datasets: [{
                            label: 'Téléchargements',
                            data: Object.values(statsData.downloads),
                            borderColor: '#28a745',
                            backgroundColor: '
                    data: {
                        labels: Object.keys(statsData.messages),
                        datasets: [{
                            label: 'Messages',
                            data: Object.values(statsData.messages),
                            borderColor: '#11998e',
                            backgroundColor: ['#28a745', '#dc3545'],
                            borderRadius: 10
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        indexAxis: 'y',
                        scales: {
                            x: {
                                beginAtZero: true
                            }
                        }
                    }
                });
            }
        }

        // Initialiser les graphiques d'activité
        function initActivityCharts() {
            if (!charts.downloadChart) {
                const ctx = document.getElementById('downloadChart').getContext('2d');
                charts.downloadChart = new Chart(ctx, {
                    type: 'line',
                    data: {
                        labels: Object.keys(statsData.downloads),
                        datasets: [{
                            label: 'Téléchargements',
                            data: Object.values(statsData.downloads),
                            borderColor: '#28a745',
                            backgroundColor: '
                    data: {
                        labels: Object.keys(statsData.messages),
                        datasets: [{
                            label: 'Messages',
                            data: Object.values(statsData.messages),
                            borderColor: '#11998e',
                            backgroundColor: ['#28a745', '#dc3545'],
                            borderRadius: 10
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        indexAxis: 'y',
                        scales: {
                            x: {
                                beginAtZero: true
                            }
                        }
                    }
                });
            }
        }

        // Initialiser les graphiques d'activité
        function initActivityCharts() {
            if (!charts.downloadChart) {
                const ctx = document.getElementById('downloadChart').getContext('2d');
                charts.downloadChart = new Chart(ctx, {
                    type: 'line',
                    data: {
                        labels: Object.keys(statsData.downloads),
                        datasets: [{
                            label: 'Téléchargements',
                            data: Object.values(statsData.downloads),
                            borderColor: '#28a745',
                            backgroundColor: '
                    data: {
                        labels: Object.keys(statsData.messages),
                        datasets: [{
                            label: 'Messages',
                            data: Object.values(statsData.messages),
                            borderColor: '#11998e',
                            backgroundColor: ['#28a745', '#dc3545'],
                            borderRadius: 10
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        indexAxis: 'y',
                        scales: {
                            x: {
                                beginAtZero: true
                            }
                        }
                    }
                });
            }
        }

        // Initialiser les graphiques d'activité
        function initActivityCharts() {
            if (!charts.downloadChart) {
                const ctx = document.getElementById('downloadChart').getContext('2d');
                charts.downloadChart = new Chart(ctx, {
                    type: 'line',
                    data: {
                        labels: Object.keys(statsData.downloads),
                        datasets: [{
                            label: 'Téléchargements',
                            data: Object.values(statsData.downloads),
                            borderColor: '#28a745',
                            backgroundColor: '
                    data: {
                        labels: Object.keys(statsData.messages),
                        datasets: [{
                            label: 'Messages',
                            data: Object.values(statsData.messages),
                            borderColor: '#11998e',
                            backgroundColor: ['#28a745', '#dc3545'],
                            borderRadius: 10
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        indexAxis: 'y',
                        scales: {
                            x: {
                                beginAtZero: true
                            }
                        }
                    }
                });
            }
        }

        // Initialiser les graphiques d'activité
        function initActivityCharts() {
            if (!charts.downloadChart) {
                const ctx = document.getElementById('downloadChart').getContext('2d');
                charts.downloadChart = new Chart(ctx, {
                    type: 'line',
                    data: {
                        labels: Object.keys(statsData.downloads),
                        datasets: [{
                            label: 'Téléchargements',
                            data: Object.values(statsData.downloads),
                            borderColor: '#28a745',
                            backgroundColor: '
                    data: {
                        labels: Object.keys(statsData.messages),
                        datasets: [{
                            label: 'Messages',
                            data: Object.values(statsData.messages),
                            borderColor: '#11998e',
                            backgroundColor: ['#28a745', '#dc3545'],
                            borderRadius: 10
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        indexAxis: 'y',
                        scales: {
                            x: {
                                beginAtZero: true
                            }
                        }
                    }
                });
            }
        }

        // Initialiser les graphiques d'activité
        function initActivityCharts() {
            if (!charts.downloadChart) {
                const ctx = document.getElementById('downloadChart').getContext('2d');
                charts.downloadChart = new Chart(ctx, {
                    type: 'line',
                    data: {
                        labels: Object.keys(statsData.downloads),
                        datasets: [{
                            label: 'Téléchargements',
                            data: Object.values(statsData.downloads),
                            borderColor: '#28a745',
                            backgroundColor: '
                    data: {
                        labels: Object.keys(statsData.messages),
                        datasets: [{
                            label: 'Messages',
                            data: Object.values(statsData.messages),
                            borderColor: '#11998e',
                            backgroundColor: ['#28a745', '#dc3545'],
                            borderRadius: 10
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        indexAxis: 'y',
                        scales: {
                            x: {
                                beginAtZero: true
                            }
                        }
                    }
                });
            }
        }

        // Initialiser les graphiques d'activité
        function initActivityCharts() {
            if (!charts.downloadChart) {
                const ctx = document.getElementById('downloadChart').getContext('2d');
                charts.downloadChart = new Chart(ctx, {
                    type: 'line',
                    data: {
                        labels: Object.keys(statsData.downloads),
                        datasets: [{
                            label: 'Téléchargements',
                            data: Object.values(statsData.downloads),
                            borderColor: '#28a745',
                            backgroundColor: '
                    data: {
                        labels: Object.keys(statsData.messages),
                        datasets: [{
                            label: 'Messages',
                            data: Object.values(statsData.messages),
                            borderColor: '#11998e',
                            backgroundColor: ['#28a745', '#dc3545'],
                            borderRadius: 10
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        indexAxis: 'y',
                        scales: {
                            x: {
                                beginAtZero: true
                            }
                        }
                    }
                });
            }
        }

        // Initialiser les graphiques d'activité
        function initActivityCharts() {
            if (!charts.downloadChart) {
                const ctx = document.getElementById('downloadChart').getContext('2d');
                charts.downloadChart = new Chart(ctx, {
                    type: 'line',
                    data: {
                        labels: Object.keys(statsData.downloads),
                        datasets: [{
                            label: 'Téléchargements',
                            data: Object.values(statsData.downloads),
                            borderColor: '#28a745',
                            backgroundColor: '
                    data: {
                        labels: Object.keys(statsData.messages),
                        datasets: [{
                            label: 'Messages',
                            data: Object.values(statsData.messages),
                            borderColor: '#11998e',
                            backgroundColor: ['#28a745', '#dc3545'],
                            borderRadius: 10
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        indexAxis: 'y',
                        scales: {
                            x: {
                                beginAtZero: true
                            }
                        }
                    }
                });
            }
        }

        // Initialiser les graphiques d'activité
        function initActivityCharts() {
            if (!charts.downloadChart) {
                const ctx = document.getElementById('downloadChart').getContext('2d');
                charts.downloadChart = new Chart(ctx, {
                    type: 'line',
                    data: {
                        labels: Object.keys(statsData.downloads),
                        datasets: [{
                            label: 'Téléchargements',
                            data: Object.values(statsData.downloads),
                            borderColor: '#28a745',
                            backgroundColor: '
                    data: {
                        labels: Object.keys(statsData.messages),
                        datasets: [{
                            label: 'Messages',
                            data: Object.values(statsData.messages),
                            borderColor: '#11998e',
                            backgroundColor: ['#28a745', '#dc3545'],
                            borderRadius: 10
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        indexAxis: 'y',
                        scales: {
                            x: {
                                beginAtZero: true
                            }
                        }
                    }
                });
            }
        }

        // Initialiser les graphiques d'activité
        function initActivityCharts() {
            if (!charts.downloadChart) {
                const ctx = document.getElementById('downloadChart').getContext('2d');
                charts.downloadChart = new Chart(ctx, {
                    type: 'line',
                    data: {
                        labels: Object.keys(statsData.downloads),
                        datasets: [{
                            label: 'Téléchargements',
                            data: Object.values(statsData.downloads),
                            borderColor: '#28a745',
                            backgroundColor: '
                    data: {
                        labels: Object.keys(statsData.messages),
                        datasets: [{
                            label: 'Messages',
                            data: Object.values(statsData.messages),
                            borderColor: '#11998e',
                            backgroundColor: ['#28a745', '#dc3545'],
                            borderRadius: 10
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        indexAxis: 'y',
                        scales: {
                            x: {
                                beginAtZero: true
                            }
                        }
                    }
                });
            }
        }

        // Initialiser les graphiques d'activité
        function initActivityCharts() {
            if (!charts.downloadChart) {
                const ctx = document.getElementById('downloadChart').getContext('2d');
                charts.downloadChart = new Chart(ctx, {
                    type: 'line',
                    data: {
                        labels: Object.keys(statsData.downloads),
                        datasets: [{
                            label: 'Téléchargements',
                            data: Object.values(statsData.downloads),
                            borderColor: '#28a745',
                            backgroundColor: '
                    data: {
                        labels: Object.keys(statsData.messages),
                        datasets: [{
                            label: 'Messages',
                            data: Object.values(statsData.messages),
                            borderColor: '#11998e',
                            backgroundColor: ['#28a745', '#dc3545'],
                            borderRadius: 10
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        indexAxis: 'y',
                        scales: {
                            x: {
                                beginAtZero: true
                            }
                        }
                    }
                });
            }
        }

        // Initialiser les graphiques d'activité
        function initActivityCharts() {
            if (!charts.downloadChart) {
                const ctx = document.getElementById('downloadChart').getContext('2d');
                charts.downloadChart = new Chart(ctx, {
                    type: 'line',
                    data: {
                        labels: Object.keys(statsData.downloads),
                        datasets: [{
                            label: 'Téléchargements',
                            data: Object.values(statsData.downloads),
                            borderColor: '#28a745',
                            backgroundColor: '
                    data: {
                        labels: Object.keys(statsData.messages),
                        datasets: [{
                            label: 'Messages',
                            data: Object.values(statsData.messages),
                            borderColor: '#11998e',
                            backgroundColor: ['#28a745', '#dc3545'],
                            borderRadius: 10
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        indexAxis: 'y',
                        scales: {
                            x: {
                                beginAtZero: true
                            }
                        }
                    }
                });
            }
        }

        // Initialiser les graphiques d'activité
        function initActivityCharts() {
            if (!charts.downloadChart) {
                const ctx = document.getElementById('downloadChart').getContext('2d');
                charts.downloadChart = new Chart(ctx, {
                    type: 'line',
                    data: {
                        labels: Object.keys(statsData.downloads),
                        datasets: [{
                            label: 'Téléchargements',
                            data: Object.values(statsData.downloads),
                            borderColor: '#28a745',
                            backgroundColor: '
                    data: {
                        labels: Object.keys(statsData.messages),
                        datasets: [{
                            label: 'Messages',
                            data: Object.values(statsData.messages),
                            borderColor: '#11998e',
                            backgroundColor: ['#28a745', '#dc3545'],
                            borderRadius: 10
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        indexAxis: 'y',
                        scales: {
                            x: {
                                beginAtZero: true
                            }
                        }
                    }
                });
            }
        }

        // Initialiser les graphiques d'activité
        function initActivityCharts() {
            if (!charts.downloadChart) {
                const ctx = document.getElementById('downloadChart').getContext('2d');
                charts.downloadChart = new Chart(ctx, {
                    type: 'line',
                    data: {
                        labels: Object.keys(statsData.downloads),
                        datasets: [{
                            label: 'Téléchargements',
                            data: Object.values(statsData.downloads),
                            borderColor: '#28a745',
                            backgroundColor: '
                    data: {
                        labels: Object.keys(statsData.messages),
                        datasets: [{
                            label: 'Messages',
                            data: Object.values(statsData.messages),
                            borderColor: '#11998e',
                            backgroundColor: ['#28a745', '#dc3545'],
                            borderRadius: 10
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        indexAxis: 'y',
                        scales: {
                            x: {
                                beginAtZero: true
                            }
                        }
                    }
                });
            }
        }

        // Initialiser les graphiques d'activité
        function initActivityCharts() {
            if (!charts.downloadChart) {
                const ctx = document.getElementById('downloadChart').getContext('2d');
                charts.downloadChart = new Chart(ctx, {
                    type: 'line',
                    data: {
                        labels: Object.keys(statsData.downloads),
                        datasets: [{
                            label: 'Téléchargements',
                            data: Object.values(statsData.downloads),
                            borderColor: '#28a745',
                            backgroundColor: '
                    data: {
                        labels: Object.keys(statsData.messages),
                        datasets: [{
                            label: 'Messages',
                            data: Object.values(statsData.messages),
                            borderColor: '#11998e',
                            backgroundColor: ['#28a745', '#dc3545'],
                            borderRadius: 10
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        indexAxis: 'y',
                        scales: {
                            x: {
                                beginAtZero: true
                            }
                        }
                    }
                });
            }
        }

        // Initialiser les graphiques d'activité
        function initActivityCharts() {
            if (!charts.downloadChart) {
                const ctx = document.getElementById('downloadChart').getContext('2d');
                charts.downloadChart = new Chart(ctx, {
                    type: 'line',
                    data: {
                        labels: Object.keys(statsData.downloads),
                        datasets: [{
                            label: 'Téléchargements',
                            data: Object.values(statsData.downloads),
                            borderColor: '#28a745',
                            backgroundColor: '
                    data: {
                        labels: Object.keys(statsData.messages),
                        datasets: [{
                            label: 'Messages',
                            data: Object.values(statsData.messages),
                            borderColor: '#11998e',
                            backgroundColor: ['#28a745', '#dc3545'],
                            borderRadius: 10
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        indexAxis: 'y',
                        scales: {
                            x: {
                                beginAtZero: true
                            }
                        }
                    }
                });
            }
        }

        // Initialiser les graphiques d'activité
        function initActivityCharts() {
            if (!charts.downloadChart) {
                const ctx = document.getElementById('downloadChart').getContext('2d');
                charts.downloadChart = new Chart(ctx, {
                    type: 'line',
                    data: {
                        labels: Object.keys(statsData.downloads),
                        datasets: [{
                            label: 'Téléchargements',
                            data: Object.values(statsData.downloads),
                            borderColor: '#28a745',
                            backgroundColor: '
                    data: {
                        labels: Object.keys(statsData.messages),
                        datasets: [{
                            label: 'Messages',
                            data: Object.values(statsData.messages),
                            borderColor: '#11998e',
                            backgroundColor: ['#28a745', '#dc3545'],
                            borderRadius: 10
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        indexAxis: 'y',
                        scales: {
                            x: {
                                beginAtZero: true
                            }
                        }
                    }
                });
            }
        }

        // Initialiser les graphiques d'activité
        function initActivityCharts() {
            if (!charts.downloadChart) {
                const ctx = document.getElementById('downloadChart').getContext('2d');
                charts.downloadChart = new Chart(ctx, {
                    type: 'line',
                    data: {
                        labels: Object.keys(statsData.downloads),
                        datasets: [{
                            label: 'Téléchargements',
                            data: Object.values(statsData.downloads),
                            borderColor: '#28a745',
                            backgroundColor: '
                    data: {
                        labels: Object.keys(statsData.messages),
                        datasets: [{
                            label: 'Messages',
                            data: Object.values(statsData.messages),
                            borderColor: '#11998e',
                            backgroundColor: ['#28a745', '#dc3545'],
                            borderRadius: 10
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        indexAxis: 'y',
                        scales: {
                            x: {
                                beginAtZero: true
                            }
                        }
                    }
                });
            }
        }

        // Initialiser les graphiques d'activité
        function initActivityCharts() {
            if (!charts.downloadChart) {
                const ctx = document.getElementById('downloadChart').getContext('2d');
                charts.downloadChart = new Chart(ctx, {
                    type: 'line',
                    data: {
                        labels: Object.keys(statsData.downloads),
                        datasets: [{
                            label: 'Téléchargements',
                            data: Object.values(statsData.downloads),
                            borderColor: '#28a745',
                            backgroundColor: '
                    data: {
                        labels: Object.keys(statsData.messages),
                        datasets: [{
                            label: 'Messages',
                            data: Object.values(statsData.messages),
                            borderColor: '#11998e',
                            backgroundColor: ['#28a745', '#dc3545'],
                            borderRadius: 10
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        indexAxis: 'y',
                        scales: {
                            x: {
                                beginAtZero: true
                            }
                        }
                    }
                });
            }
        }

        // Initialiser les graphiques d'activité
        function initActivityCharts() {
            if (!charts.downloadChart) {
                const ctx = document.getElementById('downloadChart').getContext('2d');
                charts.downloadChart = new Chart(ctx, {
                    type: 'line',