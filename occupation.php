<?php
/**
 * occupation.php - Page du rapport d'occupation des salles
 * Affiche le nombre de créneaux occupés et libres pour chaque salle
 * Génère également un fichier texte du rapport
 */

// Inclusion des dépendances
require_once 'includes/file_handlers.php';
require_once 'includes/planning_gen.php';
require_once 'includes/reporting.php';

// Chargement des données
$salles = charger_salles('data/salles.json');           // Liste des salles
$planning = charger_planning('data/planning.json');     // Planning généré
$creneaux = get_creneaux();                              // Liste des créneaux (définie dans planning_gen.php)

// Génération du rapport d'occupation (retourne un tableau et crée le fichier texte)
$occupation = generer_rapport_occupation($planning, $salles, $creneaux, 'data/rapport_occupation.txt');

// Récupération du nom d'utilisateur pour l'affichage dans le header
session_start();
$username = $_SESSION['username'] ?? 'Invité';

// Inclusion de l'en-tête
include 'includes/header.php';
?>

<!-- Contenu principal de la page -->
<div class="content-container">
    <div class="page-header">
        <h1><i class='bx bxs-pie-chart-alt-2'></i> Rapport d'occupation des salles</h1>
    </div>
    
    <!-- Tableau des résultats -->
    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th><i class='bx bxs-building'></i> Salle</th>
                    <th><i class='bx bxs-info-circle'></i> Désignation</th>
                    <th><i class='bx bxs-time'></i> Créneaux occupés</th>
                    <th><i class='bx bxs-time-five'></i> Créneaux libres</th>
                    <th><i class='bx bxs-chart'></i> Taux d'occupation</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($occupation as $s): ?>
                <tr>
                    <td><strong><?= htmlspecialchars($s['id']) ?></strong></td>
                    <td><?= htmlspecialchars($s['designation']) ?></td>
                    <td><?= $s['occupes'] ?> / <?= $s['occupes'] + $s['libres'] ?></td>
                    <td><?= $s['libres'] ?> / <?= $s['occupes'] + $s['libres'] ?></td>
                    <td>
                        <!-- Barre de progression visuelle pour le taux -->
                        <div class="progress-bar">
                            <div class="progress-fill" style="width: <?= $s['taux'] ?>%;"></div>
                            <span class="progress-label"><?= $s['taux'] ?>%</span>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    
    <!-- ========== BOUTON EXPORT PDF AJOUTÉ ========== -->
    <div class="export-pdf-wrapper">
        <a href="export_pdf_occupation.php" class="btn-export-pdf">
            <i class='bx bxs-file-pdf'></i> Exporter le rapport en PDF
        </a>
    </div>
    <!-- ========== FIN BOUTON EXPORT PDF ========== -->
    
    <!-- Information sur le fichier texte généré -->
    <div class="info-message">
        <i class='bx bx-info-circle'></i> 
        Fichier texte généré : <code>data/rapport_occupation.txt</code>
    </div>
    
    <!-- Lien de retour vers le tableau de bord -->
    <div class="back-link">
        <a href="dashboard.php">
            <i class='bx bx-arrow-back'></i> Retour au tableau de bord
        </a>
    </div>
</div>

<?php
// Inclusion du pied de page
include 'includes/footer.php';
?>