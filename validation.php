<?php
$serveur = "localhost";
$utilisateur = "root";
$motDePasse = "";
$baseDeDonnees = "bibliotheque_numerique";
$connexion = new mysqli($serveur, $utilisateur, $motDePasse, $baseDeDonnees);

if ($connexion->connect_error) {
    die("Échec de la connexion : " . $connexion->connect_error);
}

$messageRetour = "";

if (isset($_GET['token'])) {
    $token = $_GET['token'];

    $stmt = $connexion->prepare("SELECT id, validated FROM users WHERE token = ?");
    $stmt->bind_param("s", $token);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();

        if ($user['validated'] == 1) {
            $messageRetour = "<p style='color: orange;'>Ce compte est déjà activé.</p>";
        } else {
            $update = $connexion->prepare("UPDATE users SET validated = 1, token = NULL WHERE id = ?");
            $update->bind_param("i", $user['id']);
            if ($update->execute()) {
                $messageRetour = "<p style='color: green;'>Compte activé avec succès ! Vous pouvez maintenant vous connecter.</p>";
            } else {
                $messageRetour = "<p style='color: red;'>Erreur lors de l'activation du compte.</p>";
            }
            $update->close();
        }
    } else {
        $messageRetour = "<p style='color: red;'>Token invalide ou compte déjà activé.</p>";
    }

    $stmt->close();
} else {
    $messageRetour = "<p style='color: red;'>Aucun token fourni.</p>";
}

$connexion->close();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Activation du compte</title>
    <link rel="stylesheet" href="css/main.css">
</head>
<body>
<div class="container" style="max-width: 500px; margin: auto; padding-top: 50px; text-align: center;">
    <h1>Activation du compte</h1>
    <?= $messageRetour ?>
    <a href="login.php" style="display: inline-block; margin-top: 20px; padding: 10px 20px; background-color: #28a745; color: white; text-decoration: none;">Se connecter</a>
</div>
</body>
</html>
