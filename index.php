<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>SAAH</title>
    <meta content="width=device-width, initial-scale=1.0" name="viewport">
    <meta content="voitures d'occasion, réparation auto, garage, Nissan, Toyota, Mitsubishi, Suzuki, Lexus" name="keywords">
    <meta content="Découvrez nos véhicules d'occasion et nos services de réparation auto chez SAAH. Qualité garantie et prix compétitifs." name="description">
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
        :root {
            --card-radius: 14px;
            --shadow-soft: 0 12px 32px rgba(16,24,40,.08);
            --shadow-hover: 0 18px 40px rgba(16,24,40,.14);
            --brand-primary: #fd0d35;
            --brand-dark: #d70b2d;
            --text-muted: #6c757d;
        }
        .obj-fit-cover { object-fit: cover; }
        .text-muted-700 { color: var(--text-muted); }
        .badge-soft {
            background: rgba(13,110,253,.08);
            color: var(--brand-primary);
            border: 1px solid rgba(13,110,253,.18);
        }
        .filters-section {
            background: linear-gradient(180deg, #ffffff 0%, #f8fafc 100%);
            padding: 18px;
            border-radius: 16px;
            margin-bottom: 20px;
            border: 1px solid #eef2f6;
        }
        .filters-section .form-control,
        .filters-section .form-select {
            border-radius: 10px;
            border-color: #e5e7eb;
            padding: 10px 12px;
        }
        .filters-section .btn {
            border-radius: 10px;
        }
        .filters-actions {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .results-meta {
            font-size: .95rem;
            color: var(--text-muted);
        }
        .car-card {
            border: 1px solid #eef2f6;
            border-radius: var(--card-radius);
            overflow: hidden;
            background: #fff;
            box-shadow: var(--shadow-soft);
            transition: transform .25s ease, box-shadow .25s ease, border-color .25s ease;
            height: 100%;
            display: flex;
            flex-direction: column;
        }
        .car-card:hover {
            transform: translateY(-4px);
            box-shadow: var(--shadow-hover);
            border-color: #e2e8f0;
        }
        .car-media {
            position: relative;
            background: #f2f4f7;
            height: 190px;
        }
        .car-media img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .car-actions {
            position: absolute;
            top: 10px;
            right: 10px;
            display: flex;
            gap: 8px;
        }
        .car-action-btn {
            width: 36px;
            height: 36px;
            border-radius: 10px;
            border: 1px solid rgba(0,0,0,.06);
            background: rgba(255,255,255,.9);
            backdrop-filter: blur(6px);
            display: grid;
            place-items: center;
            color: #334155;
            transition: background .2s ease, transform .2s ease;
        }
        .car-action-btn:hover {
            background: #fff;
            transform: translateY(-2px);
        }
        .car-badge {
            position: absolute;
            left: 10px;
            top: 10px;
        }
        .car-body {
            padding: 14px 14px 8px;
        }
        .car-title {
            font-size: 1.05rem;
            font-weight: 600;
            margin-bottom: 4px;
            color: #111827;
        }
        .car-subtitle {
            font-size: .9rem;
            color: var(--text-muted);
            margin-bottom: 8px;
        }
        .car-price {
            font-weight: 700;
            color: var(--brand-primary);
            font-size: 1.1rem;
        }
        .car-specs {
            display: grid;
            grid-template-columns: repeat(3,1fr);
            gap: 8px;
            padding: 10px 14px 14px;
        }
        .spec-chip {
            font-size: .82rem;
            border: 1px solid #e5e7eb;
            color: #334155;
            padding: 6px 8px;
            border-radius: 8px;
            background: #fafafa;
        }
        .car-footer {
            margin-top: auto;
            padding: 12px 14px 16px;
            display: flex;
            gap: 10px;
        }
        .btn-details {
            flex: 1;
            background: var(--brand-primary);
            border: none;
            color: #fff;
            padding: 10px 12px;
            border-radius: 10px;
            transition: background .2s ease, transform .2s ease;
        }
        .btn-details:hover { background: var(--brand-dark); transform: translateY(-1px); }
        .btn-outline {
            border: 1px solid #e5e7eb;
            background: #fff;
            color: #111827;
            padding: 10px 12px;
            border-radius: 10px;
        }
        .pagination-section {
            display: flex;
            justify-content: center;
            margin-top: 16px;
            gap: 6px;
        }
        .pagination-btn {
            padding: 8px 12px;
            border: 1px solid #e5e7eb;
            background: white;
            color: #333;
            border-radius: 8px;
            cursor: pointer;
            min-width: 40px;
        }
        .pagination-btn.active {
            background: var(--brand-primary);
            color: white;
            border-color: var(--brand-primary);
        }
        .pagination-btn:disabled {
            opacity: .6;
            cursor: not-allowed;
        }
        .skeleton {
            background: linear-gradient(90deg,#f4f4f5 25%,#f0f0f1 37%,#f4f4f5 63%);
            background-size: 400% 100%;
            animation: shine 1.4s ease infinite;
        }
        @keyframes shine {
            0% {background-position: 100% 0}
            100% {background-position: -100% 0}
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
    <div class="container-fluid bg-light p-0">
        <div class="row gx-0 d-none d-lg-flex">
            <div class="col-lg-7 px-5 text-start">
                <div class="h-100 d-inline-flex align-items-center py-3 me-4">
                    <small class="fa fa-map-marker-alt text-primary me-2"></small>
                    <small>Yaounde, Biyem-assi hopital, Residence dema</small>
                </div>
                <div class="h-100 d-inline-flex align-items-center py-3">
                    <small class="far fa-clock text-primary me-2"></small>
                    <small>Lundi - samedi : 09.00 - 19.00</small>
                </div>
            </div>
            <div class="col-lg-5 px-5 text-end">
                <div class="h-100 d-inline-flex align-items-center py-3 me-4">
                    <small class="fa fa-phone-alt text-primary me-2"></small>
                    <small>+237 682048531</small>
                </div>
                <div class="h-100 d-inline-flex align-items-center">
                    <a class="btn btn-sm-square bg-white text-primary me-1" href=""><i class="fab fa-facebook-f"></i></a>
                    <a class="btn btn-sm-square bg-white text-primary me-1" href=""><i class="fab fa-twitter"></i></a>
                    <a class="btn btn-sm-square bg-white text-primary me-1" href=""><i class="fab fa-linkedin-in"></i></a>
                    <a class="btn btn-sm-square bg-white text-primary me-0" href=""><i class="fab fa-instagram"></i></a>
                </div>
            </div>
        </div>
    </div>
    <!-- Topbar End -->

    <!-- Navbar Start -->
    <nav class="navbar navbar-expand-lg bg-white navbar-light shadow sticky-top p-0">
        <a href="index.php" class="navbar-brand d-flex align-items-center px-4 px-lg-5">
            <h2 class="m-0 text-primary"><img class="w-20" src="img/logo.jpeg" width="120px" height="70px">SAAH</h2>
        </a>
        <button type="button" class="navbar-toggler me-4" data-bs-toggle="collapse" data-bs-target="#navbarCollapse">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarCollapse">
            <div class="navbar-nav ms-auto p-4 p-lg-0">
                <a href="index.php" class="nav-item nav-link active">Accueil</a>
                <a href="about.html" class="nav-item nav-link">À Propos</a>
                <a href="publish.php" class="nav-item nav-link">Publier</a>
                <a href="contact.html" class="nav-item nav-link">Contact</a>
            </div>
        </div>
    </nav>
    <!-- Navbar End -->

    <!-- Page Header Start -->
    <div class="container-fluid page-header mb-5 p-0" style="background-image: url(img/carousel-bg-2.jpg);">
        <div class="container-fluid page-header-inner py-5">
            <div class="container text-center">
                <h1 class="display-3 text-white mb-3 animated slideInDown">Nos Véhicules d'Occasion</h1>
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb justify-content-center text-uppercase">
                        <li class="breadcrumb-item"><a href="#">Accueil</a></li>
                        <li class="breadcrumb-item text-white active" aria-current="page">Véhicules</li>
                    </ol>
                </nav>
            </div>
        </div>
    </div>
    <!-- Page Header End -->

    <!-- Cars For Sale Start -->
    <section class="container-xxl py-5">
        <div class="container">
            <div class="text-center wow fadeInUp" data-wow-delay="0.1s">
                <h6 class="text-primary text-uppercase">// Voitures d'Occasion //</h6>
                <h1 class="mb-3">Nos Véhicules Disponibles</h1>
                <p class="text-muted-700">Trouvez votre prochaine voiture parmi notre sélection vérifiée.</p>
            </div>

            <!-- Filters and Search -->
            <div class="filters-section row g-3 align-items-end mb-4">
                <div class="col-md-4">
                    <label for="searchInput" class="form-label mb-1">Recherche</label>
                    <input type="text" class="form-control" placeholder="Marque / Modèle..." id="searchInput" aria-label="Recherche (Marque ou Modèle)">
                </div>
                <div class="col-md-3">
                    <label for="marqueFilter" class="form-label mb-1">Marque</label>
                    <select class="form-select" id="marqueFilter" aria-label="Filtrer par marque">
                        <option value="">Toutes les marques</option>
                        <option value="Nissan">Nissan</option>
                        <option value="Toyota">Toyota</option>
                        <option value="Mitsubishi">Mitsubishi</option>
                        <option value="Suzuki">Suzuki</option>
                        <option value="Lexus">Lexus</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label for="prixFilter" class="form-label mb-1">Budget (FCFA)</label>
                    <select class="form-select" id="prixFilter" aria-label="Filtrer par budget">
                        <option value="">Tous les prix</option>
                        <option value="0-3000000">Moins de 3 000 000 FCFA</option>
                        <option value="3000000-10000000">3 000 000 - 10 000 000 FCFA</option>
                        <option value="10000000-30000000">10 000 000 - 30 000 000 FCFA</option>
                        <option value="30000000-1000000000">Plus de 30 000 000 FCFA</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label for="sortSelect" class="form-label mb-1">Trier par</label>
                    <select class="form-select" id="sortSelect" aria-label="Trier les résultats">
                        <option value="relevance">Pertinence</option>
                        <option value="price-asc">Prix croissant</option>
                        <option value="price-desc">Prix décroissant</option>
                        <option value="year-desc">Année (récent)</option>
                        <option value="year-asc">Année (ancien)</option>
                        <option value="km-asc">Kilométrage (faible)</option>
                        <option value="km-desc">Kilométrage (élevé)</option>
                    </select>
                </div>
                <div class="col-md-12 d-flex justify-content-between align-items-center">
                    <div class="results-meta" id="resultsMeta">0 résultat</div>
                    <div class="filters-actions">
                        <button class="btn btn-outline-secondary" id="resetFiltersBtn"><i class="bi bi-arrow-counterclockwise me-1"></i>Réinitialiser</button>
                        <button class="btn btn-primary" id="applyFiltersBtn"><i class="bi bi-funnel me-1"></i>Appliquer</button>
                    </div>
                </div>
            </div>

            <!-- Cars Grid -->
            <div class="row g-4" id="carsContainer">
                <!-- Rendu dynamique via JS -->
            </div>

            <!-- Pagination -->
            <div class="pagination-section" id="pagination">
                <!-- Rendu dynamique via JS -->
            </div>
        </div>
    </section>

    <!-- Modal Détails -->
    <div class="modal fade" id="carDetailModal" tabindex="-1" aria-labelledby="carDetailModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="carDetailModalLabel">Détails du véhicule</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="ratio ratio-16x9">
                                <img id="modalCarImg" src="" alt="Image véhicule" class="w-100 h-100 obj-fit-cover rounded">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <h4 id="modalCarName" class="mb-1"></h4>
                            <div class="mb-2 text-muted" id="modalCarBrand"></div>
                            <div class="h5 text-primary mb-3" id="modalCarPrice"></div>
                            <div class="row g-2">
                                <div class="col-6"><span class="badge bg-light text-dark w-100" id="modalCarYear"></span></div>
                                <div class="col-6"><span class="badge bg-light text-dark w-100" id="modalCarFuel"></span></div>
                                <div class="col-6"><span class="badge bg-light text-dark w-100" id="modalCarTransmission"></span></div>
                                <div class="col-6"><span class="badge bg-light text-dark w-100" id="modalCarKm"></span></div>
                            </div>
                            <hr>
                            <p class="mb-1"><i class="bi bi-check2-circle text-success me-1"></i>Véhicule contrôlé et garanti</p>
                            <p class="mb-1"><i class="bi bi-geo-alt text-primary me-1"></i>Disponible à Douala</p>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <a href="contact.html" class="btn btn-primary">Contacter le garage</a>
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Fermer</button>
                </div>
            </div>
        </div>
    </div>
    <!-- Cars For Sale End -->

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

    <!-- Custom Script for Cars Filtering, Sorting & Pagination -->
    <script>
        // Data source from database
        <?php
        try {
            $pdo = new PDO('mysql:host=localhost;dbname=saah_db', 'root', '', [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
            ]);
            $stmt = $pdo->query('SELECT * FROM cars ORDER BY created_at DESC');
            $cars = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $carsData = [];
            foreach ($cars as $car) {
                $carsData[] = [
                    'id' => $car['id'],
                    'name' => $car['name'],
                    'brand' => $car['brand'],
                    'price' => floatval($car['price']),
                    'img' => $car['img'],
                    'year' => intval($car['year']),
                    'fuel' => $car['fuel'],
                    'transmission' => $car['transmission'],
                    'km' => intval($car['km']),
                    'badge' => $car['badge']
                ];
            }
            echo 'const carsData = ' . json_encode($carsData) . ';';
        } catch (Exception $e) {
            echo 'const carsData = []; console.error("Erreur de connexion à la base de données: ' . addslashes($e->getMessage()) . '");';
        }
        ?>

        // State
        let state = {
            search: '',
            brand: '',
            priceRange: '',
            sort: 'relevance',
            currentPage: 1,
            perPage: 8,
            filtered: [...carsData]
        };

        // Helpers
        const formatFCFA = (n) => new Intl.NumberFormat('fr-FR').format(n) + ' FCFA';
        const parseRange = (value) => {
            if (!value) return null;
            const [min, max] = value.split('-').map(v => v === '' ? null : Number(v));
            return { min: isNaN(min) ? null : min, max: isNaN(max) ? null : max };
        };
        const debounce = (fn, delay=300) => {
            let t; return (...args) => { clearTimeout(t); t = setTimeout(() => fn(...args), delay); };
        };

        // Core filtering and sorting
        function applyFilters() {
            const { search, brand, priceRange, sort } = state;
            const range = parseRange(priceRange);

            let list = carsData.filter(c => {
                const s = search.trim().toLowerCase();
                const matchesSearch = !s || (c.name.toLowerCase().includes(s) || c.brand.toLowerCase().includes(s));
                const matchesBrand = !brand || c.brand === brand;
                const matchesPrice = !range || (
                    (range.min === null || c.price >= range.min) &&
                    (range.max === null || c.price <= range.max)
                );
                return matchesSearch && matchesBrand && matchesPrice;
            });

            switch (sort) {
                case 'price-asc': list.sort((a,b)=>a.price-b.price); break;
                case 'price-desc': list.sort((a,b)=>b.price-a.price); break;
                case 'year-desc': list.sort((a,b)=>b.year-a.year); break;
                case 'year-asc': list.sort((a,b)=>a.year-b.year); break;
                case 'km-asc': list.sort((a,b)=>a.km-b.km); break;
                case 'km-desc': list.sort((a,b)=>b.km-a.km); break;
                default: break; // relevance: keep natural order
            }

            state.filtered = list;
            state.currentPage = 1; // reset to first page on filter change
        }

        // Rendering
        function renderCars(list, page=1, perPage=8) {
            const container = document.getElementById('carsContainer');
            container.innerHTML = '';
            const resultsMeta = document.getElementById('resultsMeta');

            if (!list.length) {
                container.innerHTML = '<div class="col-12 text-center text-muted py-5">Aucun véhicule ne correspond à votre recherche.</div>';
                renderPagination(0, page, perPage);
                resultsMeta.textContent = '0 résultat';
                return;
            }

            const start = (page - 1) * perPage;
            const end = start + perPage;
            const pageItems = list.slice(start, end);

            pageItems.forEach(car => {
                const col = document.createElement('div');
                col.className = 'col-sm-6 col-lg-3';
                col.innerHTML = `
                    <article class="car-card h-100">
                        <div class="car-media">
                            <span class="badge car-badge badge-soft">${car.badge || 'Sélection'}</span>
                            <div class="car-actions">
                                <button class="car-action-btn" title="Ajouter aux favoris" aria-label="Ajouter aux favoris">
                                    <i class="bi bi-heart"></i>
                                </button>
                                <button class="car-action-btn btn-quick-view" data-id="${car.id}" title="Aperçu rapide" aria-label="Aperçu rapide">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                            <img src="${car.img}" alt="${car.name}" class="obj-fit-cover">
                        </div>
                        <div class="car-body">
                            <h3 class="car-title">${car.name}</h3>
                            <div class="car-subtitle">${car.brand} • ${car.year}</div>
                            <div class="car-price">${formatFCFA(car.price)}</div>
                        </div>
                        <div class="car-specs">
                            <div class="spec-chip"><i class="bi bi-fuel-pump me-1"></i>${car.fuel}</div>
                            <div class="spec-chip"><i class="bi bi-gear me-1"></i>${car.transmission}</div>
                            <div class="spec-chip"><i class="bi bi-speedometer2 me-1"></i>${new Intl.NumberFormat('fr-FR').format(car.km)} km</div>
                        </div>
                        <div class="car-footer">
                            <button class="btn-details" data-id="${car.id}">Voir les détails</button>
                            <button class="btn-outline" title="Contacter" onclick="window.location.href='contact.html'">
                                <i class="bi bi-telephone"></i>
                            </button>
                        </div>
                    </article>
                `;
                container.appendChild(col);
            });

            renderPagination(list.length, page, perPage);
            const totalPages = Math.max(1, Math.ceil(list.length / perPage));
            resultsMeta.textContent = `${list.length} résultat${list.length>1?'s':''} • page ${page}/${totalPages}`;
        }

        function renderPagination(totalItems, currentPage, perPage) {
            const totalPages = Math.ceil(totalItems / perPage) || 1;
            const pag = document.getElementById('pagination');
            pag.innerHTML = '';

            const createBtn = (label, page, disabled=false, active=false) => {
                const btn = document.createElement('button');
                btn.className = 'pagination-btn' + (active ? ' active' : '');
                btn.textContent = label;
                btn.disabled = disabled;
                btn.dataset.page = page;
                return btn;
            };

            pag.appendChild(createBtn('Précédent', Math.max(1, currentPage - 1), currentPage === 1));
            for (let p = 1; p <= totalPages; p++) {
                pag.appendChild(createBtn(String(p), p, false, p === currentPage));
            }
            pag.appendChild(createBtn('Suivant', Math.min(totalPages, currentPage + 1), currentPage === totalPages));

            pag.onclick = (e) => {
                if (!(e.target instanceof HTMLElement)) return;
                const btn = e.target.closest('.pagination-btn');
                if (!btn || btn.disabled) return;
                const targetPage = Number(btn.dataset.page);
                if (!isNaN(targetPage)) {
                    state.currentPage = targetPage;
                    renderCars(state.filtered, state.currentPage, state.perPage);
                    window.scrollTo({ top: document.querySelector('.filters-section').offsetTop - 80, behavior: 'smooth' });
                }
            };
        }

        function openCarModal(car) {
            if (!car) return;
            document.getElementById('modalCarImg').src = car.img;
            document.getElementById('modalCarImg').alt = car.name;
            document.getElementById('modalCarName').textContent = car.name;
            document.getElementById('modalCarBrand').textContent = car.brand;
            document.getElementById('modalCarPrice').textContent = formatFCFA(car.price);
            document.getElementById('modalCarYear').textContent = `Année: ${car.year}`;
            document.getElementById('modalCarFuel').textContent = `Carburant: ${car.fuel}`;
            document.getElementById('modalCarTransmission').textContent = `Transmission: ${car.transmission}`;
            document.getElementById('modalCarKm').textContent = `Kilométrage: ${new Intl.NumberFormat('fr-FR').format(car.km)} km`;

            const modalEl = document.getElementById('carDetailModal');
            const modal = new bootstrap.Modal(modalEl);
            modal.show();
        }

        function bindControls() {
            const searchInput = document.getElementById('searchInput');
            const marqueFilter = document.getElementById('marqueFilter');
            const prixFilter = document.getElementById('prixFilter');
            const sortSelect = document.getElementById('sortSelect');
            const applyBtn = document.getElementById('applyFiltersBtn');
            const resetBtn = document.getElementById('resetFiltersBtn');
            const carsContainer = document.getElementById('carsContainer');

            searchInput.addEventListener('input', debounce((e) => {
                state.search = e.target.value || '';
                applyFilters();
                renderCars(state.filtered, state.currentPage, state.perPage);
            }, 250));

            sortSelect.addEventListener('change', (e) => {
                state.sort = e.target.value;
                applyFilters();
                renderCars(state.filtered, state.currentPage, state.perPage);
            });

            applyBtn.addEventListener('click', () => {
                state.brand = marqueFilter.value || '';
                state.priceRange = prixFilter.value || '';
                applyFilters();
                renderCars(state.filtered, state.currentPage, state.perPage);
            });

            resetBtn.addEventListener('click', () => {
                searchInput.value = '';
                marqueFilter.value = '';
                prixFilter.value = '';
                sortSelect.value = 'relevance';
                state = { ...state, search: '', brand: '', priceRange: '', sort: 'relevance', currentPage: 1 };
                applyFilters();
                renderCars(state.filtered, state.currentPage, state.perPage);
            });

            carsContainer.addEventListener('click', (e) => {
                const btn = e.target.closest('.btn-details, .btn-quick-view');
                if (!btn) return;
                const id = Number(btn.dataset.id);
                const car = carsData.find(c => c.id === id);
                openCarModal(car);
            });
        }

        function init() {
            applyFilters();
            renderCars(state.filtered, state.currentPage, state.perPage);
            bindControls();
        }

        document.addEventListener('DOMContentLoaded', init);
    </script>
</body>
</html>