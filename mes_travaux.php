<?php
session_start();
require_once 'connexion.php';

// Traitement AJAX
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $user_id = $_SESSION['user_id'];
    
    switch ($_POST['action']) {
        case 'delete_travail':
            try {
                $stmt = $pdo->prepare("DELETE FROM travaux_personnels WHERE id = ? AND etudiant_id = ?");
                $result = $stmt->execute([$_POST['travail_id'], $user_id]);
                
                if ($result && $stmt->rowCount() > 0) {
                    echo json_encode(['success' => true, 'message' => 'Travail supprimé avec succès']);
                } else {
                    echo json_encode(['success' => false, 'message' => 'Travail non trouvé ou non autorisé']);
                }
            } catch (Exception $e) {
                echo json_encode(['success' => false, 'message' => 'Erreur: ' . $e->getMessage()]);
            }
            exit;
            
        case 'get_travail':
            try {
                $stmt = $pdo->prepare("SELECT * FROM travaux_personnels WHERE id = ? AND etudiant_id = ?");
                $stmt->execute([$_POST['travail_id'], $user_id]);
                $travail = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($travail) {
                    echo json_encode(['success' => true, 'travail' => $travail]);
                } else {
                    echo json_encode(['success' => false, 'message' => 'Travail non trouvé']);
                }
            } catch (Exception $e) {
                echo json_encode(['success' => false, 'message' => 'Erreur: ' . $e->getMessage()]);
            }
            exit;
            
        case 'update_travail':
            try {
                $stmt = $pdo->prepare("UPDATE travaux_personnels SET titre = ?, description = ?, categorie = ?, contenu = ? WHERE id = ? AND etudiant_id = ?");
                $result = $stmt->execute([
                    $_POST['titre'],
                    $_POST['description'],
                    $_POST['categorie'],
                    $_POST['contenu'],
                    $_POST['travail_id'],
                    $user_id
                ]);
                
                if ($result && $stmt->rowCount() > 0) {
                    echo json_encode(['success' => true, 'message' => 'Travail mis à jour avec succès']);
                } else {
                    echo json_encode(['success' => false, 'message' => 'Aucune modification effectuée']);
                }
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
$user_id = $_SESSION['user_id'];

// Traitement de l'ajout de travail
if ($_POST && isset($_POST['ajouter_travail'])) {
    $titre = $_POST['titre'];
    $description = $_POST['description'];
    $categorie = $_POST['categorie'];
    $contenu = $_POST['contenu'];
    
    $stmt = $connexion->prepare("INSERT INTO travaux_personnels (etudiant_id, titre, description, categorie, contenu, date_creation) VALUES (?, ?, ?, ?, ?, NOW())");
    $stmt->bind_param("issss", $user_id, $titre, $description, $categorie, $contenu);
    $stmt->execute();
    $stmt->close();
}

// Récupérer les travaux personnels
$travaux_query = "SELECT * FROM travaux_personnels WHERE etudiant_id = $user_id ORDER BY date_creation DESC";
$travaux_result = $connexion->query($travaux_query);
?>

<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <title>Mes Travaux - Bibliothèque Numérique</title>
  <meta content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" name="viewport">
  <link rel="stylesheet" href="dist/css/AdminLTE.min.css">
  <link rel="stylesheet" href="dist/css/skins/_all-skins.min.css">
  <link rel="stylesheet" href="bower_components/bootstrap/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="bower_components/font-awesome/css/font-awesome.min.css">
  <link rel="stylesheet" href="css/notifications.css">
</head>
<body class="hold-transition skin-blue sidebar-mini">
<div class="wrapper">
  <!-- Header et Sidebar similaires -->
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
              <li class="user-footer">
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

  <aside class="main-sidebar">
    <section class="sidebar">
      <ul class="sidebar-menu" data-widget="tree">
        <li class="header">MENU PRINCIPAL</li>
        <li>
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
        <li class="active">
          <a href="mes_travaux.php">
            <i class="fa fa-folder"></i> <span>Mes Travaux</span>
          </a>
        </li>
      </ul>
    </section>
  </aside>

  <div class="content-wrapper">
    <section class="content-header">
      <h1>Mes Travaux Personnels</h1>
    </section>

    <section class="content">
      <div class="row">
        <!-- Ajouter un travail -->
        <div class="col-md-4">
          <div class="box">
            <div class="box-header with-border">
              <h3 class="box-title">Nouveau Travail</h3>
            </div>
            <div class="box-body">
              <form method="POST" action="">
                <div class="form-group">
                  <label>Titre</label>
                  <input type="text" name="titre" class="form-control" required>
                </div>
                <div class="form-group">
                  <label>Catégorie</label>
                  <select name="categorie" class="form-control" required>
                    <option value="recherche">Recherche</option>
                    <option value="projet">Projet</option>
                    <option value="notes">Notes</option>
                    <option value="autre">Autre</option>
                  </select>
                </div>
                <div class="form-group">
                  <label>Description</label>
                  <textarea name="description" class="form-control" rows="3"></textarea>
                </div>
                <div class="form-group">
                  <label>Contenu</label>
                  <textarea name="contenu" class="form-control" rows="8" required></textarea>
                </div>
                <button type="submit" name="ajouter_travail" class="btn btn-primary">
                  <i class="fa fa-plus"></i> Ajouter
                </button>
              </form>
            </div>
          </div>
        </div>
        
        <!-- Liste des travaux -->
        <div class="col-md-8">
          <div class="box">
            <div class="box-header with-border">
              <h3 class="box-title">Mes Travaux Sauvegardés</h3>
            </div>
            <div class="box-body">
              <?php if ($travaux_result && $travaux_result->num_rows > 0): ?>
                <?php while($travail = $travaux_result->fetch_assoc()): ?>
                  <div class="travail-item" style="border: 1px solid #ddd; margin-bottom: 15px; padding: 15px; border-radius: 5px;">
                    <div class="travail-header">
                      <h4><?php echo htmlspecialchars($travail['titre']); ?>
                        <small class="pull-right">
                          <span class="label label-info"><?php echo htmlspecialchars($travail['categorie']); ?></span>
                          <?php echo date('d/m/Y', strtotime($travail['date_creation'])); ?>
                        </small>
                      </h4>
                    </div>
                    <?php if (!empty($travail['description'])): ?>
                      <div class="travail-description">
                        <p><em><?php echo htmlspecialchars($travail['description']); ?></em></p>
                      </div>
                    <?php endif; ?>
                    <div class="travail-content">
                      <div style="max-height: 200px; overflow-y: auto; background: #f9f9f9; padding: 10px; border-radius: 3px;">
                        <?php echo nl2br(htmlspecialchars($travail['contenu'])); ?>
                      </div>
                    </div>
                    <div class="travail-actions" style="margin-top: 10px;">
                      <button class="btn btn-sm btn-primary" onclick="editerTravail(<?php echo $travail['id']; ?>)">
                        <i class="fa fa-edit"></i> Éditer
                      </button>
                      <button class="btn btn-sm btn-danger" onclick="supprimerTravail(<?php echo $travail['id']; ?>)">
                        <i class="fa fa-trash"></i> Supprimer
                      </button>
                    </div>
                  </div>
                <?php endwhile; ?>
              <?php else: ?>
                <p class="text-center text-muted">Aucun travail sauvegardé</p>
              <?php endif; ?>
            </div>
          </div>
        </div>
      </div>
    </section>
  </div>
</div>

<!-- Modal Édition -->
<div class="modal fade" id="editModal" tabindex="-1" role="dialog">
  <div class="modal-dialog modal-lg" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <button type="button" class="close" data-dismiss="modal">&times;</button>
        <h4 class="modal-title">Éditer le Travail</h4>
      </div>
      <div class="modal-body">
        <form id="editForm">
          <input type="hidden" id="edit_travail_id">
          <div class="form-group">
            <label>Titre</label>
            <input type="text" id="edit_titre" class="form-control" required>
          </div>
          <div class="form-group">
            <label>Catégorie</label>
            <select id="edit_categorie" class="form-control" required>
              <option value="recherche">Recherche</option>
              <option value="projet">Projet</option>
              <option value="notes">Notes</option>
              <option value="autre">Autre</option>
            </select>
          </div>
          <div class="form-group">
            <label>Description</label>
            <textarea id="edit_description" class="form-control" rows="3"></textarea>
          </div>
          <div class="form-group">
            <label>Contenu</label>
            <textarea id="edit_contenu" class="form-control" rows="10" required></textarea>
          </div>
        </form>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-default" data-dismiss="modal">Annuler</button>
        <button type="button" class="btn btn-primary" onclick="sauvegarderTravail()">Sauvegarder</button>
      </div>
    </div>
  </div>
</div>

<script src="bower_components/jquery/dist/jquery.min.js"></script>
<script src="bower_components/bootstrap/dist/js/bootstrap.min.js"></script>
<script src="dist/js/adminlte.min.js"></script>
<script src="js/notifications.js"></script>

<script>
function editerTravail(travailId) {
    // Récupérer les données du travail
    $.ajax({
        url: 'mes_travaux.php',
        type: 'POST',
        data: {
            action: 'get_travail',
            travail_id: travailId
        },
        dataType: 'json',
        success: function(response) {
            if (response.success) {
                const travail = response.travail;
                $('#edit_travail_id').val(travail.id);
                $('#edit_titre').val(travail.titre);
                $('#edit_categorie').val(travail.categorie);
                $('#edit_description').val(travail.description);
                $('#edit_contenu').val(travail.contenu);
                $('#editModal').modal('show');
            } else {
                notifications.error('Erreur', response.message || 'Impossible de charger le travail');
            }
        },
        error: function() {
            notifications.error('Erreur', 'Erreur de communication avec le serveur');
        }
    });
}

function sauvegarderTravail() {
    const travailId = $('#edit_travail_id').val();
    const titre = $('#edit_titre').val();
    const categorie = $('#edit_categorie').val();
    const description = $('#edit_description').val();
    const contenu = $('#edit_contenu').val();
    
    if (!titre || !contenu) {
        notifications.warning('Attention', 'Le titre et le contenu sont obligatoires');
        return;
    }
    
    $.ajax({
        url: 'mes_travaux.php',
        type: 'POST',
        data: {
            action: 'update_travail',
            travail_id: travailId,
            titre: titre,
            categorie: categorie,
            description: description,
            contenu: contenu
        },
        dataType: 'json',
        success: function(response) {
            if (response.success) {
                notifications.success('Succès', 'Travail mis à jour avec succès!');
                $('#editModal').modal('hide');
                setTimeout(() => location.reload(), 1500);
            } else {
                notifications.error('Erreur', response.message || 'Erreur lors de la mise à jour');
            }
        },
        error: function() {
            notifications.error('Erreur', 'Erreur de communication avec le serveur');
        }
    });
}

function supprimerTravail(travailId) {
    if (typeof notifications !== 'undefined') {
        notifications.confirm(
            'Confirmation',
            'Êtes-vous sûr de vouloir supprimer ce travail ?',
            function() {
                $.ajax({
                    url: 'mes_travaux.php',
                    type: 'POST',
                    data: {
                        action: 'delete_travail',
                        travail_id: travailId
                    },
                    dataType: 'json',
                    success: function(response) {
                        if (response.success) {
                            notifications.success('Succès', 'Travail supprimé avec succès!');
                            setTimeout(() => location.reload(), 1500);
                        } else {
                            notifications.error('Erreur', response.message || 'Erreur lors de la suppression');
                        }
                    },
                    error: function() {
                        notifications.error('Erreur', 'Erreur de communication avec le serveur');
                    }
                });
            }
        );
    } else {
        if (confirm('Êtes-vous sûr de vouloir supprimer ce travail ?')) {
            window.location.reload();
        }
    }
}

function confirmLogout() {
    if (typeof notifications !== 'undefined') {
        notifications.confirm(
            'Déconnexion',
            'Êtes-vous sûr de vouloir vous déconnecter ?',
            function() {
                window.location.href = 'logout.php';
            }
        );
    } else {
        if (confirm('Êtes-vous sûr de vouloir vous déconnecter ?')) {
            window.location.href = 'logout.php';
        }
    }
}
</script>
</body>
</html>