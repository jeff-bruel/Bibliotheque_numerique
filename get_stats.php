<?php
session_start();
require_once 'connexion.php';

// Vérifier si l'utilisateur est connecté et est un admin
if (!isset($_SESSION['user_role']) || ($_SESSION['user_role'] !== 'admin' && $_SESSION['user_role'] !== 'superadmin')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Accès non autorisé']);
    exit();
}

header('Content-Type: application/json');

try {
    // Récupérer les statistiques réelles
    $stats = [];
    
    // Compter les utilisateurs
    $result = $connexion->query("SELECT COUNT(*) as total FROM users");
    $stats['users'] = $result->fetch_assoc()['total'] ?? 0;
    
    // Compter les documents
    $result = $connexion->query("SELECT COUNT(*) as total FROM documents");
    $stats['documents'] = $result->fetch_assoc()['total'] ?? 0;
    
    // Compter les messages
    $result = $connexion->query("SHOW TABLES LIKE 'messages'");
    if ($result->num_rows > 0) {
        $result = $connexion->query("SELECT COUNT(*) as total FROM messages");
        $stats['messages'] = $result->fetch_assoc()['total'] ?? 0;
    } else {
        $stats['messages'] = 0;
    }
    
    // Compter les connexions aujourd'hui
    $result = $connexion->query("SHOW TABLES LIKE 'user_logs'");
    if ($result->num_rows > 0) {
        $result = $connexion->query("SELECT COUNT(*) as total FROM user_logs WHERE DATE(login_time) = CURDATE()");
        $stats['connections'] = $result->fetch_assoc()['total'] ?? 0;
    } else {
        $stats['connections'] = 0;
    }
    
    // Données pour les graphiques
    $chartData = ['labels' => [], 'activity' => []];
    for ($i = 6; $i >= 0; $i--) {
        $date = date('Y-m-d', strtotime("-$i days"));
        $chartData['labels'][] = date('M j', strtotime($date));
        
        $result = $connexion->query("SHOW TABLES LIKE 'user_logs'");
        if ($result->num_rows > 0) {
            $result = $connexion->query("SELECT COUNT(*) as total FROM user_logs WHERE DATE(login_time) = '$date'");
            $chartData['activity'][] = $result->fetch_assoc()['total'] ?? 0;
        } else {
            $chartData['activity'][] = 0;
        }
    }
    
    $barData = ['labels' => [], 'downloads' => []];
    for ($i = 5; $i >= 0; $i--) {
        $month = date('Y-m', strtotime("-$i months"));
        $barData['labels'][] = date('F', strtotime($month));
        
        $result = $connexion->query("SELECT COUNT(*) as total FROM documents WHERE DATE_FORMAT(date_creation, '%Y-%m') = '$month'");
        $barData['downloads'][] = $result->fetch_assoc()['total'] ?? 0;
    }
    
    echo json_encode([
        'success' => true,
        'stats' => $stats,
        'chartData' => $chartData,
        'barData' => $barData
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Erreur lors de la récupération des statistiques: ' . $e->getMessage()
    ]);
}

$connexion->close();
?>