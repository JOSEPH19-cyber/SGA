<?php
/**
 * manage_data.php - Gestion complète des données (Salles, Promotions, Cours, Options)
 * Permet d'ajouter, modifier et supprimer des éléments avec validation des contraintes
 */

// Inclusion des dépendances
require_once 'includes/file_handlers.php';

$type = $_GET['type'] ?? 'salles';
$message = '';
$error = '';

session_start();
if (isset($_SESSION['flash_message'])) {
    $message = $_SESSION['flash_message'];
    unset($_SESSION['flash_message']);
}
if (isset($_SESSION['flash_error'])) {
    $error = $_SESSION['flash_error'];
    unset($_SESSION['flash_error']);
}

function set_message($msg) { $_SESSION['flash_message'] = $msg; }
function set_error($err) { $_SESSION['flash_error'] = $err; }

// Chargement des données existantes
$salles = lire_json('data/salles.json');
$promotions = lire_json('data/promotions.json');
$cours = lire_json('data/cours.json');
$options = lire_json('data/options.json');

/**
 * Vérifie si un ID existe déjà dans un tableau
 */
function id_existe($data, $id, $exclude_index = null) {
    foreach ($data as $i => $item) {
        if ($exclude_index !== null && $i == $exclude_index) continue;
        if ($item['id'] === $id) return true;
    }
    return false;
}

/**
 * Vérifie si une désignation/libellé/intitulé existe déjà
 */
function designation_existe($data, $valeur, $exclude_index = null) {
    foreach ($data as $i => $item) {
        if ($exclude_index !== null && $i == $exclude_index) continue;
        $champ = $item['libelle'] ?? $item['designation'] ?? $item['intitule'] ?? '';
        if (strcasecmp($champ, $valeur) === 0) return true;
    }
    return false;
}

/**
 * Calcule l'effectif total des options d'une promotion
 */
function get_total_options_effectif($promotion_id, $options_list) {
    $total = 0;
    foreach ($options_list as $opt) {
        if ($opt['promotion_parente'] === $promotion_id) {
            $total += $opt['effectif'];
        }
    }
    return $total;
}

/**
 * Met à jour l'effectif d'une promotion en fonction de ses options
 */
function update_promotion_effectif($promotion_id, $options_list) {
    $promotions = lire_json('data/promotions.json');
    $total_options = get_total_options_effectif($promotion_id, $options_list);
    $modifie = false;
    foreach ($promotions as &$p) {
        if ($p['id'] === $promotion_id) {
            if ($p['effectif'] != $total_options) {
                $p['effectif'] = $total_options;
                $modifie = true;
            }
            break;
        }
    }
    if ($modifie) {
        ecrire_json('data/promotions.json', $promotions);
    }
}

/**
 * Vérifie que l'effectif n'est pas négatif
 */
function effectif_valide($valeur) {
    return is_numeric($valeur) && $valeur >= 0;
}

/**
 * Calcule le nombre total de créneaux utilisés par une promotion (tronc commun uniquement)
 */
function total_creneaux_par_promotion($promotion_id, $cours_list, $exclude_cours_id = null) {
    $total = 0;
    foreach ($cours_list as $c) {
        if ($exclude_cours_id !== null && $c['id'] === $exclude_cours_id) continue;
        if ($c['type'] === 'tronc_commun' && $c['promotion'] === $promotion_id) {
            $total += $c['volume_horaire'] / 4;
        }
    }
    return $total;
}

// Traitement des requêtes POST (ajout, modification, suppression)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $file = "data/$type.json";
    $data = lire_json($file);
    
    if ($action === 'add') {
        if ($type === 'salles') {
            $id = trim($_POST['id']);
            $designation = trim($_POST['designation']);
            $capacite = (int)$_POST['capacite'];
            
            if (!effectif_valide($capacite)) {
                set_error("La capacité ne peut pas être négative.");
            } elseif (id_existe($data, $id)) {
                set_error("L'ID '$id' existe déjà pour une salle.");
            } elseif (designation_existe($data, $designation)) {
                set_error("La désignation '$designation' existe déjà pour une salle.");
            } else {
                $data[] = ['id' => $id, 'designation' => $designation, 'capacite' => $capacite];
                ecrire_json($file, $data);
                set_message("Salle ajoutée.");
            }
        }
        elseif ($type === 'promotions') {
            $id = trim($_POST['id']);
            $libelle = trim($_POST['libelle']);
            $effectif = (int)$_POST['effectif'];
            
            if (!effectif_valide($effectif)) {
                set_error("L'effectif ne peut pas être négatif.");
            } elseif (id_existe($data, $id)) {
                set_error("L'ID '$id' existe déjà pour une promotion.");
            } elseif (designation_existe($data, $libelle)) {
                set_error("Le libellé '$libelle' existe déjà pour une promotion.");
            } else {
                $data[] = ['id' => $id, 'libelle' => $libelle, 'effectif' => $effectif];
                ecrire_json($file, $data);
                set_message("Promotion ajoutée.");
            }
        }
        elseif ($type === 'options') {
            $id = trim($_POST['id']);
            $libelle = trim($_POST['libelle']);
            $promotion_parente = $_POST['promotion_parente'];
            $effectif = (int)$_POST['effectif'];
            
            if (!effectif_valide($effectif)) {
                set_error("L'effectif ne peut pas être négatif.");
            } elseif (id_existe($data, $id)) {
                set_error("L'ID '$id' existe déjà pour une option.");
            } elseif (designation_existe($data, $libelle)) {
                set_error("Le libellé '$libelle' existe déjà pour une option.");
            } else {
                $data[] = ['id' => $id, 'libelle' => $libelle, 'promotion_parente' => $promotion_parente, 'effectif' => $effectif];
                ecrire_json($file, $data);
                update_promotion_effectif($promotion_parente, $data);
                set_message("Option ajoutée. L'effectif de la promotion a été mis à jour.");
            }
        }
        elseif ($type === 'cours') {
            $id = trim($_POST['id']);
            $intitule = trim($_POST['intitule']);
            $volume_horaire = (int)$_POST['volume_horaire'];
            $type_cours = $_POST['type_cours'];
            
            if (!effectif_valide($volume_horaire)) {
                set_error("Le volume horaire ne peut pas être négatif.");
            } elseif ($volume_horaire % 4 != 0) {
                set_error("Le volume horaire doit être un multiple de 4 (4, 8, 12, ...). Valeur actuelle : $volume_horaire");
            } elseif ($volume_horaire > 40) {
                set_error("Le volume horaire ne peut pas dépasser 40h par semaine.");
            } elseif (id_existe($data, $id)) {
                set_error("L'ID '$id' existe déjà pour un cours.");
            } elseif (designation_existe($data, $intitule)) {
                set_error("L'intitulé '$intitule' existe déjà pour un cours.");
            } else {
                // Vérifier le nombre de créneaux pour la promotion si c'est un tronc commun
                $promotion_id = ($type_cours === 'tronc_commun') ? $_POST['promotion'] : $_POST['promotion_hidden'];
                $creneaux_actuels = total_creneaux_par_promotion($promotion_id, $cours);
                $creneaux_necessaires = $volume_horaire / 4;
                if ($creneaux_actuels + $creneaux_necessaires > 10) {
                    set_error("Impossible : la promotion $promotion_id a déjà $creneaux_actuels créneaux occupés. L'ajout de ce cours ($creneaux_necessaires créneaux) dépasserait la limite de 10 créneaux par semaine.");
                } else {
                    $new = ['id' => $id, 'intitule' => $intitule, 'volume_horaire' => $volume_horaire, 'type' => $type_cours];
                    if ($type_cours === 'tronc_commun') {
                        $new['promotion'] = $_POST['promotion'];
                    } else {
                        $new['option_id'] = $_POST['option_id'];
                        $new['promotion'] = $_POST['promotion_hidden'] ?? '';
                    }
                    $data[] = $new;
                    ecrire_json($file, $data);
                    set_message("Cours ajouté.");
                }
            }
        }
        header("Location: manage_data.php?type=$type");
        exit;
    }
    elseif ($action === 'edit') {
        $index = (int)$_POST['index'];
        if (!isset($data[$index])) {
            set_error("Élément non trouvé.");
            header("Location: manage_data.php?type=$type");
            exit;
        }
        
        if ($type === 'salles') {
            $id = trim($_POST['id']);
            $designation = trim($_POST['designation']);
            $capacite = (int)$_POST['capacite'];
            
            if (!effectif_valide($capacite)) {
                set_error("La capacité ne peut pas être négative.");
            } elseif ($id !== $data[$index]['id'] && id_existe($data, $id, $index)) {
                set_error("L'ID '$id' existe déjà pour une autre salle.");
            } elseif ($designation !== $data[$index]['designation'] && designation_existe($data, $designation, $index)) {
                set_error("La désignation '$designation' existe déjà pour une autre salle.");
            } else {
                $data[$index] = ['id' => $id, 'designation' => $designation, 'capacite' => $capacite];
                ecrire_json($file, $data);
                set_message("Salle modifiée.");
            }
        }
        elseif ($type === 'promotions') {
            $id = trim($_POST['id']);
            $libelle = trim($_POST['libelle']);
            $effectif = (int)$_POST['effectif'];
            
            $promo_id = $data[$index]['id'];
            if (($promo_id === 'L3' || $promo_id === 'L4') && $effectif != $data[$index]['effectif']) {
                set_error("L'effectif de la promotion $promo_id est automatique et ne peut pas être modifié manuellement.");
                header("Location: manage_data.php?type=$type");
                exit;
            }
            
            if (!effectif_valide($effectif)) {
                set_error("L'effectif ne peut pas être négatif.");
            } elseif ($id !== $data[$index]['id'] && id_existe($data, $id, $index)) {
                set_error("L'ID '$id' existe déjà pour une autre promotion.");
            } elseif ($libelle !== $data[$index]['libelle'] && designation_existe($data, $libelle, $index)) {
                set_error("Le libellé '$libelle' existe déjà pour une promotion.");
            } else {
                $data[$index] = ['id' => $id, 'libelle' => $libelle, 'effectif' => $effectif];
                ecrire_json($file, $data);
                set_message("Promotion modifiée.");
            }
        }
        elseif ($type === 'options') {
            $id = trim($_POST['id']);
            $libelle = trim($_POST['libelle']);
            $promotion_parente = $_POST['promotion_parente'];
            $effectif = (int)$_POST['effectif'];
            $ancienne_promo = $data[$index]['promotion_parente'];
            
            if (!effectif_valide($effectif)) {
                set_error("L'effectif ne peut pas être négatif.");
            } elseif ($id !== $data[$index]['id'] && id_existe($data, $id, $index)) {
                set_error("L'ID '$id' existe déjà pour une autre option.");
            } elseif ($libelle !== $data[$index]['libelle'] && designation_existe($data, $libelle, $index)) {
                set_error("Le libellé '$libelle' existe déjà pour une autre option.");
            } else {
                $data[$index] = ['id' => $id, 'libelle' => $libelle, 'promotion_parente' => $promotion_parente, 'effectif' => $effectif];
                ecrire_json($file, $data);
                if ($ancienne_promo !== $promotion_parente) {
                    update_promotion_effectif($ancienne_promo, $data);
                }
                update_promotion_effectif($promotion_parente, $data);
                set_message("Option modifiée. L'effectif de la promotion a été mis à jour.");
            }
        }
        elseif ($type === 'cours') {
            $id = trim($_POST['id']);
            $intitule = trim($_POST['intitule']);
            $volume_horaire = (int)$_POST['volume_horaire'];
            $type_cours = $_POST['type_cours'];
            
            if (!effectif_valide($volume_horaire)) {
                set_error("Le volume horaire ne peut pas être négatif.");
            } elseif ($volume_horaire % 4 != 0) {
                set_error("Le volume horaire doit être un multiple de 4 (4, 8, 12, ...). Valeur actuelle : $volume_horaire");
            } elseif ($volume_horaire > 40) {
                set_error("Le volume horaire ne peut pas dépasser 40h par semaine.");
            } elseif ($id !== $data[$index]['id'] && id_existe($data, $id, $index)) {
                set_error("L'ID '$id' existe déjà pour un autre cours.");
            } elseif ($intitule !== $data[$index]['intitule'] && designation_existe($data, $intitule, $index)) {
                set_error("L'intitulé '$intitule' existe déjà pour un autre cours.");
            } else {
                // Vérifier le nombre de créneaux pour la promotion si c'est un tronc commun
                if ($type_cours === 'tronc_commun') {
                    $promotion_id = $_POST['promotion'];
                } else {
                    $promotion_id = $_POST['promotion_hidden'] ?? '';
                }
                
                // Calculer les créneaux actuels en excluant ce cours
                $cours_temp = $data;
                // Retirer le cours actuel de la liste temporaire
                $cours_temp[$index]['volume_horaire'] = 0; // le rendre nul pour le calcul
                $creneaux_actuels = total_creneaux_par_promotion($promotion_id, $cours_temp);
                $creneaux_necessaires = $volume_horaire / 4;
                
                if ($creneaux_actuels + $creneaux_necessaires > 10) {
                    set_error("Impossible : la promotion $promotion_id a déjà $creneaux_actuels créneaux occupés. Cette modification nécessite $creneaux_necessaires créneaux, ce qui dépasserait la limite de 10.");
                } else {
                    $data[$index] = ['id' => $id, 'intitule' => $intitule, 'volume_horaire' => $volume_horaire, 'type' => $type_cours];
                    if ($type_cours === 'tronc_commun') {
                        $data[$index]['promotion'] = $_POST['promotion'];
                        unset($data[$index]['option_id']);
                    } else {
                        $data[$index]['option_id'] = $_POST['option_id'];
                        $data[$index]['promotion'] = $_POST['promotion_hidden'] ?? '';
                        unset($data[$index]['promotion']);
                    }
                    ecrire_json($file, $data);
                    set_message("Cours modifié.");
                }
            }
        }
        header("Location: manage_data.php?type=$type");
        exit;
    }
    elseif ($action === 'delete') {
        $index = (int)$_POST['index'];
        if (isset($data[$index])) {
            if ($type === 'options') {
                $promotion_parente = $data[$index]['promotion_parente'];
                array_splice($data, $index, 1);
                ecrire_json($file, $data);
                update_promotion_effectif($promotion_parente, $data);
                set_message("Option supprimée. L'effectif de la promotion a été mis à jour.");
            } else {
                array_splice($data, $index, 1);
                ecrire_json($file, $data);
                set_message("Élément supprimé.");
            }
        } else {
            set_error("Élément non trouvé.");
        }
        header("Location: manage_data.php?type=$type");
        exit;
    }
}

// Recharger les données après modifications
$salles = lire_json('data/salles.json');
$promotions = lire_json('data/promotions.json');
$cours = lire_json('data/cours.json');
$options = lire_json('data/options.json');
$all_promotions = $promotions;
$all_options = $options;
// Filtrer les promotions pour l'onglet options : uniquement L3 et L4
$promotions_for_options = array_filter($all_promotions, fn($p) => $p['id'] === 'L3' || $p['id'] === 'L4');

// Récupération du nom d'utilisateur pour l'affichage dans le header
$username = $_SESSION['username'] ?? 'Invité';

// Inclusion de l'en-tête
include 'includes/header.php';
?>

<!-- Contenu principal de la page -->
<div class="content-container">
    <div class="page-header">
        <h1><i class='bx bxs-folder-open'></i> Gestion des données</h1>
    </div>
    
    <!-- Affichage des messages d'erreur et de succès -->
    <?php if ($error): ?>
        <div class="error-message"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    <?php if ($message): ?>
        <div class="success-message"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>
    
    <!-- Onglets de navigation -->
    <div class="tabs">
        <a href="?type=salles" class="tab <?= $type === 'salles' ? 'active' : '' ?>">
            <i class='bx bxs-building'></i> Salles
        </a>
        <a href="?type=promotions" class="tab <?= $type === 'promotions' ? 'active' : '' ?>">
            <i class='bx bxs-graduation'></i> Promotions
        </a>
        <a href="?type=cours" class="tab <?= $type === 'cours' ? 'active' : '' ?>">
            <i class='bx bxs-book-open'></i> Cours
        </a>
        <a href="?type=options" class="tab <?= $type === 'options' ? 'active' : '' ?>">
            <i class='bx bxs-select-multiple'></i> Options
        </a>
    </div>
    
    <h2><i class='bx bx-list-ul'></i> <?= ucfirst($type) ?></h2>
    
    <!-- Formulaire d'ajout -->
    <div class="form-add">
        <h3><i class='bx bx-plus-circle'></i> Ajouter un élément</h3>
        <form method="POST">
            <input type="hidden" name="action" value="add">
            <?php if ($type === 'salles'): ?>
                <input name="id" placeholder="ID (ex: AUD-L5)" required>
                <input name="designation" placeholder="Désignation" required>
                <input name="capacite" type="number" placeholder="Capacité" required>
            <?php elseif ($type === 'promotions'): ?>
                <input name="id" placeholder="ID (ex: L5)" required>
                <input name="libelle" placeholder="Libellé (ex: Licence 5)" required>
                <input name="effectif" type="number" placeholder="Effectif" value="0">
            <?php elseif ($type === 'cours'): ?>
                <input name="id" placeholder="ID (ex: IA)" required>
                <input name="intitule" placeholder="Intitulé" required>
                <input name="volume_horaire" type="number" placeholder="Volume horaire (4,8,12...)" value="4" required>
                <select name="type_cours" required>
                    <option value="tronc_commun">Tronc commun</option>
                    <option value="option">Option</option>
                </select>
                <div id="tronc_commun_fields" style="display:none;">
                    <select name="promotion">
                        <?php foreach ($all_promotions as $p): ?>
                            <option value="<?= $p['id'] ?>"><?= $p['libelle'] ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div id="option_fields" style="display:none;">
                    <select name="option_id">
                        <?php foreach ($all_options as $o): ?>
                            <option value="<?= $o['id'] ?>"><?= $o['libelle'] ?></option>
                        <?php endforeach; ?>
                    </select>
                    <input type="hidden" name="promotion_hidden" id="promotion_hidden">
                </div>
            <?php elseif ($type === 'options'): ?>
                <input name="id" placeholder="ID (ex: OPT-IA)" required>
                <input name="libelle" placeholder="Libellé" required>
                <select name="promotion_parente">
                    <option value="">-- Choisir une promotion --</option>
                    <?php foreach ($promotions_for_options as $p): ?>
                        <option value="<?= $p['id'] ?>"><?= $p['libelle'] ?></option>
                    <?php endforeach; ?>
                </select>
                <input name="effectif" type="number" placeholder="Effectif" required>
            <?php endif; ?>
            <button type="submit" class="btn-submit"><i class='bx bx-save'></i> Ajouter</button>
        </form>
    </div>
    
    <!-- Tableau des éléments existants -->
    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <?php if ($type === 'salles'): ?>
                    <tr><th><i class='bx bx-hash'></i> ID</th><th><i class='bx bx-building'></i> Désignation</th><th><i class='bx bx-group'></i> Capacité</th><th><i class='bx bx-cog'></i> Actions</th></tr>
                <?php elseif ($type === 'promotions'): ?>
                    <tr><th><i class='bx bx-hash'></i> ID</th><th><i class='bx bx-label'></i> Libellé</th><th><i class='bx bx-group'></i> Effectif</th><th><i class='bx bx-cog'></i> Actions</th></tr>
                <?php elseif ($type === 'cours'): ?>
                    <tr><th><i class='bx bx-hash'></i> ID</th><th><i class='bx bx-book'></i> Intitulé</th><th><i class='bx bx-time'></i> Volume</th><th><i class='bx bx-category'></i> Type</th><th><i class='bx bx-link'></i> Promotion/Option</th><th><i class='bx bx-cog'></i> Actions</th></tr>
                <?php elseif ($type === 'options'): ?>
                    <tr><th><i class='bx bx-hash'></i> ID</th><th><i class='bx bx-label'></i> Libellé</th><th><i class='bx bx-link'></i> Promotion parente</th><th><i class='bx bx-group'></i> Effectif</th><th><i class='bx bx-cog'></i> Actions</th></tr>
                <?php endif; ?>
            </thead>
            <tbody>
                <?php foreach (${$type} as $i => $item): ?>
                <tr>
                    <?php if ($type === 'salles'): ?>
                        <td><strong><?= htmlspecialchars($item['id']) ?></strong></td>
                        <td><?= htmlspecialchars($item['designation']) ?></td>
                        <td><?= $item['capacite'] ?></td>
                    <?php elseif ($type === 'promotions'): ?>
                        <td><strong><?= htmlspecialchars($item['id']) ?></strong></td>
                        <td><?= htmlspecialchars($item['libelle']) ?></td>
                        <td><?= $item['effectif'] ?></td>
                    <?php elseif ($type === 'cours'): ?>
                        <td><strong><?= htmlspecialchars($item['id']) ?></strong></td>
                        <td><?= htmlspecialchars($item['intitule']) ?></td>
                        <td><?= $item['volume_horaire'] ?>h</td>
                        <td><?= $item['type'] === 'tronc_commun' ? '<span class="badge-tc">Tronc commun</span>' : '<span class="badge-opt">Option</span>' ?></td>
                        <td><?= htmlspecialchars($item['type'] === 'tronc_commun' ? ($item['promotion'] ?? '') : ($item['option_id'] ?? '')) ?></td>
                    <?php elseif ($type === 'options'): ?>
                        <td><strong><?= htmlspecialchars($item['id']) ?></strong></td>
                        <td><?= htmlspecialchars($item['libelle']) ?></td>
                        <td><?= htmlspecialchars($item['promotion_parente']) ?></td>
                        <td><?= $item['effectif'] ?></td>
                    <?php endif; ?>
                    <td class="actions">
                        <details class="edit-details">
                            <summary class="edit-summary"><i class='bx bx-edit'></i> Modifier</summary>
                            <form method="POST" class="edit-form">
                                <input type="hidden" name="action" value="edit">
                                <input type="hidden" name="index" value="<?= $i ?>">
                                <?php if ($type === 'salles'): ?>
                                    <input name="id" value="<?= htmlspecialchars($item['id']) ?>" required>
                                    <input name="designation" value="<?= htmlspecialchars($item['designation']) ?>" required>
                                    <input name="capacite" type="number" value="<?= $item['capacite'] ?>" required>
                                <?php elseif ($type === 'promotions'): ?>
                                    <input name="id" value="<?= htmlspecialchars($item['id']) ?>" required>
                                    <input name="libelle" value="<?= htmlspecialchars($item['libelle']) ?>" required>
                                    <?php if ($item['id'] === 'L3' || $item['id'] === 'L4'): ?>
                                        <input name="effectif" type="number" value="<?= $item['effectif'] ?>" readonly disabled>
                                        <small class="info-text"><i class='bx bx-info-circle'></i> Effectif automatique</small>
                                    <?php else: ?>
                                        <input name="effectif" type="number" value="<?= $item['effectif'] ?>" required>
                                    <?php endif; ?>
                                <?php elseif ($type === 'cours'): ?>
                                    <input name="id" value="<?= htmlspecialchars($item['id']) ?>" required>
                                    <input name="intitule" value="<?= htmlspecialchars($item['intitule']) ?>" required>
                                    <input name="volume_horaire" type="number" value="<?= $item['volume_horaire'] ?>" required>
                                    <select name="type_cours">
                                        <option value="tronc_commun" <?= ($item['type'] === 'tronc_commun') ? 'selected' : '' ?>>Tronc commun</option>
                                        <option value="option" <?= ($item['type'] === 'option') ? 'selected' : '' ?>>Option</option>
                                    </select>
                                    <?php if ($item['type'] === 'tronc_commun'): ?>
                                        <select name="promotion">
                                            <?php foreach ($all_promotions as $p): ?>
                                                <option value="<?= $p['id'] ?>" <?= ($p['id'] == ($item['promotion'] ?? '')) ? 'selected' : '' ?>><?= $p['libelle'] ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <input type="hidden" name="old_volume" value="<?= $item['volume_horaire'] ?>">
                                    <?php else: ?>
                                        <select name="option_id">
                                            <?php foreach ($all_options as $o): ?>
                                                <option value="<?= $o['id'] ?>" <?= ($o['id'] == ($item['option_id'] ?? '')) ? 'selected' : '' ?>><?= $o['libelle'] ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <input type="hidden" name="promotion_hidden" value="<?= htmlspecialchars($item['promotion'] ?? '') ?>">
                                    <?php endif; ?>
                                <?php elseif ($type === 'options'): ?>
                                    <input name="id" value="<?= htmlspecialchars($item['id']) ?>" required>
                                    <input name="libelle" value="<?= htmlspecialchars($item['libelle']) ?>" required>
                                    <select name="promotion_parente">
                                        <?php foreach ($promotions_for_options as $p): ?>
                                            <option value="<?= $p['id'] ?>" <?= ($p['id'] === $item['promotion_parente']) ? 'selected' : '' ?>><?= $p['libelle'] ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <input name="effectif" type="number" value="<?= $item['effectif'] ?>" required>
                                <?php endif; ?>
                                <button type="submit" class="btn-small"><i class='bx bx-save'></i> Enregistrer</button>
                            </form>
                        </details>
                        <form method="POST" class="delete-form" onsubmit="return confirm('Supprimer définitivement ?');">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="index" value="<?= $i ?>">
                            <button type="submit" class="btn-small btn-delete"><i class='bx bx-trash'></i></button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    
    <!-- Lien de retour vers le tableau de bord -->
    <div class="back-link">
        <a href="dashboard.php">
            <i class='bx bx-arrow-back'></i> Retour au tableau de bord
        </a>
    </div>
</div>

<script>
    // Gestion dynamique des champs pour l'ajout de cours
    const typeSelect = document.querySelector('select[name="type_cours"]');
    if (typeSelect) {
        const troncDiv = document.getElementById('tronc_commun_fields');
        const optionDiv = document.getElementById('option_fields');
        function toggleFields() {
            if (typeSelect.value === 'tronc_commun') {
                troncDiv.style.display = 'block';
                optionDiv.style.display = 'none';
            } else {
                troncDiv.style.display = 'none';
                optionDiv.style.display = 'block';
                const optionSelect = document.querySelector('select[name="option_id"]');
                const promoHidden = document.getElementById('promotion_hidden');
                if (optionSelect && promoHidden) {
                    const optionsData = <?= json_encode($all_options) ?>;
                    const selectedOpt = optionsData.find(o => o.id === optionSelect.value);
                    if (selectedOpt) promoHidden.value = selectedOpt.promotion_parente;
                    optionSelect.addEventListener('change', function() {
                        const opt = optionsData.find(o => o.id === this.value);
                        if (opt) promoHidden.value = opt.promotion_parente;
                    });
                }
            }
        }
        typeSelect.addEventListener('change', toggleFields);
        toggleFields();
    }
</script>

<?php
// Inclusion du pied de page
include 'includes/footer.php';
?>