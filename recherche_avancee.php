.btn-return {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    border: none;
    color: white;
    padding: 12px 24px;
    border-radius: 25px;
    font-weight: 600;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    transition: all 0.3s ease;
    box-shadow: 0 4px 15px rgba(102, 126, 234, 0.3);
}

.btn-return:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(102, 126, 234, 0.4);
    color: white;
    text-decoration: none;
}

.btn-return i {
.btn-return {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    border: none;
    color: white;
    padding: 12px 24px;
    border-radius: 25px;
    font-weight: 600;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    transition: all 0.3s ease;
    box-shadow: 0 4px 15px rgba(102, 126, 234, 0.3);
}

.btn-return:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(102, 126, 234, 0.4);
    color: white;
    text-decoration: none;
}

.btn-return i {
    font-size: 1.1em;
}    font-size: 1.1em;
}

## 5. Système de catégorisation de recherche

Création d'un nouveau fichier pour la recherche avancée :
```php
<?php
session_start();
require_once 'connexion.php';

// Définition des matières et spécialités
$matieres = [
    'Médecine' => [
        'Cardiologie', 'Neurologie', 'Pédiatrie', 'Chirurgie', 'Radiologie',
        'Anesthésie', 'Dermatologie', 'Psychiatrie', 'Gynécologie', 'Urologie'
    ],
    'Informatique' => [
        'Programmation', 'Réseaux', 'Sécurité', 'Intelligence Artificielle',
        'Base de Données', 'Développement Web', 'Systèmes', 'Algorithmique'
    ],
    'Mathématiques' => [
        'Algèbre', 'Analyse', 'Géométrie', 'Statistiques', 'Probabilités',
        'Mathématiques Appliquées', 'Logique', 'Topologie'
    ],
    'Physique' => [
        'Mécanique', 'Thermodynamique', 'Électromagnétisme', 'Optique',
        'Physique Quantique', 'Astrophysique', 'Physique Nucléaire'
    ],
    'Chimie' => [
        'Chimie Organique', 'Chimie Inorganique', 'Biochimie', 'Chimie Analytique',
        'Chimie Physique', 'Pharmacologie'
    ]
];

// Interface de recherche avancée
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Recherche Avancée - Bibliothèque Numérique</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body>
    <div class="container-fluid py-4">
        <div class="row">
            <div class="col-md-3">
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h5><i class="bi bi-funnel"></i> Filtres de Recherche</h5>
                    </div>
                    <div class="card-body">
                        <form id="searchForm">
                            <div class="mb-3">
                                <label class="form-label">Matière</label>
                                <select class="form-select" id="matiere" onchange="updateSpecialites()">
                                    <option value="">Toutes les matières</option>
                                    <?php foreach($matieres as $matiere => $specialites): ?>
                                        <option value="<?php echo $matiere; ?>"><?php echo $matiere; ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Spécialité</label>
                                <select class="form-select" id="specialite">
                                    <option value="">Toutes les spécialités</option>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Type de document</label>
                                <select class="form-select" id="type">
                                    <option value="">Tous types</option>
                                    <option value="cours">Cours</option>
                                    <option value="td">TD/TP</option>
                                    <option value="examen">Examens</option>
                                    <option value="these">Thèses</option>
                                    <option value="article">Articles</option>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Année</label>
                                <select class="form-select" id="annee">
                                    <option value="">Toutes années</option>
                                    <?php for($i = date('Y'); $i >= 2000; $i--): ?>
                                        <option value="<?php echo $i; ?>"><?php echo $i; ?></option>
                                    <?php endfor; ?>
                                </select>
                            </div>
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="bi bi-search"></i> Rechercher
                            </button>
                        </form>
                    </div>
                </div>
            </div>
            <div class="col-md-9">
                <div class="card">
                    <div class="card-header">
                        <h5><i class="bi bi-file-text"></i> Résultats de Recherche</h5>
                    </div>
                    <div class="card-body" id="searchResults">
                        <!-- Résultats affichés ici -->
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        const matieres = <?php echo json_encode($matieres); ?>;
        
        function updateSpecialites() {
            const matiereSelect = document.getElementById('matiere');
            const specialiteSelect = document.getElementById('specialite');
            const selectedMatiere = matiereSelect.value;
            
            // Vider les spécialités
            specialiteSelect.innerHTML = '<option value="">Toutes les spécialités</option>';
            
            if (selectedMatiere && matieres[selectedMatiere]) {
                matieres[selectedMatiere].forEach(specialite => {
                    const option = document.createElement('option');
                    option.value = specialite;
                    option.textContent = specialite;
                    specialiteSelect.appendChild(option);
                });
            }
        }
        
        document.getElementById('searchForm').addEventListener('submit', function(e) {
            e.preventDefault();
            performSearch();
        });
        
        function performSearch() {
            const formData = new FormData(document.getElementById('searchForm'));
            const params = new URLSearchParams();
            
            // Ajouter les paramètres de recherche
            params.append('matiere', document.getElementById('matiere').value);
            params.append('specialite', document.getElementById('specialite').value);
            params.append('type', document.getElementById('type').value);
            params.append('annee', document.getElementById('annee').value);
            
            fetch('api/search_documents.php?' + params.toString())
                .then(response => response.json())
                .then(data => {
                    displayResults(data.documents);
                })
                .catch(error => {
                    console.error('Erreur:', error);
                });
        }
        
        function displayResults(documents) {
            const resultsContainer = document.getElementById('searchResults');
            
            if (documents.length === 0) {
                resultsContainer.innerHTML = '<p class="text-muted text-center">Aucun document trouvé.</p>';
                return;
            }
            
            let html = '<div class="row">';
            documents.forEach(doc => {
                html += `
                    <div class="col-md-6 mb-3">
                        <div class="card h-100">
                            <div class="card-body">
                                <h6 class="card-title">${doc.titre}</h6>
                                <p class="card-text text-muted">${doc.description}</p>
                                <div class="d-flex justify-content-between align-items-center">
                                    <small class="text-muted">${doc.auteur}</small>
                                    <a href="${doc.chemin_fichier}" class="btn btn-sm btn-primary" target="_blank">
                                        <i class="bi bi-download"></i> Télécharger
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                `;
            });
            html += '</div>';
            
            resultsContainer.innerHTML = html;
        }
    </script>
</body>
</html>