<?php
session_start();
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Connexion à la base de données
        $pdo = new PDO('mysql:host=localhost;dbname=saah_db;connect_timeout=5', 'root', '', [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
        ]);

        // Récupération des données du formulaire
        $email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
        $password = $_POST['password'] ?? '';

        // Validation des champs
        if ($email && filter_var($email, FILTER_VALIDATE_EMAIL) && $password) {
            // Requête pour vérifier les informations d'admin dans la table `admin`
            $stmt = $pdo->prepare('
                SELECT id, username, password
                FROM admin
                WHERE email = ?
            ');
            $stmt->execute([$email]);
            $admin = $stmt->fetch(PDO::FETCH_ASSOC);

            // Vérification du mot de passe (haché ou non)
            if ($admin) {
                // Si le mot de passe est haché (commence par $2y$)
                if (strlen($admin['password']) === 60 && strpos($admin['password'], '$2y$') === 0) {
                    if (password_verify($password, $admin['password'])) {
                        // Création de la session admin
                        $_SESSION['admin_id'] = $admin['id'];
                        $_SESSION['admin_username'] = $admin['username'];
                        $_SESSION['is_admin'] = true;
                        header("Location: /clea/results.php");
                        exit;
                    }
                }
                // Si le mot de passe est en clair
                else {
                    if ($password === $admin['password']) {
                        // Création de la session admin
                        $_SESSION['admin_id'] = $admin['id'];
                        $_SESSION['admin_username'] = $admin['username'];
                        $_SESSION['is_admin'] = true;
                        header("Location: /clea/results.php");
                        exit;
                    }
                }
                // Si aucun des cas ne correspond
                throw new Exception('Email ou mot de passe incorrect.');
            } else {
                throw new Exception('Email ou mot de passe incorrect.');
            }
        } else {
            throw new Exception('Tous les champs sont requis et l\'email doit être valide.');
        }
    } catch (Exception $e) {
        $message = '<div class="alert alert-danger">Erreur : ' . htmlspecialchars($e->getMessage()) . '</div>';
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>ELECTION PCO - Connexion Admin</title>
    <meta content="width=device-width, initial-scale=1.0" name="viewport">
    <meta content="connexion, admin, election, PCO" name="keywords">
    <meta content="Connectez-vous en tant qu'administrateur pour gérer les élections PCO." name="description">
    <link href="img/favicon.ico" rel="icon">
    <!-- Polices et CSS -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Barlow:wght@600;700&family=Ubuntu:wght@400;500&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.10.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.4.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href="css/bootstrap.min.css" rel="stylesheet">
    <link href="css/style.css" rel="stylesheet">
    <style>
        .form-container {
            max-width: 500px;
            margin: 0 auto;
            padding: 30px;
            background: #f8fafc;
            border-radius: 16px;
            border: 1px solid #eef2f6;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
        .form-container .form-control {
            border-radius: 10px;
            border-color: #e5e7eb;
            padding: 12px;
            margin-bottom: 15px;
        }
        .form-container .btn {
            border-radius: 10px;
            padding: 12px 24px;
            font-weight: 600;
        }
        .alert {
            border-radius: 10px;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <!-- Spinner -->
    <div id="spinner" class="show bg-white position-fixed translate-middle w-100 vh-100 top-50 start-50 d-flex align-items-center justify-content-center">
        <div class="spinner-border text-primary" style="width: 3rem; height: 3rem;" role="status">
            <span class="sr-only">Loading...</span>
        </div>
    </div>

    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg bg-white navbar-light shadow sticky-top p-0">
        <a href="index.php" class="navbar-brand d-flex align-items-center px-4 px-lg-5">
            <h2 class="m-0 text-primary">ELECTION PCO - Admin</h2>
        </a>
        <button type="button" class="navbar-toggler me-4" data-bs-toggle="collapse" data-bs-target="#navbarCollapse">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarCollapse">
            <div class="navbar-nav ms-auto p-4 p-lg-0">
                <a href="index.php" class="nav-item nav-link">Accueil</a>
                <a href="login.php" class="nav-item nav-link">Connexion Utilisateur</a>
            </div>
        </div>
    </nav>

    <!-- En-tête de page -->
    <div class="container-fluid page-header mb-5 p-0" style="background-image: url(img/carousel-bg-2.webp);">
        <div class="container-fluid page-header-inner py-5">
            <div class="container text-center">
                <h1 class="display-3 text-white mb-3 animated slideInDown">Connexion Admin</h1>
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb justify-content-center text-uppercase">
                        <li class="breadcrumb-item"><a href="index.php">Accueil</a></li>
                        <li class="breadcrumb-item text-white active" aria-current="page">Connexion Admin</li>
                    </ol>
                </nav>
            </div>
        </div>
    </div>

    <!-- Formulaire de connexion admin -->
    <section class="container-xxl py-5">
        <div class="container">
            <div class="text-center wow fadeInUp" data-wow-delay="0.1s">
                <h6 class="text-primary text-uppercase">// Connexion Admin //</h6>
                <h1 class="mb-5">Accès Réservé</h1>
            </div>
            <div class="form-container">
                <?php if ($message): ?>
                    <?php echo $message; ?>
                <?php endif; ?>
                <form method="POST">
                    <div class="mb-3">
                        <label for="email" class="form-label">Email Admin</label>
                        <input type="email" class="form-control" id="email" name="email" required>
                    </div>
                    <div class="mb-3">
                        <label for="password" class="form-label">Mot de passe</label>
                        <input type="password" class="form-control" id="password" name="password" required>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">Se Connecter</button>
                </form>
            </div>
        </div>
    </section>

    <!-- Retour en haut -->
    <a href="#" class="btn btn-lg btn-primary btn-lg-square back-to-top" aria-label="Retour en haut">
        <i class="bi bi-arrow-up"></i>
    </a>

    <!-- Scripts -->
    <script src="https://code.jquery.com/jquery-3.4.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/main.js"></script>
</body>
</html>
