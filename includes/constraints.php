<?php
// includes/constraints.php

/**
 * Vérifie si une salle est déjà occupée sur un créneau donné.
 * 
 * @param array $planning Tableau des affectations existantes (chaque élément contient 'salle', 'creneau', ...)
 * @param string $id_salle Identifiant de la salle
 * @param string $creneau Identifiant du créneau (ex: "Lundi 8h-12h")
 * @return bool True si libre, false si déjà occupée
 */
function salle_disponible($planning, $id_salle, $creneau) {
    foreach ($planning as $affectation) {
        if ($affectation['salle'] === $id_salle && $affectation['creneau'] === $creneau) {
            return false;
        }
    }
    return true;
}

/**
 * Vérifie si la capacité d'une salle est suffisante pour l'effectif du groupe.
 * 
 * @param array $salles Tableau des salles (champs 'id', 'capacite')
 * @param string $id_salle Identifiant de la salle
 * @param int $effectif Nombre d'étudiants à placer
 * @return bool True si capacité suffisante, false sinon
 */
function capacite_suffisante($salles, $id_salle, $effectif) {
    foreach ($salles as $salle) {
        if ($salle['id'] === $id_salle) {
            return $salle['capacite'] >= $effectif;
        }
    }
    return false; // Salle inexistante
}

/**
 * Vérifie si un groupe (promotion ou option) est déjà occupé sur un créneau.
 * 
 * @param array $planning Tableau des affectations existantes
 * @param string $id_groupe Identifiant du groupe (ex: "L1", "OPT-SEC")
 * @param string $creneau Créneau horaire
 * @return bool True si libre, false si déjà un cours sur ce créneau
 */
function creneau_libre_groupe($planning, $id_groupe, $creneau) {
    foreach ($planning as $affectation) {
        if ($affectation['groupe'] === $id_groupe && $affectation['creneau'] === $creneau) {
            return false;
        }
    }
    return true;
}
?>