<?php
session_start();

// Si l'utilisateur est déjà connecté, rediriger vers le dashboard
if (isset($_SESSION['client_logged_in']) && $_SESSION['client_logged_in'] === true) {
    header('Location: dashboard.php');
    exit;
}

$error_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once 'config/database.php';
    
    $pa_number = trim($_POST['pa_number']);
    
    if (!empty($pa_number)) {
        try {
            // Rechercher le client par son numéro PA
            $stmt = $pdo->prepare("
                SELECT c.*, pa.code_PA 
                FROM client c 
                INNER JOIN PA pa ON c.id_PA = pa.id_PA 
                WHERE pa.code_PA = ?
            ");
            $stmt->execute([$pa_number]);
            $client = $stmt->fetch();
            
            if ($client) {
                // Connexion réussie
                $_SESSION['client_logged_in'] = true;
                $_SESSION['client_id'] = $client['idclient'];
                $_SESSION['client_name'] = $client['nom_client'];
                $_SESSION['pa_number'] = $client['code_PA'];
                
                header('Location: dashboard.php');
                exit;
            } else {
                $error_message = 'Numéro PA incorrect. Veuillez vérifier et réessayer.';
            }
        } catch (PDOException $e) {
            $error_message = 'Erreur de connexion. Veuillez réessayer plus tard.';
        }
    } else {
        $error_message = 'Veuillez saisir votre numéro PA.';
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SNEL - Espace Client</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <div class="login-container">
        <div class="login-card">
            <div class="login-header">
                <div class="logo">
                    <div class="logo-icon">⚡</div>
                </div>
                <h1>Espace Client SNEL</h1>
                <p>Connectez-vous avec votre numéro PA</p>
            </div>

            <?php if (!empty($error_message)): ?>
                <div class="error-message">
                    <span class="error-icon">⚠️</span>
                    <?php echo htmlspecialchars($error_message); ?>
                </div>
            <?php endif; ?>

            <form method="POST" class="login-form">
                <div class="form-group">
                    <label for="pa_number">Numéro PA</label>
                    <div class="input-wrapper">
                        <span class="input-icon">🔒</span>
                        <input 
                            type="text" 
                            id="pa_number" 
                            name="pa_number" 
                            placeholder="Entrez votre numéro PA (ex: PA001)"
                            required
                            value="<?php echo isset($_POST['pa_number']) ? htmlspecialchars($_POST['pa_number']) : ''; ?>"
                        >
                    </div>
                </div>

                <button type="submit" class="login-btn">
                    Se connecter
                </button>
            </form>

            <div class="login-footer">
                <p>Besoin d'aide ? Contactez le service client SNEL</p>
            </div>
        </div>
    </div>

    <script src="assets/js/login.js"></script>
</body>
</html>