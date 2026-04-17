<?php
session_start();
require_once("connect.php");

if (!isset($_SESSION['panier'])) $_SESSION['panier'] = [];

// Catégories depuis la vraie BD
$cats_all  = $pdo->query("SELECT id, nom, image FROM categories ORDER BY nom")->fetchAll();
$prods_new = $pdo->query("
    SELECT p.id, p.nom, p.prix, p.image, p.stock, c.nom AS categorie_nom
    FROM produits p
    LEFT JOIN categories c ON c.id = p.categorie_id
    ORDER BY p.created_at DESC LIMIT 4
")->fetchAll();
$prods_pop = $pdo->query("
    SELECT p.id, p.nom, p.prix, p.image, p.stock, c.nom AS categorie_nom
    FROM produits p
    LEFT JOIN categories c ON c.id = p.categorie_id
    WHERE p.stock > 0
    ORDER BY p.vues DESC LIMIT 4
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>E-SHOP — Accueil</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="assets/css/bootstrap.min.css">
<link rel="stylesheet" href="assets/css/bootstrap-icons.css">
<link rel="stylesheet" href="assets/css/perstyle.css">
<style>
/* SECTION TITRES */
.sec-title {
    font-size: 1.8rem;
    font-weight: 800;
    color: #222;
}
.sec-title span { color: #ff6600; }
.sec-divider {
    width: 50px; height: 4px;
    background: #ff6600;
    border-radius: 10px;
    margin: 8px auto 30px;
}

/* CATEGORIES */
.cat-card {
    text-align: center;
    transition: .3s;
    text-decoration: none;
    color: #333;
    display: block;
}
.cat-card:hover { transform: translateY(-6px); color: #ff6600; }
.cat-card .cat-img-wrap {
    width: 100%;
    aspect-ratio: 1;
    border-radius: 15px;
    overflow: hidden;
    background: #f0f0f0;
    box-shadow: 0 6px 20px rgba(0,0,0,0.1);
    transition: box-shadow .3s;
}
.cat-card:hover .cat-img-wrap { box-shadow: 0 12px 30px rgba(255,102,0,.25); }
.cat-card .cat-img-wrap img {
    width: 100%; height: 100%;
    object-fit: cover;
    transition: transform .4s;
}
.cat-card:hover .cat-img-wrap img { transform: scale(1.08); }
.cat-card p { margin-top: 10px; font-weight: 700; font-size: .92rem; }

/* Placeholder catégorie sans image */
.cat-placeholder {
    width:100%; height:100%;
    background: linear-gradient(135deg, #ff6600, #000);
    display: flex; align-items: center; justify-content: center;
    color: #fff; font-size: 2rem;
}

/* MINI CARD PRODUIT */
.mini-card {
    background: #fff;
    border-radius: 15px;
    overflow: hidden;
    box-shadow: 0 8px 25px rgba(0,0,0,0.08);
    transition: transform .3s, box-shadow .3s;
    position: relative;
    height: 100%;
    display: flex;
    flex-direction: column;
}
.mini-card:hover {
    transform: translateY(-6px);
    box-shadow: 0 15px 35px rgba(0,0,0,0.14);
}
.mini-card img { width:100%; height:180px; object-fit:cover; }
.mini-card .mc-body { padding:12px; flex:1; display:flex; flex-direction:column; }
.mini-card .mc-name {
    font-weight:700; font-size:.95rem; color:#222;
    white-space:nowrap; overflow:hidden; text-overflow:ellipsis; margin-bottom:4px;
}
.mini-card .mc-price { font-weight:800; color:#ff6600; font-size:1rem; flex:1; }
.mc-btn {
    background:#ff6600; color:#fff; border:none; border-radius:30px;
    padding:8px; width:100%; font-size:.85rem; font-weight:600;
    transition:.3s; margin-top:10px; cursor:pointer;
}
.mc-btn:hover   { background:#000; }
.mc-btn.in-cart { background:#000; cursor:not-allowed; }
.mc-btn.rupture { background:#ccc; color:#666; cursor:not-allowed; }
.badge-cat-mini {
    position:absolute; top:10px; left:10px;
    background:rgba(0,0,0,.55); color:#fff;
    font-size:.68rem; padding:3px 9px; border-radius:20px;
}
.badge-new-mini {
    position:absolute; top:10px; right:10px;
    background:#ff6600; color:#fff;
    font-size:.68rem; font-weight:700; padding:3px 9px; border-radius:20px;
}

/* ENGAGEMENTS */
.eng-card {
    background:#fff; border-radius:15px;
    box-shadow:0 10px 30px rgba(0,0,0,0.08); transition:.3s; text-align:center;
}
.eng-card i { font-size:40px; color:#ff6600; }
.eng-card:hover { transform:translateY(-10px); box-shadow:0 15px 40px rgba(0,0,0,0.15); }

/* BANDEAU PROMO */
.promo-strip {
    background:#111; color:#fff;
    text-align:center; padding:10px;
    font-size:.9rem; letter-spacing:.4px;
}
.promo-strip span { color:#ff6600; font-weight:700; }
</style>
</head>
<body>

<!-- BANDEAU HAUT -->


<!-- NAVBAR -->
<nav class="navbar navbar-expand-lg navbar-dark sticky-top">
<div class="container">
    <a class="navbar-brand fw-bold" href="index.php">E-SHOP</a>
    <button class="navbar-toggler" data-bs-toggle="collapse" data-bs-target="#menu">
        <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="menu">
        <ul class="navbar-nav ms-auto align-items-center gap-2">
            <li class="nav-item"><a class="nav-link active" href="index.php">Accueil</a></li>
            <li class="nav-item"><a class="nav-link" href="produits.php">Produits</a></li>
            <li class="nav-item"><a class="nav-link" href="promotions.php">Promotions</a></li>
            <li class="nav-item"><a class="nav-link" href="nouveautes.php">Nouveautés</a></li>
            <li class="nav-item"><a class="nav-link" href="contact.php">Contact</a></li>
            <li class="nav-item"><a class="nav-link" href="about.php">À propos</a></li>
            <li class="nav-item">
                <a href="panier.php" class="cart-premium">
                    <i class="fa-solid fa-cart-shopping"></i>
                    <span class="cart-count"><?php echo count($_SESSION['panier']); ?></span>
                </a>
            </li>
            <li class="nav-item">
                <a href="login-admin.php" class="login-btn">
                    <i class="fa-solid fa-user"></i>
                    <span class="login-text">Se connecter</span>
                </a>
            </li>
            <li class="nav-item">
                <form class="d-flex search-form" action="recherche.php" method="GET">
                    <input class="form-control form-control-sm search-input" type="search" name="q" placeholder="Rechercher...">
                    <button class="btn search-btn" type="submit">
                        <i class="fa-solid fa-magnifying-glass"></i>
                    </button>
                </form>
            </li>
        </ul>
    </div>
</div>
</nav>

<!-- CAROUSEL -->
<div id="carouselExample" class="carousel slide carousel-fade" data-bs-ride="carousel">
<div class="carousel-inner">
    <div class="carousel-item active">
        <img src="assets/images/defile/1.jfif" class="d-block w-100">
        <div class="carousel-caption text-center">
            <h2>Votre boutique de confiance</h2>
            <p>Des produits de qualité au meilleur prix</p>
            <a href="produits.php" class="btn btn-orange shadow">Explorer maintenant</a>
        </div>
    </div>
    <div class="carousel-item">
        <img src="assets/images/defile/2.jfif" class="d-block w-100">
        <div class="carousel-caption text-center">
            <h2>Offres exceptionnelles</h2>
            <p>Profitez de réductions exclusives sur nos produits</p>
            <a href="promotions.php" class="btn btn-orange shadow">Voir les promos</a>
        </div>
    </div>
    <div class="carousel-item">
        <img src="assets/images/defile/3.jfif" class="d-block w-100">
        <div class="carousel-caption text-center">
            <h2>Performance & Innovation</h2>
            <p>Découvrez nos dernières nouveautés</p>
            <a href="nouveautes.php" class="btn btn-orange shadow">Découvrir</a>
        </div>
    </div>
</div>
<button class="carousel-control-prev" data-bs-target="#carouselExample" data-bs-slide="prev">
    <span class="carousel-control-prev-icon"></span>
</button>
<button class="carousel-control-next" data-bs-target="#carouselExample" data-bs-slide="next">
    <span class="carousel-control-next-icon"></span>
</button>
</div>

<!-- ══ CATÉGORIES ══════════════════════════════════════════ -->
<section class="py-5" style="background:#f8f9fa;">
<div class="container">
    <div class="text-center mb-4">
        <h2 class="sec-title">Nos <span>catégories</span></h2>
        <div class="sec-divider"></div>
    </div>

    <?php if (!empty($cats_all)): ?>
    <div class="row g-3 justify-content-center">
    <?php foreach ($cats_all as $cat): ?>
    <div class="col-4 col-md-3 col-lg-2">
        <a href="produits.php?categorie=<?php echo $cat['id']; ?>" class="cat-card">
            <div class="cat-img-wrap">
                <?php if ($cat['image']): ?>
                <img src="<?php echo htmlspecialchars($cat['image']); ?>"
                     alt="<?php echo htmlspecialchars($cat['nom']); ?>">
                <?php else: ?>
                <div class="cat-placeholder">
                    <i class="fa fa-tag"></i>
                </div>
                <?php endif; ?>
            </div>
            <p><?php echo htmlspecialchars($cat['nom']); ?></p>
        </a>
    </div>
    <?php endforeach; ?>
    </div>

    <div class="text-center mt-4">
        <a href="produits.php" class="btn btn-orange px-4">
            <i class="fa fa-bag-shopping me-1"></i> Voir tous les produits
        </a>
    </div>

    <?php else: ?>
    <p class="text-center text-muted">Aucune catégorie disponible pour le moment.</p>
    <?php endif; ?>
</div>
</section>

<!-- ══ NOUVEAUTÉS ═════════════════════════════════════════ -->
<?php if (!empty($prods_new)): ?>
<section class="py-5" style="background:#fff;">
<div class="container">
    <div class="text-center mb-4">
        <h2 class="sec-title">Dernières <span>nouveautés</span></h2>
        <div class="sec-divider"></div>
    </div>
    <div class="row g-4">
    <?php foreach ($prods_new as $p):
        $inCart = isset($_SESSION['panier'][$p['id']]);
        $rupture = ($p['stock'] <= 0);
    ?>
    <div class="col-6 col-lg-3">
    <div class="mini-card">
        <span class="badge-new-mini">🆕 NEW</span>
        <?php if ($p['categorie_nom']): ?>
        <span class="badge-cat-mini"><?php echo htmlspecialchars($p['categorie_nom']); ?></span>
        <?php endif; ?>
        <a href="produit.php?id=<?php echo $p['id']; ?>">
            <img src="<?php echo htmlspecialchars($p['image']); ?>"
                 alt="<?php echo htmlspecialchars($p['nom']); ?>">
        </a>
        <div class="mc-body">
            <div class="mc-name"><?php echo htmlspecialchars($p['nom']); ?></div>
            <div class="mc-price"><?php echo number_format($p['prix'], 0, ',', ' '); ?> FCFA</div>
            <?php if ($rupture): ?>
            <button class="mc-btn rupture" disabled><i class="fa fa-ban me-1"></i> Indisponible</button>
            <?php elseif ($inCart): ?>
            <button class="mc-btn in-cart" disabled><i class="fa fa-check me-1"></i> Dans le panier</button>
            <?php else: ?>
            <form method="POST" action="ajouterpanier.php">
                <input type="hidden" name="id"    value="<?php echo $p['id']; ?>">
                <input type="hidden" name="nom"   value="<?php echo htmlspecialchars($p['nom']); ?>">
                <input type="hidden" name="prix"  value="<?php echo $p['prix']; ?>">
                <input type="hidden" name="image" value="<?php echo htmlspecialchars($p['image']); ?>">
                <button type="submit" class="mc-btn">
                    <i class="fa fa-cart-plus me-1"></i> Ajouter
                </button>
            </form>
            <?php endif; ?>
        </div>
    </div>
    </div>
    <?php endforeach; ?>
    </div>
    <div class="text-center mt-4">
        <a href="nouveautes.php" class="btn btn-orange px-4">
            <i class="fa fa-star me-1"></i> Voir toutes les nouveautés
        </a>
    </div>
</div>
</section>
<?php endif; ?>

<!-- ══ POPULAIRES ═════════════════════════════════════════ -->
<?php if (!empty($prods_pop)): ?>
<section class="py-5" style="background:#f8f9fa;">
<div class="container">
    <div class="text-center mb-4">
        <h2 class="sec-title">Les plus <span>populaires</span></h2>
        <div class="sec-divider"></div>
    </div>
    <div class="row g-4">
    <?php foreach ($prods_pop as $p):
        $inCart = isset($_SESSION['panier'][$p['id']]);
    ?>
    <div class="col-6 col-lg-3">
    <div class="mini-card">
        <?php if ($p['categorie_nom']): ?>
        <span class="badge-cat-mini"><?php echo htmlspecialchars($p['categorie_nom']); ?></span>
        <?php endif; ?>
        <a href="produit.php?id=<?php echo $p['id']; ?>">
            <img src="<?php echo htmlspecialchars($p['image']); ?>"
                 alt="<?php echo htmlspecialchars($p['nom']); ?>">
        </a>
        <div class="mc-body">
            <div class="mc-name"><?php echo htmlspecialchars($p['nom']); ?></div>
            <div class="mc-price"><?php echo number_format($p['prix'], 0, ',', ' '); ?> FCFA</div>
            <?php if ($inCart): ?>
            <button class="mc-btn in-cart" disabled><i class="fa fa-check me-1"></i> Dans le panier</button>
            <?php else: ?>
            <form method="POST" action="ajouterpanier.php">
                <input type="hidden" name="id"    value="<?php echo $p['id']; ?>">
                <input type="hidden" name="nom"   value="<?php echo htmlspecialchars($p['nom']); ?>">
                <input type="hidden" name="prix"  value="<?php echo $p['prix']; ?>">
                <input type="hidden" name="image" value="<?php echo htmlspecialchars($p['image']); ?>">
                <button type="submit" class="mc-btn">
                    <i class="fa fa-cart-plus me-1"></i> Ajouter
                </button>
            </form>
            <?php endif; ?>
        </div>
    </div>
    </div>
    <?php endforeach; ?>
    </div>
    <div class="text-center mt-4">
        <a href="produits.php?tri=vues" class="btn btn-orange px-4">
            <i class="fa fa-fire me-1"></i> Voir tous les populaires
        </a>
    </div>
</div>
</section>
<?php endif; ?>

<!-- ══ ENGAGEMENTS ════════════════════════════════════════ -->
<section class="py-5" style="background:#fff;">
<div class="container text-center">
    <h2 class="sec-title mb-2">Nos <span>engagements</span></h2>
    <div class="sec-divider"></div>
    <p class="mb-5 text-muted">Chez <strong>E-SHOP</strong>, nous mettons la satisfaction client au cœur de notre mission.</p>
    <div class="row g-4">
        <div class="col-md-4">
            <div class="eng-card p-4 h-100">
                <i class="bi bi-handshake"></i>
                <h5 class="mt-3 fw-bold">Confiance</h5>
                <p class="text-muted small">Produits vérifiés, transactions sécurisées.</p>
            </div>
        </div>
        <div class="col-md-4">
            <div class="eng-card p-4 h-100">
                <i class="bi bi-leaf"></i>
                <h5 class="mt-3 fw-bold">Responsabilité</h5>
                <p class="text-muted small">Nous agissons pour nos clients et notre communauté.</p>
            </div>
        </div>
        <div class="col-md-4">
            <div class="eng-card p-4 h-100">
                <i class="bi bi-hand-thumbs-up"></i>
                <h5 class="mt-3 fw-bold">Satisfaction</h5>
                <p class="text-muted small">Votre bonheur est notre meilleure récompense.</p>
            </div>
        </div>
    </div>
</div>
</section>

<!-- FOOTER -->
<footer class="footer pt-5 pb-3">
<div class="container">
<div class="row g-4">
    <div class="col-md-4">
        <h4 class="footer-logo">E-SHOP</h4>
        <p>Votre boutique en ligne spécialisée dans les produits tech de qualité.</p>
    </div>
    <div class="col-md-4">
        <h5 class="footer-title">Navigation</h5>
        <ul class="list-unstyled footer-links">
            <li><a href="index.php">Accueil</a></li>
            <li><a href="produits.php">Produits</a></li>
            <li><a href="promotions.php">Promotions</a></li>
            <li><a href="nouveautes.php">Nouveautés</a></li>
            <li><a href="panier.php">Panier</a></li>
            <li><a href="contact.php">Contact</a></li>
        </ul>
    </div>
    <div class="col-md-4">
        <h5 class="footer-title">Contact</h5>
        <p><i class="bi bi-geo-alt"></i> Cotonou, Bénin</p>
        <p><i class="bi bi-envelope"></i> contact@eshop.com</p>
    </div>
</div>
<hr>
<div class="text-center">
    <p>© 2026 — E-SHOP | BluekCode</p>
</div>
</div>
</footer>

<script src="assets/js/bootstrap.bundle.min.js"></script>
</body>
</html>
