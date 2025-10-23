<?php
declare(strict_types=1);
/**
 * Results page (modernized++)
 * - Summary cards with counts and percentages
 * - Chart.js with type toggle (bar/pie)
 * - Auto-refresh with "Last updated" and leader ribbon updates (JSON endpoint: ?format=json)
 * - CSV export:
 *      - Per candidate: ?export=csv&candidate={id}
 *      - All votes:     ?export=csv&scope=all
 *      - Summary:       ?export=csv&scope=summary
 * - Accordion with searchable voter lists per candidate (joins users if available)
 *
 * Assumptions:
 * - votes(id PK, user_id, candidate_id, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP)
 * - Optional users(id, username, saah_number, email)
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
// Vérification que l'utilisateur est un admin
if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) {
    header('Location: /saa/login_admin.php');
    exit;
}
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
// User context (for avatar/name in navbar)
$username    = (string)($_SESSION['admin_username'] ?? 'Administrateur');
$gravatarMd5 = md5(strtolower(trim($username)));
// Candidates configuration (sync with vote page; consider moving to DB later)
$candidates = [
    1 => [
        'name'    => 'YOUGONE DAVID',
        'tagline' => "PCO: Ne laisse pas les autres décider à ta place. Fais entendre ton choix, passe à l'action.",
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
/**
 * Compute vote counts per candidate.
 * Returns array [$counts, $totalVotes] where $counts is map candidate_id => count
 */
function compute_counts(PDO $pdo, array $allowed): array {
    $counts = array_fill_keys($allowed, 0);
    try {
        $q = $pdo->query('SELECT candidate_id, COUNT(*) AS cnt FROM votes GROUP BY candidate_id');
        foreach ($q as $row) {
            $cid = (int)$row['candidate_id'];
            if (isset($counts[$cid])) {
                $counts[$cid] = (int)$row['cnt'];
            }
        }
    } catch (Throwable $e) {
        error_log('Erreur de décompte: ' . $e->getMessage());
    }
    $total = array_sum($counts);
    return [$counts, $total];
}
/**
 * Load voters grouped by candidate (tries to join users, falls back gracefully)
 * Returns map candidate_id => list of voters
 */
function load_voters(PDO $pdo, array $allowed): array {
    $votersByCandidate = array_fill_keys($allowed, []);
    if (empty($allowed)) return $votersByCandidate;
    $inPlaceholders = implode(',', array_fill(0, count($allowed), '?'));
    try {
        $sql = "
            SELECT v.candidate_id, v.user_id, v.created_at,
                   u.username AS u_username, u.saah_number AS u_saah, u.email AS u_email
            FROM votes v
            LEFT JOIN users u ON u.id = v.user_id
            WHERE v.candidate_id IN ($inPlaceholders)
            ORDER BY v.candidate_id ASC, v.created_at DESC
        ";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($allowed);
        while ($r = $stmt->fetch()) {
            $cid = (int)$r['candidate_id'];
            if (!isset($votersByCandidate[$cid])) continue;
            $votersByCandidate[$cid][] = [
                'user_id'     => (int)($r['user_id'] ?? 0),
                'username'    => $r['u_username'] ?? null,
                'saah_number' => $r['u_saah'] ?? null,
                'email'       => $r['u_email'] ?? null,
                'created_at'  => $r['created_at'] ?? null,
            ];
        }
    } catch (Throwable $e) {
        error_log('Join users échoué, fallback: ' . $e->getMessage());
        try {
            $sql2 = "
                SELECT v.candidate_id, v.user_id, v.created_at
                FROM votes v
                WHERE v.candidate_id IN ($inPlaceholders)
                ORDER BY v.candidate_id ASC, v.created_at DESC
            ";
            $stmt2 = $pdo->prepare($sql2);
            $stmt2->execute($allowed);
            while ($r = $stmt2->fetch()) {
                $cid = (int)$r['candidate_id'];
                if (!isset($votersByCandidate[$cid])) continue;
                $votersByCandidate[$cid][] = [
                    'user_id'     => (int)($r['user_id'] ?? 0),
                    'username'    => null,
                    'saah_number' => null,
                    'email'       => null,
                    'created_at'  => $r['created_at'] ?? null,
                ];
            }
        } catch (Throwable $e2) {
            error_log('Fallback votes query failed: ' . $e2->getMessage());
        }
    }
    return $votersByCandidate;
}
/**
 * Export helpers (CSV)
 */
function csv_headers(string $filename): void {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: no-store, no-cache, must-revalidate');
    header('Pragma: no-cache');
}
function export_csv_candidate(int $candidateId, array $candidates, array $voters): void {
    $name = $candidates[$candidateId]['name'] ?? ('candidat_' . $candidateId);
    $filename = 'votes_' . preg_replace('/\s+/', '_', strtolower($name)) . '_' . date('Ymd_His') . '.csv';
    csv_headers($filename);
    $out = fopen('php://output', 'w');
    fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF)); // BOM
    fputcsv($out, ['Candidate ID', 'Candidate', 'User ID', 'Username', 'SAAH', 'Email', 'Voted At']);
    foreach ($voters as $v) {
        fputcsv($out, [
            $candidateId,
            $name,
            $v['user_id'] ?? '',
            $v['username'] ?? '',
            $v['saah_number'] ?? '',
            $v['email'] ?? '',
            isset($v['created_at']) && $v['created_at'] ? (new DateTime($v['created_at']))->format('Y-m-d H:i:s') : '',
        ]);
    }
    fclose($out);
    exit;
}
function export_csv_all(array $candidates, array $votersByCandidate): void {
    $filename = 'votes_all_' . date('Ymd_His') . '.csv';
    csv_headers($filename);
    $out = fopen('php://output', 'w');
    fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF));
    fputcsv($out, ['Candidate ID', 'Candidate', 'User ID', 'Username', 'SAAH', 'Email', 'Voted At']);
    foreach ($votersByCandidate as $cid => $rows) {
        $name = $candidates[$cid]['name'] ?? ('candidat_' . $cid);
        foreach ($rows as $v) {
            fputcsv($out, [
                $cid,
                $name,
                $v['user_id'] ?? '',
                $v['username'] ?? '',
                $v['saah_number'] ?? '',
                $v['email'] ?? '',
                isset($v['created_at']) && $v['created_at'] ? (new DateTime($v['created_at']))->format('Y-m-d H:i:s') : '',
            ]);
        }
    }
    fclose($out);
    exit;
}
function export_csv_summary(array $candidates, array $counts, int $totalVotes): void {
    $filename = 'votes_summary_' . date('Ymd_His') . '.csv';
    csv_headers($filename);
    $out = fopen('php://output', 'w');
    fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF));
    fputcsv($out, ['Candidate ID', 'Candidate', 'Votes', 'Percent']);
    foreach ($candidates as $cid => $c) {
        $cnt = $counts[$cid] ?? 0;
        $pct = $totalVotes > 0 ? round(($cnt / $totalVotes) * 100, 2) : 0.0;
        fputcsv($out, [$cid, $c['name'], $cnt, $pct]);
    }
    fputcsv($out, ['TOTAL', '', $totalVotes, '100']);
    fclose($out);
    exit;
}
$pdo = get_pdo();
// Compute counts
[$counts, $totalVotes] = compute_counts($pdo, $allowedCandidates);
// JSON endpoint for auto-refresh
if (isset($_GET['format']) && $_GET['format'] === 'json') {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate');
    // leader detection
    $leaderId = null; $leaderCount = -1;
    foreach ($allowedCandidates as $cid) {
        $cnt = $counts[$cid] ?? 0;
        if ($cnt > $leaderCount) { $leaderCount = $cnt; $leaderId = $cid; }
    }
    $resp = [
        'updated_at' => date('c'),
        'total'      => $totalVotes,
        'leader_id'  => $leaderId,
        'candidates' => [],
    ];
    foreach ($allowedCandidates as $cid) {
        $cnt = $counts[$cid] ?? 0;
        $pct = $totalVotes > 0 ? round(($cnt / $totalVotes) * 100, 1) : 0.0;
        $resp['candidates'][] = [
            'id'      => $cid,
            'name'    => $candidates[$cid]['name'],
            'count'   => $cnt,
            'percent' => $pct,
        ];
    }
    echo json_encode($resp);
    exit;
}
// CSV export
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $scope = $_GET['scope'] ?? null;
    if ($scope === 'summary') {
        export_csv_summary($candidates, $counts, $totalVotes);
    } elseif ($scope === 'all') {
        $votersByCandidateAll = load_voters($pdo, $allowedCandidates);
        export_csv_all($candidates, $votersByCandidateAll);
    } elseif (isset($_GET['candidate'])) {
        $cid = filter_input(INPUT_GET, 'candidate', FILTER_VALIDATE_INT);
        if ($cid && in_array($cid, $allowedCandidates, true)) {
            $votersByCandidateOne = load_voters($pdo, [$cid]);
            export_csv_candidate($cid, $candidates, $votersByCandidateOne[$cid] ?? []);
        }
    }
    // If invalid, do nothing and continue to render page
}
// Prepare percentages and find leader
$tally = [];
$leaderId = null;
$leaderCount = -1;
foreach ($allowedCandidates as $cid) {
    $cnt = $counts[$cid] ?? 0;
    $pct = $totalVotes > 0 ? round(($cnt / $totalVotes) * 100, 1) : 0.0;
    $tally[$cid] = [
        'count'       => $cnt,
        'percent'     => $pct,
        'percent_str' => number_format($pct, ($pct > 0 && fmod($pct, 1.0) !== 0.0) ? 1 : 0, ',', ''),
    ];
    if ($cnt > $leaderCount) {
        $leaderCount = $cnt;
        $leaderId = $cid;
    }
}
// Load voters for UI lists
$votersByCandidate = load_voters($pdo, $allowedCandidates);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>Résultats des votes</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0d6efd">
    <link href="img/favicon.ico" rel="icon">
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com" crossorigin>
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Barlow:wght@600;700&family=Ubuntu:wght@400;500&display=swap" rel="stylesheet">
    <!-- Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <!-- Bootstrap -->
    <link href="css/bootstrap.min.css" rel="stylesheet">
    <style>
        :root {
            --card-radius: 16px;
            --border-soft: #e8eef6;
            --text-dark: #0f172a;
            --text-muted: #64748b;
            --brand: #0d6efd;
            --brand-soft: rgba(13,110,253,0.12);
            --bg: #f6f9fc;
            --shadow: 0 10px 30px rgba(2,8,20,0.06);
            --shadow-lg: 0 18px 44px rgba(13,110,253,0.18);
        }
        body {
            background:
                radial-gradient(1000px 600px at 0% 0%, #e8f0ff 0, rgba(232,240,255,0) 60%),
                radial-gradient(1000px 600px at 100% 20%, #e6fff4 0, rgba(230,255,244,0) 60%),
                var(--bg);
        }
        .container-xxl { padding-top: 24px; padding-bottom: 24px; }
        .stats-card {
            position: relative;
            background: #fff;
            border: 1px solid var(--border-soft);
            border-radius: var(--card-radius);
            box-shadow: var(--shadow);
            padding: 18px;
            height: 100%;
            transition: transform .2s ease, box-shadow .2s ease;
        }
        .stats-card:hover { transform: translateY(-2px); box-shadow: 0 14px 34px rgba(2,8,20,0.12); }
        .leader-ribbon {
            position: absolute;
            top: 12px; right: 12px;
            background: #22c55e;
            color: #fff;
            border-radius: 999px;
            font-size: 0.75rem;
            padding: 4px 10px;
            display: inline-flex; align-items: center; gap: 6px;
        }
        .candidate-header img {
            width: 52px; height: 52px; border-radius: 12px; object-fit: cover; margin-right: 12px;
        }
        .progress { height: 10px; border-radius: 999px; background-color: #e9eef5; overflow: hidden; }
        .progress .progress-bar { transition: width .6s ease; }
        .badge-soft {
            background-color: var(--brand-soft); color: #0b5ed7; border: 1px solid rgba(13,110,253,.25);
        }
        .user-avatar {
            width: 28px; height: 28px; border-radius: 50%; object-fit: cover; margin-right: 8px;
        }
        .saah-badge {
            background-color: var(--brand);
            color: #fff;
            padding: 2px 8px;
            border-radius: 999px;
            font-size: 0.78rem;
            margin-left: 8px;
        }
        .navbar-brand h2 { margin: 0; }
        .toolbar { gap: 8px; display: flex; align-items: center; flex-wrap: wrap; }
        .toolbar .form-switch { padding-left: 2.75rem; }
        .search-input { max-width: 320px; }
        .accordion-button:not(.collapsed) { background-color: rgba(13,110,253,.06); }
        .subtle { color: var(--text-muted); }
        .btn-soft {
            background-color: #ffffff; border: 1px solid var(--border-soft);
        }
    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg bg-white navbar-light shadow sticky-top p-0">
        <a href="index.php" class="navbar-brand d-flex align-items-center px-4 px-lg-5">
            <h2 class="m-0 text-primary">ELECTION PCO</h2>
        </a>
        <button type="button" class="navbar-toggler me-4" data-bs-toggle="collapse" data-bs-target="#navbarCollapse" aria-label="Basculer la navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarCollapse">
            <div class="navbar-nav ms-auto p-4 p-lg-0 align-items-lg-center">
                <a href="index.php" class="nav-item nav-link">Accueil</a>
                <a href="vote.php" class="nav-item nav-link">Vote</a>
                <a href="results.php" class="nav-item nav-link active">Résultats</a>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle d-flex align-items-center" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <img src="https://www.gravatar.com/avatar/<?php echo htmlspecialchars($gravatarMd5); ?>?d=mp&s=30" alt="Avatar" class="user-avatar me-2">
                        <span class="me-2"><?php echo htmlspecialchars($username); ?></span>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item" href="logout.php">Déconnexion</a></li>
                    </ul>
                </li>
            </div>
        </div>
    </nav>
    <section class="container-xxl">
        <div class="container">
            <div class="d-flex align-items-center justify-content-between mb-4">
                <div>
                    <h1 class="h3 mb-1">Tableau de décompte des votes</h1>
                    <div class="text-muted">
                        Total: <span id="total-votes"><?php echo number_format($totalVotes, 0, ',', ' '); ?></span> vote<?php echo $totalVotes > 1 ? 's' : ''; ?>
                        <span class="ms-3 subtle">Dernière mise à jour: <span id="lastUpdated"><?php echo htmlspecialchars(date('d/m/Y H:i:s')); ?></span></span>
                    </div>
                </div>
                <div class="toolbar">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" role="switch" id="autoRefreshSwitch" checked>
                        <label class="form-check-label subtle" for="autoRefreshSwitch">Auto-refresh</label>
                    </div>
                    <select id="refreshInterval" class="form-select form-select-sm" style="width: 110px;">
                        <option value="5000">5s</option>
                        <option value="10000" selected>10s</option>
                        <option value="15000">15s</option>
                        <option value="30000">30s</option>
                    </select>
                    <select id="chartType" class="form-select form-select-sm" style="width: 140px;">
                        <option value="bar" selected>Graphique: Barres</option>
                        <option value="pie">Graphique: Secteurs</option>
                    </select>
                    <a href="?export=csv&amp;scope=summary" class="btn btn-soft btn-sm" title="Exporter le résumé CSV"><i class="bi bi-graph-up-arrow me-1"></i>Résumé CSV</a>
                    <a href="?export=csv&amp;scope=all" class="btn btn-soft btn-sm" title="Exporter tous les votes CSV"><i class="bi bi-table me-1"></i>Tous les votes</a>
                    <a href="vote.php" class="btn btn-outline-primary btn-sm"><i class="bi bi-arrow-left me-1"></i>Retour</a>
                </div>
            </div>
            <!-- Chart summary -->
            <div class="card mb-4" style="border-radius: 16px; border: 1px solid #e8eef6; box-shadow: var(--shadow);">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div class="fw-bold">Répartition des votes</div>
                        <div class="subtle small">Mise à jour en temps réel</div>
                    </div>
                    <canvas id="resultsChart" height="100" aria-label="Graphique des votes" role="img"></canvas>
                </div>
            </div>
            <!-- Cards summary -->
            <div class="row g-4 mb-4">
                <?php foreach ($candidates as $cid => $data): ?>
                    <?php
                        $count = $tally[$cid]['count'] ?? 0;
                        $percent = (float)($tally[$cid]['percent'] ?? 0.0);
                        $percentStr = $tally[$cid]['percent_str'] ?? '0';
                        $isLeader = ($leaderId === $cid && $leaderCount > 0);
                    ?>
                    <div class="col-md-4">
                        <div class="stats-card" data-candidate-id="<?php echo (int)$cid; ?>">
                            <?php if ($isLeader): ?>
                                <div class="leader-ribbon" id="leader-<?php echo (int)$cid; ?>"><i class="bi bi-trophy-fill"></i> En tête</div>
                            <?php else: ?>
                                <div class="leader-ribbon d-none" id="leader-<?php echo (int)$cid; ?>"><i class="bi bi-trophy-fill"></i> En tête</div>
                            <?php endif; ?>
                            <div class="d-flex align-items-center candidate-header mb-2">
                                <img src="<?php echo htmlspecialchars($data['img']); ?>" alt="Candidat" />
                                <div>
                                    <div class="fw-bold"><?php echo htmlspecialchars($data['name']); ?></div>
                                    <div class="small text-muted"><?php echo htmlspecialchars($data['tagline']); ?></div>
                                </div>
                            </div>
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="badge badge-soft">Votes: <span id="count-<?php echo (int)$cid; ?>"><?php echo number_format($count, 0, ',', ' '); ?></span></span>
                                <span class="fw-bold"><span id="percent-<?php echo (int)$cid; ?>"><?php echo htmlspecialchars($percentStr); ?></span>%</span>
                            </div>
                            <div class="progress mb-2" role="progressbar" aria-valuenow="<?php echo htmlspecialchars((string)$percent); ?>" aria-valuemin="0" aria-valuemax="100">
                                <div class="progress-bar bg-primary" id="bar-<?php echo (int)$cid; ?>" style="width: <?php echo htmlspecialchars((string)$percent); ?>%;"></div>
                            </div>
                            <div class="d-flex justify-content-between align-items-center">
                                <div class="text-end small text-muted">
                                    Part sur <span id="total-inline"><?php echo number_format($totalVotes, 0, ',', ' '); ?></span> vote<?php echo $totalVotes > 1 ? 's' : ''; ?>
                                </div>
                                <a class="btn btn-sm btn-outline-secondary" href="?export=csv&amp;candidate=<?php echo (int)$cid; ?>" aria-label="Exporter CSV">
                                    <i class="bi bi-download me-1"></i>CSV
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            <!-- Accordion with voter lists -->
            <div class="accordion" id="votersAccordion">
                <?php $index = 0; foreach ($candidates as $cid => $data): $index++; ?>
                    <?php $voters = $votersByCandidate[$cid] ?? []; ?>
                    <div class="accordion-item" data-candidate-id="<?php echo (int)$cid; ?>">
                        <h2 class="accordion-header" id="heading<?php echo $index; ?>">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse<?php echo $index; ?>" aria-expanded="false" aria-controls="collapse<?php echo $index; ?>">
                                <span class="me-2">Liste des votants - <?php echo htmlspecialchars($data['name']); ?></span>
                                <span class="badge bg-primary ms-2" id="badge-count-<?php echo (int)$cid; ?>"><?php echo number_format($counts[$cid] ?? 0, 0, ',', ' '); ?></span>
                            </button>
                        </h2>
                        <div id="collapse<?php echo $index; ?>" class="accordion-collapse collapse" aria-labelledby="heading<?php echo $index; ?>" data-bs-parent="#votersAccordion">
                            <div class="accordion-body">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <input type="search" class="form-control form-control-sm search-input" placeholder="Rechercher un votant (nom, id, email)" data-search-for="<?php echo (int)$cid; ?>">
                                    <a class="btn btn-sm btn-outline-secondary" href="?export=csv&amp;candidate=<?php echo (int)$cid; ?>"><i class="bi bi-download me-1"></i>Exporter CSV</a>
                                </div>
                                <?php if (empty($voters)): ?>
                                    <div class="text-muted">Aucun vote pour l’instant.</div>
                                <?php else: ?>
                                    <div class="table-responsive">
                                        <table class="table table-sm align-middle voters-table" data-table-for="<?php echo (int)$cid; ?>">
                                            <thead>
                                                <tr>
                                                    <th style="width: 40px;">#</th>
                                                    <th>Utilisateur</th>
                                                    <th>Identifiant</th>
                                                    <th class="d-none d-md-table-cell">Email</th>
                                                    <th class="text-end">Date</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php $i=0; foreach ($voters as $v): $i++; ?>
                                                    <?php
                                                        $usernameDisp = $v['username'] ?: null;
                                                        $saahDisp = $v['saah_number'] ?: null;
                                                        $emailDisp = $v['email'] ?: null;
                                                        $userId = (int)$v['user_id'];
                                                        $avatarHash = md5(strtolower(trim($usernameDisp ?: (string)$userId)));
                                                        $dateStr = '';
                                                        if (!empty($v['created_at'])) {
                                                            try {
                                                                $dt = new DateTime($v['created_at']);
                                                                $dateStr = $dt->format('d/m/Y H:i');
                                                            } catch (Throwable $e) { $dateStr = ''; }
                                                        }
                                                    ?>
                                                    <tr>
                                                        <td><?php echo $i; ?></td>
                                                        <td>
                                                            <div class="d-flex align-items-center">
                                                                <img class="user-avatar" src="https://www.gravatar.com/avatar/<?php echo $avatarHash; ?>?d=mp&s=60" alt="Avatar" />
                                                                <div>
                                                                    <div class="fw-semibold">
                                                                        <?php echo htmlspecialchars($usernameDisp ?: ('Utilisateur #' . $userId)); ?>
                                                                        <?php if ($saahDisp): ?>
                                                                            <span class="badge text-bg-light ms-1"><?php echo htmlspecialchars($saahDisp); ?></span>
                                                                        <?php endif; ?>
                                                                    </div>
                                                                    <div class="small text-muted d-md-none">
                                                                        <?php echo htmlspecialchars($emailDisp ?: ''); ?>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        </td>
                                                        <td>#<?php echo $userId; ?></td>
                                                        <td class="d-none d-md-table-cell"><?php echo htmlspecialchars($emailDisp ?: ''); ?></td>
                                                        <td class="text-end"><?php echo htmlspecialchars($dateStr); ?></td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            <div class="mt-4 text-muted small">
                Astuce: Pour restreindre l’accès à cette page aux administrateurs, imposez un contrôle de rôle via la session.
            </div>
        </div>
    </section>
    <!-- JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
    <script>
        // Chart initialization with toggle
        const labels = <?php echo json_encode(array_values(array_map(fn($c) => $c['name'], $candidates)), JSON_UNESCAPED_UNICODE); ?>;
        const initialCounts = <?php echo json_encode(array_values(array_map(fn($cid) => $tally[$cid]['count'] ?? 0, array_keys($candidates))), JSON_UNESCAPED_UNICODE); ?>;
        const chartCtx = document.getElementById('resultsChart').getContext('2d');
        let chartType = 'bar';
        let resultsChart = new Chart(chartCtx, {
            type: chartType,
            data: {
                labels: labels,
                datasets: [{
                    label: 'Votes',
                    data: initialCounts,
                    backgroundColor: ['#0d6efd', '#6f42c1', '#20c997'],
                    borderRadius: 8,
                    borderSkipped: false
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: { display: false },
                    tooltip: { callbacks: { label: (ctx) => (chartType === 'pie' ? ctx.label + ': ' : 'Votes: ') + ctx.parsed + '' } }
                },
                scales: {
                    y: { beginAtZero: true, ticks: { stepSize: 1 } }
                }
            }
        });
        const chartTypeSel = document.getElementById('chartType');
        chartTypeSel.addEventListener('change', () => {
            const newType = chartTypeSel.value;
            if (newType === chartType) return;
            resultsChart.destroy();
            chartType = newType;
            const cfg = {
                type: chartType,
                data: {
                    labels: labels,
                    datasets: [{
                        label: 'Votes',
                        data: resultsChart.data?.datasets?.[0]?.data || initialCounts,
                        backgroundColor: ['#0d6efd', '#6f42c1', '#20c997'],
                        borderRadius: chartType === 'bar' ? 8 : 0,
                        borderSkipped: chartType === 'bar' ? false : undefined
                    }]
                },
                options: {
                    responsive: true,
                    plugins: {
                        legend: { display: chartType !== 'bar' },
                        tooltip: { callbacks: { label: (ctx) => (chartType === 'pie' ? ctx.label + ': ' : 'Votes: ') + (chartType === 'pie' ? ctx.parsed : ctx.parsed.y) } }
                    },
                    scales: chartType === 'bar' ? { y: { beginAtZero: true, ticks: { stepSize: 1 } } } : {}
                }
            };
            resultsChart = new Chart(chartCtx, cfg);
        });
        // Auto-refresh logic
        const autoSwitch = document.getElementById('autoRefreshSwitch');
        const intervalSel = document.getElementById('refreshInterval');
        let refreshTimer = null;
        function formatNumberFR(n) {
            return (new Intl.NumberFormat('fr-FR')).format(n);
        }
        function updateLeaderRibbon(leaderId) {
            // Hide all ribbons, show only leader
            document.querySelectorAll('[id^="leader-"]').forEach(el => el.classList.add('d-none'));
            const leaderEl = document.getElementById('leader-' + leaderId);
            if (leaderEl) leaderEl.classList.remove('d-none');
        }
        function updateUIFromJSON(data) {
            // Last updated
            const lastUpdEl = document.getElementById('lastUpdated');
            if (lastUpdEl && data.updated_at) {
                try {
                    const d = new Date(data.updated_at);
                    const pad = v => String(v).padStart(2, '0');
                    const fr = `${pad(d.getDate())}/${pad(d.getMonth()+1)}/${d.getFullYear()} ${pad(d.getHours())}:${pad(d.getMinutes())}:${pad(d.getSeconds())}`;
                    lastUpdEl.textContent = fr;
                } catch (_) {}
            }
            // Total
            const totalEl = document.getElementById('total-votes');
            const totalInlineEls = document.querySelectorAll('#total-inline');
            if (totalEl) totalEl.textContent = formatNumberFR(data.total || 0);
            totalInlineEls.forEach(el => el.textContent = formatNumberFR(data.total || 0));
            // Leader
            if (typeof data.leader_id !== 'undefined' && data.leader_id !== null) {
                updateLeaderRibbon(data.leader_id);
            }
            // Candidates
            if (Array.isArray(data.candidates)) {
                // Update chart
                const newCounts = data.candidates.map(c => c.count);
                resultsChart.data.datasets[0].data = newCounts;
                resultsChart.update('none');
                data.candidates.forEach(c => {
                    const id = c.id;
                    const countEl = document.getElementById('count-' + id);
                    const percentEl = document.getElementById('percent-' + id);
                    const barEl = document.getElementById('bar-' + id);
                    const badgeEl = document.getElementById('badge-count-' + id);
                    if (countEl) countEl.textContent = formatNumberFR(c.count || 0);
                    const pct = (c.percent || 0);
                    if (percentEl) percentEl.textContent = (Number.isInteger(pct) ? pct.toFixed(0) : pct.toFixed(1)).replace('.', ',');
                    if (barEl) barEl.style.width = pct + '%';
                    if (badgeEl) badgeEl.textContent = formatNumberFR(c.count || 0);
                });
            }
        }
        async function fetchResults() {
            try {
                const res = await fetch('results.php?format=json', { headers: { 'Cache-Control': 'no-cache' } });
                if (!res.ok) return;
                const data = await res.json();
                updateUIFromJSON(data);
            } catch (e) {
                // Silent fail
            }
        }
        function startRefresh() {
            stopRefresh();
            fetchResults();
            const ms = parseInt(intervalSel.value || '10000', 10);
            refreshTimer = setInterval(fetchResults, ms);
        }
        function stopRefresh() {
            if (refreshTimer) clearInterval(refreshTimer);
            refreshTimer = null;
        }
        autoSwitch.addEventListener('change', () => autoSwitch.checked ? startRefresh() : stopRefresh());
        intervalSel.addEventListener('change', () => autoSwitch.checked ? startRefresh() : null);
        // Start by default if switch checked
        if (autoSwitch.checked) startRefresh();
        // Search filter per candidate
        document.querySelectorAll('.search-input').forEach(input => {
            input.addEventListener('input', function() {
                const cid = this.getAttribute('data-search-for');
                const table = document.querySelector('.voters-table[data-table-for="' + cid + '"]');
                if (!table) return;
                const q = this.value.toLowerCase();
                table.querySelectorAll('tbody tr').forEach(tr => {
                    const text = tr.innerText.toLowerCase();
                    tr.style.display = text.includes(q) ? '' : 'none';
                });
            });
        });
    </script>
</body>
</html>
