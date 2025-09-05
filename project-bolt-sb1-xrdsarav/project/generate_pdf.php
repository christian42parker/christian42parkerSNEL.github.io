<?php
session_start();

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['client_logged_in']) || $_SESSION['client_logged_in'] !== true) {
    http_response_code(403);
    exit('Accès non autorisé');
}

require_once 'config/database.php';

if (!isset($_GET['facture_id'])) {
    http_response_code(400);
    exit('ID de facture manquant');
}

$facture_id = (int)$_GET['facture_id'];

try {
    // Récupérer les détails de la facture avec les informations du client
    $stmt = $pdo->prepare("
        SELECT 
            f.*,
            c.nom_client,
            c.numero_contrat,
            pa.code_PA,
            CONCAT(a.nomcommune, ', ', a.nomrue, ' ', a.numerorue, ', ', a.quartier) as adresse,
            comp.numero_compteur,
            tc.libelle as type_client,
            tr.libelle as tranche_client,
            pp.nom_point_perception,
            CONCAT(YEAR(f.date_facture), '-', LPAD(MONTH(f.date_facture), 2, '0')) as periode
        FROM facture f
        INNER JOIN client c ON f.idclient = c.idclient
        LEFT JOIN PA pa ON c.id_PA = pa.id_PA
        LEFT JOIN adresse a ON c.idadresse = a.idadresse
        LEFT JOIN compteur comp ON c.idcompteur = comp.idcompteur
        LEFT JOIN typeclient tc ON c.idtypeclient = tc.idtypeclient
        LEFT JOIN trancheclient tr ON c.idtrancheclient = tr.idtrancheclient
        LEFT JOIN pointperception pp ON c.idpointperception = pp.idpointperception
        WHERE f.idfacture = ? AND f.idclient = ?
    ");
    $stmt->execute([$facture_id, $_SESSION['client_id']]);
    $facture = $stmt->fetch();

    if (!$facture) {
        http_response_code(404);
        exit('Facture non trouvée');
    }

    // Générer le PDF
    generatePDF($facture);

} catch (PDOException $e) {
    http_response_code(500);
    exit('Erreur lors de la génération du PDF');
}

function generatePDF($facture) {
    // Configuration du PDF
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="facture-' . $facture['idfacture'] . '.pdf"');
    
    // Créer le contenu HTML pour le PDF
    $html = generateFactureHTML($facture);
    
    // Utiliser une bibliothèque simple pour générer le PDF
    // Pour une solution plus robuste, utilisez TCPDF ou mPDF
    
    // Solution temporaire : générer un fichier texte formaté
    header('Content-Type: text/plain');
    header('Content-Disposition: attachment; filename="facture-' . $facture['idfacture'] . '.txt"');
    
    echo generateFactureText($facture);
}

function generateFactureHTML($facture) {
    return '
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset="UTF-8">
        <title>Facture SNEL</title>
        <style>
            body { font-family: Arial, sans-serif; margin: 20px; }
            .header { text-align: center; margin-bottom: 30px; }
            .company-info { margin-bottom: 20px; }
            .client-info { margin-bottom: 20px; }
            .facture-details { margin-bottom: 20px; }
            table { width: 100%; border-collapse: collapse; }
            th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
            th { background-color: #f2f2f2; }
            .total { font-weight: bold; font-size: 18px; }
        </style>
    </head>
    <body>
        <div class="header">
            <h1>SOCIÉTÉ NATIONALE D\'ÉLECTRICITÉ (SNEL)</h1>
            <h2>FACTURE D\'ÉLECTRICITÉ</h2>
        </div>
        
        <div class="company-info">
            <strong>SNEL - Société Nationale d\'Électricité</strong><br>
            Kinshasa, République Démocratique du Congo
        </div>
        
        <div class="client-info">
            <h3>Informations Client</h3>
            <p><strong>Nom:</strong> ' . htmlspecialchars($facture['nom_client']) . '</p>
            <p><strong>Numéro PA:</strong> ' . htmlspecialchars($facture['code_PA']) . '</p>
            <p><strong>Contrat:</strong> ' . htmlspecialchars($facture['numero_contrat']) . '</p>
            <p><strong>Adresse:</strong> ' . htmlspecialchars($facture['adresse']) . '</p>
            <p><strong>Compteur:</strong> ' . htmlspecialchars($facture['numero_compteur']) . '</p>
        </div>
        
        <div class="facture-details">
            <h3>Détails de la Facture</h3>
            <table>
                <tr>
                    <th>Numéro de Facture</th>
                    <td>' . htmlspecialchars($facture['numero_facture'] ?? 'FAC-' . $facture['idfacture']) . '</td>
                </tr>
                <tr>
                    <th>Période</th>
                    <td>' . htmlspecialchars($facture['periode']) . '</td>
                </tr>
                <tr>
                    <th>Date d\'émission</th>
                    <td>' . date('d/m/Y', strtotime($facture['date_facture'])) . '</td>
                </tr>
                <tr>
                    <th>Date d\'échéance</th>
                    <td>' . date('d/m/Y', strtotime($facture['date_echeance'] ?? $facture['date_facture'])) . '</td>
                </tr>
                <tr>
                    <th>Type de Client</th>
                    <td>' . htmlspecialchars($facture['type_client']) . '</td>
                </tr>
                <tr>
                    <th>Tranche</th>
                    <td>' . htmlspecialchars($facture['tranche_client']) . '</td>
                </tr>
                <tr class="total">
                    <th>Montant Total</th>
                    <td>' . number_format($facture['montant'], 2, ',', ' ') . ' FC</td>
                </tr>
                <tr>
                    <th>Statut</th>
                    <td>' . htmlspecialchars($facture['statut'] ?? 'Non payé') . '</td>
                </tr>
            </table>
        </div>
        
        <div style="margin-top: 40px; text-align: center;">
            <p><em>Merci de votre confiance</em></p>
            <p>Pour tout renseignement, contactez le service client SNEL</p>
        </div>
    </body>
    </html>';
}

function generateFactureText($facture) {
    return "
=====================================
    SOCIÉTÉ NATIONALE D'ÉLECTRICITÉ
           FACTURE D'ÉLECTRICITÉ
=====================================

INFORMATIONS CLIENT
-------------------
Nom: " . $facture['nom_client'] . "
Numéro PA: " . $facture['code_PA'] . "
Contrat: " . $facture['numero_contrat'] . "
Adresse: " . $facture['adresse'] . "
Compteur: " . $facture['numero_compteur'] . "

DÉTAILS DE LA FACTURE
--------------------
Numéro: " . ($facture['numero_facture'] ?? 'FAC-' . $facture['idfacture']) . "
Période: " . $facture['periode'] . "
Date d'émission: " . date('d/m/Y', strtotime($facture['date_facture'])) . "
Date d'échéance: " . date('d/m/Y', strtotime($facture['date_echeance'] ?? $facture['date_facture'])) . "
Type de client: " . $facture['type_client'] . "
Tranche: " . $facture['tranche_client'] . "

MONTANT TOTAL: " . number_format($facture['montant'], 2, ',', ' ') . " FC
STATUT: " . ($facture['statut'] ?? 'Non payé') . "

=====================================
        Merci de votre confiance
   Service client SNEL - Kinshasa, RDC
=====================================
";
}
?>