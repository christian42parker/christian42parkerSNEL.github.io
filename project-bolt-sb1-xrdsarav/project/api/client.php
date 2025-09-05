<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

require_once '../config/database.php';

$action = $_GET['action'] ?? '';

switch ($action) {
    case 'login':
        handleLogin();
        break;
    case 'client_info':
        handleClientInfo();
        break;
    case 'factures':
        handleFactures();
        break;
    default:
        http_response_code(400);
        echo json_encode(['error' => 'Action non valide']);
}

function handleLogin() {
    global $pdo;
    
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo json_encode(['error' => 'Méthode non autorisée']);
        return;
    }
    
    $input = json_decode(file_get_contents('php://input'), true);
    $pa_number = trim($input['pa_number'] ?? '');
    
    if (empty($pa_number)) {
        http_response_code(400);
        echo json_encode(['error' => 'Numéro PA requis']);
        return;
    }
    
    try {
        $stmt = $pdo->prepare("
            SELECT c.*, pa.code_PA 
            FROM client c 
            INNER JOIN PA pa ON c.id_PA = pa.id_PA 
            WHERE pa.code_PA = ?
        ");
        $stmt->execute([$pa_number]);
        $client = $stmt->fetch();
        
        if ($client) {
            session_start();
            $_SESSION['client_logged_in'] = true;
            $_SESSION['client_id'] = $client['idclient'];
            $_SESSION['client_name'] = $client['nom_client'];
            $_SESSION['pa_number'] = $client['code_PA'];
            
            echo json_encode([
                'success' => true,
                'client' => [
                    'id' => $client['idclient'],
                    'nom' => $client['nom_client'],
                    'pa' => $client['code_PA']
                ]
            ]);
        } else {
            http_response_code(401);
            echo json_encode(['error' => 'Numéro PA incorrect']);
        }
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Erreur de base de données']);
    }
}

function handleClientInfo() {
    global $pdo;
    
    session_start();
    if (!isset($_SESSION['client_logged_in']) || !$_SESSION['client_logged_in']) {
        http_response_code(401);
        echo json_encode(['error' => 'Non autorisé']);
        return;
    }
    
    try {
        $stmt = $pdo->prepare("
            SELECT 
                c.*,
                pa.code_PA,
                tc.libelle as type_client,
                tr.libelle as tranche_client,
                CONCAT(a.nomcommune, ', ', a.nomrue, ' ', a.numerorue, ', ', a.quartier) as adresse,
                comp.numero_compteur,
                comp.type_compteur,
                r.nom_region,
                pp.nom_point_perception,
                cab.nom_cabine,
                d.nom_depart,
                sc.libelle as section_cable
            FROM client c
            LEFT JOIN PA pa ON c.id_PA = pa.id_PA
            LEFT JOIN typeclient tc ON c.idtypeclient = tc.idtypeclient
            LEFT JOIN trancheclient tr ON c.idtrancheclient = tr.idtrancheclient
            LEFT JOIN adresse a ON c.idadresse = a.idadresse
            LEFT JOIN compteur comp ON c.idcompteur = comp.idcompteur
            LEFT JOIN region r ON c.id_region = r.id_region
            LEFT JOIN pointperception pp ON c.idpointperception = pp.idpointperception
            LEFT JOIN cabine cab ON c.idcabine = cab.idcabine
            LEFT JOIN depart d ON c.idDepart = d.idDepart
            LEFT JOIN sectioncable sc ON c.idsectioncable = sc.idsectioncable
            WHERE c.idclient = ?
        ");
        $stmt->execute([$_SESSION['client_id']]);
        $client_info = $stmt->fetch();
        
        if ($client_info) {
            echo json_encode(['success' => true, 'client' => $client_info]);
        } else {
            http_response_code(404);
            echo json_encode(['error' => 'Client non trouvé']);
        }
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Erreur de base de données']);
    }
}

function handleFactures() {
    global $pdo;
    
    session_start();
    if (!isset($_SESSION['client_logged_in']) || !$_SESSION['client_logged_in']) {
        http_response_code(401);
        echo json_encode(['error' => 'Non autorisé']);
        return;
    }
    
    try {
        $stmt = $pdo->prepare("
            SELECT 
                f.*,
                CONCAT(YEAR(f.date_facture), '-', LPAD(MONTH(f.date_facture), 2, '0')) as periode
            FROM facture f
            WHERE f.idclient = ?
            ORDER BY f.date_facture DESC
        ");
        $stmt->execute([$_SESSION['client_id']]);
        $factures = $stmt->fetchAll();
        
        echo json_encode(['success' => true, 'factures' => $factures]);
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Erreur de base de données']);
    }
}
?>