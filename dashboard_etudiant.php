<?php
session_start();
require_once 'connexion.php';

// Traitement AJAX
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $user_id = $_SESSION['user_id'];
    
    switch ($_POST['action']) {
        case 'get_recent_documents':
            try {
                $stmt = $pdo->prepare("
                    SELECT d.*, u.nom, u.prenom,
                           CONCAT(u.nom, ' ', u.prenom) as auteur
                    FROM documents d 
                    JOIN users u ON d.auteur_id = u.id 
                    ORDER BY d.date_creation DESC 
                    LIMIT 10
                ");
                $stmt->execute();
                $documents = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                echo json_encode(['success' => true, 'documents' => $documents]);
            } catch (Exception $e) {
                echo json_encode(['success' => false, 'message' => 'Erreur: ' . $e->getMessage()]);
            }
            exit;
            
        case 'get_stats':
            try {
                // Compter les documents disponibles
                $stmt = $pdo->query("SELECT COUNT(*) as total FROM documents");
                $documents_count = $stmt->fetch()['total'];
                
                // Compter les TD téléchargés par l'étudiant (simulation)
                $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM user_downloads WHERE user_id = ?");
                $stmt->execute([$user_id]);
                $td_count = $stmt->fetch()['total'] ?? 0;
                
                // Compter les exercices complétés (simulation)
                $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM user_exercises WHERE user_id = ? AND completed = 1");
                $stmt->execute([$user_id]);
                $exercises_count = $stmt->fetch()['total'] ?? 0;
                
                // Compter les messages non lus
                $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM messages WHERE recipient_id = ? AND read_status = 0");
                $stmt->execute([$user_id]);
                $messages_count = $stmt->fetch()['total'] ?? 0;
                
                echo json_encode([
                    'success' => true,
                    'stats' => [
                        'documents' => $documents_count,
                        'td_downloads' => $td_count,
                        'exercises' => $exercises_count,
                        'messages' => $messages_count
                    ]
                ]);
            } catch (Exception $e) {
                echo json_encode(['success' => false, 'message' => 'Erreur: ' . $e->getMessage()]);
            }
            exit;
    }
}

// Vérifier si l'utilisateur est connecté et est un étudiant
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'etudiant') {
    header("Location: login.php");
    exit();
}

$nom = $_SESSION['user_nom'];
$prenom = $_SESSION['user_prenom'];
?>

<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <title>Dashboard Étudiant - Bibliothèque Numérique</title>
  <meta content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" name="viewport">
  <link rel="stylesheet" href="dist/css/AdminLTE.min.css">
  <link rel="stylesheet" href="dist/css/skins/_all-skins.min.css">
  <link rel="stylesheet" href="bower_components/bootstrap/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="bower_components/font-awesome/css/font-awesome.min.css">
  <link rel="stylesheet" href="css/notifications.css">
  <style>
    .small-box {
        transition: transform 0.3s ease, box-shadow 0.3s ease;
        cursor: pointer;
    }
    .small-box:hover {
        transform: scale(1.05);
        box-shadow: 0 5px 15px rgba(0,0,0,0.3);
    }
    .user-menu .dropdown-menu {
        width: 280px;
    }
    .user-menu .user-footer {
        background-color: #f9f9f9;
    }
  </style>
</head>
<body class="hold-transition skin-blue sidebar-mini">
<div class="wrapper">
  <!-- Header -->
  <header class="main-header">
    <a href="accueil.php" class="logo">
      <span class="logo-mini"><b>BN</b></span>
      <span class="logo-lg"><b>Bibliothèque</b> Numérique</span>
    </a>
    <nav class="navbar navbar-static-top">
      <a href="#" class="sidebar-toggle" data-toggle="push-menu" role="button">
        <span class="sr-only">Toggle navigation</span>
      </a>
      <div class="navbar-custom-menu">
        <ul class="nav navbar-nav">
          <li class="dropdown user user-menu">
            <a href="#" class="dropdown-toggle" data-toggle="dropdown">
              <img src="dist/img/avatar.png" class="user-image" alt="User Image">
              <span class="hidden-xs"><?php echo htmlspecialchars($prenom . ' ' . $nom); ?></span>
            </a>
            <ul class="dropdown-menu">
              <li class="user-header">
                <img src="dist/img/avatar.png" class="img-circle" alt="User Image">
                <p><?php echo htmlspecialchars($prenom . ' ' . $nom); ?><small>Étudiant</small></p>
              </li>
              <li class="user-body">
                <div class="row">
                  <div class="col-xs-6 text-center">
                    <a href="#" onclick="showProfile()"><i class="fa fa-user"></i> Profil</a>
                  </div>
                  <div class="col-xs-6 text-center">
                    <a href="#" onclick="showSettings()"><i class="fa fa-cog"></i> Paramètres</a>
                  </div>
                </div>
              </li>
              <li class="user-footer">
                <div class="pull-left">
                  <a href="#" class="btn btn-default btn-flat" onclick="showProfile()">Profil</a>
                </div>
                <div class="pull-right">
                  <a href="#" class="btn btn-default btn-flat" onclick="confirmLogout()">Déconnexion</a>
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
      <ul class="sidebar-menu" data-widget="tree">
        <li class="header">MENU PRINCIPAL</li>
        <li class="active">
          <a href="dashboard_etudiant.php">
            <i class="fa fa-dashboard"></i> <span>Tableau de Bord</span>
          </a>
        </li>
        <li>
          <a href="recherche_documents.php">
            <i class="fa fa-search"></i> <span>Rechercher Documents</span>
          </a>
        </li>
        <li>
          <a href="mes_td_exercices.php">
            <i class="fa fa-book"></i> <span>Mes TD & Exercices</span>
          </a>
        </li>
        <li>
          <a href="devoirs_groupe.php">
            <i class="fa fa-users"></i> <span>Devoirs de Groupe</span>
          </a>
        </li>
        <li>
          <a href="echange_professeurs.php">
            <i class="fa fa-comments"></i> <span>Échange avec Professeurs</span>
          </a>
        </li>
        <li>
          <a href="mes_travaux.php">
            <i class="fa fa-folder"></i> <span>Mes Travaux</span>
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
    <section class="content-header">
      <h1>Tableau de Bord Étudiant</h1>
    </section>

    <section class="content">
      <!-- Statistiques -->
      <div class="row">
        <div class="col-lg-3 col-xs-6">
          <div class="small-box bg-aqua" onclick="navigateToDocuments()">
            <div class="inner">
              <h3 id="stat-documents">0</h3>
              <p>Documents Disponibles</p>
            </div>
            <div class="icon">
              <i class="fa fa-book"></i>
            </div>
          </div>
        </div>
        <div class="col-lg-3 col-xs-6">
          <div class="small-box bg-green" onclick="navigateToTD()">
            <div class="inner">
              <h3 id="stat-td">0</h3>
              <p>TD Téléchargés</p>
            </div>
            <div class="icon">
              <i class="fa fa-download"></i>
            </div>
          </div>
        </div>
        <div class="col-lg-3 col-xs-6">
          <div class="small-box bg-yellow" onclick="showExercisesInfo()">
            <div class="inner">
              <h3 id="stat-exercises">0</h3>
              <p>Exercices Complétés</p>
            </div>
            <div class="icon">
              <i class="fa fa-check"></i>
            </div>
          </div>
        </div>
        <div class="col-lg-3 col-xs-6">
          <div class="small-box bg-red" onclick="navigateToMessages()">
            <div class="inner">
              <h3 id="stat-messages">0</h3>
              <p>Messages Non Lus</p>
            </div>
            <div class="icon">
              <i class="fa fa-envelope"></i>
            </div>
          </div>
        </div>
      </div>

      <!-- Documents Récents -->
      <div class="row">
        <div class="col-md-12">
          <div class="box">
            <div class="box-header with-border">
              <h3 class="box-title">Documents Récents</h3>
              <div class="box-tools pull-right">
                <button class="btn btn-sm btn-primary" onclick="refreshDocuments()">
                  <i class="fa fa-refresh"></i> Actualiser
                </button>
              </div>
            </div>
            <div class="box-body">
              <table class="table table-bordered">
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
                  <tr>
                    <td colspan="7" class="text-center">Chargement des documents...</td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>
    </section>
  </div>
</div>

<!-- Modal Profil -->
<div class="modal fade" id="profileModal" tabindex="-1" role="dialog">
  <div class="modal-dialog" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <button type="button" class="close" data-dismiss="modal">&times;</button>
        <h4 class="modal-title">Mon Profil</h4>
      </div>
      <div class="modal-body">
        <form id="profileForm">
          <div class="form-group">
            <label>Nom</label>
            <input type="text" class="form-control" value="<?php echo htmlspecialchars($nom); ?>" readonly>
          </div>
          <div class="form-group">
            <label>Prénom</label>
            <input type="text" class="form-control" value="<?php echo htmlspecialchars($prenom); ?>" readonly>
          </div>
          <div class="form-group">
            <label>Email</label>
            <input type="email" class="form-control" id="userEmail" placeholder="email@example.com">
          </div>
          <div class="form-group">
            <label>Téléphone</label>
            <input type="tel" class="form-control" id="userPhone" placeholder="+33 1 23 45 67 89">
          </div>
        </form>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-default" data-dismiss="modal">Fermer</button>
        <button type="button" class="btn btn-primary" onclick="saveProfile()">Sauvegarder</button>
      </div>
    </div>
  </div>
</div>

<!-- Modal Paramètres -->
<div class="modal fade" id="settingsModal" tabindex="-1" role="dialog">
  <div class="modal-dialog" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <button type="button" class="close" data-dismiss="modal">&times;</button>
        <h4 class="modal-title">Paramètres</h4>
      </div>
      <div class="modal-body">
        <div class="form-group">
          <label>Notifications</label>
          <div class="checkbox">
            <label>
              <input type="checkbox" id="emailNotifications" checked> Recevoir les notifications par email
            </label>
          </div>
          <div class="checkbox">
            <label>
              <input type="checkbox" id="pushNotifications" checked> Notifications push
            </label>
          </div>
        </div>
        <div class="form-group">
          <label>Langue</label>
          <select class="form-control" id="language">
            <option value="fr">Français</option>
            <option value="en">English</option>
            <option value="es">Español</option>
          </select>
        </div>
        <div class="form-group">
          <label>Thème</label>
          <select class="form-control" id="theme">
            <option value="blue">Bleu (par défaut)</option>
            <option value="green">Vert</option>
            <option value="red">Rouge</option>
            <option value="yellow">Jaune</option>
          </select>
        </div>
        <div class="form-group">
          <label>Changer le mot de passe</label>
          <input type="password" class="form-control" id="currentPassword" placeholder="Mot de passe actuel">
          <input type="password" class="form-control" id="newPassword" placeholder="Nouveau mot de passe" style="margin-top: 5px;">
          <input type="password" class="form-control" id="confirmPassword" placeholder="Confirmer le mot de passe" style="margin-top: 5px;">
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-default" data-dismiss="modal">Fermer</button>
        <button type="button" class="btn btn-primary" onclick="saveSettings()">Sauvegarder</button>
      </div>
    </div>
  </div>
</div>

<script src="bower_components/jquery/dist/jquery.min.js"></script>
<script src="bower_components/bootstrap/dist/js/bootstrap.min.js"></script>
<script src="dist/js/adminlte.min.js"></script>
<script src="js/notifications.js"></script>

<script>
$(document).ready(function() {
    loadStats();
    loadRecentDocuments();
});

// Charger les statistiques
function loadStats() {
    $.ajax({
        url: 'dashboard_etudiant.php',
        type: 'POST',
        data: { action: 'get_stats' },
        dataType: 'json',
        success: function(response) {
            if (response.success) {
                $('#stat-documents').text(response.stats.documents);
                $('#stat-td').text(response.stats.td_downloads);
                $('#stat-exercises').text(response.stats.exercises);
                $('#stat-messages').text(response.stats.messages);
                
                // Animation des compteurs
                animateCounters();
            }
        },
        error: function() {
            console.log('Erreur lors du chargement des statistiques');
        }
    });
}

// Animation des compteurs
function animateCounters() {
    $('.small-box h3').each(function() {
        const $this = $(this);
        const countTo = parseInt($this.text());
        
        $({ countNum: 0 }).animate({
            countNum: countTo
        }, {
            duration: 2000,
            easing: 'linear',
            step: function() {
                $this.text(Math.floor(this.countNum));
            },
            complete: function() {
                $this.text(this.countNum);
            }
        });
    });
}

// Navigation functions
function navigateToDocuments() {
    window.location.href = 'recherche_documents.php';
}

function navigateToTD() {
    window.location.href = 'mes_td_exercices.php';
}

function navigateToMessages() {
    window.location.href = 'echange_professeurs.php';
}

function showExercisesInfo() {
    notifications.info('Exercices', 'Vous avez complété ' + $('#stat-exercises').text() + ' exercices ce mois-ci!');
}

// Charger les documents récents
function loadRecentDocuments() {
    $.ajax({
        url: 'dashboard_etudiant.php',
        type: 'POST',
        data: { action: 'get_recent_documents' },
        dataType: 'json',
        success: function(response) {
            if (response.success) {
                updateDocumentsTable(response.documents);
            }
        },
        error: function() {
            $('#documents-table').html('<tr><td colspan="7" class="text-center text-danger">Erreur lors du chargement</td></tr>');
        }
    });
}

function updateDocumentsTable(documents) {
    const tbody = $('#documents-table');
    tbody.empty();
    
    if (documents.length === 0) {
        tbody.append('<tr><td colspan="7" class="text-center">Aucun document disponible</td></tr>');
        return;
    }
    
    documents.forEach(function(doc) {
        const row = `
            <tr>
                <td><strong>${doc.titre}</strong></td>
                <td>${doc.description}</td>
                <td><span class="label label-primary">${doc.categorie}</span></td>
                <td>${doc.auteur}</td>
                <td>${doc.niveau}</td>
                <td>${new Date(doc.date_creation).toLocaleDateString('fr-FR')}</td>
                <td>
                    <button class="btn btn-xs btn-success" onclick="downloadDocument('${doc.fichier_path}', '${doc.titre}')">
                        <i class="fa fa-download"></i> Télécharger
                    </button>
                </td>
            </tr>
        `;
        tbody.append(row);
    });
}

function refreshDocuments() {
    $('#documents-table').html('<tr><td colspan="7" class="text-center">Actualisation...</td></tr>');
    loadRecentDocuments();
    loadStats();
}

function downloadDocument(filePath, title) {
    if (filePath && filePath !== '') {
        const link = document.createElement('a');
        link.href = 'uploads/documents/' + filePath;
        link.download = title;
        link.click();
        
        notifications.success('Téléchargement', 'Le téléchargement a commencé!');
        
        // Mettre à jour les statistiques après téléchargement
        setTimeout(loadStats, 1000);
    } else {
        notifications.error('Erreur', 'Fichier non disponible');
    }
}

// Fonctions de profil et paramètres
function showProfile() {
    $('#profileModal').modal('show');
}

function showSettings() {
    $('#settingsModal').modal('show');
}

function saveProfile() {
    const email = $('#userEmail').val();
    const phone = $('#userPhone').val();
    
    // Simulation de sauvegarde
    notifications.success('Profil', 'Profil mis à jour avec succès!');
    $('#profileModal').modal('hide');
}

function saveSettings() {
    const emailNotif = $('#emailNotifications').is(':checked');
    const pushNotif = $('#pushNotifications').is(':checked');
    const language = $('#language').val();
    const theme = $('#theme').val();
    const currentPassword = $('#currentPassword').val();
    const newPassword = $('#newPassword').val();
    const confirmPassword = $('#confirmPassword').val();
    
    // Validation du mot de passe
    if (newPassword && newPassword !== confirmPassword) {
        notifications.error('Erreur', 'Les mots de passe ne correspondent pas!');
        return;
    }
    
    // Simulation de sauvegarde
    notifications.success('Paramètres', 'Paramètres sauvegardés avec succès!');
    $('#settingsModal').modal('hide');
    
    // Appliquer le thème
    if (theme !== 'blue') {
        $('body').removeClass('skin-blue').addClass('skin-' + theme);
    }
}

function confirmLogout() {
    notifications.confirm(
        'Déconnexion',
        'Êtes-vous sûr de vouloir vous déconnecter ?',
        function() {
            window.location.href = 'logout.php';
        }
    );
}
</script>
</body>
</html>