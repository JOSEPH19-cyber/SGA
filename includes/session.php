<?php
// includes/session.php

function demarrer_session() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}

function est_connecte() {
    demarrer_session();
    return isset($_SESSION['user_id']);
}

function connecter_utilisateur($user_id, $username, $level = 2) {
    demarrer_session();
    $_SESSION['user_id'] = $user_id;
    $_SESSION['username'] = $username;
    $_SESSION['auth_level'] = $level;
}

function deconnecter() {
    demarrer_session();
    session_destroy();
    header('Location: login.php');
    exit;
}
?>