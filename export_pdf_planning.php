<?php
/**
 * export_pdf_planning.php - Exporte le planning hebdomadaire au format PDF
 */

// Activation des erreurs
ini_set('display_errors', 1);
error_reporting(E_ALL);

require_once 'includes/file_handlers.php';
require_once 'includes/planning_gen.php';
require_once 'includes/html_helpers.php';
require_once 'vendor/autoload.php'; 

use Dompdf\Dompdf;
use Dompdf\Options;

// Vérification de l'authentification
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Chargement des données
$salles = charger_salles('data/salles.json');
$promotions = charger_promotions('data/promotions.json');
$cours = charger_cours('data/cours.json');
$options = charger_options('data/options.json');

// Génération du planning
$planning = generer_planning($salles, $promotions, $cours, $options);

// Sauvegarde dans JSON
sauvegarder_planning($planning, 'data/planning.json');

// Récupération du nom utilisateur
$username = $_SESSION['username'];

// Démarrage de la sortie HTML pour le PDF
ob_start();
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Planning hebdomadaire - SGA</title>
    <style>
        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 11px;
            margin: 20px;
        }
        h1 {
            text-align: center;
            color: #1a73e8;
            margin-bottom: 5px;
        }
        h2 {
            text-align: center;
            color: #333;
            font-size: 14px;
            margin-top: 0;
            margin-bottom: 20px;
        }
        .header-info {
            text-align: center;
            margin-bottom: 20px;
            font-size: 10px;
            color: #666;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        th, td {
            border: 1px solid #ccc;
            padding: 8px 6px;
            text-align: left;
            vertical-align: top;
        }
        th {
            background-color: #e8f0fe;
            font-weight: bold;
            text-align: center;
        }
        .footer {
            text-align: center;
            margin-top: 30px;
            font-size: 9px;
            color: #999;
            border-top: 1px solid #eee;
            padding-top: 10px;
        }
        .empty-cell {
            text-align: center;
            color: #aaa;
        }
    </style>
</head>
<body>
    <h1>Système de Gestion des Auditoires</h1>
    <h2>Planning hebdomadaire - <?= date('d/m/Y') ?></h2>
    <div class="header-info">
        Généré par : <?= htmlspecialchars($username) ?> | Année académique 2025-2026
    </div>

    <?php
    // Construction du tableau du planning
    $jours_ordre = ['Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi'];
    $tranches = ['08:00-12:00', '13:00-17:00'];

    // Indexation des données
    $data = [];
    foreach ($planning as $c) {
        $data[$c['creneau']][$c['salle']] = $c;
    }

    echo '<table>';
    echo '<thead><tr><th>Créneau</th>';
    foreach ($salles as $salle) {
        echo '<th>' . htmlspecialchars($salle['designation']) . '</th>';
    }
    echo '</tr></thead><tbody>';

    foreach ($jours_ordre as $jour) {
        foreach ($tranches as $tranche) {
            $creneau = $jour . ' ' . $tranche;
            echo '<tr>';
            echo '<td style="white-space: nowrap;"><strong>' . htmlspecialchars($creneau) . '</strong></td>';
            foreach ($salles as $salle) {
                if (isset($data[$creneau][$salle['id']])) {
                    $c = $data[$creneau][$salle['id']];
                    $texte = htmlspecialchars($c['cours_intitule']) . '<br>' . htmlspecialchars($c['groupe']);
                } else {
                    $texte = '—';
                }
                echo '<td>' . $texte . '</td>';
            }
            echo '</tr>';
        }
    }
    echo '</tbody></table>';
    ?>

    <div class="footer">
        Document généré automatiquement par le SGA - Université Protestante au Congo<br>
        Faculté des Sciences Informatiques
    </div>
</body>
</html>
<?php
$html = ob_get_clean();

// Configuration de Dompdf
$options = new Options();
$options->set('defaultFont', 'DejaVu Sans');
$options->set('isHtml5ParserEnabled', true);

$dompdf = new Dompdf($options);
$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'landscape'); // Format paysage pour mieux voir le planning
$dompdf->render();
$dompdf->stream("planning_semaine_" . date('Y-m-d') . ".pdf", array("Attachment" => true));
?>