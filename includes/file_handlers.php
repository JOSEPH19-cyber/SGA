<?php
// includes/file_handlers.php

/**
 * Lit un fichier JSON et retourne un tableau associatif
 */
function lire_json($chemin) {
    if (!file_exists($chemin)) {
        return [];
    }
    $contenu = file_get_contents($chemin);
    $data = json_decode($contenu, true);
    return is_array($data) ? $data : [];
}

/**
 * Écrit un tableau dans un fichier JSON (format pretty)
 */
function ecrire_json($chemin, $data) {
    $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    return file_put_contents($chemin, $json) !== false;
}

// ========== Fonctions demandées (Q5) ==========

function charger_salles($chemin_fichier) {
    return lire_json($chemin_fichier);
}

function charger_promotions($chemin_fichier) {
    return lire_json($chemin_fichier);
}

function charger_cours($chemin_fichier) {
    return lire_json($chemin_fichier);
}

function charger_options($chemin_fichier) {
    return lire_json($chemin_fichier);
}

function sauvegarder_planning($planning, $chemin_fichier) {
    return ecrire_json($chemin_fichier, $planning);
}

function charger_planning($chemin_fichier) {
    return lire_json($chemin_fichier);
}
?>