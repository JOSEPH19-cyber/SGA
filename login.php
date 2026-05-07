<?php
/**
 * login.php - Page d'authentification des utilisateurs
 * Permet de se connecter avec email et mot de passe
 * Page épurée sans header/footer (pas de session active)
 */

// Activation des erreurs pour le développement
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Inclusion des dépendances
require_once 'includes/auth.php';
require_once 'includes/session.php';

// Démarrage de la session
demarrer_session();

// Redirection vers le tableau de bord si déjà connecté
if (est_connecte()) {
    header('Location: dashboard.php');
    exit;
}

$erreur = '';

// Traitement du formulaire de connexion
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $erreur = "Veuillez remplir tous les champs.";
    } else {
        $user = trouver_utilisateur_par_email($email);
        if ($user && verifier_mot_de_passe($user, $password)) {
            // Authentification réussie - connexion directe
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['auth_level'] = 1;

            // Redirection vers le tableau de bord
            header('Location: dashboard.php');
            exit;
        } else {
            $erreur = "Email ou mot de passe incorrect.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion - SGA</title>
    <!-- Bibliothèque d'icônes Boxicons -->
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <!-- Feuille de style personnalisée -->
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="login-page">
    <div class="login-container">
        <div class="login-card">
            <div class="login-header">
                <i class='bx bxs-calendar'></i>
                <h1>SGA - Connexion</h1>
                <p>Système de Gestion des Auditoires</p>
            </div>
            
            <!-- Affichage du message d'erreur -->
            <?php if ($erreur): ?>
                <div class="error-message">
                    <i class='bx bx-error-circle'></i> <?= htmlspecialchars($erreur) ?>
                </div>
            <?php endif; ?>
            
            <!-- Formulaire de connexion -->
            <form method="POST" class="login-form">
                <div class="form-group">
                    <label for="email">
                        <i class='bx bx-envelope'></i> Email
                    </label>
                    <input type="email" id="email" name="email" placeholder="exemple@domaine.com" required autofocus>
                </div>
                
                <div class="form-group">
                    <label for="password">
                        <i class='bx bx-lock-alt'></i> Mot de passe
                    </label>
                    <input type="password" id="password" name="password" placeholder="••••••••" required>
                </div>
                
                <button type="submit" class="btn-login">
                    <i class='bx bx-log-in'></i> Se connecter
                </button>
            </form>
        </div>
    </div>
</body>
</html>