<?php
$serveur = "localhost";
$utilisateur = "root";
$motDePasse = "";
$baseDeDonnees = "bibliotheque_numerique";

// Connexion à la base de données
$connexion = new mysqli($serveur, $utilisateur, $motDePasse, $baseDeDonnees);

if ($connexion->connect_error) {
    die("<p style='color:red;'>Échec de la connexion : " . $connexion->connect_error . "</p>");
}

// Initialisation du message de retour
$messageRetour = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nom = trim($_POST['nom'] ?? '');
    $prenom = trim($_POST['prenom'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $role = trim($_POST['role'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    // Vérification des champs
    if (empty($nom) || empty($prenom) || empty($email) || empty($role) || empty($password) || empty($confirmPassword)) {
        $messageRetour = "<p style='color:red;'>Tous les champs sont obligatoires.</p>";
    } elseif ($password !== $confirmPassword) {
        $messageRetour = "<p style='color:red;'>Les mots de passe ne correspondent pas.</p>";
    } else {
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

        // **Définition automatique du rôle**
        if ($role == "utilisateur") {
            $role = "etudiant";
        } elseif ($role == "admin") {
            $role = "professeur";
        }

        // **Insertion dans la base**
        $stmt = $connexion->prepare("INSERT INTO users (nom, prenom, email, role, password) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("sssss", $nom, $prenom, $email, $role, $hashedPassword);

        if ($stmt->execute()) {
            $messageRetour = "<p style='color:green;'>Inscription réussie ! Redirection vers la connexion...</p>";
            header("Location: login.php"); 
            exit();
        } else {
            $messageRetour = "<p style='color:red;'>Erreur lors de l'inscription.</p>";
        }
        $stmt->close();
    }
}
$connexion->close();
?>


<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inscription - Bibliothèque Numérique</title>
    <style>
        body {
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            background-color: #f4f4f4;
        }
        .container {
            background: white;
            padding: 40px;
            border-radius: 10px;
            box-shadow: 0px 4px 10px rgba(0, 0, 0, 0.2);
            text-align: center;
            width: 400px;
        }
        .header-title {
            font-size: 24px;
            font-weight: bold;
            color: #28a745;
            margin-bottom: 15px;
        }
        label {
            font-weight: bold;
            display: block;
            margin-top: 15px;
            text-align: left;
        }
        .uk-input {
            width: 100%;
            padding: 10px;
            border-radius: 5px;
            border: 1px solid #ccc;
        }
        .uk-button {
            width: 100%;
            padding: 12px;
            font-size: 18px;
            margin-top: 20px;
            background: #28a745;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            transition: 0.3s;
        }
        .uk-button:hover {
            background: #218838;
        }
        .uk-margin-top {
            margin-top: 15px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header-title">📚 Bibliothèque Numérique</div>
        <h2>Inscription</h2>
        <?= $messageRetour ?>
        <form action="" method="POST">
            <div class="form-group">
                <label for="nom">Nom</label>
                <input type="text" id="nom" name="nom" placeholder="Votre nom" required class="uk-input">
            </div>

            <div class="form-group">
                <label for="prenom">Prénom</label>
                <input type="text" id="prenom" name="prenom" placeholder="Votre prénom" required class="uk-input">
            </div>

            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" placeholder="Votre adresse email" required class="uk-input">
            </div>

            <div class="form-group">
                <label for="role">Rôle</label>
                <select id="role" name="role" required class="uk-input">
                    <option value="admin">Professeur</option>
                    <option value="utilisateur">Etudiant</option>
                </select>
            </div>

            <div class="form-group">
                <label for="password">Mot de passe</label>
                <input type="password" id="password" name="password" placeholder="Votre mot de passe" required class="uk-input">
            </div>

            <div class="form-group">
                <label for="confirm_password">Confirmer mot de passe</label>
                <input type="password" id="confirm_password" name="confirm_password" placeholder="Confirmez votre mot de passe" required class="uk-input">
            </div>

            <button type="submit" class="uk-button">S'inscrire</button>

            <p class="uk-margin-top">Déjà inscrit ? <a href="login.php">Se connecter</a></p>
        </form>
    </div>
</body>
</html>


