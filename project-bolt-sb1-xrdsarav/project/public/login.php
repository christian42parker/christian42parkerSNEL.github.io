<?php
// login.php
// Ce script gère l'authentification du client.

// Démarre une nouvelle session
session_start();

// Inclut le fichier de connexion à la base de données
require_once 'config.php';

// Vérifie si le formulaire a été soumis
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Récupère le numéro de client et le nettoie
    $numero_pa = trim($_POST["numero_client"]);

    // Prépare une requête SQL pour éviter les injections
    $sql = "SELECT idclient, nom_client, id_PA FROM client WHERE id_PA = ?";

    if ($stmt = $conn->prepare($sql)) {
        // Lie le paramètre
        $stmt->bind_param("s", $param_pa);
        $param_pa = $numero_pa;

        // Tente d'exécuter la requête
        if ($stmt->execute()) {
            $stmt->store_result();

            // Vérifie si le numéro de client existe
            if ($stmt->num_rows == 1) {
                // Le client existe, récupère ses informations
                $stmt->bind_result($idclient, $nom_client, $id_PA);
                $stmt->fetch();

                // Stocke les données dans la session
                $_SESSION["loggedin"] = true;
                $_SESSION["id"] = $idclient;
                $_SESSION["pa_number"] = $id_PA;
                $_SESSION["name"] = $nom_client;

                // Redirige l'utilisateur vers la page du tableau de bord
                header("location: dashboard.php");
                exit;
            } else {
                // Le numéro de client est incorrect, affiche une erreur
                $_SESSION["login_error"] = "Numéro de client incorrect. Veuillez réessayer.";
                header("location: index.html"); // Redirige vers la page de login
                exit;
            }
        } else {
            echo "Oops! Une erreur est survenue. Veuillez réessayer plus tard.";
        }

        // Ferme la requête préparée
        $stmt->close();
    }
}

// Ferme la connexion
$conn->close();
