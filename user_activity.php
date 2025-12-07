<?php
session_start();
include 'connexion.php';

// Vérifier si l'utilisateur est connecté et est un admin
if (!isset($_SESSION['user_role']) || ($_SESSION['user_role'] !== 'admin' && $_SESSION['user_role'] !== 'superadmin')) {
    header('Location: login.php');
    exit();
}

// Récupérer l'ID de l'utilisateur depuis l'URL
$user_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($user_id <= 0) {
    echo "<script>alert('ID utilisateur invalide'); window.close();</script>";
    exit();
}

// Récupérer les informations de l'utilisateur
$stmt = $connexion->prepare("SELECT * FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user_result = $stmt->get_result();
$user = $user_result->fetch_assoc();
$stmt->close();

if (!$user) {
    echo "<script>alert('Utilisateur non trouvé'); window.close();</script>";
    exit();
}

// Récupérer les activités récentes (messages, documents, etc.)
$activities = [];

// Vérifier si la table messages existe et récupérer les messages
$table_check = $connexion->query("SHOW TABLES LIKE 'messages'");
if ($table_check->num_rows > 0) {
    $stmt = $connexion->prepare("SELECT 'message' as type, contenu as content, date_envoi as date_activity FROM messages WHERE expediteur_id = ? ORDER BY date_envoi DESC LIMIT 10");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $messages_result = $stmt->get_result();
    while ($row = $messages_result->fetch_assoc()) {
        $activities[] = $row;
    }
    $stmt->close();
}

// Vérifier si la table travaux_personnels existe et récupérer les travaux
$table_check = $connexion->query("SHOW TABLES LIKE 'travaux_personnels'");
if ($table_check->num_rows > 0) {
    $stmt = $connexion->prepare("SELECT 'travail' as type, titre as content, date_creation as date_activity FROM travaux_personnels WHERE user_id = ? ORDER BY date_creation DESC LIMIT 10");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $travaux_result = $stmt->get_result();
    while ($row = $travaux_result->fetch_assoc()) {
        $activities[] = $row;
    }
    $stmt->close();
}

// Trier les activités par date
usort($activities, function($a, $b) {
    return strtotime($b['date_activity']) - strtotime($a['date_activity']);
});

// Limiter à 20 activités récentes
$activities = array_slice($activities, 0, 20);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Activité de <?php echo htmlspecialchars($user['prenom'] . ' ' . $user['nom']); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body {
            background-color: #f8f9fa;
        }
        .activity-card {
            transition: transform 0.2s;
        }
        .activity-card:hover {
            transform: translateY(-2px);
        }
        .activity-icon {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .message-icon {
            background-color: #e3f2fd;
            color: #1976d2;
        }
        .travail-icon {
            background-color: #f3e5f5;
            color: #7b1fa2;
        }
        .login-icon {
            background-color: #e8f5e8;
            color: #388e3c;
        }
    </style>
</head>
<body>
    <div class="container-fluid py-4">
        <!-- En-tête utilisateur -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="card shadow-sm">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <div class="me-3">
                                <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center" style="width: 60px; height: 60px; font-size: 24px;">
                                    <i class="bi bi-person"></i>
                                </div>
                            </div>
                            <div class="flex-grow-1">
                                <h4 class="mb-1"><?php echo htmlspecialchars($user['prenom'] . ' ' . $user['nom']); ?></h4>
                                <p class="text-muted mb-1">
                                    <i class="bi bi-envelope me-2"></i><?php echo htmlspecialchars($user['email']); ?>
                                </p>
                                <div class="d-flex align-items-center">
                                    <span class="badge bg-<?php echo $user['role'] === 'admin' ? 'danger' : ($user['role'] === 'professeur' ? 'warning' : 'info'); ?> me-2">
                                        <?php echo ucfirst($user['role']); ?>
                                    </span>
                                    <span class="badge bg-<?php echo $user['statut'] === 'actif' ? 'success' : 'secondary'; ?>">
                                        <?php echo ucfirst($user['statut']); ?>
                                    </span>
                                </div>
                            </div>
                            <div>
                                <small class="text-muted">
                                    <i class="bi bi-calendar me-1"></i>
                                    Inscrit le <?php echo date('d/m/Y', strtotime($user['date_creation'])); ?>
                                </small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Statistiques rapides -->
        <div class="row mb-4">
            <div class="col-md-4">
                <div class="card text-center shadow-sm">
                    <div class="card-body">
                        <i class="bi bi-chat-dots text-primary" style="font-size: 2rem;"></i>
                        <h5 class="mt-2"><?php echo count(array_filter($activities, function($a) { return $a['type'] === 'message'; })); ?></h5>
                        <p class="text-muted mb-0">Messages récents</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card text-center shadow-sm">
                    <div class="card-body">
                        <i class="bi bi-file-text text-success" style="font-size: 2rem;"></i>
                        <h5 class="mt-2"><?php echo count(array_filter($activities, function($a) { return $a['type'] === 'travail'; })); ?></h5>
                        <p class="text-muted mb-0">Travaux soumis</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card text-center shadow-sm">
                    <div class="card-body">
                        <i class="bi bi-activity text-warning" style="font-size: 2rem;"></i>
                        <h5 class="mt-2"><?php echo count($activities); ?></h5>
                        <p class="text-muted mb-0">Activités totales</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Timeline des activités -->
        <div class="row">
            <div class="col-12">
                <div class="card shadow-sm">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <i class="bi bi-clock-history me-2"></i>
                            Activités récentes
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($activities)): ?>
                            <div class="text-center py-5">
                                <i class="bi bi-inbox text-muted" style="font-size: 3rem;"></i>
                                <h6 class="text-muted mt-3">Aucune activité récente</h6>
                                <p class="text-muted">Cet utilisateur n'a pas encore d'activité enregistrée.</p>
                            </div>
                        <?php else: ?>
                            <div class="timeline">
                                <?php foreach ($activities as $activity): ?>
                                    <div class="activity-card card mb-3 border-start border-4 <?php echo $activity['type'] === 'message' ? 'border-primary' : 'border-success'; ?>">
                                        <div class="card-body">
                                            <div class="d-flex align-items-start">
                                                <div class="activity-icon <?php echo $activity['type'] === 'message' ? 'message-icon' : 'travail-icon'; ?> me-3">
                                                    <i class="bi bi-<?php echo $activity['type'] === 'message' ? 'chat-dots' : 'file-text'; ?>"></i>
                                                </div>
                                                <div class="flex-grow-1">
                                                    <div class="d-flex justify-content-between align-items-start">
                                                        <div>
                                                            <h6 class="mb-1">
                                                                <?php echo $activity['type'] === 'message' ? 'Message envoyé' : 'Travail soumis'; ?>
                                                            </h6>
                                                            <p class="mb-2 text-muted">
                                                                <?php echo htmlspecialchars(substr($activity['content'], 0, 100)) . (strlen($activity['content']) > 100 ? '...' : ''); ?>
                                                            </p>
                                                        </div>
                                                        <small class="text-muted">
                                                            <?php echo date('d/m/Y H:i', strtotime($activity['date_activity'])); ?>
                                                        </small>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Boutons d'action -->
        <div class="row mt-4">
            <div class="col-12 text-center">
                <button type="button" class="btn btn-secondary" onclick="window.close()">
                    <i class="bi bi-x-circle me-2"></i>Fermer
                </button>
                <button type="button" class="btn btn-primary ms-2" onclick="window.print()">
                    <i class="bi bi-printer me-2"></i>Imprimer
                </button>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>