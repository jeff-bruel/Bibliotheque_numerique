<?php
session_start();
require_once 'connexion.php';

// Vérifier si l'utilisateur est connecté et est un admin
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Accès non autorisé']);
    exit();
}

header('Content-Type: application/json');

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    echo json_encode(['success' => false, 'message' => 'ID de document invalide']);
    exit();
}

$document_id = intval($_GET['id']);

try {
    // Récupérer les détails du document avec les informations de l'auteur
    $query = "SELECT d.*, u.nom as auteur_nom, u.prenom as auteur_prenom 
              FROM documents d 
              LEFT JOIN users u ON d.auteur_id = u.id 
              WHERE d.id = ?";
    
    $stmt = $connexion->prepare($query);
    $stmt->bind_param('i', $document_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $document = $result->fetch_assoc();
        echo json_encode([
            'success' => true,
            'document' => $document
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Document non trouvé'
        ]);
    }
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Erreur lors de la récupération du document: ' . $e->getMessage()
    ]);
}
?>