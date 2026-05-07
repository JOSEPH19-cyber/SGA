<?php
// index.php - Point d'entrée principal
session_start();

// Si l'utilisateur est déjà connecté, on le redirige vers le planning
if (isset($_SESSION['user_id'])) {
    header('Location: planning_display.php');
    exit;
}

// Sinon, vers la page de connexion
header('Location: login.php');
exit;
?>