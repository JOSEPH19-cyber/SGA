<?php
/**
 * planning_display.php - Page de génération et d'affichage du planning
 * Charge les données, génère le planning, le sauvegarde et l'affiche
 */

// Activation des erreurs pour le développement
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Démarrage de la session
session_start();

// Vérification de l'authentification (redirection si non connecté)
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Inclusion des dépendances
require_once 'includes/file_handlers.php';
require_once 'includes/planning_gen.php';
require_once 'includes/html_helpers.php';

// Définition des chemins des fichiers de données
$salles_file = 'data/salles.json';
$promotions_file = 'data/promotions.json';
$cours_file = 'data/cours.json';
$options_file = 'data/options.json';
$planning_file = 'data/planning.json';

// Chargement des données depuis les fichiers JSON
$salles = charger_salles($salles_file);
$promotions = charger_promotions($promotions_file);
$cours = charger_cours($cours_file);
$options = charger_options($options_file);

// Vérification des erreurs de chargement
$erreurs = [];
if (empty($salles)) $erreurs[] = "Fichier $salles_file introuvable ou vide.";
if (empty($promotions)) $erreurs[] = "Fichier $promotions_file introuvable ou vide.";
if (empty($cours)) $erreurs[] = "Fichier $cours_file introuvable ou vide.";
if (empty($options)) $erreurs[] = "Fichier $options_file introuvable ou vide.";

// Génération et sauvegarde du planning
$planning = [];
$succes = '';
if (empty($erreurs)) {
    $planning = generer_planning($salles, $promotions, $cours, $options);
    if (sauvegarder_planning($planning, $planning_file)) {
        $succes = "Planning généré et sauvegardé avec succès.";
    } else {
        $erreurs[] = "Erreur lors de l'écriture du fichier $planning_file.";
    }
}

// Récupération du nom d'utilisateur pour l'affichage dans le header
$username = $_SESSION['username'] ?? 'Invité';

// Inclusion de l'en-tête
include 'includes/header.php';
?>

<!-- Contenu principal de la page -->
<div class="content-container">
    <div class="page-header">
        <h1><i class='bx bxs-calendar-week'></i> Génération du planning</h1>
    </div>
    
    <!-- Affichage des erreurs éventuelles -->
    <?php if (!empty($erreurs)): ?>
        <div class="error-message">
            <i class='bx bx-error'></i>
            <strong>Erreurs :</strong><br>
            <?php foreach ($erreurs as $e) echo "- " . htmlspecialchars($e) . "<br>"; ?>
        </div>
    <?php endif; ?>
    
    <!-- Affichage du message de succès -->
    <?php if ($succes): ?>
        <div class="success-message">
            <i class='bx bx-check-circle'></i> <?= htmlspecialchars($succes) ?>
        </div>
    <?php endif; ?>
    
    <!-- Affichage du planning généré -->
    <div class="planning-section">
        <h2><i class='bx bxs-calendar'></i> Planning hebdomadaire</h2>
        <?php if (!empty($planning)): ?>
            <div class="planning-table-wrapper">
                <?php afficher_planning_html($planning, $salles); ?>
            </div>
            
            <!-- ========== BOUTON EXPORT PDF AJOUTÉ ========== -->
            <div class="export-pdf-wrapper">
                <a href="export_pdf_planning.php" class="btn-export-pdf" class=".btn-export-pdf">
                    <i class='bx bxs-file-pdf'></i> Exporter le planning en PDF
                </a>
            </div>
            <!-- ========== FIN BOUTON EXPORT PDF ========== -->
            
        <?php else: ?>
            <div class="info-message">
                <i class='bx bx-info-circle'></i> Aucun planning à afficher.
            </div>
        <?php endif; ?>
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