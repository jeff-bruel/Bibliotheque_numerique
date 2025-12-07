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

// Traitement de l'envoi de message
if ($_POST && isset($_POST['envoyer_message'])) {
    $destinataire_id = $_POST['destinataire_id'];
    $sujet = $_POST['sujet'];
    $contenu = $_POST['contenu'];
    
    $stmt = $connexion->prepare("INSERT INTO messages (expediteur_id, destinataire_id, sujet, contenu, date_envoi) VALUES (?, ?, ?, ?, NOW())");
    $stmt->bind_param("iiss", $user_id, $destinataire_id, $sujet, $contenu);
    $stmt->execute();
    $stmt->close();
}

// Récupérer les professeurs
$professeurs_query = "SELECT id, nom, prenom FROM users WHERE role IN ('professeur', 'admin', 'superadmin') ORDER BY nom, prenom";
$professeurs_result = $connexion->query($professeurs_query);

// Récupérer les messages
$messages_query = "SELECT m.*, u1.nom as exp_nom, u1.prenom as exp_prenom, u2.nom as dest_nom, u2.prenom as dest_prenom
                   FROM messages m
                   JOIN users u1 ON m.expediteur_id = u1.id
                   JOIN users u2 ON m.destinataire_id = u2.id
                   WHERE m.expediteur_id = $user_id OR m.destinataire_id = $user_id
                   ORDER BY m.date_envoi DESC";
$messages_result = $connexion->query($messages_query);
?>

<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <title>Échange avec Professeurs - Bibliothèque Numérique</title>
  <meta content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" name="viewport">
  <link rel="stylesheet" href="dist/css/AdminLTE.min.css">
  <link rel="stylesheet" href="dist/css/skins/_all-skins.min.css">
  <link rel="stylesheet" href="bower_components/bootstrap/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="bower_components/font-awesome/css/font-awesome.min.css">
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
                  <a href="logout.php" class="btn btn-default btn-flat">Déconnexion</a>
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
        <li class="active">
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

  <div class="content-wrapper">
    <section class="content-header">
      <h1>Échange avec Professeurs</h1>
    </section>

    <section class="content">
      <div class="row">
        <!-- Nouveau message -->
        <div class="col-md-6">
          <div class="box">
            <div class="box-header with-border">
              <h3 class="box-title">Nouveau Message</h3>
            </div>
            <div class="box-body">
              <form method="POST" action="">
                <div class="form-group">
                  <label>Destinataire</label>
                  <select name="destinataire_id" class="form-control" required>
                    <option value="">Choisir un professeur...</option>
                    <?php while($prof = $professeurs_result->fetch_assoc()): ?>
                      <option value="<?php echo $prof['id']; ?>">
                        <?php echo htmlspecialchars($prof['prenom'] . ' ' . $prof['nom']); ?>
                      </option>
                    <?php endwhile; ?>
                  </select>
                </div>
                <div class="form-group">
                  <label>Sujet</label>
                  <input type="text" name="sujet" class="form-control" required>
                </div>
                <div class="form-group">
                  <label>Message</label>
                  <textarea name="contenu" class="form-control" rows="5" required></textarea>
                </div>
                <button type="submit" name="envoyer_message" class="btn btn-primary">
                  <i class="fa fa-send"></i> Envoyer
                </button>
              </form>
            </div>
          </div>
        </div>
        
        <!-- Messages -->
        <div class="col-md-6">
          <div class="box">
            <div class="box-header with-border">
              <h3 class="box-title">Mes Messages</h3>
            </div>
            <div class="box-body">
              <?php if ($messages_result && $messages_result->num_rows > 0): ?>
                <?php while($msg = $messages_result->fetch_assoc()): ?>
                  <div class="message-item" style="border-bottom: 1px solid #eee; padding: 10px 0;">
                    <div class="message-header">
                      <strong><?php echo htmlspecialchars($msg['sujet']); ?></strong>
                      <small class="pull-right"><?php echo date('d/m/Y H:i', strtotime($msg['date_envoi'])); ?></small>
                    </div>
                    <div class="message-meta">
                      <?php if ($msg['expediteur_id'] == $user_id): ?>
                        <small>À: <?php echo htmlspecialchars($msg['dest_prenom'] . ' ' . $msg['dest_nom']); ?></small>
                      <?php else: ?>
                        <small>De: <?php echo htmlspecialchars($msg['exp_prenom'] . ' ' . $msg['exp_nom']); ?></small>
                      <?php endif; ?>
                    </div>
                    <div class="message-content">
                      <?php echo nl2br(htmlspecialchars($msg['contenu'])); ?>
                    </div>
                  </div>
                <?php endwhile; ?>
              <?php else: ?>
                <p class="text-center text-muted">Aucun message</p>
              <?php endif; ?>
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
</body>
</html>