<?php
header('Content-Type: application/json');
include 'connexion.php';

if (isset($_GET['matiere'])) {
    $matiere_nom = $_GET['matiere'];
    
    // Récupérer l'ID de la matière
    $matiere_query = "SELECT id FROM matieres WHERE nom = ?";
    $stmt = $connexion->prepare($matiere_query);
    $stmt->bind_param("s", $matiere_nom);
    $stmt->execute();
    $matiere_result = $stmt->get_result();
    
    if ($matiere = $matiere_result->fetch_assoc()) {
        // Récupérer les spécialités
        $specialites_query = "SELECT nom FROM specialites WHERE matiere_id = ? ORDER BY nom";
        $stmt2 = $connexion->prepare($specialites_query);
        $stmt2->bind_param("i", $matiere['id']);
        $stmt2->execute();
        $specialites_result = $stmt2->get_result();
        
        $specialites = [];
        while ($specialite = $specialites_result->fetch_assoc()) {
            $specialites[] = $specialite['nom'];
        }
        
        echo json_encode(['success' => true, 'specialites' => $specialites]);
        $stmt2->close();
    } else {
        echo json_encode(['success' => false, 'message' => 'Matière non trouvée']);
    }
    
    $stmt->close();
} else {
    echo json_encode(['success' => false, 'message' => 'Paramètre matière manquant']);
}

$connexion->close();
?>