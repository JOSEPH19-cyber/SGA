<?php
/**
 * dashboard.php - Tableau de bord principal du SGA
 * Affiche les statistiques et le menu principal de l'application
 */

// Activation des erreurs pour le développement
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Inclusion des dépendances
require_once 'includes/session.php';
require_once 'includes/file_handlers.php';

// Démarrage de la session
demarrer_session();

// Vérification de l'authentification
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Récupération du nom d'utilisateur pour l'affichage
$username = $_SESSION['username'];

// Chargement des données pour les statistiques
$salles = lire_json('data/salles.json');
$promotions = lire_json('data/promotions.json');
$cours = lire_json('data/cours.json');
$options = lire_json('data/options.json');

// Comptage des éléments
$nb_salles = count($salles);
$nb_promotions = count($promotions);
$nb_cours = count($cours);
$nb_options = count($options);

// Inclusion de l'en-tête
include 'includes/header.php';
?>

<!-- Cartes statistiques -->
<div class="stats-container">
    <div class="stat-card">
        <div class="stat-icon"><i class='bx bxs-building-house'></i></div>
        <div class="stat-number"><?= $nb_salles ?></div>
        <div class="stat-label">Salles</div>
    </div>
    <div class="stat-card">
        <div class="stat-icon"><i class='bx bxs-graduation'></i></div>
        <div class="stat-number"><?= $nb_promotions ?></div>
        <div class="stat-label">Promotions</div>
    </div>
    <div class="stat-card">
        <div class="stat-icon"><i class='bx bxs-book-open'></i></div>
        <div class="stat-number"><?= $nb_cours ?></div>
        <div class="stat-label">Cours</div>
    </div>
    <div class="stat-card">
        <div class="stat-icon"><i class='bx bxs-select-multiple'></i></div>
        <div class="stat-number"><?= $nb_options ?></div>
        <div class="stat-label">Options</div>
    </div>
</div>

<!-- Menu principal sous forme de cartes cliquables -->
<div class="menu-cards">
    <a href="planning_display.php" class="menu-card">
        <i class='bx bxs-calendar-week'></i>
        <h3>Générer le planning</h3>
        <p>Créer et visualiser le planning hebdomadaire</p>
    </a>
    <a href="conflicts.php" class="menu-card">
        <i class='bx bxs-error-circle'></i>
        <h3>Détection des conflits</h3>
        <p>Vérifier les conflits dans le planning</p>
    </a>
    <a href="occupation.php" class="menu-card">
        <i class='bx bxs-pie-chart-alt-2'></i>
        <h3>Rapport d'occupation</h3>
        <p>Consulter le taux d'occupation des salles</p>
    </a>
    <a href="manage_data.php" class="menu-card">
        <i class='bx bxs-folder-open'></i>
        <h3>Gestion des données</h3>
        <p>Gérer salles, promotions, cours et options</p>
    </a>
</div>

<?php
// Inclusion du pied de page
include 'includes/footer.php';
?>