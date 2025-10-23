<?php
session_start();
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $pdo = new PDO('mysql:host=localhost;dbname=saah_db', 'root', '', [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
        ]);
        $username = filter_input(INPUT_POST, 'username', FILTER_SANITIZE_STRING);
        $email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
        $password = $_POST['password'] ?? '';
        if ($username && $email && filter_var($email, FILTER_VALIDATE_EMAIL) && $password) {
            if (strlen($password) < 6) {
                throw new Exception('Le mot de passe doit contenir au moins 6 caractères.');
            }
            // Vérifier si l'email ou le nom d'utilisateur existe déjà
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM users WHERE email = ? OR username = ?');
            $stmt->execute([$email, $username]);
            if ($stmt->fetchColumn() > 0) {
                throw new Exception('L\'email ou le nom d\'utilisateur est déjà utilisé.');
            }
            // Générer un SAAH-number unique
            $saah_number = 'SAAH-' . date('Ym') . '-' . str_pad(rand(0, 9999), 4, '0', STR_PAD_LEFT);
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM users WHERE saah_number = ?');
            $stmt->execute([$saah_number]);
            while ($stmt->fetchColumn() > 0) {
                $saah_number = 'SAAH-' . date('Ym') . '-' . str_pad(rand(0, 9999), 4, '0', STR_PAD_LEFT);
                $stmt->execute([$saah_number]);
            }
            // Générer un token de vérification
            $verification_token = bin2hex(random_bytes(32));
            // Hachage du mot de passe
            $passwordHash = password_hash($password, PASSWORD_DEFAULT);
            // Insertion de l'utilisateur avec le token et is_verified à 0
            $stmt = $pdo->prepare('INSERT INTO users (username, email, password, saah_number, verification_token, is_verified) VALUES (?, ?, ?, ?, ?, 0)');
            $stmt->execute([$username, $email, $passwordHash, $saah_number, $verification_token]);

            // Envoyer l'email de vérification
            $verification_link = "http://ton-domaine.com/verify.php?token=$verification_token";
            $subject = "Vérification de votre compte SAAH";
            $message_email = "Bonjour $username,\n\nVeuillez cliquer sur le lien suivant pour vérifier votre compte :\n$verification_link\n\nCordialement,\nL'équipe SAAH";
            $headers = "From: no-reply@saah.com";
            mail($email, $subject, $message_email, $headers);

            $message = '<div class="alert alert-success">Compte créé avec succès ! Un email de vérification vous a été envoyé. Veuillez vérifier votre boîte mail.</div>';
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
    <title>SAAH - Créer un Compte</title>
    <meta content="width=device-width, initial-scale=1.0" name="viewport">
    <meta content="créer compte, inscription, SAAH, voitures d'occasion" name="keywords">
    <meta content="Créez un compte pour publier vos véhicules d'occasion sur SAAH." name="description">
    <link href="img/favicon.ico" rel="icon">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Barlow:wght@600;700&family=Ubuntu:wght@400;500&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.10.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.4.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href="lib/animate/animate.min.css" rel="stylesheet">
    <link href="lib/owlcarousel/assets/owl.carousel.min.css" rel="stylesheet">
    <link href="lib/tempusdominus/css/tempusdominus-bootstrap-4.min.css" rel="stylesheet" />
    <link href="css/bootstrap.min.css" rel="stylesheet">
    <link href="css/style.css" rel="stylesheet">
    <style>
        .form-container {
            max-width: 600px;
            margin: 0 auto;
            padding: 20px;
            background: #f8fafc;
            border-radius: 16px;
            border: 1px solid #eef2f6;
        }
        .form-container .form-control {
            border-radius: 10px;
            border-color: #e5e7eb;
            padding: 10px 12px;
            margin-bottom: 15px;
        }
        .form-container .btn {
            border-radius: 10px;
            padding: 10px 20px;
        }
        .alert {
            border-radius: 10px;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <!-- Spinner Start -->
    <div id="spinner" class="show bg-white position-fixed translate-middle w-100 vh-100 top-50 start-50 d-flex align-items-center justify-content-center">
        <div class="spinner-border text-primary" style="width: 3rem; height: 3rem;" role="status">
            <span class="sr-only">Loading...</span>
        </div>
    </div>
    <!-- Spinner End -->
    <!-- Topbar Start -->
    
    <!-- Topbar End -->
    <!-- Navbar Start -->
    <nav class="navbar navbar-expand-lg bg-white navbar-light shadow sticky-top p-0">
        <a href="index.php" class="navbar-brand d-flex align-items-center px-4 px-lg-5">
            <h2 class="m-0 text-primary">ELECTION PCO</h2>
        </a>
        <button type="button" class="navbar-toggler me-4" data-bs-toggle="collapse" data-bs-target="#navbarCollapse">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarCollapse">
            <div class="navbar-nav ms-auto p-4 p-lg-0">
                <a href="index.php" class="nav-item nav-link">Accueil</a>
                
                <a href="register.php" class="nav-item nav-link active">S'inscrire</a>
                <a href="login.php" class="nav-item nav-link">Connexion</a>
            </div>
        </div>
    </nav>
    <!-- Navbar End -->
    <!-- Page Header Start -->
    <div class="container-fluid page-header mb-5 p-0" style="background-image: url(img/carousel-bg-2.webp);">
        <div class="container-fluid page-header-inner py-5">
            <div class="container text-center">
                <h1 class="display-3 text-white mb-3 animated slideInDown">Créer un Compte</h1>
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb justify-content-center text-uppercase">
                        <li class="breadcrumb-item"><a href="index.php">Accueil</a></li>
                        <li class="breadcrumb-item text-white active" aria-current="page">S'inscrire</li>
                    </ol>
                </nav>
            </div>
        </div>
    </div>
    <!-- Page Header End -->
    <!-- Register Form Start -->
    <section class="container-xxl py-5">
        <div class="container">
            <div class="text-center wow fadeInUp" data-wow-delay="0.1s">
                <h6 class="text-primary text-uppercase">// Créer un Compte //</h6>
                <h1 class="mb-5">Inscription</h1>
            </div>
            <div class="form-container">
                <?php if ($message): ?>
                    <?php echo $message; ?>
                <?php endif; ?>
                <form method="POST">
                    <div class="mb-3">
                        <label for="username" class="form-label">Nom d'utilisateur</label>
                        <input type="text" class="form-control" id="username" name="username" required>
                    </div>
                    <div class="mb-3">
                        <label for="email" class="form-label">Email</label>
                        <input type="email" class="form-control" id="email" name="email" required>
                    </div>
                    <div class="mb-3">
                        <label for="password" class="form-label">Mot de passe</label>
                        <input type="password" class="form-control" id="password" name="password" required>
                    </div>
                    <button type="submit" class="btn btn-primary">S'inscrire</button>
                    <p class="mt-3">Vous avez déjà un compte ? <a href="login.php">Connectez-vous</a></p>
                </form>
            </div>
        </div>
    </section>
    <!-- Register Form End -->
    <!-- Back to Top -->
    <a href="#" class="btn btn-lg btn-primary btn-lg-square back-to-top" aria-label="Retour en haut"><i class="bi bi-arrow-up"></i></a>
    <!-- JavaScript Libraries -->
    <script src="https://code.jquery.com/jquery-3.4.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="lib/wow/wow.min.js"></script>
    <script src="lib/easing/easing.min.js"></script>
    <script src="lib/waypoints/waypoints.min.js"></script>
    <script src="lib/counterup/counterup.min.js"></script>
    <script src="lib/owlcarousel/owl.carousel.min.js"></script>
    <script src="lib/tempusdominus/js/moment.min.js"></script>
    <script src="lib/tempusdominus/js/moment-timezone.min.js"></script>
    <script src="lib/tempusdominus/js/tempusdominus-bootstrap-4.min.js"></script>
    <script src="js/main.js"></script>
</body>
</html>
