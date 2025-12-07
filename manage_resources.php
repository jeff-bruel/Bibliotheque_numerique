<?php
session_start();
include 'connexion.php';

// Vérifier si l'utilisateur est connecté et est un admin
if (!isset($_SESSION['user_role']) || ($_SESSION['user_role'] !== 'admin' && $_SESSION['user_role'] !== 'superadmin')) {
    header('Location: login.php');
    exit();
}

$message = "";

// Traitement des actions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add':
                $titre = $_POST['titre'];
                $auteur = $_POST['auteur'];
                $description = $_POST['description'];
                $categorie = $_POST['categorie'];
                $matiere = $_POST['matiere'];
                $specialite = $_POST['specialite'];
                $fichier = $_POST['fichier'];
                
                $stmt = $connexion->prepare("INSERT INTO documents (titre, auteur, description, categorie, matiere, specialite, fichier, date_creation) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())");
                $stmt->bind_param("sssssss", $titre, $auteur, $description, $categorie, $matiere, $specialite, $fichier);
                
                if ($stmt->execute()) {
                    $message = "<div class='alert alert-success'><i class='bi bi-check-circle'></i> Document ajouté avec succès!</div>";
                } else {
                    $message = "<div class='alert alert-danger'><i class='bi bi-x-circle'></i> Erreur lors de l'ajout du document.</div>";
                }
                $stmt->close();
                break;
                
            case 'delete':
                $id = $_POST['id'];
                $stmt = $connexion->prepare("DELETE FROM documents WHERE id = ?");
                $stmt->bind_param("i", $id);
                
                if ($stmt->execute()) {
                    $message = "<div class='alert alert-success'><i class='bi bi-check-circle'></i> Document supprimé avec succès!</div>";
                } else {
                    $message = "<div class='alert alert-danger'><i class='bi bi-x-circle'></i> Erreur lors de la suppression.</div>";
                }
                $stmt->close();
                break;
                
            case 'edit':
                $id = $_POST['id'];
                $titre = $_POST['titre'];
                $description = $_POST['description'];
                $categorie = $_POST['categorie'];
                $matiere = $_POST['matiere'];
                $specialite = $_POST['specialite'];
                $fichier = $_POST['fichier'];
                
                $stmt = $connexion->prepare("UPDATE documents SET titre=?, description=?, categorie=?, matiere=?, specialite=?, chemin_fichier=? WHERE id=?");
                $stmt->bind_param("ssssssi", $titre, $description, $categorie, $matiere, $specialite, $fichier, $id);
                
                if ($stmt->execute()) {
                    echo "<script>alert('Document modifié avec succès'); window.location.href='manage_resources.php';</script>";
                } else {
                    echo "<script>alert('Erreur lors de la modification'); window.location.href='manage_resources.php';</script>";
                }
                $stmt->close();
                exit();
                break;
        }
    }
}

// Récupérer tous les documents avec informations détaillées
$result = $connexion->query("SELECT d.*, u.nom as auteur_nom, u.prenom as auteur_prenom 
                            FROM documents d 
                            LEFT JOIN users u ON d.auteur_id = u.id 
                            ORDER BY d.date_creation DESC");
$documents = $result->fetch_all(MYSQLI_ASSOC);

$nom = $_SESSION['user_nom'];
$prenom = $_SESSION['user_prenom'];

// Définir les matières et spécialités
$matieres = [
    'Médecine' => [
        'Cardiologie', 'Neurologie', 'Pédiatrie', 'Chirurgie', 'Radiologie', 
        'Anesthésie', 'Dermatologie', 'Psychiatrie', 'Gynécologie', 'Urologie'
    ],
    'Informatique' => [
        'Programmation', 'Réseaux', 'Intelligence Artificielle', 'Cybersécurité', 
        'Base de Données', 'Développement Web', 'Systèmes', 'Algorithmique'
    ],
    'Mathématiques' => [
        'Algèbre', 'Analyse', 'Géométrie', 'Statistiques', 'Probabilités', 
        'Mathématiques Appliquées', 'Logique', 'Topologie'
    ],
    'Physique' => [
        'Mécanique', 'Thermodynamique', 'Électromagnétisme', 'Optique', 
        'Physique Quantique', 'Astrophysique', 'Physique Nucléaire'
    ],
    'Chimie' => [
        'Chimie Organique', 'Chimie Inorganique', 'Biochimie', 'Chimie Analytique', 
        'Chimie Physique', 'Pharmacologie'
    ],
    'Littérature' => [
        'Littérature Française', 'Littérature Anglaise', 'Poésie', 'Roman', 
        'Théâtre', 'Critique Littéraire'
    ],
    'Histoire' => [
        'Histoire Ancienne', 'Histoire Moderne', 'Histoire Contemporaine', 
        'Histoire de l\'Art', 'Archéologie'
    ],
    'Économie' => [
        'Microéconomie', 'Macroéconomie', 'Économétrie', 'Finance', 
        'Économie Internationale', 'Économie du Développement'
    ]
];
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Gestion des Ressources - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <link href="css/notifications.css" rel="stylesheet">
    <style>
        .gradient-bg {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        .card-hover {
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        .card-hover:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.15);
        }
        .btn-modern {
            border-radius: 25px;
            padding: 8px 20px;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        .btn-modern:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }
        .table-modern {
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }
        .table-modern thead {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        .action-buttons .btn {
            margin: 2px;
            border-radius: 20px;
        }
        .sidebar-modern {
            background: linear-gradient(180deg, #2c3e50 0%, #34495e 100%);
        }
        .back-btn {
            background: linear-gradient(135deg, #ff6b6b 0%, #ee5a24 100%);
            border: none;
            color: white;
            padding: 10px 25px;
            border-radius: 25px;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        .back-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(238, 90, 36, 0.4);
            color: white;
        }
    </style>
</head>
<body>
    <div class="d-flex" id="wrapper">
        <!-- Sidebar -->
        <div class="sidebar-modern border-end" id="sidebar-wrapper">
            <div class="sidebar-heading text-white py-4 px-3">
                <h5><i class="bi bi-book-half"></i> Bibliothèque Admin</h5>
                <small>Bienvenue <?php echo htmlspecialchars($prenom . ' ' . $nom); ?></small>
            </div>
            <div class="list-group list-group-flush">
                <a href="dashboard_admin.php" class="list-group-item list-group-item-action bg-dark text-white">
                    <i class="bi bi-speedometer2"></i> Tableau de Bord
                </a>
                <a href="manage_resources.php" class="list-group-item list-group-item-action bg-secondary text-white">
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
                    <h4 class="mb-0"><i class="bi bi-book"></i> Gestion des Ressources</h4>
                    <div class="d-flex gap-2">
                        <a href="dashboard_admin.php" class="back-btn">
                            <i class="bi bi-arrow-left"></i> Retour au Tableau de Bord
                        </a>
                        <button class="btn btn-primary btn-modern" data-bs-toggle="modal" data-bs-target="#addDocumentModal">
                            <i class="bi bi-plus-circle"></i> Ajouter un Document
                        </button>
                    </div>
                </div>
            </nav>

            <div class="container-fluid py-4">
                <?php echo $message; ?>
                
                <div class="card shadow-lg border-0 table-modern">
                    <div class="card-header bg-gradient-primary text-white border-0">
                        <div class="d-flex justify-content-between align-items-center">
                            <h5 class="m-0 font-weight-bold">
                                <i class="fas fa-list-ul me-2"></i> 
                                Liste des Documents 
                                <span class="badge bg-light text-primary ms-2"><?php echo count($documents); ?></span>
                            </h5>
                            <div class="d-flex gap-2">
                                <input type="text" class="form-control form-control-sm" id="searchTable" placeholder="Rechercher..." style="width: 200px;">
                                <button class="btn btn-light btn-sm" onclick="exportTable()">
                                    <i class="fas fa-download"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0 modern-table" id="documentsTable">
                                <thead class="table-dark">
                                    <tr>
                                        <th class="border-0">
                                            <div class="d-flex align-items-center">
                                                <i class="fas fa-hashtag me-2"></i> ID
                                                <i class="fas fa-sort ms-1 text-muted" style="font-size: 0.8em;"></i>
                                            </div>
                                        </th>
                                        <th class="border-0">
                                            <div class="d-flex align-items-center">
                                                <i class="fas fa-file-alt me-2"></i> Titre
                                                <i class="fas fa-sort ms-1 text-muted" style="font-size: 0.8em;"></i>
                                            </div>
                                        </th>
                                        <th class="border-0">
                                            <div class="d-flex align-items-center">
                                                <i class="fas fa-user me-2"></i> Auteur
                                                <i class="fas fa-sort ms-1 text-muted" style="font-size: 0.8em;"></i>
                                            </div>
                                        </th>
                                        <th class="border-0">
                                            <div class="d-flex align-items-center">
                                                <i class="fas fa-tag me-2"></i> Catégorie
                                                <i class="fas fa-sort ms-1 text-muted" style="font-size: 0.8em;"></i>
                                            </div>
                                        </th>
                                        <th class="border-0">
                                            <div class="d-flex align-items-center">
                                                <i class="fas fa-calendar me-2"></i> Date
                                                <i class="fas fa-sort ms-1 text-muted" style="font-size: 0.8em;"></i>
                                            </div>
                                        </th>
                                        <th class="border-0 text-center">
                                            <i class="fas fa-cogs me-2"></i> Actions
                                        </th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach($documents as $index => $doc): ?>
                                        <tr class="table-row-hover" data-index="<?php echo $index; ?>">
                                            <td class="align-middle">
                                                <span class="badge bg-secondary rounded-pill"><?php echo $doc['id']; ?></span>
                                            </td>
                                            <td class="align-middle">
                                                <div class="d-flex align-items-center">
                                                    <div class="file-icon me-3">
                                                        <i class="fas fa-file-pdf text-danger" style="font-size: 1.2em;"></i>
                                                    </div>
                                                    <div>
                                                        <div class="fw-bold text-dark"><?php echo htmlspecialchars($doc['titre']); ?></div>
                                                        <small class="text-muted">Document PDF</small>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="align-middle">
                                                <div class="d-flex align-items-center">
                                                    <div class="avatar-sm me-2">
                                                        <div class="avatar-initial bg-primary text-white rounded-circle d-flex align-items-center justify-content-center" style="width: 32px; height: 32px; font-size: 0.8em;">
                                                            <?php 
                                                            $prenom = $doc['auteur_prenom'] ?? '';
                                                            $nom = $doc['auteur_nom'] ?? '';
                                                            echo strtoupper(substr($prenom, 0, 1) . substr($nom, 0, 1));
                                                            ?>
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <div class="fw-medium"><?php echo htmlspecialchars($prenom . ' ' . $nom); ?></div>
                                                        <small class="text-muted">Auteur</small>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="align-middle">
                                                <span class="badge bg-gradient-info text-white px-3 py-2 rounded-pill">
                                                    <i class="fas fa-tag me-1"></i>
                                                    <?php echo htmlspecialchars($doc['categorie']); ?>
                                                </span>
                                            </td>
                                            <td class="align-middle">
                                                <div class="text-dark fw-medium"><?php echo date('d/m/Y', strtotime($doc['date_creation'])); ?></div>
                                                <small class="text-muted"><?php echo date('H:i', strtotime($doc['date_creation'])); ?></small>
                                            </td>
                                            <td class="align-middle text-center">
                                                <div class="btn-group" role="group">
                                                    <button class="btn btn-sm btn-outline-info rounded-pill me-1" onclick="viewDocument(<?php echo $doc['id']; ?>)" title="Voir le document">
                                                        <i class="fas fa-eye"></i>
                                                    </button>
                                                    <button class="btn btn-sm btn-outline-warning rounded-pill me-1" onclick="editDocument(<?php echo $doc['id']; ?>)" title="Modifier">
                                                        <i class="fas fa-edit"></i>
                                                    </button>
                                                    <button class="btn btn-sm btn-outline-danger rounded-pill" onclick="deleteDocument(<?php echo $doc['id']; ?>)" title="Supprimer">
                                                        <i class="fas fa-trash-alt"></i>
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        
                        <!-- Pagination et informations -->
                        <div class="card-footer bg-light border-0">
                            <div class="d-flex justify-content-between align-items-center">
                                <div class="text-muted">
                                    <small>Affichage de <?php echo count($documents); ?> document(s)</small>
                                </div>
                                <div class="d-flex gap-2">
                                    <button class="btn btn-sm btn-outline-secondary" onclick="refreshTable()">
                                        <i class="fas fa-sync-alt"></i> Actualiser
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Ajouter Document -->
    <div class="modal fade" id="addDocumentModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header gradient-bg">
                    <h5 class="modal-title text-white"><i class="bi bi-plus-circle"></i> Ajouter un Document</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="add">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label"><i class="bi bi-file-text"></i> Titre</label>
                                <input type="text" class="form-control" name="titre" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label"><i class="bi bi-person"></i> Auteur</label>
                                <input type="text" class="form-control" name="auteur" required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label"><i class="bi bi-card-text"></i> Description</label>
                            <textarea class="form-control" name="description" rows="3"></textarea>
                        </div>
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label class="form-label"><i class="bi bi-tag"></i> Catégorie</label>
                                <select class="form-control" name="categorie" required>
                                    <option value="">Sélectionner une catégorie</option>
                                    <option value="Cours">Cours</option>
                                    <option value="TD">TD</option>
                                    <option value="TP">TP</option>
                                    <option value="Exercices">Exercices</option>
                                    <option value="Examens">Examens</option>
                                    <option value="Recherche">Recherche</option>
                                </select>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label"><i class="bi bi-book"></i> Matière</label>
                                <select class="form-control" name="matiere" id="matiere" required onchange="updateSpecialites()">
                                    <option value="">Sélectionner une matière</option>
                                    <?php foreach($matieres as $matiere => $specialites): ?>
                                        <option value="<?php echo $matiere; ?>"><?php echo $matiere; ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label"><i class="bi bi-star"></i> Spécialité</label>
                                <select class="form-control" name="specialite" id="specialite" required>
                                    <option value="">Sélectionner d'abord une matière</option>
                                </select>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label"><i class="bi bi-file-earmark"></i> Fichier (URL ou chemin)</label>
                            <input type="text" class="form-control" name="fichier" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary btn-modern" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn btn-primary btn-modern"><i class="bi bi-plus"></i> Ajouter</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal pour voir un document -->
    <div class="modal fade" id="viewDocumentModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header gradient-bg">
                    <h5 class="modal-title text-white"><i class="bi bi-eye"></i> Détails du Document</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="viewDocumentContent">
                    <!-- Contenu chargé dynamiquement -->
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-modern" data-bs-dismiss="modal">Fermer</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal pour modifier un document -->
    <div class="modal fade" id="editDocumentModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header gradient-bg">
                    <h5 class="modal-title text-white"><i class="bi bi-pencil"></i> Modifier le Document</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form id="editDocumentForm" method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="edit">
                        <input type="hidden" name="id" id="edit_id">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label"><i class="bi bi-file-text"></i> Titre</label>
                                <input type="text" class="form-control" name="titre" id="edit_titre" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label"><i class="bi bi-tag"></i> Catégorie</label>
                                <select class="form-control" name="categorie" id="edit_categorie" required>
                                    <option value="">Sélectionner une catégorie</option>
                                    <option value="Cours">Cours</option>
                                    <option value="TD">TD</option>
                                    <option value="TP">TP</option>
                                    <option value="Exercices">Exercices</option>
                                    <option value="Examens">Examens</option>
                                    <option value="Recherche">Recherche</option>
                                </select>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label"><i class="bi bi-card-text"></i> Description</label>
                            <textarea class="form-control" name="description" id="edit_description" rows="3"></textarea>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label"><i class="bi bi-book"></i> Matière</label>
                                <select class="form-control" name="matiere" id="edit_matiere" required onchange="updateEditSpecialites()">
                                    <option value="">Sélectionner une matière</option>
                                    <?php foreach($matieres as $matiere => $specialites): ?>
                                        <option value="<?php echo $matiere; ?>"><?php echo $matiere; ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label"><i class="bi bi-star"></i> Spécialité</label>
                                <select class="form-control" name="specialite" id="edit_specialite" required>
                                    <option value="">Sélectionner d'abord une matière</option>
                                </select>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label"><i class="bi bi-file-earmark"></i> Fichier (URL ou chemin)</label>
                            <input type="text" class="form-control" name="fichier" id="edit_fichier" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary btn-modern" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn btn-warning btn-modern"><i class="bi bi-save"></i> Modifier</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/notifications.js"></script>
    <script>
        // Données des matières et spécialités
        const matieres = <?php echo json_encode($matieres); ?>;
        
        // Initialiser le système de notifications
        const notifications = new NotificationSystem();

        function updateSpecialites() {
            const matiereSelect = document.getElementById('matiere');
            const specialiteSelect = document.getElementById('specialite');
            const selectedMatiere = matiereSelect.value;
            
            specialiteSelect.innerHTML = '<option value="">Chargement...</option>';
            
            if (selectedMatiere && matieres[selectedMatiere]) {
                matieres[selectedMatiere].forEach(specialite => {
                    const option = document.createElement('option');
                    option.value = specialite;
                    option.textContent = specialite;
                    specialiteSelect.appendChild(option);
                });
            }
        }
        
        function updateEditSpecialites() {
            const matiereSelect = document.getElementById('edit_matiere');
            const specialiteSelect = document.getElementById('edit_specialite');
            const selectedMatiere = matiereSelect.value;
            
            specialiteSelect.innerHTML = '<option value="">Sélectionner une spécialité</option>';
            
            if (selectedMatiere && matieres[selectedMatiere]) {
                matieres[selectedMatiere].forEach(specialite => {
                    const option = document.createElement('option');
                    option.value = specialite;
                    option.textContent = specialite;
                    specialiteSelect.appendChild(option);
                });
            }
        }

        function viewDocument(id) {
            fetch('get_document_details.php?id=' + id)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const content = `
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="card border-primary mb-3">
                                        <div class="card-header bg-primary text-white">
                                            <i class="bi bi-info-circle"></i> Informations Générales
                                        </div>
                                        <div class="card-body">
                                            <p><strong><i class="bi bi-file-text"></i> Titre:</strong><br>
                                            ${data.document.titre}</p>
                                            <p><strong><i class="bi bi-person"></i> Auteur:</strong><br>
                                            ${data.document.auteur_prenom || ''} ${data.document.auteur_nom || ''}</p>
                                            <p><strong><i class="bi bi-calendar"></i> Date de création:</strong><br>
                                            ${new Date(data.document.date_creation).toLocaleDateString('fr-FR')}</p>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="card border-success mb-3">
                                        <div class="card-header bg-success text-white">
                                            <i class="bi bi-tags"></i> Classification
                                        </div>
                                        <div class="card-body">
                                            <p><strong><i class="bi bi-tag"></i> Catégorie:</strong><br>
                                            <span class="badge bg-info">${data.document.categorie}</span></p>
                                            <p><strong><i class="bi bi-book"></i> Matière:</strong><br>
                                            <span class="badge bg-success">${data.document.matiere || 'N/A'}</span></p>
                                            <p><strong><i class="bi bi-star"></i> Spécialité:</strong><br>
                                            <span class="badge bg-warning">${data.document.specialite || 'N/A'}</span></p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-12">
                                    <div class="card border-info">
                                        <div class="card-header bg-info text-white">
                                            <i class="bi bi-card-text"></i> Description
                                        </div>
                                        <div class="card-body">
                                            <p>${data.document.description || 'Aucune description disponible'}</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="row mt-3">
                                <div class="col-12 text-center">
                                    <a href="${data.document.chemin_fichier}" target="_blank" class="btn btn-primary btn-modern">
                                        <i class="bi bi-download"></i> Télécharger le Document
                                    </a>
                                </div>
                            </div>
                        `;
                        document.getElementById('viewDocumentContent').innerHTML = content;
                        new bootstrap.Modal(document.getElementById('viewDocumentModal')).show();
                    } else {
                        notifications.error('Erreur', data.message || 'Erreur lors du chargement du document');
                    }
                })
                .catch(error => {
                    notifications.error('Erreur', 'Erreur de communication avec le serveur');
                });
        }
        
        function editDocument(id) {
            fetch('get_document_details.php?id=' + id)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const doc = data.document;
                        document.getElementById('edit_id').value = doc.id;
                        document.getElementById('edit_titre').value = doc.titre;
                        document.getElementById('edit_description').value = doc.description;
                        document.getElementById('edit_categorie').value = doc.categorie;
                        document.getElementById('edit_matiere').value = doc.matiere || '';
                        document.getElementById('edit_fichier').value = doc.chemin_fichier;
                        
                        // Mettre à jour les spécialités puis sélectionner la bonne
                        updateEditSpecialites();
                        setTimeout(() => {
                            document.getElementById('edit_specialite').value = doc.specialite || '';
                        }, 100);
                        
                        new bootstrap.Modal(document.getElementById('editDocumentModal')).show();
                    } else {
                        notifications.error('Erreur', data.message || 'Erreur lors du chargement du document');
                    }
                })
                .catch(error => {
                    notifications.error('Erreur', 'Erreur de communication avec le serveur');
                });
        }
        
        function deleteDocument(id) {
            notifications.confirm(
                'Confirmation',
                'Êtes-vous sûr de vouloir supprimer ce document ?',
                () => {
                    const form = document.createElement('form');
                    form.method = 'POST';
                    form.innerHTML = `
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="${id}">
                    `;
                    document.body.appendChild(form);
                    form.submit();
                },
                () => {}
            );
        }

        // Gérer la soumission du formulaire de modification
        document.getElementById('editDocumentForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            
            fetch('manage_resources.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.text())
            .then(data => {
                bootstrap.Modal.getInstance(document.getElementById('editDocumentModal')).hide();
                notifications.success('Succès', 'Document modifié avec succès');
                setTimeout(() => {
                    window.location.reload();
                }, 1500);
            })
            .catch(error => {
                notifications.error('Erreur', 'Erreur lors de la modification du document');
            });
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
        
        /* Styles pour le tableau moderne */
        .table-modern {
            border-radius: 15px;
            overflow: hidden;
            transition: all 0.3s ease;
        }
        
        .table-modern:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.1) !important;
        }
        
        .bg-gradient-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        
        .modern-table {
            border-collapse: separate;
            border-spacing: 0;
        }
        
        .modern-table thead th {
            background: linear-gradient(135deg, #2c3e50 0%, #34495e 100%);
            color: white;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 0.85em;
            letter-spacing: 0.5px;
            padding: 15px 12px;
            position: relative;
        }
        
        .modern-table tbody tr {
            transition: all 0.3s ease;
            border-bottom: 1px solid #f8f9fa;
        }
        
        .table-row-hover:hover {
            background: linear-gradient(135deg, #f8f9ff 0%, #e3f2fd 100%);
            transform: scale(1.01);
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            border-radius: 8px;
        }
        
        .modern-table tbody td {
            padding: 15px 12px;
            vertical-align: middle;
            border: none;
        }
        
        .file-icon {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 40px;
            height: 40px;
            background: rgba(220, 53, 69, 0.1);
            border-radius: 8px;
        }
        
        .avatar-initial {
            font-weight: 600;
            font-size: 0.75em;
        }
        
        .btn-group .btn {
            transition: all 0.3s ease;
            border-width: 2px;
        }
        
        .btn-group .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }
        
        .badge {
            font-weight: 500;
            font-size: 0.75em;
        }
        
        .bg-gradient-info {
            background: linear-gradient(135deg, #36d1dc 0%, #5b86e5 100%);
        }
        
        /* Animation pour les icônes de tri */
        .fas.fa-sort {
            transition: all 0.3s ease;
            cursor: pointer;
        }
        
        .fas.fa-sort:hover {
            color: #007bff !important;
            transform: scale(1.2);
        }
        
        /* Styles pour la recherche */
        #searchTable {
            border-radius: 20px;
            border: 2px solid rgba(255,255,255,0.3);
            background: rgba(255,255,255,0.9);
            transition: all 0.3s ease;
        }
        
        #searchTable:focus {
            border-color: rgba(255,255,255,0.8);
            box-shadow: 0 0 0 0.2rem rgba(255,255,255,0.25);
            background: white;
        }
        
        /* Additional CSS for Animation:

        Add this CSS to ensure the `fadeInUp` animation works:
        ```php
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        /* Sort indicators */
        th.sort-asc .fa-sort:before {
            content: "\f0de"; /* fa-sort-up */
        }
        
        th.sort-desc .fa-sort:before {
            content: "\f0dd"; /* fa-sort-down */
        }
        
        th .fa-sort {
            cursor: pointer;
            margin-left: 5px;
            opacity: 0.5;
            transition: opacity 0.3s ease;
        }
        
        th .fa-sort:hover {
            opacity: 1;
        }
        ```
        .modern-table tbody tr {
            animation: fadeInUp 0.5s ease forwards;
        }
        
        /* Délai d'animation pour chaque ligne */
        .modern-table tbody tr:nth-child(1) { animation-delay: 0.1s; }
        .modern-table tbody tr:nth-child(2) { animation-delay: 0.2s; }
        .modern-table tbody tr:nth-child(3) { animation-delay: 0.3s; }
        .modern-table tbody tr:nth-child(4) { animation-delay: 0.4s; }
        .modern-table tbody tr:nth-child(5) { animation-delay: 0.5s; }
    </style>
</body>
</html>

</body>
</html>