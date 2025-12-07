<?php
session_start();
require_once 'connexion.php';

// Vérifier si l'utilisateur est connecté et est un étudiant
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'etudiant') {
    header("Location: login.php");
    exit();
}

$nom = $_SESSION['user_nom'];
$prenom = $_SESSION['user_prenom'];
$user_id = $_SESSION['user_id'];

// Récupérer les TD et exercices
$query = "SELECT d.*, u.nom as auteur_nom, u.prenom as auteur_prenom
          FROM documents d 
          JOIN users u ON d.auteur_id = u.id 
          WHERE d.categorie IN ('td', 'exercices') AND d.statut = 'actif'
          ORDER BY d.date_creation DESC";
$result = $connexion->query($query);
?>

<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <title>Mes TD & Exercices - Bibliothèque Numérique</title>
  <meta content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" name="viewport">
  <link rel="stylesheet" href="dist/css/AdminLTE.min.css">
  <link rel="stylesheet" href="dist/css/skins/_all-skins.min.css">
  <link rel="stylesheet" href="bower_components/bootstrap/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="bower_components/font-awesome/css/font-awesome.min.css">
</head>
<body class="hold-transition skin-blue sidebar-mini">
<div class="wrapper">
  <!-- Header similaire aux autres pages -->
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
        <li class="active">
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
      </ul>
    </section>
  </aside>

  <!-- Content Wrapper -->
  <div class="content-wrapper">
    <section class="content-header">
      <h1>Mes TD & Exercices</h1>
    </section>

    <section class="content">
      <div class="row">
        <div class="col-md-12">
          <div class="box">
            <div class="box-header with-border">
              <h3 class="box-title">Liste des TD et Exercices</h3>
            </div>
            <div class="box-body">
              <table class="table table-bordered table-striped">
                <thead>
                  <tr>
                    <th>Titre</th>
                    <th>Type</th>
                    <th>Professeur</th>
                    <th>Date</th>
                    <th>Statut</th>
                    <th>Actions</th>
                  </tr>
                </thead>
                <tbody>
                  <?php if ($result && $result->num_rows > 0): ?>
                    <?php while($row = $result->fetch_assoc()): ?>
                      <tr>
                        <td><?php echo htmlspecialchars($row['titre']); ?></td>
                        <td><span class="label label-primary"><?php echo strtoupper($row['categorie']); ?></span></td>
                        <td><?php echo htmlspecialchars($row['auteur_prenom'] . ' ' . $row['auteur_nom']); ?></td>
                        <td><?php echo date('d/m/Y', strtotime($row['date_creation'])); ?></td>
                        <td>
                          <?php if ($row['statut_travail'] == 'completed'): ?>
                            <span class="label label-success">Terminé</span>
                          <?php else: ?>
                            <span class="label label-warning">En cours</span>
                          <?php endif; ?>
                        </td>
                        <td>
                          <a href="<?php echo htmlspecialchars($row['chemin_fichier']); ?>" class="btn btn-sm btn-primary" target="_blank">
                            <i class="fa fa-download"></i> Télécharger
                          </a>
                          <?php if ($row['statut_travail'] != 'completed'): ?>
                            <button class="btn btn-sm btn-success" onclick="marquerTermine(<?php echo $row['id']; ?>)">
                              <i class="fa fa-check"></i> Marquer terminé
                            </button>
                          <?php endif; ?>
                        </td>
                      </tr>
                    <?php endwhile; ?>
                  <?php else: ?>
                    <tr>
                      <td colspan="6" class="text-center">Aucun TD ou exercice disponible</td>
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

<script src="bower_components/jquery/dist/jquery.min.js"></script>
<script src="bower_components/bootstrap/dist/js/bootstrap.min.js"></script>
<script src="dist/js/adminlte.min.js"></script>
<script>
function marquerTermine(documentId) {
    if (confirm('Marquer ce travail comme terminé ?')) {
        // Ici vous pouvez ajouter une requête AJAX pour marquer le travail comme terminé
        window.location.reload();
    }
}
</script>
</body>
</html>