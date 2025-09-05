<?php
session_start();

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['client_logged_in']) || $_SESSION['client_logged_in'] !== true) {
    header('Location: index.php');
    exit;
}

require_once 'config/database.php';

// Récupérer les informations complètes du client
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

    // Récupérer les factures du client
    $stmt_factures = $pdo->prepare("
        SELECT 
            f.*,
            CONCAT(YEAR(f.date_facture), '-', LPAD(MONTH(f.date_facture), 2, '0')) as periode
        FROM facture f
        WHERE f.idclient = ?
        ORDER BY f.date_facture DESC
    ");
    $stmt_factures->execute([$_SESSION['client_id']]);
    $factures = $stmt_factures->fetchAll();

} catch (PDOException $e) {
    $error_message = 'Erreur lors du chargement des données.';
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SNEL - Tableau de bord</title>
    <link rel="stylesheet" href="assets/css/dashboard.css">
</head>
<body>
    <!-- Header -->
    <header class="header">
        <div class="header-content">
            <div class="header-left">
                <div class="logo">⚡</div>
                <h1>SNEL - Espace Client</h1>
            </div>
            <div class="header-right">
                <span class="welcome-text">Bienvenue, <?php echo htmlspecialchars($client_info['nom_client']); ?></span>
                <a href="logout.php" class="logout-btn">
                    <span class="logout-icon">🚪</span>
                    Déconnexion
                </a>
            </div>
        </div>
    </header>

    <div class="dashboard-container">
        <!-- Navigation Tabs -->
        <nav class="tabs-nav">
            <button class="tab-btn active" data-tab="overview">
                <span class="tab-icon">🏠</span>
                Vue d'ensemble
            </button>
            <button class="tab-btn" data-tab="factures">
                <span class="tab-icon">📄</span>
                Mes Factures
            </button>
        </nav>

        <!-- Overview Tab -->
        <div id="overview" class="tab-content active">
            <div class="dashboard-grid">
                <!-- Informations Client -->
                <div class="card client-info">
                    <div class="card-header">
                        <h2>
                            <span class="card-icon">👤</span>
                            Informations du compte
                        </h2>
                    </div>
                    <div class="card-body">
                        <div class="info-grid">
                            <div class="info-item">
                                <label>Nom du client</label>
                                <span><?php echo htmlspecialchars($client_info['nom_client']); ?></span>
                            </div>
                            <div class="info-item">
                                <label>Numéro PA</label>
                                <span><?php echo htmlspecialchars($client_info['code_PA']); ?></span>
                            </div>
                            <div class="info-item">
                                <label>Numéro de contrat</label>
                                <span><?php echo htmlspecialchars($client_info['numero_contrat']); ?></span>
                            </div>
                            <div class="info-item">
                                <label>Type de client</label>
                                <span><?php echo htmlspecialchars($client_info['type_client']); ?></span>
                            </div>
                            <div class="info-item">
                                <label>Tranche</label>
                                <span><?php echo htmlspecialchars($client_info['tranche_client']); ?></span>
                            </div>
                            <div class="info-item">
                                <label>Date d'inscription</label>
                                <span><?php echo date('d/m/Y', strtotime($client_info['date_inscription'])); ?></span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Informations Techniques -->
                <div class="card technical-info">
                    <div class="card-header">
                        <h2>
                            <span class="card-icon">📍</span>
                            Informations techniques
                        </h2>
                    </div>
                    <div class="card-body">
                        <div class="info-list">
                            <div class="info-item">
                                <label>Adresse</label>
                                <span><?php echo htmlspecialchars($client_info['adresse']); ?></span>
                            </div>
                            <div class="info-item">
                                <label>Région</label>
                                <span><?php echo htmlspecialchars($client_info['nom_region']); ?></span>
                            </div>
                            <div class="info-item">
                                <label>Compteur</label>
                                <span><?php echo htmlspecialchars($client_info['numero_compteur'] . ' (' . $client_info['type_compteur'] . ')'); ?></span>
                            </div>
                            <div class="info-item">
                                <label>Point de perception</label>
                                <span><?php echo htmlspecialchars($client_info['nom_point_perception']); ?></span>
                            </div>
                            <div class="info-item">
                                <label>Cabine</label>
                                <span><?php echo htmlspecialchars($client_info['nom_cabine']); ?></span>
                            </div>
                            <div class="info-item">
                                <label>Départ</label>
                                <span><?php echo htmlspecialchars($client_info['nom_depart']); ?></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Factures Tab -->
        <div id="factures" class="tab-content">
            <div class="card">
                <div class="card-header">
                    <h2>
                        <span class="card-icon">📄</span>
                        Mes factures
                    </h2>
                </div>
                <div class="card-body">
                    <div class="table-container">
                        <table class="factures-table">
                            <thead>
                                <tr>
                                    <th>Numéro</th>
                                    <th>Période</th>
                                    <th>Date d'émission</th>
                                    <th>Date d'échéance</th>
                                    <th>Montant</th>
                                    <th>Statut</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($factures)): ?>
                                    <tr>
                                        <td colspan="7" class="no-data">Aucune facture trouvée</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($factures as $facture): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($facture['numero_facture'] ?? 'FAC-' . $facture['idfacture']); ?></td>
                                            <td><?php echo htmlspecialchars($facture['periode']); ?></td>
                                            <td><?php echo date('d/m/Y', strtotime($facture['date_facture'])); ?></td>
                                            <td><?php echo date('d/m/Y', strtotime($facture['date_echeance'] ?? $facture['date_facture'])); ?></td>
                                            <td><?php echo number_format($facture['montant'], 2, ',', ' ') . ' FC'; ?></td>
                                            <td>
                                                <span class="status-badge status-<?php echo strtolower(str_replace(' ', '-', $facture['statut'] ?? 'Non payé')); ?>">
                                                    <?php echo htmlspecialchars($facture['statut'] ?? 'Non payé'); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <button class="btn-download" onclick="downloadPDF(<?php echo $facture['idfacture']; ?>)">
                                                    <span class="download-icon">📥</span>
                                                    PDF
                                                </button>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="assets/js/dashboard.js"></script>
</body>
</html>