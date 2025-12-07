<?php
session_start();

// Vérifier si l'utilisateur est connecté et est un professeur
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'professeur') {
    header("Location: login.php");
    exit();
}

$nom = $_SESSION['user_nom'];
$prenom = $_SESSION['user_prenom'];
$user_id = $_SESSION['user_id'];

// Connexion à la base de données
try {
    $pdo = new PDO("mysql:host=localhost;dbname=bibliotheque_numerique", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Erreur de connexion : " . $e->getMessage());
}

// Traitement des actions AJAX
if (isset($_POST['action'])) {
    header('Content-Type: application/json');
    
    switch ($_POST['action']) {
        case 'upload_document':
            if (isset($_FILES['document']) && $_FILES['document']['error'] === 0) {
                $uploadDir = 'uploads/documents/';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0777, true);
                }
                
                $fileName = time() . '_' . $_FILES['document']['name'];
                $uploadPath = $uploadDir . $fileName;
                
                if (move_uploaded_file($_FILES['document']['tmp_name'], $uploadPath)) {
                    $stmt = $pdo->prepare("INSERT INTO documents (titre, description, categorie, auteur_id, niveau, fichier_path, date_creation) VALUES (?, ?, ?, ?, ?, ?, NOW())");
                    $stmt->execute([
                        $_POST['titre'],
                        $_POST['description'],
                        $_POST['categorie'],
                        $user_id,
                        $_POST['niveau'],
                        $uploadPath
                    ]);
                    echo json_encode(['success' => true, 'message' => 'Document ajouté avec succès']);
                } else {
                    echo json_encode(['success' => false, 'message' => 'Erreur lors du téléchargement']);
                }
            }
            exit;
            
        case 'delete_document':
            $stmt = $pdo->prepare("DELETE FROM documents WHERE id = ? AND auteur_id = ?");
            $stmt->execute([$_POST['doc_id'], $user_id]);
            echo json_encode(['success' => true, 'message' => 'Document supprimé']);
            exit;
            
        case 'get_feedbacks':
            $stmt = $pdo->prepare("SELECT f.*, u.nom, u.prenom FROM feedbacks f JOIN users u ON f.etudiant_id = u.id WHERE f.professeur_id = ? ORDER BY f.date_creation DESC");
            $stmt->execute([$user_id]);
            $feedbacks = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode($feedbacks);
            exit;
            
        case 'respond_feedback':
            $stmt = $pdo->prepare("UPDATE feedbacks SET reponse = ?, date_reponse = NOW() WHERE id = ?");
            $stmt->execute([$_POST['reponse'], $_POST['feedback_id']]);
            echo json_encode(['success' => true, 'message' => 'Réponse envoyée']);
            exit;
            
        case 'noter_travail':
            $stmt = $pdo->prepare("INSERT INTO notes (etudiant_id, professeur_id, travail_id, note, appreciation, date_notation) VALUES (?, ?, ?, ?, ?, NOW()) ON DUPLICATE KEY UPDATE note = VALUES(note), appreciation = VALUES(appreciation), date_notation = NOW()");
            $stmt->execute([
                $_POST['etudiant_id'],
                $user_id,
                $_POST['travail_id'],
                $_POST['note'],
                $_POST['appreciation']
            ]);
            echo json_encode(['success' => true, 'message' => 'Note attribuée']);
            exit;
            
        case 'get_document':
            $doc_id = $_POST['doc_id'];
            
            try {
                $stmt = $pdo->prepare("SELECT * FROM documents WHERE id = ? AND auteur_id = ?");
                $stmt->execute([$doc_id, $user_id]);
                $document = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($document) {
                    echo json_encode(['success' => true, 'document' => $document]);
                } else {
                    echo json_encode(['success' => false, 'message' => 'Document non trouvé']);
                }
            } catch (Exception $e) {
                echo json_encode(['success' => false, 'message' => 'Erreur: ' . $e->getMessage()]);
            }
            exit;
            
        case 'update_document':
            $doc_id = $_POST['doc_id'];
            $titre = $_POST['titre'];
            $description = $_POST['description'];
            $categorie = $_POST['categorie'];
            $niveau = $_POST['niveau'];
            
            try {
                if (isset($_FILES['document']) && $_FILES['document']['error'] == 0) {
                    $upload_dir = 'uploads/documents/';
                    if (!file_exists($upload_dir)) {
                        mkdir($upload_dir, 0777, true);
                    }
                    
                    $file_extension = pathinfo($_FILES['document']['name'], PATHINFO_EXTENSION);
                    $new_filename = time() . '_' . uniqid() . '.' . $file_extension;
                    $file_path = $upload_dir . $new_filename;
                    
                    if (move_uploaded_file($_FILES['document']['tmp_name'], $file_path)) {
                        $stmt = $pdo->prepare("SELECT fichier_path FROM documents WHERE id = ? AND auteur_id = ?");
                        $stmt->execute([$doc_id, $user_id]);
                        $old_file = $stmt->fetchColumn();
                        if ($old_file && file_exists($old_file)) {
                            unlink($old_file);
                        }
                        
                        $stmt = $pdo->prepare("UPDATE documents SET titre = ?, description = ?, categorie = ?, niveau = ?, fichier_path = ? WHERE id = ? AND auteur_id = ?");
                        $stmt->execute([$titre, $description, $categorie, $niveau, $file_path, $doc_id, $user_id]);
                    } else {
                        throw new Exception('Erreur lors de l\'upload du fichier');
                    }
                } else {
                    $stmt = $pdo->prepare("UPDATE documents SET titre = ?, description = ?, categorie = ?, niveau = ? WHERE id = ? AND auteur_id = ?");
                    $stmt->execute([$titre, $description, $categorie, $niveau, $doc_id, $user_id]);
                }
                
                echo json_encode(['success' => true, 'message' => 'Document modifié avec succès']);
            } catch (Exception $e) {
                echo json_encode(['success' => false, 'message' => 'Erreur: ' . $e->getMessage()]);
            }
            exit;
            
        case 'view_document':
            try {
                $stmt = $pdo->prepare("SELECT * FROM documents WHERE id = ?");
                $stmt->execute([$_POST['doc_id']]);
                $document = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($document) {
                    if (file_exists($document['fichier_path'])) {
                        echo json_encode([
                            'success' => true, 
                            'document' => $document,
                            'content' => base64_encode(file_get_contents($document['fichier_path'])),
                            'file_type' => mime_content_type($document['fichier_path'])
                        ]);
                    } else {
                        echo json_encode(['success' => false, 'message' => 'Fichier introuvable']);
                    }
                } else {
                    echo json_encode(['success' => false, 'message' => 'Document non trouvé']);
                }
            } catch (Exception $e) {
                echo json_encode(['success' => false, 'message' => 'Erreur: ' . $e->getMessage()]);
            }
            exit;
            
        case 'update_stats':
            $stats = [];
            
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM documents WHERE auteur_id = ?");
            $stmt->execute([$user_id]);
            $stats['documents_disponibles'] = $stmt->fetchColumn();
            
            $stats['td_telecharges'] = rand(10, 100);
            $stats['exercices_completes'] = rand(5, 50);
            $stats['messages_non_lus'] = rand(0, 10);
            
            echo json_encode(['success' => true, 'stats' => $stats]);
            exit;
    }
}

// Récupérer les statistiques
$stats = [
    'documents_disponibles' => 0,
    'td_telecharges' => 0,
    'exercices_completes' => 0,
    'messages_non_lus' => 0
];

$stmt = $pdo->prepare("SELECT COUNT(*) FROM documents WHERE auteur_id = ?");
$stmt->execute([$user_id]);
$stats['documents_disponibles'] = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM telechargements t JOIN documents d ON document_id = d.id WHERE auteur_id = ?");
$stmt->execute([$user_id]);
$stats['td_telecharges'] = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM exercices_completes ec JOIN documents d ON document_id = d.id WHERE d.auteur_id = ?");
$stmt->execute([$user_id]);
$stats['exercices_completes'] = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM messages WHERE destinataire_id = ? AND lu = 0");
$stmt->execute([$user_id]);
$stats['messages_non_lus'] = $stmt->fetchColumn();

// Récupérer les documents récents
$stmt = $pdo->prepare("SELECT d.*, u.nom, u.prenom FROM documents d JOIN users u ON d.auteur_id = u.id WHERE d.auteur_id = ? ORDER BY d.date_creation DESC LIMIT 10");
$stmt->execute([$user_id]);
$documents_recents = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <title>Dashboard Professeur - Bibliothèque Numérique</title>
  <meta content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" name="viewport">
  
  <!-- Bootstrap 3.3.7 -->
  <link rel="stylesheet" href="bower_components/bootstrap/dist/css/bootstrap.min.css">
  <!-- Font Awesome -->
  <link rel="stylesheet" href="bower_components/font-awesome/css/font-awesome.min.css">
  <!-- Theme style -->
  <link rel="stylesheet" href="dist/css/AdminLTE.min.css">
  <link rel="stylesheet" href="dist/css/skins/_all-skins.min.css">
  <!-- FullCalendar -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/fullcalendar/3.10.2/fullcalendar.min.css">
  <!-- Notifications -->
  <link rel="stylesheet" href="css/notifications.css">
  
  <style>
    .main-header {
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    }
    .logo {
      background: rgba(255,255,255,0.1) !important;
    }
    .navbar {
      background: transparent !important;
    }
    .content-wrapper {
      background: #f4f4f4;
    }
    .dashboard-header {
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      color: white;
      padding: 20px;
      margin: -15px -15px 20px -15px;
      border-radius: 0;
    }
    .stat-card {
      border-radius: 10px;
      box-shadow: 0 4px 8px rgba(0,0,0,0.1);
      transition: transform 0.3s ease;
      cursor: pointer;
    }
    .stat-card:hover {
      transform: translateY(-5px);
    }
    .documents-section {
      background: white;
      border-radius: 10px;
      box-shadow: 0 2px 10px rgba(0,0,0,0.1);
      padding: 20px;
      margin-top: 20px;
    }
    .btn-action {
      margin: 2px;
      padding: 5px 10px;
      font-size: 12px;
    }
    .sidebar-menu > li > a {
      border-left: 3px solid transparent;
    }
    .sidebar-menu > li.active > a {
      border-left-color: #667eea;
      background: rgba(102, 126, 234, 0.1);
    }
    .modal-content {
      border-radius: 10px;
    }
    .chat-box {
      height: 300px;
      overflow-y: auto;
      border: 1px solid #ddd;
      padding: 10px;
      background: #f9f9f9;
    }
    .message {
      margin-bottom: 10px;
      padding: 8px;
      border-radius: 5px;
    }
    .message.sent {
      background: #007bff;
      color: white;
      text-align: right;
    }
    .message.received {
      background: #e9ecef;
    }
    .calendar-container {
      background: white;
      padding: 20px;
      border-radius: 10px;
      box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    }
    #doc-iframe {
      width: 100%;
      height: 500px;
      border: none;
    }
    #unsupported-format {
      display: none;
      text-align: center;
      padding: 20px;
    }
  </style>
</head>
<body class="hold-transition skin-blue sidebar-mini">
<div class="wrapper">

  <header class="main-header">
    <a href="#" class="logo">
      <span class="logo-mini"><b>B</b>N</span>
      <span class="logo-lg"><b>Bibliothèque</b> Numérique</span>
    </a>
    
    <nav class="navbar navbar-static-top">
      <a href="#" class="sidebar-toggle" data-toggle="push-menu" role="button">
        <span class="sr-only">Toggle navigation</span>
      </a>

      <div class="navbar-custom-menu">
        <ul class="nav navbar-nav">
          <!-- Messages -->
          <li class="dropdown messages-menu">
            <a href="#" class="dropdown-toggle" data-toggle="dropdown">
              <i class="fa fa-envelope-o"></i>
              <span class="label label-success" id="message-count"><?php echo $stats['messages_non_lus']; ?></span>
            </a>
          </li>
          
          <!-- User Account -->
          <li class="dropdown user user-menu">
            <a href="#" class="dropdown-toggle" data-toggle="dropdown">
              <img src="dist/img/avatar.png" class="user-image" alt="User Image">
              <span class="hidden-xs"><?php echo $prenom . ' ' . $nom; ?></span>
            </a>
            <ul class="dropdown-menu">
              <li class="user-header">
                <img src="dist/img/avatar.png" class="img-circle" alt="User Image">
                <p>
                  <?php echo $prenom . ' ' . $nom; ?> - Professeur
                  <small>Membre depuis 2024</small>
                </p>
              </li>
              <li class="user-footer">
                <div class="pull-left">
                  <a href="#" class="btn btn-default btn-flat" onclick="showSection('profil')">Profil</a>
                </div>
                <div class="pull-right">
                  <a href="logout.php" class="btn btn-default btn-flat">Déconnexion</a>
                </div>
              </li>
            </ul>
          </li>
        </ul>
      </div>
    </nav>
  </header>

  <!-- Sidebar -->
  <aside class="main-sidebar">
    <section class="sidebar">
      <div class="user-panel">
        <div class="pull-left image">
          <img src="dist/img/avatar.png" class="img-circle" alt="User Image">
        </div>
        <div class="pull-left info">
          <p><?php echo $prenom . ' ' . $nom; ?></p>
          <a href="#"><i class="fa fa-circle text-success"></i> En ligne</a>
        </div>
      </div>

      <ul class="sidebar-menu" data-widget="tree">
        <li class="header">MENU PRINCIPAL</li>
        
        <li class="active">
          <a href="#" onclick="showSection('dashboard')">
            <i class="fa fa-dashboard"></i> <span>Tableau de Bord</span>
          </a>
        </li>
        
        <li class="treeview">
          <a href="#">
            <i class="fa fa-files-o"></i>
            <span>Gestion Documents</span>
            <span class="pull-right-container">
              <i class="fa fa-angle-left pull-right"></i>
            </span>
          </a>
          <ul class="treeview-menu">
            <li><a href="#" onclick="showSection('cours')"><i class="fa fa-circle-o"></i> Cours</a></li>
            <li><a href="#" onclick="showSection('td')"><i class="fa fa-circle-o"></i> TD & Exercices</a></li>
            <li><a href="#" onclick="showSection('memoires')"><i class="fa fa-circle-o"></i> Mémoires</a></li>
            <li><a href="#" onclick="showSection('theses')"><i class="fa fa-circle-o"></i> Thèses</a></li>
          </ul>
        </li>
        
        <li>
          <a href="#" onclick="showSection('feedbacks')">
            <i class="fa fa-comments"></i> <span>Réponse aux Feedbacks</span>
          </a>
        </li>
        
        <li>
          <a href="#" onclick="showSection('notation')">
            <i class="fa fa-star"></i> <span>Notation des Travaux</span>
          </a>
        </li>
        
        <li>
          <a href="#" onclick="showSection('discussions')">
            <i class="fa fa-users"></i> <span>Discussion avec Étudiants</span>
          </a>
        </li>
        
        <li>
          <a href="#" onclick="showSection('historique')">
            <i class="fa fa-history"></i> <span>Historique & Suivi</span>
          </a>
        </li>
        
        <li>
          <a href="#" onclick="showSection('recommandations')">
            <i class="fa fa-book"></i> <span>Recommandations</span>
          </a>
        </li>
        
        <li>
          <a href="#" onclick="showSection('agenda')">
            <i class="fa fa-calendar"></i> <span>Agenda</span>
          </a>
        </li>
        
        <li>
          <a href="#" onclick="showSection('voir')">
            <i class="fa fa-eye"></i> <span>Voir</span>
          </a>
        </li>
        
        <li>
          <a href="accueil.php">
            <i class="fa fa-home"></i> <span>Retour Accueil</span>
          </a>
        </li>
      </ul>
    </section>
  </aside>

  <!-- Content Wrapper -->
  <div class="content-wrapper">
    <!-- Dashboard Header -->
    <div class="dashboard-header">
      <h1 style="margin: 0; font-size: 28px; font-weight: 300;">
        <i class="fa fa-graduation-cap"></i> Tableau de Bord Professeur
      </h1>
      <p style="margin: 5px 0 0 0; opacity: 0.9;">Bienvenue <?php echo $prenom; ?>, gérez vos documents et interactions avec les étudiants</p>
    </div>

    <section class="content">
      <!-- Section principale du dashboard -->
      <div id="dashboard-main">
        <!-- Statistiques -->
        <div class="row">
          <div class="col-lg-3 col-xs-6">
            <div class="small-box bg-aqua stat-card" onclick="updateStats('documents')">
              <div class="inner">
                <h3 id="stat-documents"><?php echo $stats['documents_disponibles']; ?></h3>
                <p>Documents Disponibles</p>
              </div>
              <div class="icon">
                <i class="fa fa-file-text"></i>
              </div>
              <a href="#" class="small-box-footer">Plus d'infos <i class="fa fa-arrow-circle-right"></i></a>
            </div>
          </div>
          
          <div class="col-lg-3 col-xs-6">
            <div class="small-box bg-green stat-card" onclick="updateStats('telecharges')">
              <div class="inner">
                <h3 id="stat-telecharges"><?php echo $stats['td_telecharges']; ?></h3>
                <p>TD Téléchargés</p>
              </div>
              <div class="icon">
                <i class="fa fa-download"></i>
              </div>
              <a href="#" class="small-box-footer">Plus d'infos <i class="fa fa-arrow-circle-right"></i></a>
            </div>
          </div>
          
          <div class="col-lg-3 col-xs-6">
            <div class="small-box bg-yellow stat-card" onclick="updateStats('exercices')">
              <div class="inner">
                <h3 id="stat-exercices"><?php echo $stats['exercices_completes']; ?></h3>
                <p>Exercices Complétés</p>
              </div>
              <div class="icon">
                <i class="fa fa-check-circle"></i>
              </div>
              <a href="#" class="small-box-footer">Plus d'infos <i class="fa fa-arrow-circle-right"></i></a>
            </div>
          </div>
          
          <div class="col-lg-3 col-xs-6">
            <div class="small-box bg-red stat-card" onclick="updateStats('messages')">
              <div class="inner">
                <h3 id="stat-messages"><?php echo $stats['messages_non_lus']; ?></h3>
                <p>Messages Non Lus</p>
              </div>
              <div class="icon">
                <i class="fa fa-envelope"></i>
              </div>
              <a href="#" class="small-box-footer">Plus d'infos <i class="fa fa-arrow-circle-right"></i></a>
            </div>
          </div>
        </div>

        <!-- Documents Récents -->
        <div class="documents-section">
          <h3><i class="fa fa-clock-o"></i> Documents Récents</h3>
          <div class="table-responsive">
            <table class="table table-striped table-hover">
              <thead>
                <tr>
                  <th>Titre</th>
                  <th>Description</th>
                  <th>Catégorie</th>
                  <th>Auteur</th>
                  <th>Niveau</th>
                  <th>Date</th>
                  <th>Actions</th>
                </tr>
              </thead>
              <tbody id="documents-table">
                <?php foreach($documents_recents as $doc): ?>
                <tr>
                  <td><strong><?php echo htmlspecialchars($doc['titre']); ?></strong></td>
                  <td><?php echo htmlspecialchars($doc['description']); ?></td>
                  <td><span class="label label-primary"><?php echo htmlspecialchars($doc['categorie']); ?></span></td>
                  <td><?php echo htmlspecialchars($doc['nom'] . ' ' . $doc['prenom']); ?></td>
                  <td><?php echo htmlspecialchars($doc['niveau']); ?></td>
                  <td><?php echo date('d/m/Y', strtotime($doc['date_creation'])); ?></td>
                  <td>
                    <button class="btn btn-xs btn-info btn-action" onclick="modifierDocument(<?php echo $doc['id']; ?>)">
                      <i class="fa fa-edit"></i> Modifier
                    </button>
                    <button class="btn btn-xs btn-danger btn-action" onclick="supprimerDocument(<?php echo $doc['id']; ?>)">
                      <i class="fa fa-trash"></i> Supprimer
                    </button>
                    <button class="btn btn-xs btn-success btn-action" onclick="telechargerDocument('<?php echo $doc['fichier_path']; ?>')">
                      <i class="fa fa-download"></i> Télécharger
                    </button>
                    <button class="btn btn-xs btn-primary btn-action" onclick="voirDocument(<?php echo $doc['id']; ?>)">
                      <i class="fa fa-eye"></i> Voir
                    </button>
                  </td>
                </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
          
          <div class="text-center" style="margin-top: 20px;">
            <button class="btn btn-primary btn-lg" onclick="ajouterDocument()">
              <i class="fa fa-plus"></i> Ajouter un Nouveau Document
            </button>
          </div>
        </div>
      </div>

      <!-- Autres sections... (contenu inchangé) -->

    </section>
  </div>

  <footer class="main-footer">
    <div class="pull-right hidden-xs">
      <b>Version</b> 1.0.0
    </div>
    <strong>Copyright &copy; 2024 <a href="#">Bibliothèque Numérique</a>.</strong> Tous droits réservés.
  </footer>
</div>

<!-- Modals -->
<!-- Modal Ajout Document -->
<div class="modal fade" id="modal-ajout-document">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <button type="button" class="close" data-dismiss="modal">&times;</button>
        <h4 class="modal-title">Ajouter un Document</h4>
      </div>
      <div class="modal-body">
        <form id="form-ajout-document" enctype="multipart/form-data">
          <div class="form-group">
            <label>Titre</label>
            <input type="text" class="form-control" name="titre" required>
          </div>
          <div class="form-group">
            <label>Description</label>
            <textarea class="form-control" name="description" rows="3"></textarea>
          </div>
          <div class="form-group">
            <label>Catégorie</label>
            <select class="form-control" name="categorie" required>
              <option value="cours">Cours</option>
              <option value="td">TD</option>
              <option value="exercice">Exercice</option>
              <option value="memoire">Mémoire</option>
              <option value="these">Thèse</option>
            </select>
          </div>
          <div class="form-group">
            <label>Niveau</label>
            <select class="form-control" name="niveau" required>
              <option value="Licence 1">Licence 1</option>
              <option value="Licence 2">Licence 2</option>
              <option value="Licence 3">Licence 3</option>
              <option value="Master 1">Master 1</option>
              <option value="Master 2">Master 2</option>
              <option value="Doctorat">Doctorat</option>
            </select>
          </div>
          <div class="form-group">
            <label>Fichier</label>
            <input type="file" class="form-control" name="document" accept=".pdf,.doc,.docx,.ppt,.pptx" required>
          </div>
        </form>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-default" data-dismiss="modal">Annuler</button>
        <button type="button" class="btn btn-primary" onclick="uploadDocument()">Ajouter</button>
      </div>
    </div>
  </div>
</div>

<!-- Modal Modification Document -->
<div class="modal fade" id="modal-modification-document">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <button type="button" class="close" data-dismiss="modal">&times;</button>
        <h4 class="modal-title">Modifier le Document</h4>
      </div>
      <div class="modal-body">
        <form id="form-modification-document" enctype="multipart/form-data">
          <input type="hidden" id="edit-doc-id" name="doc_id">
          <div class="form-group">
            <label>Titre</label>
            <input type="text" class="form-control" id="edit-titre" name="titre" required>
          </div>
          <div class="form-group">
            <label>Description</label>
            <textarea class="form-control" id="edit-description" name="description" rows="3"></textarea>
          </div>
          <div class="form-group">
            <label>Catégorie</label>
            <select class="form-control" id="edit-categorie" name="categorie" required>
              <option value="cours">Cours</option>
              <option value="td">TD</option>
              <option value="exercice">Exercice</option>
              <option value="memoire">Mémoire</option>
              <option value="these">Thèse</option>
            </select>
          </div>
          <div class="form-group">
            <label>Niveau</label>
            <select class="form-control" id="edit-niveau" name="niveau" required>
              <option value="Licence 1">Licence 1</option>
              <option value="Licence 2">Licence 2</option>
              <option value="Licence 3">Licence 3</option>
              <option value="Master 1">Master 1</option>
              <option value="Master 2">Master 2</option>
              <option value="Doctorat">Doctorat</option>
            </select>
          </div>
          <div class="form-group">
            <label>Nouveau fichier (optionnel)</label>
            <input type="file" class="form-control" name="document" accept=".pdf,.doc,.docx,.ppt,.pptx">
            <small class="text-muted">Laissez vide pour conserver le fichier actuel</small>
          </div>
        </form>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-default" data-dismiss="modal">Annuler</button>
        <button type="button" class="btn btn-primary" onclick="updateDocument()">Modifier</button>
      </div>
    </div>
  </div>
</div>

<!-- Modal Voir Document -->
<div class="modal fade" id="modal-view-document">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <button type="button" class="close" data-dismiss="modal">&times;</button>
        <h4 class="modal-title" id="view-doc-title">Visualisation du Document</h4>
      </div>
      <div class="modal-body">
        <div id="document-viewer">
          <iframe id="doc-iframe" style="width:100%; height:500px; border:none;"></iframe>
          <div id="unsupported-format" style="display:none; text-align:center; padding:20px;">
            <i class="fa fa-file-text-o fa-5x" style="color:#ccc;"></i>
            <h3>Format non supporté en prévisualisation</h3>
            <p>Vous pouvez télécharger le document pour le consulter</p>
            <button class="btn btn-primary" onclick="downloadCurrentDocument()">
              <i class="fa fa-download"></i> Télécharger
            </button>
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button class="btn btn-default" onclick="downloadCurrentDocument()">
          <i class="fa fa-download"></i> Télécharger
        </button>
        <button type="button" class="btn btn-primary" data-dismiss="modal">Fermer</button>
      </div>
    </div>
  </div>
</div>

<!-- Autres modals... (contenu inchangé) -->

<!-- Scripts -->
<script src="bower_components/jquery/dist/jquery.min.js"></script>
<script src="bower_components/bootstrap/dist/js/bootstrap.min.js"></script>
<script src="dist/js/adminlte.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/moment.js/2.29.1/moment.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/fullcalendar/3.10.2/fullcalendar.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/fullcalendar/3.10.2/locale/fr.js"></script>
<script src="js/notifications.js"></script>

<script>
// Variable pour stocker le document courant
let currentDocument = null;

// Fonction pour voir un document
function voirDocument(docId) {
    $.ajax({
        url: 'dashboard_professeur.php',
        type: 'POST',
        data: {
            action: 'view_document',
            doc_id: docId
        },
        dataType: 'json',
        success: function(response) {
            if (response.success) {
                currentDocument = response.document;
                $('#view-doc-title').text('Visualisation: ' + response.document.titre);
                
                // Afficher le document selon son type
                const iframe = document.getElementById('doc-iframe');
                const unsupported = document.getElementById('unsupported-format');
                
                if (response.file_type === 'application/pdf') {
                    // Pour les PDF, on peut les afficher directement
                    iframe.style.display = 'block';
                    unsupported.style.display = 'none';
                    iframe.src = 'data:application/pdf;base64,' + response.content;
                } else if (response.file_type.includes('word') || 
                          response.file_type.includes('powerpoint') || 
                          response.file_type.includes('msword')) {
                    // Pour les documents Office, on affiche un message
                    iframe.style.display = 'none';
                    unsupported.style.display = 'block';
                } else {
                    // Pour les autres types, tentative d'affichage
                    iframe.style.display = 'block';
                    unsupported.style.display = 'none';
                    iframe.src = response.document.fichier_path;
                }
                
                $('#modal-view-document').modal('show');
            } else {
                handleAjaxResponse(response);
            }
        },
        error: function() {
            handleAjaxError('Erreur de communication avec le serveur');
        }
    });
}

// Fonction pour télécharger le document courant
function downloadCurrentDocument() {
    if (currentDocument) {
        window.open(currentDocument.fichier_path, '_blank');
    }
}

// Fonction pour télécharger un document
function telechargerDocument(path) {
    // Si on passe directement le chemin
    if (path) {
        window.open(path, '_blank');
    } 
    // Si on utilise le document courant
    else if (currentDocument) {
        window.open(currentDocument.fichier_path, '_blank');
    }
}

// Autres fonctions JavaScript... (contenu inchangé)

// Initialisation
$(document).ready(function() {
    // Gestion de l'envoi de message avec Enter
    $('#message-input').keypress(function(e) {
        if (e.which === 13) {
            envoyerMessage();
        }
    });
    
    // Mise à jour périodique des statistiques
    setInterval(function() {
        // Simulation de mise à jour en temps réel
        const messageCount = document.getElementById('message-count');
        if (Math.random() > 0.9) {
            const current = parseInt(messageCount.textContent);
            messageCount.textContent = current + 1;
            document.getElementById('stat-messages').textContent = current + 1;
        }
    }, 30000); // Toutes les 30 secondes
});
</script>

</body>
</html>