<?php
/**
 * export_pdf_occupation.php - Exporte le rapport d'occupation au format PDF
 */

ini_set('display_errors', 1);
error_reporting(E_ALL);

require_once 'includes/file_handlers.php';
require_once 'includes/planning_gen.php';
require_once 'includes/reporting.php';
require_once 'vendor/autoload.php';

use Dompdf\Dompdf;
use Dompdf\Options;

session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$salles = charger_salles('data/salles.json');
$planning = charger_planning('data/planning.json');
$creneaux = get_creneaux();

$occupation = calculer_occupation($planning, $salles, $creneaux);

$username = $_SESSION['username'];

ob_start();
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Rapport d'occupation - SGA</title>
    <style>
        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 12px;
            margin: 20px;
        }
        h1 {
            text-align: center;
            color: #1a73e8;
        }
        h2 {
            text-align: center;
            color: #333;
            font-size: 14px;
            margin-bottom: 25px;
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
            padding: 10px;
            text-align: left;
        }
        th {
            background-color: #e8f0fe;
            font-weight: bold;
            text-align: center;
        }
        .progress-bar-bg {
            background-color: #e0e0e0;
            border-radius: 10px;
            height: 20px;
            width: 100%;
            position: relative;
            margin: 5px 0;
        }
        .progress-fill {
            background-color: #34a853;
            height: 20px;
            border-radius: 10px;
            text-align: center;
            color: white;
            line-height: 20px;
            font-size: 10px;
        }
        .footer {
            text-align: center;
            margin-top: 30px;
            font-size: 9px;
            color: #999;
            border-top: 1px solid #eee;
            padding-top: 10px;
        }
    </style>
</head>
<body>
    <h1>Système de Gestion des Auditoires</h1>
    <h2>Rapport d'occupation des salles</h2>
    <div class="header-info">
        Généré par : <?= htmlspecialchars($username) ?> | <?= date('d/m/Y à H:i') ?>
    </div>

    <table>
        <thead>
            <tr>
                <th>Salle</th>
                <th>Désignation</th>
                <th>Créneaux occupés</th>
                <th>Créneaux libres</th>
                <th>Taux d'occupation</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($occupation as $s): ?>
            <tr>
                <td><strong><?= htmlspecialchars($s['id']) ?></strong></td>
                <td><?= htmlspecialchars($s['designation']) ?></td>
                <td><?= $s['occupes'] ?> / <?= $s['occupes'] + $s['libres'] ?></td>
                <td><?= $s['libres'] ?> / <?= $s['occupes'] + $s['libres'] ?></td>
                <td>
                    <div class="progress-bar-bg">
                        <div class="progress-fill" style="width: <?= $s['taux'] ?>%;">
                            <?= $s['taux'] ?>%
                        </div>
                    </div>
                 </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <div class="footer">
        Document généré automatiquement par le SGA - Université Protestante au Congo<br>
        Faculté des Sciences Informatiques
    </div>
</body>
</html>
<?php
$html = ob_get_clean();

$options = new Options();
$options->set('defaultFont', 'DejaVu Sans');
$options->set('isHtml5ParserEnabled', true);

$dompdf = new Dompdf($options);
$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();
$dompdf->stream("rapport_occupation_" . date('Y-m-d') . ".pdf", array("Attachment" => true));
?>