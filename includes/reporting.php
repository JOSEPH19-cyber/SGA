<?php
// includes/reporting.php
require_once __DIR__ . '/file_handlers.php';
require_once __DIR__ . '/constraints.php';
require_once __DIR__ . '/planning_gen.php';

function detecter_conflits($planning) {
    $conflits = [];
    $nb = count($planning);
    for ($i = 0; $i < $nb; $i++) {
        for ($j = $i+1; $j < $nb; $j++) {
            $a = $planning[$i];
            $b = $planning[$j];
            if ($a['salle'] === $b['salle'] && $a['creneau'] === $b['creneau']) {
                $conflits[] = ['type' => 'salle_creneau', 'description' => "Conflit : salle {$a['salle']} sur {$a['creneau']} pour {$a['cours_intitule']} et {$b['cours_intitule']}"];
            }
            if ($a['groupe'] === $b['groupe'] && $a['creneau'] === $b['creneau']) {
                $conflits[] = ['type' => 'groupe_creneau', 'description' => "Conflit : groupe {$a['groupe']} sur {$a['creneau']} pour {$a['cours_intitule']} et {$b['cours_intitule']}"];
            }
        }
    }
    return $conflits;
}

function calculer_occupation($planning, $salles, $creneaux) {
    $total = count($creneaux);
    $res = [];
    foreach ($salles as $salle) {
        $occ = 0;
        foreach ($planning as $c) if ($c['salle'] === $salle['id']) $occ++;
        $libre = $total - $occ;
        $taux = $total ? round(($occ / $total) * 100, 2) : 0;
        $res[] = ['id' => $salle['id'], 'designation' => $salle['designation'], 'occupes' => $occ, 'libres' => $libre, 'taux' => $taux];
    }
    return $res;
}

function generer_rapport_occupation($planning, $salles, $creneaux, $fichier = 'data/rapport_occupation.txt') {
    $occ = calculer_occupation($planning, $salles, $creneaux);
    $contenu = "=== RAPPORT D'OCCUPATION ===\n\n";
    foreach ($occ as $s) {
        $contenu .= "{$s['id']} - {$s['designation']}\n  Occupés: {$s['occupes']}\n  Libres: {$s['libres']}\n  Taux: {$s['taux']}%\n\n";
    }
    file_put_contents($fichier, $contenu);
    return $occ;
}

function salle_disponible_exclure($planning, $id_salle, $creneau, $exclude_index) {
    foreach ($planning as $i => $a) if ($i != $exclude_index && $a['salle'] === $id_salle && $a['creneau'] === $creneau) return false;
    return true;
}
function creneau_libre_groupe_exclure($planning, $id_groupe, $creneau, $exclude_index) {
    foreach ($planning as $i => $a) if ($i != $exclude_index && $a['groupe'] === $id_groupe && $a['creneau'] === $creneau) return false;
    return true;
}

function modifier_affectation($planning, $index, $nouvelle_salle, $nouveau_creneau, $salles) {
    if (!isset($planning[$index])) return ['success' => false, 'message' => 'Index invalide', 'planning' => $planning];
    $aff = $planning[$index];
    if ($nouvelle_salle !== null && $nouvelle_salle !== $aff['salle']) {
        if (!capacite_suffisante($salles, $nouvelle_salle, $aff['effectif']))
            return ['success' => false, 'message' => "Capacité insuffisante pour $nouvelle_salle", 'planning' => $planning];
        $cren = $nouveau_creneau ?? $aff['creneau'];
        if (!salle_disponible_exclure($planning, $nouvelle_salle, $cren, $index))
            return ['success' => false, 'message' => "Salle $nouvelle_salle déjà prise sur $cren", 'planning' => $planning];
        $aff['salle'] = $nouvelle_salle;
    }
    if ($nouveau_creneau !== null && $nouveau_creneau !== $aff['creneau']) {
        if (!creneau_libre_groupe_exclure($planning, $aff['groupe'], $nouveau_creneau, $index))
            return ['success' => false, 'message' => "Groupe {$aff['groupe']} déjà occupé sur $nouveau_creneau", 'planning' => $planning];
        $salle = $nouvelle_salle ?? $aff['salle'];
        if (!salle_disponible_exclure($planning, $salle, $nouveau_creneau, $index))
            return ['success' => false, 'message' => "Salle $salle déjà prise sur $nouveau_creneau", 'planning' => $planning];
        $aff['creneau'] = $nouveau_creneau;
    }
    $planning[$index] = $aff;
    return ['success' => true, 'message' => 'Modification effectuée', 'planning' => $planning];
}
?>