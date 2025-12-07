<?php
session_start();

// Check if user is admin or superadmin
if (!isset($_SESSION['user_role']) || ($_SESSION['user_role'] !== 'admin' && $_SESSION['user_role'] !== 'superadmin')) {
    header("Location: login.php");
    exit();
}

include 'connexion.php';

// Get all conversations (assuming a messages table exists)
// For now, we'll create a mock structure since the messages table doesn't exist yet
$conversations = [];

// Check if messages table exists, if not show a setup message
$table_check = $connexion->query("SHOW TABLES LIKE 'messages'");
if ($table_check->num_rows == 0) {
    $setup_needed = true;
} else {
    $setup_needed = false;
    
    // Get conversations with user details
    $query = "SELECT m.*, 
                     sender.nom as sender_nom, sender.prenom as sender_prenom, sender.role as sender_role,
                     receiver.nom as receiver_nom, receiver.prenom as receiver_prenom, receiver.role as receiver_role
              FROM messages m
              JOIN users sender ON m.sender_id = sender.id
              JOIN users receiver ON m.receiver_id = receiver.id
              ORDER BY m.date_envoi DESC
              LIMIT 50";
    
    $result = $connexion->query($query);
    while ($row = $result->fetch_assoc()) {
        $conversations[] = $row;
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>Monitor Messages - Admin Dashboard</title>
    <meta content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" name="viewport">
    <link rel="stylesheet" href="dist/css/AdminLTE.min.css">
    <link rel="stylesheet" href="dist/css/skins/skin-blue.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.5.0/css/font-awesome.min.css">
    <style>
        .content-wrapper {
            margin-left: 0;
            padding: 20px;
        }
        .messages-box {
            background: white;
            border-radius: 5px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .message-item {
            border-bottom: 1px solid #eee;
            padding: 15px;
        }
        .message-item:last-child {
            border-bottom: none;
        }
        .message-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
        }
        .user-info {
            font-weight: bold;
        }
        .role-badge {
            padding: 2px 8px;
            border-radius: 12px;
            font-size: 11px;
            color: white;
        }
        .role-professeur {
            background-color: #f39c12;
        }
        .role-etudiant {
            background-color: #3498db;
        }
        .role-admin {
            background-color: #e74c3c;
        }
        .message-content {
            background-color: #f8f9fa;
            padding: 10px;
            border-radius: 5px;
            margin-top: 10px;
        }
        .setup-notice {
            background: #fff3cd;
            border: 1px solid #ffeaa7;
            color: #856404;
            padding: 20px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        .search-box {
            margin-bottom: 20px;
        }
        .filter-buttons {
            margin-bottom: 20px;
        }
        .btn-filter {
            margin-right: 10px;
            margin-bottom: 5px;
        }
    </style>
</head>
<body class="hold-transition skin-blue sidebar-mini">
    <div class="wrapper">
        <div class="content-wrapper">
            <section class="content-header">
                <h1>
                    Surveillance des Messages
                    <small>Voir les conversations entre utilisateurs</small>
                </h1>
                <div style="margin-top: 15px;">
                    <a href="dashboard_admin.php" class="btn btn-default">
                        <i class="fa fa-arrow-left"></i> Retour au Tableau de Bord
                    </a>
                </div>
            </section>

            <section class="content">
                <?php if ($setup_needed): ?>
                    <div class="setup-notice">
                        <h4><i class="fa fa-info-circle"></i> Configuration de la Table Messages Requise</h4>
                        <p>La table messages n'existe pas encore. Pour activer la surveillance des messages, vous devez créer la table messages dans votre base de données.</p>
                        <p><strong>SQL pour créer la table :</strong></p>
                        <pre style="background: #f4f4f4; padding: 10px; border-radius: 3px; margin: 10px 0;">CREATE TABLE messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    sender_id INT NOT NULL,
    receiver_id INT NOT NULL,
    sujet VARCHAR(255) NOT NULL,
    contenu TEXT NOT NULL,
    date_envoi TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    lu BOOLEAN DEFAULT FALSE,
    FOREIGN KEY (sender_id) REFERENCES users(id),
    FOREIGN KEY (receiver_id) REFERENCES users(id)
);</pre>
                        <button class="btn btn-primary" onclick="createMessagesTable()">
                            <i class="fa fa-database"></i> Créer la Table Messages
                        </button>
                    </div>
                <?php else: ?>
                    <!-- Search and Filter -->
                    <div class="search-box">
                        <div class="input-group">
                            <input type="text" id="searchInput" class="form-control" placeholder="Rechercher des messages...">
                            <span class="input-group-btn">
                                <button class="btn btn-default" type="button">
                                    <i class="fa fa-search"></i>
                                </button>
                            </span>
                        </div>
                    </div>

                    <div class="filter-buttons">
                        <button class="btn btn-default btn-filter active" onclick="filterMessages('all')">
                            <i class="fa fa-list"></i> Tous les Messages
                        </button>
                        <button class="btn btn-warning btn-filter" onclick="filterMessages('professeur')">
                            <i class="fa fa-graduation-cap"></i> Des Professeurs
                        </button>
                        <button class="btn btn-info btn-filter" onclick="filterMessages('etudiant')">
                            <i class="fa fa-user"></i> Des Étudiants
                        </button>
                        <button class="btn btn-success btn-filter" onclick="filterMessages('unread')">
                            <i class="fa fa-envelope"></i> Non Lus
                        </button>
                    </div>

                    <!-- Messages List -->
                    <div class="box messages-box">
                        <div class="box-header with-border">
                            <h3 class="box-title">Messages Récents (<?php echo count($conversations); ?>)</h3>
                        </div>
                        <div class="box-body" style="padding: 0;">
                            <div id="no-messages-all" class="no-messages-display" style="padding: 20px; text-align: center; color: #666; display: none;">
                                <i class="fa fa-comments-o fa-3x" style="margin-bottom: 10px;"></i>
                                <p>Aucun message trouvé.</p>
                            </div>
                            <div id="no-messages-professeur" class="no-messages-display" style="padding: 20px; text-align: center; color: #666; display: none;">
                                <i class="fa fa-graduation-cap fa-3x" style="margin-bottom: 10px;"></i>
                                <p>Aucun message des professeurs trouvé.</p>
                            </div>
                            <div id="no-messages-etudiant" class="no-messages-display" style="padding: 20px; text-align: center; color: #666; display: none;">
                                <i class="fa fa-user fa-3x" style="margin-bottom: 10px;"></i>
                                <p>Aucun message des étudiants trouvé.</p>
                            </div>
                            <div id="no-messages-unread" class="no-messages-display" style="padding: 20px; text-align: center; color: #666; display: none;">
                                <i class="fa fa-envelope fa-3x" style="margin-bottom: 10px;"></i>
                                <p>Aucun message non lu trouvé.</p>
                            </div>
                            <?php if (empty($conversations)): ?>
                                <div id="default-no-messages" style="padding: 20px; text-align: center; color: #666;">
                                    <i class="fa fa-comments-o fa-3x" style="margin-bottom: 10px;"></i>
                                    <p>Aucun message trouvé.</p>
                                </div>
                            <?php else: ?>
                                <?php foreach ($conversations as $message): ?>
                                    <div class="message-item" data-sender-role="<?php echo $message['sender_role']; ?>" data-read="<?php echo $message['lu'] ? 'read' : 'unread'; ?>">
                                        <div class="message-header">
                                            <div>
                                                <span class="user-info">
                                                    <?php echo htmlspecialchars($message['sender_nom'] . ' ' . $message['sender_prenom']); ?>
                                                </span>
                                                <span class="role-badge role-<?php echo $message['sender_role']; ?>">
                                                    <?php echo ucfirst($message['sender_role']); ?>
                                                </span>
                                                <i class="fa fa-arrow-right" style="margin: 0 10px; color: #999;"></i>
                                                <span class="user-info">
                                                    <?php echo htmlspecialchars($message['receiver_nom'] . ' ' . $message['receiver_prenom']); ?>
                                                </span>
                                                <span class="role-badge role-<?php echo $message['receiver_role']; ?>">
                                                    <?php echo ucfirst($message['receiver_role']); ?>
                                                </span>
                                            </div>
                                            <div>
                                                <small class="text-muted">
                                                    <?php echo date('d/m/Y H:i', strtotime($message['date_envoi'])); ?>
                                                </small>
                                                <?php if (!$message['lu']): ?>
                                                    <span class="label label-warning">Non Lu</span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                        <div>
                                            <strong>Sujet :</strong> <?php echo htmlspecialchars($message['sujet']); ?>
                                        </div>
                                        <div class="message-content">
                                            <?php echo nl2br(htmlspecialchars(substr($message['contenu'], 0, 200))); ?>
                                            <?php if (strlen($message['contenu']) > 200): ?>
                                                <span class="text-muted">... <a href="#" onclick="showFullMessage(<?php echo $message['id']; ?>)">Lire la suite</a></span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </section>
        </div>
    </div>

    <script>
        function createMessagesTable() {
            if (confirm('Ceci va créer la table messages dans votre base de données. Continuer ?')) {
                alert('Veuillez exécuter la commande SQL manuellement dans votre outil de gestion de base de données.');
            }
        }

        function filterMessages(type) {
            // Remove active class from all buttons
            document.querySelectorAll('.btn-filter').forEach(btn => btn.classList.remove('active'));
            
            // Add active class to clicked button
            event.target.classList.add('active');
            
            const messages = document.querySelectorAll('.message-item');
            const noMessageDisplays = document.querySelectorAll('.no-messages-display');
            const defaultNoMessages = document.getElementById('default-no-messages');
            
            // Hide all no-message displays
            noMessageDisplays.forEach(display => display.style.display = 'none');
            if (defaultNoMessages) defaultNoMessages.style.display = 'none';
            
            let visibleCount = 0;
            
            messages.forEach(message => {
                let show = false;
                
                switch(type) {
                    case 'all':
                        show = true;
                        break;
                    case 'professeur':
                        show = message.dataset.senderRole === 'professeur';
                        break;
                    case 'etudiant':
                        show = message.dataset.senderRole === 'etudiant';
                        break;
                    case 'unread':
                        show = message.dataset.read === 'unread';
                        break;
                }
                
                message.style.display = show ? 'block' : 'none';
                if (show) visibleCount++;
            });
            
            // Show appropriate no-message display if no messages are visible
            if (visibleCount === 0) {
                const noMessageElement = document.getElementById('no-messages-' + type);
                if (noMessageElement) {
                    noMessageElement.style.display = 'block';
                }
            }
            
            // Update the count in the header
            updateMessageCount(visibleCount, type);
        }
        
        function updateMessageCount(count, type) {
            const boxTitle = document.querySelector('.box-title');
            let typeText = '';
            
            switch(type) {
                case 'all':
                    typeText = 'Messages Récents';
                    break;
                case 'professeur':
                    typeText = 'Messages des Professeurs';
                    break;
                case 'etudiant':
                    typeText = 'Messages des Étudiants';
                    break;
                case 'unread':
                    typeText = 'Messages Non Lus';
                    break;
            }
            
            boxTitle.textContent = typeText + ' (' + count + ')';
        }

        function showFullMessage(messageId) {
            alert('La vue complète du message serait implémentée ici.');
        }

        // Search functionality
        document.getElementById('searchInput').addEventListener('input', function() {
            const searchTerm = this.value.toLowerCase();
            const messages = document.querySelectorAll('.message-item');
            const noMessageDisplays = document.querySelectorAll('.no-messages-display');
            const defaultNoMessages = document.getElementById('default-no-messages');
            
            // Hide all no-message displays during search
            noMessageDisplays.forEach(display => display.style.display = 'none');
            if (defaultNoMessages) defaultNoMessages.style.display = 'none';
            
            let visibleCount = 0;
            
            messages.forEach(message => {
                const text = message.textContent.toLowerCase();
                const shouldShow = text.includes(searchTerm);
                message.style.display = shouldShow ? 'block' : 'none';
                if (shouldShow) visibleCount++;
            });
            
            // Show search no results message if needed
            if (visibleCount === 0 && searchTerm.length > 0) {
                const searchNoResults = document.getElementById('no-messages-all');
                if (searchNoResults) {
                    searchNoResults.innerHTML = '<i class="fa fa-search fa-3x" style="margin-bottom: 10px;"></i><p>Aucun résultat trouvé pour "' + searchTerm + '".</p>';
                    searchNoResults.style.display = 'block';
                }
            }
            
            // Update count
            const boxTitle = document.querySelector('.box-title');
            boxTitle.textContent = 'Résultats de Recherche (' + visibleCount + ')';
        });
        
        // Initialize with all messages on page load
        document.addEventListener('DOMContentLoaded', function() {
            const totalMessages = document.querySelectorAll('.message-item').length;
            updateMessageCount(totalMessages, 'all');
        });
    </script>
</body>
</html>

<?php
$connexion->close();
?>

// Amélioration de l'affichage des messages avec design moderne
<div class="row">
    <div class="col-md-3">
        <div class="card text-center bg-primary text-white">
            <div class="card-body">
                <i class="bi bi-envelope-fill fa-2x mb-2"></i>
                <h4><?php echo count($conversations); ?></h4>
                <p>Total Messages</p>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card text-center bg-warning text-white">
            <div class="card-body">
                <i class="bi bi-envelope-open fa-2x mb-2"></i>
                <h4><?php echo count(array_filter($conversations, function($msg) { return !$msg['lu']; })); ?></h4>
                <p>Non Lus</p>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card text-center bg-info text-white">
            <div class="card-body">
                <i class="bi bi-mortarboard fa-2x mb-2"></i>
                <h4><?php echo count(array_filter($conversations, function($msg) { return $msg['sender_role'] == 'professeur'; })); ?></h4>
                <p>De Professeurs</p>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card text-center bg-success text-white">
            <div class="card-body">
                <i class="bi bi-person fa-2x mb-2"></i>
                <h4><?php echo count(array_filter($conversations, function($msg) { return $msg['sender_role'] == 'etudiant'; })); ?></h4>
                <p>D'Étudiants</p>
            </div>
        </div>
    </div>
</div>