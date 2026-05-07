<?php
// includes/html_helpers.php

function afficher_planning_html($planning, $salles) {
    $jours_ordre = ['Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi'];
    $tranches = ['08:00-12:00', '13:00-17:00'];

    // Générer les créneaux dans l'ordre chronologique
    $creneaux_ordonnes = [];
    foreach ($jours_ordre as $jour) {
        foreach ($tranches as $tranche) {
            $creneaux_ordonnes[] = $jour . ' ' . $tranche;
        }
    }

    // Indexer les données du planning par créneau et salle
    $data = [];
    foreach ($planning as $c) {
        $data[$c['creneau']][$c['salle']] = $c;
    }

    echo '<table border="1" cellpadding="8" style="border-collapse: collapse;">';
    echo '<thead><tr><th>Créneau</th>';
    foreach ($salles as $salle) {
        // Affichage : uniquement la désignation (sans l'id)
        echo '<th>' . htmlspecialchars($salle['designation']) . '</th>';
    }
    echo '</tr></thead><tbody>';

    foreach ($creneaux_ordonnes as $creneau) {
        echo '<tr>';
        echo '<td>' . htmlspecialchars($creneau) . '</td>';
        foreach ($salles as $salle) {
            if (isset($data[$creneau][$salle['id']])) {
                $c = $data[$creneau][$salle['id']];
                $texte = htmlspecialchars($c['cours_intitule'] . ' (' . $c['groupe'] . ')');
            } else {
                $texte = '—';
            }
            echo '<td>' . $texte . '</td>';
        }
        echo '</tr>';
    }
    echo '</tbody></table>';
}
?>