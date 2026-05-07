<?php
/**
 * conflicts.php - Page de détection des conflits dans le planning
 * Analyse le planning généré et affiche les éventuels conflits
 */

// Inclusion des dépendances
require_once 'includes/file_handlers.php';
require_once 'includes/reporting.php';
require_once 'includes/planning_gen.php';

// Chargement du planning depuis le fichier JSON
$planning = charger_planning('data/planning.json');

// Détection des conflits (même salle/même créneau, même groupe/même créneau)
$conflits = detecter_conflits($planning);

// Récupération du nom d'utilisateur pour l'affichage dans le header
session_start();
$username = $_SESSION['username'] ?? 'Invité';

// Inclusion de l'en-tête
include 'includes/header.php';
?>

<!-- Contenu principal de la page -->
<div class="content-container">
    <div class="page-header">
        <h1><i class='bx bxs-error'></i> Détection des conflits</h1>
    </div>
    
    <?php if (empty($conflits)): ?>
        <!-- Message en cas d'absence de conflit -->
        <div class="success-message">
            <i class='bx bx-check-circle'></i> Aucun conflit détecté dans le planning.
        </div>
    <?php else: ?>
        <!-- Message récapitulatif du nombre de conflits -->
        <div class="error-message">
            <i class='bx bx-error'></i> <?= count($conflits) ?> conflit(s) trouvé(s) :
        </div>
        <!-- Liste détaillée des conflits -->
        <div class="conflits-list">
            <?php foreach ($conflits as $c): ?>
                <div class="conflit-item">
                    <i class='bx bx-bug'></i> <?= htmlspecialchars($c['description']) ?>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
    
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