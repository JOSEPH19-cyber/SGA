<?php
// includes/planning_gen.php
require_once __DIR__ . '/constraints.php';
require_once __DIR__ . '/file_handlers.php';

function get_creneaux() {
    $jours = ['Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi'];
    $tranches = ['08:00-12:00', '13:00-17:00'];
    $creneaux = [];
    foreach ($jours as $jour) {
        foreach ($tranches as $tranche) {
            $creneaux[] = $jour . ' ' . $tranche;
        }
    }
    return $creneaux;
}

function get_effectif_cours($cours, $promotions, $options) {
    if ($cours['type'] === 'tronc_commun') {
        foreach ($promotions as $p) {
            if ($p['id'] === $cours['promotion']) return $p['effectif'];
        }
    } elseif ($cours['type'] === 'option') {
        foreach ($options as $o) {
            if ($o['id'] === $cours['option_id']) return $o['effectif'];
        }
    }
    return 0;
}

function generer_planning($salles, $promotions, $cours, $options, $creneaux = null) {
    if ($creneaux === null) $creneaux = get_creneaux();

    // Trier les salles par capacité décroissante
    usort($salles, fn($a,$b) => $b['capacite'] - $a['capacite']);

    // Trier les cours : tronc commun d'abord, puis options
    usort($cours, function($a, $b) {
        if ($a['type'] === $b['type']) return 0;
        return ($a['type'] === 'tronc_commun') ? -1 : 1;
    });

    $planning = [];

    foreach ($cours as $cours_item) {
        $effectif = get_effectif_cours($cours_item, $promotions, $options);
        if ($effectif == 0) {
            error_log("Cours ignoré (effectif 0) : " . $cours_item['intitule']);
            continue;
        }

        $groupe = $cours_item['promotion'];
        $volume = $cours_item['volume_horaire'];
        
        // Vérifier que le volume est un multiple de 4
        if ($volume % 4 != 0) {
            error_log("Cours ignoré : volume horaire {$volume} non multiple de 4 pour " . $cours_item['intitule']);
            continue;
        }
        
        $nb_creneaux_necessaires = $volume / 4;
        
        // Déterminer les créneaux autorisés
        $creneaux_autorises = $creneaux;
        if ($cours_item['type'] === 'option') {
            $creneaux_autorises = array_filter($creneaux, fn($c) => str_starts_with($c, 'Vendredi'));
            $salles_a_trier = $salles;
            usort($salles_a_trier, fn($a,$b) => $a['capacite'] - $b['capacite']);
        } else {
            if ($groupe === 'L3' || $groupe === 'L4') {
                $creneaux_autorises = array_filter($creneaux, fn($c) => !str_starts_with($c, 'Vendredi'));
            }
            $salles_a_trier = $salles;
        }
        $creneaux_autorises = array_values($creneaux_autorises);
        
        // Vérifier qu'il reste assez de créneaux libres pour ce groupe
        $nb_creneaux_utilises_groupe = count(array_filter($planning, fn($p) => $p['groupe'] === $groupe));
        if ($nb_creneaux_utilises_groupe + $nb_creneaux_necessaires > 10) {
            error_log("Cours non placé : pas assez de créneaux restants pour {$cours_item['intitule']} (groupe $groupe, besoin $nb_creneaux_necessaires, déjà $nb_creneaux_utilises_groupe/10)");
            continue;
        }
        
        // Pour chaque créneau nécessaire, on cherche une salle disponible
        $creneaux_trouves = 0;
        $creneaux_parcourus = $creneaux_autorises;
        shuffle($creneaux_parcourus);
        
        foreach ($creneaux_parcourus as $creneau) {
            if ($creneaux_trouves >= $nb_creneaux_necessaires) break;
            
            // Vérifier que le groupe n'a pas déjà un cours sur ce créneau
            if (!creneau_libre_groupe($planning, $groupe, $creneau)) continue;
            
            // Chercher une salle disponible sur ce créneau
            foreach ($salles_a_trier as $salle) {
                if ($salle['capacite'] >= $effectif && salle_disponible($planning, $salle['id'], $creneau)) {
                    // Récupérer le libellé de l'option si nécessaire
                    if ($cours_item['type'] === 'option') {
                        $libelle_option = '';
                        foreach ($GLOBALS['options'] as $opt) {
                            if ($opt['id'] === $cours_item['option_id']) {
                                $libelle_option = $opt['libelle'];
                                break;
                            }
                        }
                        $groupe_affichage = $libelle_option ?: $cours_item['option_id'];
                    } else {
                        $groupe_affichage = $groupe;
                    }
                    
                    $planning[] = [
                        'creneau' => $creneau,
                        'salle' => $salle['id'],
                        'cours_id' => $cours_item['id'],
                        'cours_intitule' => $cours_item['intitule'],
                        'groupe' => $groupe_affichage,
                        'effectif' => $effectif
                    ];
                    $creneaux_trouves++;
                    break; // passer au prochain créneau pour ce cours
                }
            }
        }
        
        if ($creneaux_trouves < $nb_creneaux_necessaires) {
            error_log("Cours partiellement placé : {$cours_item['intitule']} (groupe $groupe) n'a obtenu que $creneaux_trouves/$nb_creneaux_necessaires créneaux");
            // On retire les créneaux déjà ajoutés pour ce cours ? Non, on les garde (meilleur que rien)
        }
    }

    usort($planning, fn($a,$b) => strcmp($a['creneau'], $b['creneau']));
    return $planning;
}