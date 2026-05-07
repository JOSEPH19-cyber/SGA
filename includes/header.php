<?php
/**
 * header.php - En-tête commun à toutes les pages du SGA
 * Contient les balises meta, les liens CSS et la barre de navigation
 */

// Récupération du nom d'utilisateur si non défini
if (!isset($username)) {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $username = $_SESSION['username'] ?? 'Invité';
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SGA - Gestion des Auditoires</title>
    <!-- Bibliothèque d'icônes Boxicons -->
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <!-- Feuille de style personnalisée -->
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="dashboard-container">
    <!-- En-tête avec titre et informations utilisateur -->
    <div class="dashboard-header">
        <h1><i class='bx bxs-calendar'></i> Système de Gestion des Auditoires</h1>
        <div class="user-info">
            <span><i class='bx bxs-user-circle'></i> <?= htmlspecialchars($username) ?></span>
            <a href="logout.php" class="logout-link"><i class='bx bx-log-out'></i> Déconnexion</a>
        </div>
    </div>