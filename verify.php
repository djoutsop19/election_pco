<?php
if (isset($_GET['token'])) {
    $token = $_GET['token'];
    try {
        $pdo = new PDO('mysql:host=localhost;dbname=saah_db', 'root', '', [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
        ]);
        // Vérifier si le token existe et n'est pas déjà vérifié
        $stmt = $pdo->prepare('SELECT * FROM users WHERE verification_token = ? AND is_verified = 0');
        $stmt->execute([$token]);
        $user = $stmt->fetch();
        if ($user) {
            // Mettre à jour is_verified
            $stmt = $pdo->prepare('UPDATE users SET is_verified = 1, verification_token = NULL WHERE id = ?');
            $stmt->execute([$user['id']]);
            echo '<div class="alert alert-success">Votre compte a été vérifié avec succès ! <a href="login.php">Connectez-vous</a></div>';
        } else {
            echo '<div class="alert alert-danger">Token invalide ou compte déjà vérifié.</div>';
        }
    } catch (Exception $e) {
        echo '<div class="alert alert-danger">Erreur : ' . htmlspecialchars($e->getMessage()) . '</div>';
    }
} else {
    echo '<div class="alert alert-danger">Token manquant.</div>';
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>SAAH - Vérification</title>
    <link href="css/bootstrap.min.css" rel="stylesheet">
    <style>
        .alert {
            margin: 20px auto;
            max-width: 600px;
            text-align: center;
        }
    </style>
</head>
<body>
    <div class="container">
        <?php if (isset($message)): ?>
            <?php echo $message; ?>
        <?php endif; ?>
    </div>
</body>
</html>
