<?php
$serveur = "localhost";
$utilisateur = "root";
$motDePasse = "";
$baseDeDonnees = "bibliotheque_numerique";
$connexion = new mysqli($serveur, $utilisateur, $motDePasse, $baseDeDonnees);

if ($connexion->connect_error) {
    die("Échec de la connexion : " . $connexion->connect_error);
}

// Vérifie si un niveau ou une catégorie est sélectionné
$niveau_filtre = isset($_GET['niveau']) ? $_GET['niveau'] : '';
$categorie_filtre = isset($_GET['categorie']) ? $_GET['categorie'] : '';

// Requête SQL corrigée
$query = "SELECT d.id, d.titre, d.description, d.fichier_path, d.fichier_nom, 
                 c.nom AS categorie, a.nom AS auteur, d.niveau, d.date_creation 
          FROM documents d 
          JOIN categories c ON d.categorie_id = c.id
          JOIN auteurs a ON d.auteur_id = a.id
          WHERE d.acces = 'public' AND d.niveau LIKE ? AND d.categorie_id LIKE ? 
          ORDER BY d.date_creation DESC";

$stmt = $connexion->prepare($query);
$niveau_filtre = "%$niveau_filtre%";
$categorie_filtre = "%$categorie_filtre%";
$stmt->bind_param("ss", $niveau_filtre, $categorie_filtre);
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Documents | Bibliothèque Numérique</title>
    <link rel="stylesheet" href="css/main.css">
    <style>
        body {
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            background-color: #f4f4f4;
            font-family: Arial, sans-serif;
        }
        .container {
            background: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0px 0px 10px rgba(0, 0, 0, 0.1);
            text-align: center;
            width: 80%;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        th, td {
            padding: 10px;
            border-bottom: 1px solid #ddd;
        }
        th {
            background-color:rgb(0, 255, 102);
            color: white;
        }
        .uk-button {
            display: inline-block;
            padding: 10px 20px;
            font-size: 16px;
            border-radius: 5px;
            background:#28A745;
            color: white;
            text-decoration: none;
        }
    </style>
</head>
<body>

<div class="container">
    <div class="header">
        <h1>Documents - Bibliothèque Numérique</h1>
        <a href="accueil.php" class="btn-retour">← Retour à l'accueil</a>
    </div>
    
    <!-- Filtres de recherche -->
    <div class="filters">
        <form method="GET" action="document.php">
            <select name="categorie">
                <option value="">Toutes les catégories</option>
                <option value="theses" <?php echo ($categorie_filtre == 'theses') ? 'selected' : ''; ?>>Thèses</option>
                <option value="memoires" <?php echo ($categorie_filtre == 'memoires') ? 'selected' : ''; ?>>Mémoires</option>
                <option value="td_exercices" <?php echo ($categorie_filtre == 'td_exercices') ? 'selected' : ''; ?>>TD & Exercices</option>
                <option value="cours" <?php echo ($categorie_filtre == 'cours') ? 'selected' : ''; ?>>Cours</option>
            </select>
            
            <select name="niveau">
                <option value="">Tous les niveaux</option>
                <option value="L1" <?php echo ($niveau_filtre == 'L1') ? 'selected' : ''; ?>>L1</option>
                <option value="L2" <?php echo ($niveau_filtre == 'L2') ? 'selected' : ''; ?>>L2</option>
                <option value="L3" <?php echo ($niveau_filtre == 'L3') ? 'selected' : ''; ?>>L3</option>
                <option value="M1" <?php echo ($niveau_filtre == 'M1') ? 'selected' : ''; ?>>M1</option>
                <option value="M2" <?php echo ($niveau_filtre == 'M2') ? 'selected' : ''; ?>>M2</option>
            </select>
            
            <button type="submit">Filtrer</button>
        </form>
    </div>

    <!-- Tableau des documents -->
    <table class="documents-table">
        <thead>
            <tr>
                <th>Titre</th>
                <th>Description</th>
                <th>Catégorie</th>
                <th>Auteur</th>
                <th>Niveau</th>
                <th>Date de Création</th>
                <th>Téléchargements</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php while ($row = $result->fetch_assoc()): ?>
            <tr>
                <td><?php echo htmlspecialchars($row['titre']); ?></td>
                <td><?php echo htmlspecialchars($row['description']); ?></td>
                <td><?php echo htmlspecialchars($row['categorie']); ?></td>
                <td><?php echo htmlspecialchars($row['auteur']); ?></td>
                <td><?php echo htmlspecialchars($row['niveau']); ?></td>
                <td><?php echo date('d/m/Y', strtotime($row['date_creation'])); ?></td>
                <td>0</td> <!-- À implémenter avec compteur -->
                <td>
                    <a href="download.php?id=<?php echo $row['id']; ?>" class="btn-download">Télécharger</a>
                </td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>

</body>
</html>

<?php
$stmt->close();
$connexion->close();
?>

