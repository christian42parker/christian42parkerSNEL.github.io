<?php

// Fichier de configuration de la base de données
require_once 'config.php';

// Fonction de connexion à la base de données
function connect_db()
{
    global $host, $dbname, $user, $pass;
    try {
        $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $user, $pass);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        return $pdo;
    } catch (PDOException $e) {
        die("Erreur de connexion à la base de données : " . $e->getMessage());
    }
}

// Fonction pour récupérer l'ID d'une valeur ou l'insérer si elle n'existe pas
function getOrCreateId($pdo, $table, $column, $value)
{
    if (empty($value)) {
        return null;
    }
    $sql_select = "SELECT id" . $table . " FROM " . $table . " WHERE " . $column . " = :value";
    $stmt_select = $pdo->prepare($sql_select);
    $stmt_select->bindParam(':value', $value);
    $stmt_select->execute();
    $result = $stmt_select->fetch(PDO::FETCH_ASSOC);

    if ($result) {
        return $result["id" . $table];
    } else {
        $sql_insert = "INSERT INTO " . $table . " (" . $column . ") VALUES (:value)";
        $stmt_insert = $pdo->prepare($sql_insert);
        $stmt_insert->bindParam(':value', $value);
        $stmt_insert->execute();
        return $pdo->lastInsertId();
    }
}

$message = '';

// GESTION DES ACTIONS (AJOUT, MODIFICATION, SUPPRESSION)
if (isset($_GET['action'])) {
    $pdo = connect_db();

    // AJOUTER UN CLIENT
    if ($_GET['action'] == 'ajouter' && $_SERVER['REQUEST_METHOD'] == 'POST') {
        try {
            $pdo->beginTransaction();

            $nom_client = htmlspecialchars(trim($_POST['nom_client']));
            $date_inscription = !empty($_POST['date_inscription']) ? $_POST['date_inscription'] : null;
            $numero_contrat = htmlspecialchars(trim($_POST['numero_contrat']));
            $telephone = htmlspecialchars(trim($_POST['telephone']));
            $tranche_client_valeur = htmlspecialchars(trim($_POST['tranche_client']));
            $type_client_valeur = htmlspecialchars(trim($_POST['type_client']));
            $adresse_valeur = htmlspecialchars(trim($_POST['adresse']));
            $compteur_valeur = htmlspecialchars(trim($_POST['compteur']));
            $region_valeur = htmlspecialchars(trim($_POST['region']));
            $pointperception_valeur = htmlspecialchars(trim($_POST['pointperception']));
            $cabine_valeur = htmlspecialchars(trim($_POST['cabine']));
            $depart_valeur = htmlspecialchars(trim($_POST['depart']));
            $sectioncable_valeur = htmlspecialchars(trim($_POST['sectioncable']));
            $id_pa = htmlspecialchars(trim($_POST['id_PA']));

            // Récupération ou création des IDs
            $idtrancheclient = getOrCreateId($pdo, 'trancheclient', 'valeur_tranche', $tranche_client_valeur);
            $idtypeclient = getOrCreateId($pdo, 'typeclient', 'nom_type', $type_client_valeur);
            $idadresse = getOrCreateId($pdo, 'adresse', 'rue', $adresse_valeur);
            $idcompteur = getOrCreateId($pdo, 'compteur', 'numero_compteur', $compteur_valeur);
            $id_region = getOrCreateId($pdo, 'region', 'nom_region', $region_valeur);
            $idpointperception = getOrCreateId($pdo, 'pointperception', 'nom_point', $pointperception_valeur);
            $idcabine = getOrCreateId($pdo, 'cabine', 'nom_cabine', $cabine_valeur);
            $idDepart = getOrCreateId($pdo, 'depart', 'nom_depart', $depart_valeur);
            $idsectioncable = getOrCreateId($pdo, 'sectioncable', 'type_section', $sectioncable_valeur);

            // Insertion dans la table client
            $sql_client = "INSERT INTO client (
                nom_client, date_inscription, numero_contrat, idtypeclient, idadresse,
                idtrancheclient, idcompteur, id_region, id_PA, idpointperception,
                idcabine, idDepart, idsectioncable
            ) VALUES (
                :nom_client, :date_inscription, :numero_contrat, :idtypeclient, :idadresse,
                :idtrancheclient, :idcompteur, :id_region, :id_pa, :idpointperception,
                :idcabine, :idDepart, :idsectioncable
            )";
            $stmt_client = $pdo->prepare($sql_client);
            $stmt_client->execute([
                ':nom_client' => $nom_client,
                ':date_inscription' => $date_inscription,
                ':numero_contrat' => $numero_contrat,
                ':idtypeclient' => $idtypeclient,
                ':idadresse' => $idadresse,
                ':idtrancheclient' => $idtrancheclient,
                ':idcompteur' => $idcompteur,
                ':id_region' => $id_region,
                ':id_pa' => $id_pa,
                ':idpointperception' => $idpointperception,
                ':idcabine' => $idcabine,
                ':idDepart' => $idDepart,
                ':idsectioncable' => $idsectioncable
            ]);
            $pdo->commit();
            $message = "Le client a été ajouté avec succès !";
        } catch (PDOException $e) {
            $pdo->rollBack();
            $message = "Erreur : " . $e->getMessage();
        }
    }

    // SUPPRIMER UN CLIENT
    if ($_GET['action'] == 'supprimer' && isset($_GET['id'])) {
        try {
            $sql_delete = "DELETE FROM client WHERE idclient = :id";
            $stmt_delete = $pdo->prepare($sql_delete);
            $stmt_delete->bindParam(':id', $_GET['id']);
            $stmt_delete->execute();
            $message = "Le client a été supprimé avec succès !";
        } catch (PDOException $e) {
            $message = "Erreur de suppression : " . $e->getMessage();
        }
    }
}

// RÉCUPÉRER LA LISTE DES CLIENTS POUR L'AFFICHAGE
try {
    $pdo = connect_db();
    $sql_clients = "SELECT
        c.idclient,
        c.nom_client,
        c.numero_contrat,
        t.nom_type AS type_client,
        a.rue AS adresse,
        cr.numero_compteur AS compteur,
        r.nom_region AS region,
        pp.nom_point AS point_perception,
        ca.nom_cabine AS cabine,
        d.nom_depart AS depart,
        s.type_section AS section_cable,
        tc.valeur_tranche AS tranche_client,
        c.id_PA
    FROM client c
    LEFT JOIN typeclient t ON c.idtypeclient = t.idtypeclient
    LEFT JOIN adresse a ON c.idadresse = a.idadresse
    LEFT JOIN compteur cr ON c.idcompteur = cr.idcompteur
    LEFT JOIN region r ON c.id_region = r.id_region
    LEFT JOIN pointperception pp ON c.idpointperception = pp.idpointperception
    LEFT JOIN cabine ca ON c.idcabine = ca.idcabine
    LEFT JOIN depart d ON c.idDepart = d.idDepart
    LEFT JOIN sectioncable s ON c.idsectioncable = s.idsectioncable
    LEFT JOIN trancheclient tc ON c.idtrancheclient = tc.idtrancheclient
    ORDER BY c.nom_client ASC";
    $stmt_clients = $pdo->prepare($sql_clients);
    $stmt_clients->execute();
    $clients = $stmt_clients->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $message = "Impossible de charger la liste des clients : " . $e->getMessage();
    $clients = []; // Assurez-vous que la variable est toujours un tableau
}

?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administration SNEL - Gestion des clients</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        body {
            background-color: #f8f9fa;
        }

        .container {
            margin-top: 50px;
        }

        .table-responsive {
            margin-top: 20px;
        }

        .btn-action {
            margin-right: 5px;
        }

        .alert {
            margin-bottom: 20px;
        }
    </style>
</head>

<body>

    <div class="container">
        <h1 class="text-center mb-4">Espace d'Administration SNEL</h1>
        <p class="text-center text-muted">Gérez les informations des clients de manière simple et efficace.</p>

        <div class="row">
            <div class="col-12 text-end mb-4">
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalAjoutClient">
                    <i class="fas fa-user-plus"></i> Ajouter un nouveau client
                </button>
            </div>
        </div>

        <?php if (!empty($message)): ?>
            <div class="alert <?php echo strpos($message, 'succès') !== false ? 'alert-success' : 'alert-danger'; ?>" role="alert">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <div class="card shadow-sm mb-5">
            <div class="card-header bg-dark text-white">
                <h4 class="mb-0">Liste des clients</h4>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead>
                            <tr>
                                <th>Nom Client</th>
                                <th>N° Contrat</th>
                                <th>Adresse</th>
                                <th>Type Client</th>
                                <th>Compteur</th>
                                <th>Région</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($clients)): ?>
                                <tr>
                                    <td colspan="7" class="text-center">Aucun client trouvé.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($clients as $client): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($client['nom_client']); ?></td>
                                        <td><?php echo htmlspecialchars($client['numero_contrat']); ?></td>
                                        <td><?php echo htmlspecialchars($client['adresse']); ?></td>
                                        <td><?php echo htmlspecialchars($client['type_client']); ?></td>
                                        <td><?php echo htmlspecialchars($client['compteur']); ?></td>
                                        <td><?php echo htmlspecialchars($client['region']); ?></td>
                                        <td>
                                            <button class="btn btn-sm btn-info text-white" data-bs-toggle="modal" data-bs-target="#modalDetailsClient"
                                                onclick='showClientDetails(<?php echo json_encode($client); ?>)'>
                                                <i class="fas fa-eye"></i>
                                            </button>
                                            <button class="btn btn-sm btn-warning" data-bs-toggle="modal" data-bs-target="#modalModifierClient"
                                                onclick='populateEditForm(<?php echo json_encode($client); ?>)'>
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <a href="?action=supprimer&id=<?php echo htmlspecialchars($client['idclient']); ?>" class="btn btn-sm btn-danger" onclick="return confirm('Êtes-vous sûr de vouloir supprimer ce client ?')">
                                                <i class="fas fa-trash-alt"></i>
                                            </a>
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

    <div class="modal fade" id="modalAjoutClient" tabindex="-1" aria-labelledby="modalAjoutClientLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalAjoutClientLabel">Ajouter un nouveau client</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form action="admin.php?action=ajouter" method="POST">
                        <input type="hidden" name="form_ajout_client" value="1">
                        <div class="mb-3">
                            <label for="nom_client" class="form-label">Nom du client</label>
                            <input type="text" class="form-control" id="nom_client" name="nom_client" required>
                        </div>
                        <div class="mb-3">
                            <label for="adresse" class="form-label">Adresse</label>
                            <input type="text" class="form-control" id="adresse" name="adresse" required>
                        </div>
                        <div class="mb-3">
                            <label for="date_inscription" class="form-label">Date d'inscription</label>
                            <input type="date" class="form-control" id="date_inscription" name="date_inscription">
                        </div>
                        <div class="mb-3">
                            <label for="numero_contrat" class="form-label">Numéro de contrat</label>
                            <input type="text" class="form-control" id="numero_contrat" name="numero_contrat">
                        </div>
                        <div class="mb-3">
                            <label for="telephone" class="form-label">Téléphone</label>
                            <input type="tel" class="form-control" id="telephone" name="telephone" required>
                        </div>
                        <div class="mb-3">
                            <label for="tranche_client" class="form-label">Tranche client</label>
                            <select class="form-select" id="tranche_client" name="tranche_client" required>
                                <option value="">Choisir...</option>
                                <option value="Le client domestique">Le client domestique</option>
                                <option value="Le client classique">Le client classique</option>
                                <option value="Le client Etat">Le client Etat</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="type_client" class="form-label">Type de client</label>
                            <select class="form-select" id="type_client" name="type_client" required>
                                <option value="">Choisir...</option>
                                <option value="Privé">Privé</option>
                                <option value="Paraétatique">Paraétatique</option>
                                <option value="Ambassade et organisme">Ambassade et organisme</option>
                                <option value="Agent SNEL">Agent SNEL</option>
                                <option value="Bâtiment SNEL">Bâtiment SNEL</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="compteur" class="form-label">Compteur</label>
                            <input type="text" class="form-control" id="compteur" name="compteur">
                        </div>
                        <div class="mb-3">
                            <label for="region" class="form-label">Région</label>
                            <input type="text" class="form-control" id="region" name="region">
                        </div>
                        <div class="mb-3">
                            <label for="pointperception" class="form-label">Point de perception</label>
                            <input type="text" class="form-control" id="pointperception" name="pointperception">
                        </div>
                        <div class="mb-3">
                            <label for="cabine" class="form-label">Cabine</label>
                            <input type="text" class="form-control" id="cabine" name="cabine">
                        </div>
                        <div class="mb-3">
                            <label for="depart" class="form-label">Départ</label>
                            <input type="text" class="form-control" id="depart" name="depart">
                        </div>
                        <div class="mb-3">
                            <label for="sectioncable" class="form-label">Section de câble</label>
                            <input type="text" class="form-control" id="sectioncable" name="sectioncable">
                        </div>
                        <div class="mb-3">
                            <label for="id_PA" class="form-label">ID du PA</label>
                            <input type="text" class="form-control" id="id_PA" name="id_PA">
                        </div>

                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                            <button type="submit" class="btn btn-primary">Enregistrer</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modalDetailsClient" tabindex="-1" aria-labelledby="modalDetailsClientLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalDetailsClientLabel">Détails du client</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" id="clientDetailsBody">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fermer</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Fonction pour afficher les détails du client dans le modal
        function showClientDetails(client) {
            const modalBody = document.getElementById('clientDetailsBody');
            let detailsHtml = `
            <p><strong>Nom :</strong> ${client.nom_client}</p>
            <p><strong>N° Contrat :</strong> ${client.numero_contrat}</p>
            <p><strong>Adresse :</strong> ${client.adresse}</p>
            <p><strong>Type de client :</strong> ${client.type_client}</p>
            <p><strong>Tranche client :</strong> ${client.tranche_client}</p>
            <p><strong>Compteur :</strong> ${client.compteur}</p>
            <p><strong>Région :</strong> ${client.region}</p>
            <p><strong>Point de perception :</strong> ${client.point_perception}</p>
            <p><strong>Cabine :</strong> ${client.cabine}</p>
            <p><strong>Départ :</strong> ${client.depart}</p>
            <p><strong>Section de câble :</strong> ${client.section_cable}</p>
            <p><strong>ID du PA :</strong> ${client.id_PA}</p>
        `;
            modalBody.innerHTML = detailsHtml;
        }
    </script>

    <script>
        // URL de notre API
        const API_URL = 'api.php';

        // Fonction pour afficher les alertes
        function showAlert(message, type = 'success') {
            const alertContainer = document.querySelector('.container .row');
            const alertHtml = `
            <div class="alert alert-${type} alert-dismissible fade show" role="alert">
                ${message}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        `;
            alertContainer.insertAdjacentHTML('afterend', alertHtml);
        }

        // Fonction pour récupérer et afficher les clients
        async function fetchClients() {
            const tableBody = document.querySelector('tbody');
            tableBody.innerHTML = '<tr><td colspan="7" class="text-center">Chargement...</td></tr>';

            try {
                const response = await fetch(`${API_URL}?action=lister`);
                const result = await response.json();

                if (result.success) {
                    const clients = result.clients;
                    tableBody.innerHTML = '';
                    if (clients.length === 0) {
                        tableBody.innerHTML = '<tr><td colspan="7" class="text-center">Aucun client trouvé.</td></tr>';
                    } else {
                        clients.forEach(client => {
                            const row = document.createElement('tr');
                            row.innerHTML = `
                            <td>${client.nom_client || ''}</td>
                            <td>${client.numero_contrat || ''}</td>
                            <td>${client.adresse || ''}</td>
                            <td>${client.type_client || ''}</td>
                            <td>${client.compteur || ''}</td>
                            <td>${client.region || ''}</td>
                            <td>
                                <button class="btn btn-sm btn-info text-white" data-bs-toggle="modal" data-bs-target="#modalDetailsClient"
                                    onclick='showClientDetails(${JSON.stringify(client)})'>
                                    <i class="fas fa-eye"></i>
                                </button>
                                <button class="btn btn-sm btn-warning" data-bs-toggle="modal" data-bs-target="#modalModifierClient"
                                    onclick='populateEditForm(${JSON.stringify(client)})'>
                                    <i class="fas fa-edit"></i>
                                </button>
                                <button class="btn btn-sm btn-danger" onclick="deleteClient(${client.idclient})">
                                    <i class="fas fa-trash-alt"></i>
                                </button>
                            </td>
                        `;
                            tableBody.appendChild(row);
                        });
                    }
                } else {
                    tableBody.innerHTML = `<tr><td colspan="7" class="text-center">${result.message}</td></tr>`;
                    showAlert(result.message, 'danger');
                }
            } catch (error) {
                tableBody.innerHTML = '<tr><td colspan="7" class="text-center">Erreur de connexion au serveur.</td></tr>';
                showAlert('Erreur de connexion au serveur.', 'danger');
            }
        }

        // Gérer l'ajout d'un client
        document.getElementById('formAjoutClient').addEventListener('submit', async function(e) {
            e.preventDefault();
            const form = e.target;
            const formData = new FormData(form);
            const data = Object.fromEntries(formData.entries());

            try {
                const response = await fetch(`${API_URL}?action=ajouter`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify(data)
                });
                const result = await response.json();

                if (result.success) {
                    showAlert(result.message);
                    const modal = bootstrap.Modal.getInstance(document.getElementById('modalAjoutClient'));
                    modal.hide();
                    form.reset();
                    fetchClients(); // Recharger la liste des clients
                } else {
                    showAlert(result.message, 'danger');
                }
            } catch (error) {
                showAlert('Erreur lors de l\'ajout du client.', 'danger');
            }
        });

        // Gérer la suppression d'un client
        async function deleteClient(clientId) {
            if (confirm('Êtes-vous sûr de vouloir supprimer ce client ?')) {
                try {
                    const response = await fetch(`${API_URL}?action=supprimer&id=${clientId}`, {
                        method: 'DELETE'
                    });
                    const result = await response.json();

                    if (result.success) {
                        showAlert(result.message);
                        fetchClients(); // Recharger la liste des clients
                    } else {
                        showAlert(result.message, 'danger');
                    }
                } catch (error) {
                    showAlert('Erreur lors de la suppression du client.', 'danger');
                }
            }
        }

        // Appeler la fonction de chargement au démarrage de la page
        document.addEventListener('DOMContentLoaded', fetchClients);

        // Fonctions des modals (inchangées)
        function showClientDetails(client) {
            const modalBody = document.getElementById('clientDetailsBody');
            let detailsHtml = `
            <p><strong>Nom :</strong> ${client.nom_client || ''}</p>
            <p><strong>N° Contrat :</strong> ${client.numero_contrat || ''}</p>
            <p><strong>Adresse :</strong> ${client.adresse || ''}</p>
            <p><strong>Type de client :</strong> ${client.type_client || ''}</p>
            <p><strong>Tranche client :</strong> ${client.tranche_client || ''}</p>
            <p><strong>Compteur :</strong> ${client.compteur || ''}</p>
            <p><strong>Région :</strong> ${client.region || ''}</p>
            <p><strong>Point de perception :</strong> ${client.point_perception || ''}</p>
            <p><strong>Cabine :</strong> ${client.cabine || ''}</p>
            <p><strong>Départ :</strong> ${client.depart || ''}</p>
            <p><strong>Section de câble :</strong> ${client.section_cable || ''}</p>
            <p><strong>ID du PA :</strong> ${client.id_PA || ''}</p>
        `;
            modalBody.innerHTML = detailsHtml;
        }
    </script>
</body>

</html>