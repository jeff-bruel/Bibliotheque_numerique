<?php
session_start();
include 'connexion.php';

// Initialisation du message
$messageRetour = "";

// Traitement de la demande de réinitialisation
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['forgot_password'])) {
    $email = $_POST['email'];
    
    // Vérifier si l'email existe
    $stmt = $connexion->prepare("SELECT id, nom, prenom FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();
        
        // Générer un token de réinitialisation
        $reset_token = bin2hex(random_bytes(32));
        $expires_at = date('Y-m-d H:i:s', strtotime('+1 hour'));
        
        // Créer la table password_resets si elle n'existe pas
        $connexion->query("CREATE TABLE IF NOT EXISTS password_resets (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            token VARCHAR(64) NOT NULL,
            expires_at DATETIME NOT NULL,
            used BOOLEAN DEFAULT FALSE,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id)
        )");
        
        // Insérer le token de réinitialisation
        $stmt = $connexion->prepare("INSERT INTO password_resets (user_id, token, expires_at) VALUES (?, ?, ?)");
        $stmt->bind_param("iss", $user['id'], $reset_token, $expires_at);
        
        if ($stmt->execute()) {
            $messageRetour = "<p style='color:green;'>Une demande de réinitialisation a été créée. Contactez l'administrateur avec ce code: <strong>" . substr($reset_token, 0, 8) . "</strong></p>";
        } else {
            $messageRetour = "<p style='color:red;'>Erreur lors de la création de la demande.</p>";
        }
    } else {
        $messageRetour = "<p style='color:red;'>Aucun compte trouvé avec cet email.</p>";
    }
    $stmt->close();
}

// Vérification des identifiants
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['login'])) {
    $email = $_POST['email'];
    $password = $_POST['password'];

    // Utilisation de MySQLi
    $stmt = $connexion->prepare("SELECT id, nom, prenom, role, password FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_nom'] = $user['nom'];
        $_SESSION['user_prenom'] = $user['prenom'];
        $_SESSION['user_role'] = $user['role'];
        
        // Pour compatibilité avec dashboard_admin.php
        if ($user['role'] === 'admin' || $user['role'] === 'superadmin') {
            $_SESSION['admin'] = true;
        }
        
        // Enregistrer la connexion
        $connexion->query("CREATE TABLE IF NOT EXISTS user_logs (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            login_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            ip_address VARCHAR(45),
            FOREIGN KEY (user_id) REFERENCES users(id)
        )");
        
        $ip_address = $_SERVER['REMOTE_ADDR'];
        $stmt_log = $connexion->prepare("INSERT INTO user_logs (user_id, ip_address) VALUES (?, ?)");
        $stmt_log->bind_param("is", $user['id'], $ip_address);
        $stmt_log->execute();
        $stmt_log->close();
        
        $stmt->close();
        $connexion->close();
        
        // Redirection selon le rôle
        switch ($user['role']) {
            case 'professeur':
                header("Location: dashboard_professeur.php");
                exit();
            case 'etudiant':
                header("Location: dashboard_etudiant.php");
                exit();
            case 'admin':
            case 'superadmin':
                header("Location: dashboard_admin.php");
                exit();
            default:
                $messageRetour = "<p style='color:red;'>Rôle inconnu.</p>";
        }
    } else {
        $messageRetour = "<p style='color:red;'>Identifiants incorrects.</p>";
    }
    
    $stmt->close();
}

$connexion->close();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion - Bibliothèque Numérique</title>
    <style>
        body {
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            background-color: #ffffff;
            margin: 0;
            font-family: Arial, sans-serif;
        }
        .container {
            background: white;
            padding: 40px;
            border-radius: 15px;
            box-shadow: 0px 8px 25px rgba(0, 0, 0, 0.15);
            text-align: center;
            width: 400px;
            max-width: 90%;
            border: 1px solid #e0e0e0;
        }
        .header-title {
            font-size: 28px;
            font-weight: bold;
            color: #333;
            margin-bottom: 10px;
        }
        h2 {
            font-size: 24px;
            font-weight: bold;
            color: #333;
            margin-bottom: 25px;
        }
        .form-group {
            margin-bottom: 20px;
            text-align: left;
        }
        label {
            font-weight: bold;
            display: block;
            margin-bottom: 8px;
            color: #333;
        }
        .uk-input {
            width: 100%;
            padding: 12px;
            border-radius: 8px;
            border: 1px solid #ddd;
            font-size: 16px;
            box-sizing: border-box;
            transition: border-color 0.3s;
        }
        .uk-input:focus {
            outline: none;
            border-color: #28a745;
            box-shadow: 0 0 5px rgba(40, 167, 69, 0.3);
        }
        .uk-button {
            width: 100%;
            padding: 14px;
            font-size: 18px;
            margin-top: 20px;
            background: #28a745;
            color: white;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            transition: background 0.3s;
            font-weight: bold;
        }
        .uk-button:hover {
            background: #218838;
        }
        .uk-button.secondary {
            background: #6c757d;
            margin-top: 10px;
        }
        .uk-button.secondary:hover {
            background: #545b62;
        }
        .uk-margin-top {
            margin-top: 20px;
            font-size: 14px;
        }
        .uk-margin-top a {
            color: #007bff;
            text-decoration: none;
            font-weight: bold;
        }
        .uk-margin-top a:hover {
            text-decoration: underline;
        }
        .message {
            margin-bottom: 20px;
        }
        .forgot-password-link {
            color: #dc3545;
            cursor: pointer;
            text-decoration: underline;
            font-size: 14px;
            margin-top: 10px;
            display: inline-block;
        }
        .forgot-password-link:hover {
            color: #c82333;
        }
        #forgot-form {
            display: none;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header-title">📚 Bibliothèque Numérique</div>
        <h2 id="form-title">Connexion</h2>
        
        <div class="message"><?php echo $messageRetour; ?></div>
        
        <!-- Formulaire de connexion -->
        <form method="POST" action="" id="login-form">
            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" placeholder="Votre adresse email" required class="uk-input" value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
            </div>
            
            <div class="form-group">
                <label for="password">Mot de passe</label>
                <input type="password" id="password" name="password" placeholder="Votre mot de passe" required class="uk-input">
            </div>
            
            <button type="submit" name="login" class="uk-button">Se connecter</button>
            
            <div class="forgot-password-link" onclick="showForgotForm()">Mot de passe oublié ?</div>
        </form>
        
        <!-- Formulaire de mot de passe oublié -->
        <form method="POST" action="" id="forgot-form">
            <div class="form-group">
                <label for="forgot-email">Email</label>
                <input type="email" id="forgot-email" name="email" placeholder="Votre adresse email" required class="uk-input">
            </div>
            
            <button type="submit" name="forgot_password" class="uk-button">Demander la réinitialisation</button>
            <button type="button" class="uk-button secondary" onclick="showLoginForm()">Retour à la connexion</button>
        </form>
        
        <p class="uk-margin-top">Pas encore inscrit ? <a href="inscription.php">Créer un compte</a></p>
    </div>
    
    <script>
        function showForgotForm() {
            document.getElementById('login-form').style.display = 'none';
            document.getElementById('forgot-form').style.display = 'block';
            document.getElementById('form-title').textContent = 'Mot de passe oublié';
        }
        
        function showLoginForm() {
            document.getElementById('forgot-form').style.display = 'none';
            document.getElementById('login-form').style.display = 'block';
            document.getElementById('form-title').textContent = 'Connexion';
        }
    </script>
</body>
</html>



