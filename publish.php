<?php
declare(strict_types=1);

/**
 * Publish vote page (modernized)
 * - Security: strict types, secure session cookies, headers (XFO, XCTO, Referrer-Policy, Permissions-Policy, CSP)
 * - Backend: CSRF, input validation, transaction with row lock, flash messages (PRG), env-based config
 * - UX/UI: modern card radios, confirmation modal, accessibility, responsive, user avatar, already-voted state
 * - Results: per-candidate total votes and percentage with progress bars
 * - Live refresh: AJAX endpoint + polling to update results without reloading
 */

// Secure session cookie settings
$secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
$sessionCookieParams = [
    'lifetime' => 0,
    'path'     => '/',
    'domain'   => '',
    'secure'   => $secure,
    'httponly' => true,
    'samesite' => 'Lax',
];
if (PHP_VERSION_ID >= 70300) {
    session_set_cookie_params($sessionCookieParams);
}
session_start();

// Security headers (tune CSP per your assets)
header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer-when-downgrade');
header('Permissions-Policy: geolocation=(), camera=(), microphone=()');
header("Content-Security-Policy: default-src 'self' https: data:; img-src 'self' https: data:; style-src 'self' 'unsafe-inline' https:; script-src 'self' 'unsafe-inline' https:; font-src 'self' https: data:; connect-src 'self' https:;");

// Error reporting (controlled by APP_DEBUG env)
$debug = filter_var(getenv('APP_DEBUG') ?: '0', FILTER_VALIDATE_BOOL);
ini_set('display_errors', $debug ? '1' : '0');
ini_set('display_startup_errors', $debug ? '1' : '0');
error_reporting($debug ? E_ALL : (E_ALL & ~E_NOTICE));

// Auth guard
if (!isset($_SESSION['user_id']) || empty($_SESSION['user_id'])) {
    error_log("Utilisateur non authentifié. Redirection vers /saa/login.php");
    header('Location: /saa/login.php');
    exit;
}

// Simple flash system (PRG)
function set_flash(string $type, string $text): void {
    $_SESSION['flash'] = ['type' => $type, 'text' => $text];
}
function get_flash(): ?array {
    if (!empty($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $f;
    }
    return null;
}

// CSRF token (per-session)
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// User context
$userId      = (int)$_SESSION['user_id'];
$username    = (string)($_SESSION['username'] ?? 'Utilisateur');
$saahNumber  = (string)($_SESSION['saah_number'] ?? '');
$gravatarMd5 = md5(strtolower(trim($username)));

// Candidates configuration (could be moved to DB later)
$candidates = [
    1 => [
        'name'    => 'YOUGONE DAVID',
        'tagline' => "PCO-ELEC: Fais entendre ton choix.",
        'img'     => 'img/candidat1.jpeg',
    ],
    2 => [
        'name'    => 'BOCO LOIC',
        'tagline' => "PCO-ELEC: Avec lui, ce n'est pas dagbachis.",
        'img'     => 'img/candidat2.jpeg',
    ],
    3 => [
        'name'    => 'GRACE TOGLAN',
        'tagline' => "PCO-ELEC: Je me présente aux élections.",
        'img'     => 'img/candidat3.jpeg',
    ],
];
$allowedCandidates = array_keys($candidates);

// DB helper
function get_pdo(): PDO {
    $dbHost  = getenv('DB_HOST') ?: 'localhost';
    $dbName  = getenv('DB_NAME') ?: 'saah_db';
    $dbUser  = getenv('DB_USER') ?: 'root';
    $dbPass  = getenv('DB_PASS') ?: '';
    $charset = 'utf8mb4';

    $dsn = "mysql:host={$dbHost};dbname={$dbName};charset={$charset}";
    return new PDO($dsn, $dbUser, $dbPass, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
}

// Handle POST (PRG)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postedToken = $_POST['csrf_token'] ?? '';
    if (!is_string($postedToken) || !hash_equals($_SESSION['csrf_token'], $postedToken)) {
        set_flash('danger', "La session a expiré ou une anomalie de sécurité a été détectée. Veuillez réessayer.");
    } else {
        $candidateId = filter_input(INPUT_POST, 'candidate', FILTER_VALIDATE_INT);
        if (!$candidateId || !in_array($candidateId, $allowedCandidates, true)) {
            set_flash('warning', "Veuillez sélectionner un candidat valide.");
        } else {
            try {
                $pdo = get_pdo();
                $pdo->beginTransaction();

                // Lock row for this user's vote (requires InnoDB)
                $sel = $pdo->prepare('SELECT id FROM votes WHERE user_id = ? FOR UPDATE');
                $sel->execute([$userId]);
                if ($sel->fetch()) {
                    $pdo->rollBack();
                    set_flash('warning', "Vous avez déjà voté. Merci de votre participation.");
                } else {
                    // Insert the vote
                    $ins = $pdo->prepare('INSERT INTO votes (user_id, candidate_id) VALUES (?, ?)');
                    $ins->execute([$userId, $candidateId]);
                    $pdo->commit();
                    set_flash('success', "Votre vote a été enregistré avec succès !");
                }
            } catch (Throwable $e) {
                if (isset($pdo) && $pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                error_log('Erreur lors de l\'enregistrement du vote: ' . $e->getMessage());
                set_flash('danger', "Une erreur inattendue est survenue. Veuillez réessayer plus tard.");
            }
        }
    }
    // Redirect for PRG to avoid duplicate submissions
    header('Location: ' . strtok($_SERVER['REQUEST_URI'], '?'));
    exit;
}

// Page state (GET)
$flash        = get_flash();
$message      = $flash['text'] ?? '';
$messageType  = $flash['type'] ?? 'info';
$hasVoted     = false;
$votedForId   = null;

// Detect if user has already voted to disable form
try {
    $pdo = get_pdo();
    $stmt = $pdo->prepare('SELECT candidate_id FROM votes WHERE user_id = ?');
    $stmt->execute([$userId]);
    $existing = $stmt->fetchColumn();
    if ($existing !== false) {
        $hasVoted   = true;
        $votedForId = (int)$existing;
    }
} catch (Throwable $e) {
    error_log('Lecture du statut de vote échouée: ' . $e->getMessage());
}

// Tally results: total votes and per-candidate counts/percentages (only for allowed candidates)
$totalVotes = 0;
$tally = [];
try {
    $pdo = $pdo ?? get_pdo();
    $counts = array_fill_keys($allowedCandidates, 0);
    $q = $pdo->query('SELECT candidate_id, COUNT(*) AS cnt FROM votes GROUP BY candidate_id');
    foreach ($q as $row) {
        $cid = (int)$row['candidate_id'];
        if (isset($counts[$cid])) {
            $counts[$cid] = (int)$row['cnt'];
        }
    }
    $totalVotes = array_sum($counts);

    foreach ($allowedCandidates as $cid) {
        $cnt = $counts[$cid];
        $pct = $totalVotes > 0 ? round(($cnt / $totalVotes) * 100, 1) : 0.0;
        $tally[$cid] = [
            'count'       => $cnt,
            'percent'     => $pct,
            'percent_str' => number_format($pct, ($pct > 0 && fmod($pct, 1.0) !== 0.0) ? 1 : 0, ',', ''), // "45,3" or "45"
        ];
    }
} catch (Throwable $e) {
    error_log('Erreur lors du calcul des résultats: ' . $e->getMessage());
    foreach ($allowedCandidates as $cid) {
        $tally[$cid] = ['count' => 0, 'percent' => 0.0, 'percent_str' => '0'];
    }
}

// AJAX endpoint for live refresh
if (isset($_GET['ajax']) && $_GET['ajax'] === '1') {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate');
    $response = [
        'updated_at' => date('c'),
        'total'      => $totalVotes,
        'tally'      => $tally,          // map: cid => {count, percent, percent_str}
        'hasVoted'   => $hasVoted,
        'votedForId' => $votedForId,
    ];
    echo json_encode($response);
    exit;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>Vote</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="keywords" content="vote, élection, candidat, choix, vote en ligne">
    <meta name="description" content="Participez au vote en ligne pour élire votre candidat préféré.">
    <meta name="theme-color" content="#0d6efd">

    <link href="img/favicon.ico" rel="icon">

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com" crossorigin>
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Barlow:wght@600;700&family=Ubuntu:wght@400;500&display=swap" rel="stylesheet">

    <!-- Icons -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

    <!-- Libraries -->
    <link href="lib/animate/animate.min.css" rel="stylesheet">
    <link href="lib/owlcarousel/assets/owl.carousel.min.css" rel="stylesheet">
    <link href="lib/tempusdominus/css/tempusdominus-bootstrap-4.min.css" rel="stylesheet" />

    <!-- Bootstrap -->
    <link href="css/bootstrap.min.css" rel="stylesheet">

    <!-- Custom -->
    <link href="css/style.css" rel="stylesheet">

    <style>
        :root {
            --card-radius: 16px;
            --border-soft: #e8eef6;
            --text-dark: #0f172a;
            --text-muted: #64748b;
            --brand: #0d6efd;
            --brand-soft: rgba(13,110,253,0.12);
            --bg: #f6f9fc;
            --glass: rgba(255,255,255,0.65);
            --shadow: 0 10px 30px rgba(2,8,20,0.06);
            --shadow-lg: 0 18px 44px rgba(13,110,253,0.18);
        }

        html, body { height: 100%; }
        body {
            background: radial-gradient(1200px 800px at 10% -10%, #e8f0ff 0, rgba(232,240,255,0) 60%),
                        radial-gradient(1200px 800px at 110% 20%, #e6fff4 0, rgba(230,255,244,0) 60%),
                        var(--bg);
        }

        .form-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 32px;
            background: var(--glass);
            backdrop-filter: saturate(1.2) blur(8px);
            -webkit-backdrop-filter: saturate(1.2) blur(8px);
            border-radius: var(--card-radius);
            border: 1px solid var(--border-soft);
            box-shadow: var(--shadow);
        }

        .user-avatar, .user-avatar-large { object-fit: cover; border-radius: 50%; }
        .user-avatar { width: 30px; height: 30px; }
        .user-avatar-large {
            width: 90px; height: 90px; border: 3px solid #fff;
            box-shadow: 0 8px 24px rgba(2, 8, 20, 0.12);
        }

        .saah-badge {
            background-color: var(--brand);
            color: #fff;
            padding: 2px 8px;
            border-radius: 999px;
            font-size: 0.78rem;
            margin-left: 8px;
        }

        /* Radio-card layout */
        .candidate { position: relative; }
        .candidate input.candidate-radio { position: absolute; opacity: 0; pointer-events: none; }
        .candidate-card {
            background: #fff;
            border-radius: var(--card-radius);
            border: 1px solid var(--border-soft);
            padding: 18px;
            transition: transform 0.25s ease, box-shadow 0.25s ease, border-color 0.25s ease;
            height: 100%;
            display: flex;
            flex-direction: column;
            cursor: pointer;
            box-shadow: 0 6px 16px rgba(2, 8, 20, 0.06);
        }
        .candidate-card:hover { transform: translateY(-4px); box-shadow: 0 14px 34px rgba(2, 8, 20, 0.12); }
        .candidate-card .img-wrap {
            position: relative; width: 100%; height: 260px; border-radius: 12px;
            overflow: hidden; margin-bottom: 16px; background: #f1f5f9;
        }
        .candidate-card .img-wrap img {
            width: 100%; height: 100%; object-fit: cover; display: block;
            transform: scale(1.02); transition: transform 0.35s ease;
        }
        .candidate-card:hover .img-wrap img { transform: scale(1.06); }
        .candidate-card h4 { font-size: 1.2rem; margin: 6px 0 6px; color: var(--text-dark); font-weight: 700; letter-spacing: 0.2px; }
        .candidate-card p { font-size: 0.98rem; color: var(--text-muted); margin-bottom: 0; }
        .candidate .select-indicator {
            margin-top: auto; display: flex; align-items: center; gap: 8px;
            padding-top: 14px; color: var(--text-muted); font-weight: 600;
        }
        .select-bullet {
            width: 22px; height: 22px; border-radius: 50%; border: 2px solid #cbd5e1;
            display: inline-flex; align-items: center; justify-content: center;
            transition: all 0.25s ease; background: #fff;
        }
        .select-bullet i { opacity: 0; color: #fff; font-size: 12px; transition: opacity 0.2s ease; }

        /* Selected state */
        .candidate input.candidate-radio:checked + label.candidate-card { border-color: var(--brand); box-shadow: var(--shadow-lg); }
        .candidate input.candidate-radio:checked + label.candidate-card .select-bullet { background: var(--brand); border-color: var(--brand); }
        .candidate input.candidate-radio:checked + label.candidate-card .select-bullet i { opacity: 1; }
        .candidate input.candidate-radio:focus + label.candidate-card { outline: 3px solid var(--brand-soft); outline-offset: 2px; }
        .candidate input.candidate-radio:disabled + label.candidate-card { opacity: 0.75; cursor: not-allowed; }

        .alert {
            border-radius: 12px; padding: 14px 18px; font-size: 1rem; border: 1px solid var(--border-soft);
        }

        .submit-area .btn { border-radius: 12px; padding: 14px 28px; font-weight: 700; font-size: 1.05rem; }

        .page-header { background-position: center; background-size: cover; background-repeat: no-repeat; }

        /* Progress styling */
        .progress { background-color: #e9eef5; border-radius: 999px; overflow: hidden; }
        .progress .progress-bar { transition: width .6s ease; }

        @media (max-width: 768px) {
            .candidate-card .img-wrap { height: 210px; }
        }
    </style>
</head>
<body>
    <!-- Spinner Start -->
    <div id="spinner" class="show bg-white position-fixed translate-middle w-100 vh-100 top-50 start-50 d-flex align-items-center justify-content-center" aria-hidden="true">
        <div class="spinner-border text-primary" style="width: 3rem; height: 3rem;" role="status" aria-label="Chargement">
            <span class="visually-hidden">Chargement...</span>
        </div>
    </div>
    <!-- Spinner End -->

    <!-- Topbar Start -->
    <div class="container-fluid bg-light p-0">
        <div class="row gx-0 d-none d-lg-flex">
            <div class="col-lg-7 px-5 text-start">
                <div class="h-100 d-inline-flex align-items-center py-3 me-4">
                    <small class="fa fa-map-marker-alt text-primary me-2"></small>
                    <small>BOUAKÉ, CÔTE D'IVOIRE</small>
                </div>
                <div class="h-100 d-inline-flex align-items-center py-3">
                    <small class="far fa-clock text-primary me-2"></small>
                    <small>Ouvert: 08:00 - 18:00</small>
                </div>
            </div>
            <div class="col-lg-5 px-5 text-end">
                <div class="h-100 d-inline-flex align-items-center py-3 me-4">
                    <small class="fa fa-phone-alt text-primary me-2"></small>
                    <small>Insta: arol_dejesus</small>
                </div>
                <div class="h-100 d-inline-flex align-items-center">
                    <a class="btn btn-sm-square bg-white text-primary me-1" href="#" aria-label="Facebook"><i class="fab fa-facebook-f"></i></a>
                    <a class="btn btn-sm-square bg-white text-primary me-1" href="#" aria-label="Twitter"><i class="fab fa-twitter"></i></a>
                    <a class="btn btn-sm-square bg-white text-primary me-1" href="#" aria-label="LinkedIn"><i class="fab fa-linkedin-in"></i></a>
                    <a class="btn btn-sm-square bg-white text-primary me-0" href="#" aria-label="Instagram"><i class="fab fa-instagram"></i></a>
                </div>
            </div>
        </div>
    </div>
    <!-- Topbar End -->

    <!-- Navbar Start -->
    <nav class="navbar navbar-expand-lg bg-white navbar-light shadow sticky-top p-0">
        <a href="index.html" class="navbar-brand d-flex align-items-center px-4 px-lg-5">
            <h2 class="m-0 text-primary">ELECTION PCO</h2>
        </a>
        <button type="button" class="navbar-toggler me-4" data-bs-toggle="collapse" data-bs-target="#navbarCollapse" aria-label="Basculer la navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarCollapse">
            <div class="navbar-nav ms-auto p-4 p-lg-0 align-items-lg-center">
                <a href="index.html" class="nav-item nav-link">Accueil</a>
                
                <a href="vote.php" class="nav-item nav-link active">Vote</a>
               
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle d-flex align-items-center" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <img src="https://www.gravatar.com/avatar/<?php echo htmlspecialchars($gravatarMd5); ?>?d=mp&s=30" alt="Avatar" class="user-avatar me-2">
                        <span class="me-2"><?php echo htmlspecialchars($username); ?></span>
                        <?php if ($saahNumber !== ''): ?>
                            <span class="saah-badge"><?php echo htmlspecialchars($saahNumber); ?></span>
                        <?php endif; ?>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="navbarDropdown">
                        <li><a class="dropdown-item" href="my_votes.php">Mes Votes</a></li>
                        <li><a class="dropdown-item" href="logout.php">Déconnexion</a></li>
                    </ul>
                </li>
            </div>
        </div>
    </nav>
    <!-- Navbar End -->

    <!-- Page Header Start -->
    <div class="container-fluid page-header mb-5 p-0" style="background-image: url(img/carousel-bg-2.webp);">
        <div class="container-fluid page-header-inner py-5" style="background: linear-gradient(180deg, rgba(0,0,0,0.45), rgba(0,0,0,0.25));">
            <div class="container text-center">
                <h1 class="display-5 text-white mb-3 animated slideInDown">Votez pour votre candidat</h1>
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb justify-content-center text-uppercase">
                        <li class="breadcrumb-item"><a href="index.html">Accueil</a></li>
                        <li class="breadcrumb-item text-white active" aria-current="page">Vote</li>
                    </ol>
                </nav>
            </div>
        </div>
    </div>
    <!-- Page Header End -->

    <!-- Vote Form Start -->
    <section class="container-xxl py-5">
        <div class="container">
            <div class="text-center wow fadeInUp" data-wow-delay="0.1s">
                <h6 class="text-primary text-uppercase">// Vote en Ligne //</h6>
                <h1 class="mb-4">Choisissez votre candidat préféré</h1>
                <div class="text-center mb-4">
                    <img src="https://www.gravatar.com/avatar/<?php echo htmlspecialchars($gravatarMd5); ?>?d=mp&s=90" alt="Avatar utilisateur" class="user-avatar-large">
                    <h4 class="mt-3 mb-0"><?php echo htmlspecialchars($username); ?></h4>
                    <?php if ($saahNumber !== ''): ?>
                        <p class="text-muted mb-0"><?php echo htmlspecialchars($saahNumber); ?></p>
                    <?php endif; ?>
                </div>
            </div>

            <div class="form-container">
                <div aria-live="polite" aria-atomic="true">
                    <?php if (!empty($message)): ?>
                        <div class="alert alert-<?php echo htmlspecialchars($messageType); ?> d-flex align-items-center mb-4" role="alert">
                            <?php if ($messageType === 'success'): ?>
                                <i class="bi bi-check-circle-fill me-2"></i>
                            <?php elseif ($messageType === 'warning'): ?>
                                <i class="bi bi-exclamation-triangle-fill me-2"></i>
                            <?php elseif ($messageType === 'danger'): ?>
                                <i class="bi bi-x-circle-fill me-2"></i>
                            <?php else: ?>
                                <i class="bi bi-info-circle-fill me-2"></i>
                            <?php endif; ?>
                            <div>
                                <?php echo htmlspecialchars($message); ?>
                                <?php if ($messageType === 'success'): ?>
                                    <a href="index.html" class="ms-2">Retour à l'accueil</a>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Résumé total des votes -->
                <div class="d-flex justify-content-end mb-3">
                    <span class="badge rounded-pill text-bg-light" id="total-votes-badge">
                        Total: <?php echo number_format($totalVotes, 0, ',', ' '); ?> vote<?php echo ($totalVotes > 1) ? 's' : ''; ?>
                    </span>
                </div>

                <form method="POST" id="vote-form" novalidate>
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">

                    <fieldset>
                        <legend class="visually-hidden">Sélection du candidat</legend>
                        <div class="row g-4">
                            <?php foreach ($candidates as $id => $data): ?>
                                <?php
                                    $cid = (int)$id;
                                    $count = $tally[$cid]['count'] ?? 0;
                                    $percent = $tally[$cid]['percent'] ?? 0.0;
                                    $percentStr = $tally[$cid]['percent_str'] ?? '0';
                                ?>
                                <div class="col-md-4">
                                    <div class="candidate">
                                        <input
                                            class="candidate-radio"
                                            type="radio"
                                            name="candidate"
                                            id="candidate<?php echo $cid; ?>"
                                            value="<?php echo $cid; ?>"
                                            <?php echo $hasVoted ? 'disabled' : ''; ?>
                                            <?php echo ($hasVoted && $votedForId === $cid) ? 'checked' : ''; ?>
                                            required
                                        >
                                        <label class="candidate-card" for="candidate<?php echo $cid; ?>" aria-describedby="candidate<?php echo $cid; ?>-desc">
                                            <div class="img-wrap">
                                                <img src="<?php echo htmlspecialchars($data['img']); ?>" alt="Photo du candidat: <?php echo htmlspecialchars($data['name']); ?>">
                                            </div>
                                            <h4><?php echo htmlspecialchars($data['name']); ?></h4>
                                            <p id="candidate<?php echo $cid; ?>-desc"><?php echo htmlspecialchars($data['tagline']); ?></p>

                                            <!-- Résultats: nombre de votes et pourcentage -->
                                            <div class="mt-3">
                                                <div class="d-flex justify-content-between small text-muted mb-1">
                                                    <span class="candidate-count" data-for="<?php echo $cid; ?>"><?php echo number_format($count, 0, ',', ' '); ?> vote<?php echo ($count > 1) ? 's' : ''; ?></span>
                                                    <span class="candidate-percent" data-for="<?php echo $cid; ?>"><?php echo htmlspecialchars($percentStr); ?>%</span>
                                                </div>
                                                <div class="progress" role="progressbar" aria-valuenow="<?php echo htmlspecialchars((string)$percent); ?>" aria-valuemin="0" aria-valuemax="100" style="height: 8px;">
                                                    <div class="progress-bar bg-primary candidate-bar" data-for="<?php echo $cid; ?>" style="width: <?php echo htmlspecialchars((string)$percent); ?>%;"></div>
                                                </div>
                                            </div>

                                            <div class="select-indicator">
                                                <span class="select-bullet"><i class="bi bi-check"></i></span>
                                                <span class="select-label" data-for="<?php echo $cid; ?>"><?php echo $hasVoted ? 'Votre vote' : 'Sélectionner'; ?></span>
                                            </div>
                                        </label>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </fieldset>

                    <div class="submit-area mt-4 text-center">
                        <?php if ($hasVoted && $votedForId !== null): ?>
                            <div class="alert alert-info d-inline-flex align-items-center me-2" role="status">
                                <i class="bi bi-shield-check me-2"></i>
                                <span>Vous avez déjà voté pour "<?php echo htmlspecialchars($candidates[$votedForId]['name'] ?? ''); ?>"</span>
                            </div>
                            <a href="my_votes.php" class="btn btn-outline-primary">Voir mes votes</a>
                        <?php else: ?>
                            <button type="submit" class="btn btn-primary" id="submit-btn">
                                <span class="btn-text">Valider mon vote</span>
                                <span class="spinner-border spinner-border-sm ms-2 d-none" role="status" aria-hidden="true"></span>
                            </button>
                            <p class="text-muted mt-2 mb-0" style="font-size: 0.9rem;">Un seul vote est autorisé par utilisateur. Votre choix est définitif.</p>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>
    </section>
    <!-- Vote Form End -->

    <!-- Confirmation Modal -->
    <div class="modal fade" id="confirmModal" tabindex="-1" aria-labelledby="confirmModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content rounded-4">
                <div class="modal-header">
                    <h5 class="modal-title" id="confirmModalLabel">Confirmer votre vote</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
                </div>
                <div class="modal-body">
                    Vous êtes sur le point de voter pour: <strong id="confirmCandidateName"></strong>.
                    Êtes-vous sûr de votre choix ? Cette action est définitive.
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="button" class="btn btn-primary" id="confirmVoteBtn">
                        <span>Confirmer et voter</span>
                        <span class="spinner-border spinner-border-sm ms-2 d-none" role="status" aria-hidden="true"></span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Back to Top -->
    <a href="#" class="btn btn-lg btn-primary btn-lg-square back-to-top" aria-label="Retour en haut"><i class="bi bi-arrow-up"></i></a>

    <!-- JavaScript Libraries -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js" integrity="sha256-/JqT3SQfawRcv/BIHPThkBvs0OEvtFFmqPF/lYI/Cxo=" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="lib/wow/wow.min.js"></script>
    <script src="lib/easing/easing.min.js"></script>
    <script src="lib/waypoints/waypoints.min.js"></script>
    <script src="lib/counterup/counterup.min.js"></script>
    <script src="lib/owlcarousel/owl.carousel.min.js"></script>
    <script src="lib/tempusdominus/js/moment.min.js"></script>
    <script src="lib/tempusdominus/js/moment-timezone.min.js"></script>
    <script src="lib/tempusdominus/js/tempusdominus-bootstrap-4.min.js"></script>
    <script src="js/main.js"></script>

    <script>
        // Hide initial spinner
        window.addEventListener('load', function() {
            const spinner = document.getElementById('spinner');
            if (spinner) spinner.classList.remove('show');
        });

        // Confirmation modal logic
        (function () {
            const form = document.getElementById('vote-form');
            const submitBtn = document.getElementById('submit-btn');
            const confirmModalEl = document.getElementById('confirmModal');
            const confirmModal = confirmModalEl ? new bootstrap.Modal(confirmModalEl) : null;
            const confirmNameEl = document.getElementById('confirmCandidateName');
            const confirmVoteBtn = document.getElementById('confirmVoteBtn');

            if (!form || !submitBtn || !confirmModal) return;

            function getSelectedCandidate() {
                const input = form.querySelector('input[name="candidate"]:checked');
                if (!input) return null;
                const label = form.querySelector('label[for="' + input.id + '"]');
                const nameEl = label ? label.querySelector('h4') : null;
                return { id: input.value, name: nameEl ? nameEl.textContent.trim() : 'Candidat sélectionné' };
            }

            form.addEventListener('submit', function (e) {
                if (submitBtn.hasAttribute('disabled')) return;
                const selected = getSelectedCandidate();
                if (!selected) return; // browser will show validation
                e.preventDefault();
                if (confirmNameEl) confirmNameEl.textContent = selected.name;
                confirmModal.show();
            });

            confirmVoteBtn && confirmVoteBtn.addEventListener('click', function () {
                confirmVoteBtn.disabled = true;
                const spinner = confirmVoteBtn.querySelector('.spinner-border');
                if (spinner) spinner.classList.remove('d-none');

                submitBtn.disabled = true;
                submitBtn.querySelector('.btn-text').textContent = 'Envoi...';
                submitBtn.querySelector('.spinner-border').classList.remove('d-none');

                form.submit();
            });
        })();

        // Live results refresh (AJAX polling)
        (function () {
            const endpoint = window.location.pathname + '?ajax=1';
            const pollIntervalMs = 5000; // 5s
            const formContainer = document.querySelector('.form-container');
            let timer = null;

            function formatNumber(n) {
                return new Intl.NumberFormat('fr-FR').format(n);
            }
            function pluralizeVotes(n) {
                return n > 1 ? 'votes' : 'vote';
            }

            function updateFromData(data) {
                if (!data || typeof data !== 'object') return;

                // Update total badge
                const totalBadge = document.getElementById('total-votes-badge');
                if (totalBadge && typeof data.total === 'number') {
                    totalBadge.textContent = 'Total: ' + formatNumber(data.total) + ' ' + pluralizeVotes(data.total);
                }

                // Update per-candidate stats
                if (data.tally && typeof data.tally === 'object') {
                    Object.keys(data.tally).forEach(function (cid) {
                        const info = data.tally[cid];
                        const label = document.querySelector('label[for="candidate' + cid + '"]');
                        if (!label || !info) return;

                        // Count text
                        const countEl = label.querySelector('.candidate-count[data-for="' + cid + '"]');
                        if (countEl && typeof info.count === 'number') {
                            countEl.textContent = formatNumber(info.count) + ' ' + pluralizeVotes(info.count);
                        }

                        // Percent text
                        const percentEl = label.querySelector('.candidate-percent[data-for="' + cid + '"]');
                        if (percentEl && (typeof info.percent_str === 'string' || typeof info.percent === 'number')) {
                            const pctStr = (typeof info.percent_str === 'string') ? info.percent_str : (Number.isInteger(info.percent) ? info.percent.toFixed(0) : info.percent.toFixed(1)).replace('.', ',');
                            percentEl.textContent = pctStr + '%';
                        }

                        // Progress bar
                        const barEl = label.querySelector('.candidate-bar[data-for="' + cid + '"]');
                        if (barEl && typeof info.percent === 'number') {
                            barEl.style.width = info.percent + '%';
                            const progress = barEl.closest('.progress');
                            if (progress) progress.setAttribute('aria-valuenow', String(info.percent));
                        }
                    });
                }

                // If user has voted (e.g., from another tab), reflect it in UI
                if (data.hasVoted) {
                    const radios = document.querySelectorAll('.candidate-radio');
                    radios.forEach(r => { r.disabled = true; });
                    if (data.votedForId) {
                        const chosen = document.getElementById('candidate' + data.votedForId);
                        if (chosen) chosen.checked = true;
                        // Update labels "Votre vote"
                        document.querySelectorAll('.select-label').forEach(el => {
                            if (el.getAttribute('data-for') === String(data.votedForId)) {
                                el.textContent = 'Votre vote';
                            } else {
                                el.textContent = 'Sélectionner';
                            }
                        });
                        // Optionally disable submit button and show info
                        const submitBtn = document.getElementById('submit-btn');
                        if (submitBtn) submitBtn.disabled = true;
                    }
                }
            }

            async function poll() {
                try {
                    const res = await fetch(endpoint, { cache: 'no-store' });
                    if (!res.ok) return;
                    const json = await res.json();
                    updateFromData(json);
                } catch (e) {
                    // Silently ignore transient errors
                }
            }

            function start() {
                stop();
                poll();
                timer = setInterval(poll, pollIntervalMs);
            }
            function stop() {
                if (timer) clearInterval(timer);
                timer = null;
            }

            // Start polling as soon as DOM is ready
            if (formContainer) start();
            // Optional: stop polling when page is hidden to save bandwidth
            document.addEventListener('visibilitychange', () => {
                if (document.hidden) stop(); else start();
            });
        })();
    </script>
</body>
</html>