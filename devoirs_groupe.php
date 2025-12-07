<?php
session_start();
require_once 'connexion.php';

// Vérifier si l'utilisateur est connecté et est un étudiant
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'etudiant') {
    header("Location: login.php");
    exit();
}

// Traitement AJAX
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $user_id = $_SESSION['user_id'];
    
    switch ($_POST['action']) {
        case 'create_groupe':
            try {
                $stmt = $pdo->prepare("INSERT INTO devoirs_groupe (titre, description, professeur_id, max_participants, date_limite, statut, date_creation) VALUES (?, ?, ?, ?, ?, 'actif', NOW())");
                $result = $stmt->execute([
                    $_POST['titre'],
                    $_POST['description'],
                    $_POST['professeur_id'],
                    $_POST['max_participants'],
                    $_POST['date_limite']
                ]);
                
                if ($result) {
                    echo json_encode(['success' => true, 'message' => 'Groupe créé avec succès']);
                } else {
                    echo json_encode(['success' => false, 'message' => 'Erreur lors de la création']);
                }
            } catch (Exception $e) {
                echo json_encode(['success' => false, 'message' => 'Erreur: ' . $e->getMessage()]);
            }
            exit;
            
        case 'update_groupe':
            try {
                $stmt = $pdo->prepare("UPDATE devoirs_groupe SET titre = ?, description = ?, professeur_id = ?, max_participants = ?, date_limite = ? WHERE id = ?");
                $result = $stmt->execute([
                    $_POST['titre'],
                    $_POST['description'],
                    $_POST['professeur_id'],
                    $_POST['max_participants'],
                    $_POST['date_limite'],
                    $_POST['groupe_id']
                ]);
                
                if ($result) {
                    echo json_encode(['success' => true, 'message' => 'Groupe modifié avec succès']);
                } else {
                    echo json_encode(['success' => false, 'message' => 'Erreur lors de la modification']);
                }
            } catch (Exception $e) {
                echo json_encode(['success' => false, 'message' => 'Erreur: ' . $e->getMessage()]);
            }
            exit;
            
        case 'delete_groupe':
            try {
                $stmt = $pdo->prepare("DELETE FROM devoirs_groupe WHERE id = ?");
                $result = $stmt->execute([$_POST['groupe_id']]);
                
                if ($result && $stmt->rowCount() > 0) {
                    echo json_encode(['success' => true, 'message' => 'Groupe supprimé avec succès']);
                } else {
                    echo json_encode(['success' => false, 'message' => 'Groupe non trouvé']);
                }
            } catch (Exception $e) {
                echo json_encode(['success' => false, 'message' => 'Erreur: ' . $e->getMessage()]);
            }
            exit;
            
        case 'get_groupe':
            try {
                $stmt = $pdo->prepare("SELECT * FROM devoirs_groupe WHERE id = ?");
                $stmt->execute([$_POST['groupe_id']]);
                $groupe = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($groupe) {
                    echo json_encode(['success' => true, 'groupe' => $groupe]);
                } else {
                    echo json_encode(['success' => false, 'message' => 'Groupe non trouvé']);
                }
            } catch (Exception $e) {
                echo json_encode(['success' => false, 'message' => 'Erreur: ' . $e->getMessage()]);
            }
            exit;
            
        case 'join_groupe':
            try {
                $stmt = $pdo->prepare("SELECT * FROM participants_groupe WHERE groupe_id = ? AND etudiant_id = ?");
                $stmt->execute([$_POST['groupe_id'], $user_id]);
                
                if ($stmt->rowCount() > 0) {
                    echo json_encode(['success' => false, 'message' => 'Vous êtes déjà membre de ce groupe']);
                    exit;
                }
                
                $stmt = $pdo->prepare("SELECT COUNT(*) as nb_participants, max_participants FROM participants_groupe pg 
                                      JOIN devoirs_groupe dg ON pg.groupe_id = dg.id 
                                      WHERE groupe_id = ?");
                $stmt->execute([$_POST['groupe_id']]);
                $result = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($result && $result['nb_participants'] >= $result['max_participants']) {
                    echo json_encode(['success' => false, 'message' => 'Ce groupe a atteint son nombre maximum de participants']);
                    exit;
                }
                
                $stmt = $pdo->prepare("INSERT INTO participants_groupe (groupe_id, etudiant_id, date_inscription) VALUES (?, ?, NOW())");
                $result = $stmt->execute([$_POST['groupe_id'], $user_id]);
                
                if ($result) {
                    echo json_encode(['success' => true, 'message' => 'Vous avez rejoint le groupe avec succès']);
                } else {
                    echo json_encode(['success' => false, 'message' => 'Erreur lors de l\'inscription au groupe']);
                }
            } catch (Exception $e) {
                echo json_encode(['success' => false, 'message' => 'Erreur: ' . $e->getMessage()]);
            }
            exit;
    }
}

$nom = $_SESSION['user_nom'];
$prenom = $_SESSION['user_prenom'];
$user_id = $_SESSION['user_id'];

// Récupérer les professeurs pour le dropdown
$professeurs_query = "SELECT id, nom, prenom FROM users WHERE role = 'professeur' ORDER BY nom, prenom";
$professeurs_result = $connexion->query($professeurs_query);

// Récupérer les devoirs de groupe
$query = "SELECT dg.*, u.nom as professeur_nom, u.prenom as professeur_prenom,
                 COUNT(pg.etudiant_id) as nb_participants,
                 CASE WHEN pg_user.etudiant_id IS NOT NULL THEN 'inscrit' ELSE 'non_inscrit' END as statut_inscription
          FROM devoirs_groupe dg
          JOIN users u ON dg.professeur_id = u.id
          LEFT JOIN participants_groupe pg ON dg.id = pg.groupe_id
          LEFT JOIN participants_groupe pg_user ON dg.id = pg_user.groupe_id AND pg_user.etudiant_id = $user_id
          WHERE dg.statut = 'actif'
          GROUP BY dg.id
          ORDER BY dg.date_limite ASC";
$result = $connexion->query($query);
?>

<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <title>Devoirs de Groupe - Bibliothèque Numérique</title>
  <meta content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" name="viewport">
  <link rel="stylesheet" href="dist/css/AdminLTE.min.css">
  <link rel="stylesheet" href="dist/css/skins/_all-skins.min.css">
  <link rel="stylesheet" href="bower_components/bootstrap/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="bower_components/font-awesome/css/font-awesome.min.css">
  <link rel="stylesheet" href="css/notifications.css">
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
          <!-- Lien de retour ajouté ici -->
          <li>
            <a href="dashboard_etudiant.php" title="Retour au tableau de bord">
              <i class="fa fa-arrow-left"></i> <span class="hidden-xs">Tableau de bord</span>
            </a>
          </li>
          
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
        <li class="active">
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
      </ul>
    </section>
  </aside>

  <!-- Content Wrapper -->
  <div class="content-wrapper">
    <section class="content-header">
      <h1>Devoirs de Groupe</h1>
    </section>

    <section class="content">
      <!-- Formulaire de création/modification -->
      <div class="row">
        <div class="col-md-12">
          <div class="box">
            <div class="box-header with-border">
              <h3 class="box-title">Créer un Nouveau Groupe</h3>
              <div class="box-tools pull-right">
                <button type="button" class="btn btn-box-tool" data-widget="collapse">
                  <i class="fa fa-minus"></i>
                </button>
              </div>
            </div>
            <div class="box-body">
              <form id="groupeForm">
                <input type="hidden" id="groupe_id" name="groupe_id">
                <div class="row">
                  <div class="col-md-6">
                    <div class="form-group">
                      <label for="titre">Titre *</label>
                      <input type="text" id="titre" name="titre" class="form-control" required>
                    </div>
                  </div>
                  <div class="col-md-6">
                    <div class="form-group">
                      <label for="professeur_id">Professeur *</label>
                      <select id="professeur_id" name="professeur_id" class="form-control" required>
                        <option value="">Sélectionner un professeur</option>
                        <?php if ($professeurs_result && $professeurs_result->num_rows > 0): ?>
                          <?php while($prof = $professeurs_result->fetch_assoc()): ?>
                            <option value="<?php echo $prof['id']; ?>">
                              <?php echo htmlspecialchars($prof['prenom'] . ' ' . $prof['nom']); ?>
                            </option>
                          <?php endwhile; ?>
                        <?php endif; ?>
                      </select>
                    </div>
                  </div>
                </div>
                
                <div class="row">
                  <div class="col-md-12">
                    <div class="form-group">
                      <label for="description">Description *</label>
                      <textarea id="description" name="description" class="form-control" rows="4" required></textarea>
                    </div>
                  </div>
                </div>
                
                <div class="row">
                  <div class="col-md-6">
                    <div class="form-group">
                      <label for="max_participants">Nombre Maximum de Participants *</label>
                      <input type="number" id="max_participants" name="max_participants" class="form-control" min="2" max="20" required>
                    </div>
                  </div>
                  <div class="col-md-6">
                    <div class="form-group">
                      <label for="date_limite">Date Limite *</label>
                      <input type="datetime-local" id="date_limite" name="date_limite" class="form-control" required>
                    </div>
                  </div>
                </div>
                
                <div class="form-group">
                  <button type="button" class="btn btn-success" onclick="sauvegarderGroupe()">
                    <i class="fa fa-save"></i> Enregistrer
                  </button>
                  <button type="button" class="btn btn-warning" onclick="sauvegarderGroupe()" id="btnModifier" style="display:none;">
                    <i class="fa fa-edit"></i> Modifier
                  </button>
                  <button type="button" class="btn btn-default" onclick="resetForm()">
                    <i class="fa fa-refresh"></i> Réinitialiser
                  </button>
                </div>
              </form>
            </div>
          </div>
        </div>
      </div>

      <!-- Liste des groupes -->
      <div class="row">
        <div class="col-md-12">
          <div class="box">
            <div class="box-header with-border">
              <h3 class="box-title">Projets de Groupe Disponibles</h3>
            </div>
            <div class="box-body">
              <table class="table table-bordered table-striped" id="groupesTable">
                <thead>
                  <tr>
                    <th>Titre</th>
                    <th>Description</th>
                    <th>Professeur</th>
                    <th>Participants</th>
                    <th>Date Limite</th>
                    <th>Statut</th>
                    <th>Actions</th>
                  </tr>
                </thead>
                <tbody>
                  <?php if ($result && $result->num_rows > 0): ?>
                    <?php while($row = $result->fetch_assoc()): ?>
                      <tr>
                        <td><?php echo htmlspecialchars($row['titre']); ?></td>
                        <td><?php echo htmlspecialchars(substr($row['description'], 0, 100)) . (strlen($row['description']) > 100 ? '...' : ''); ?></td>
                        <td><?php echo htmlspecialchars($row['professeur_prenom'] . ' ' . $row['professeur_nom']); ?></td>
                        <td>
                          <span class="badge bg-blue"><?php echo $row['nb_participants']; ?>/<?php echo $row['max_participants']; ?></span>
                        </td>
                        <td><?php echo date('d/m/Y H:i', strtotime($row['date_limite'])); ?></td>
                        <td>
                          <?php if ($row['statut_inscription'] == 'inscrit'): ?>
                            <span class="label label-success">Inscrit</span>
                          <?php else: ?>
                            <span class="label label-warning">Non inscrit</span>
                          <?php endif; ?>
                        </td>
                        <td>
                          <div class="btn-group">
                            <?php if ($row['statut_inscription'] == 'inscrit'): ?>
                              <a href="groupe_details.php?id=<?php echo $row['id']; ?>" class="btn btn-sm btn-primary" title="Voir détails">
                                <i class="fa fa-eye"></i>
                              </a>
                              <button class="btn btn-sm btn-danger" onclick="quitterGroupe(<?php echo $row['id']; ?>)" title="Quitter">
                                <i class="fa fa-sign-out"></i>
                              </button>
                            <?php else: ?>
                              <button class="btn btn-sm btn-info" onclick="editerGroupe(<?php echo $row['id']; ?>)" title="Modifier">
                                <i class="fa fa-edit"></i>
                              </button>
                              <button class="btn btn-sm btn-danger" onclick="supprimerGroupe(<?php echo $row['id']; ?>)" title="Supprimer">
                                <i class="fa fa-trash"></i>
                              </button>
                              <?php if ($row['nb_participants'] < $row['max_participants']): ?>
                                <button class="btn btn-sm btn-success" onclick="rejoindreGroupe(<?php echo $row['id']; ?>)" title="Rejoindre">
                                  <i class="fa fa-plus"></i>
                                </button>
                              <?php endif; ?>
                            <?php endif; ?>
                          </div>
                        </td>
                      </tr>
                    <?php endwhile; ?>
                  <?php else: ?>
                    <tr>
                      <td colspan="7" class="text-center">Aucun devoir de groupe disponible</td>
                    </tr>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>
    </section>
  </div>
</div>

<!-- Scripts -->
<script src="bower_components/jquery/dist/jquery.min.js"></script>
<script src="bower_components/bootstrap/dist/js/bootstrap.min.js"></script>
<script src="bower_components/admin-lte/dist/js/adminlte.min.js"></script>

<script>
// Fonction pour sauvegarder (créer ou modifier) un groupe
function sauvegarderGroupe() {
    const formData = $('#groupeForm').serialize();
    const action = $('#groupe_id').val() ? 'update_groupe' : 'create_groupe';
    
    $.ajax({
        url: 'devoirs_groupe.php',
        type: 'POST',
        data: formData + '&action=' + action,
        dataType: 'json',
        success: function(response) {
            if (response.success) {
                alert(response.message);
                resetForm();
                location.reload();
            } else {
                alert('Erreur: ' + response.message);
            }
        },
        error: function() {
            alert("Une erreur s'est produite lors de la communication avec le serveur.");
        }
    });
}

// Fonction pour réinitialiser le formulaire
function resetForm() {
    $('#groupeForm')[0].reset();
    $('#groupe_id').val('');
    $('#btnModifier').hide();
    $('button[onclick="sauvegarderGroupe()"]').show();
}

// Fonction pour éditer un groupe
function editerGroupe(id) {
    $.ajax({
        url: 'devoirs_groupe.php',
        type: 'POST',
        data: { action: 'get_groupe', groupe_id: id },
        dataType: 'json',
        success: function(response) {
            if (response.success) {
                const groupe = response.groupe;
                $('#groupe_id').val(groupe.id);
                $('#titre').val(groupe.titre);
                $('#description').val(groupe.description);
                $('#professeur_id').val(groupe.professeur_id);
                $('#max_participants').val(groupe.max_participants);
                
                // Formater la date pour l'input datetime-local
                const date = new Date(groupe.date_limite);
                const formattedDate = date.toISOString().slice(0, 16);
                $('#date_limite').val(formattedDate);
                
                $('#btnModifier').show();
                $('button[onclick="sauvegarderGroupe()"]').hide();
                
                // Scroll vers le formulaire
                $('html, body').animate({
                    scrollTop: $('.box-header').offset().top
                }, 500);
            } else {
                alert('Erreur: ' + response.message);
            }
        },
        error: function() {
            alert("Une erreur s'est produite lors de la récupération des données du groupe.");
        }
    });
}

// Fonction pour supprimer un groupe
function supprimerGroupe(id) {
    if (confirm("Êtes-vous sûr de vouloir supprimer ce groupe ? Cette action est irréversible.")) {
        $.ajax({
            url: 'devoirs_groupe.php',
            type: 'POST',
            data: { action: 'delete_groupe', groupe_id: id },
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    alert(response.message);
                    location.reload();
                } else {
                    alert('Erreur: ' + response.message);
                }
            },
            error: function() {
                alert("Une erreur s'est produite lors de la suppression du groupe.");
            }
        });
    }
}

// Fonction pour rejoindre un groupe
function rejoindreGroupe(id) {
    if (confirm("Êtes-vous sûr de vouloir rejoindre ce groupe ?")) {
        $.ajax({
            url: 'devoirs_groupe.php',
            type: 'POST',
            data: { action: 'join_groupe', groupe_id: id },
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    alert(response.message);
                    location.reload();
                } else {
                    alert('Erreur: ' + response.message);
                }
            },
            error: function() {
                alert("Une erreur s'est produite lors de la tentative de rejoindre le groupe.");
            }
        });
    }
}

// Fonction pour quitter un groupe
function quitterGroupe(id) {
    if (confirm("Êtes-vous sûr de vouloir quitter ce groupe ?")) {
        // Vous devrez ajouter le traitement PHP pour cette action
        alert("Fonctionnalité à implémenter");
    }
}
</script>

</body>
</html>