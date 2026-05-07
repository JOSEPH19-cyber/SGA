<?php
// includes/auth.php
require_once __DIR__ . '/session.php';

function lire_utilisateurs() {
    $chemin = __DIR__ . '/../data/users.json';
    if (!file_exists($chemin)) return [];
    return json_decode(file_get_contents($chemin), true) ?? [];
}

function sauvegarder_utilisateurs($users) {
    $chemin = __DIR__ . '/../data/users.json';
    file_put_contents($chemin, json_encode($users, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
}

function trouver_utilisateur_par_username($username) {
    foreach (lire_utilisateurs() as $user) {
        if ($user['username'] === $username) return $user;
    }
    return null;
}

function trouver_utilisateur_par_id($id) {
    foreach (lire_utilisateurs() as $user) {
        if ($user['id'] == $id) return $user;
    }
    return null;
}

function trouver_utilisateur_par_email($email) {
    foreach (lire_utilisateurs() as $user) {
        if ($user['email'] === $email) return $user;
    }
    return null;
}

function verifier_mot_de_passe($user, $password) {
    return password_verify($password, $user['password_hash']);
}
?>