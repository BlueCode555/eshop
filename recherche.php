<?php
session_start();
require_once("connect.php");

if (!isset($_SESSION['panier'])) {
    $_SESSION['panier'] = [];
}

$q = isset($_GET['q']) ? trim($_GET['q']) : '';
$total = 0;
$result = null;

if ($q !== '') {
    $safe = addslashes($q);
    $result = $pdo->query("
        SELECT p.id, p.nom, p.description, p.prix, p.image, p.stock,
               c.nom AS categorie_nom
        FROM produits p
        LEFT JOIN categories c ON c.id = p.categorie_id
        WHERE p.nom LIKE '%$safe%'
           OR p.description LIKE '%$safe%'
           OR c.nom LIKE '%$safe%'
        ORDER BY p.id DESC
    ");
    $total = $result ? $result->rowCount() : 0;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Recherche <?php echo $q ? '— '.htmlspecialchars($q) : ''; ?> — E-SHOP</title>
<link rel="stylesheet" href="assets/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="assets/css/perstyle.css">
<style>
.search-hero {
    background: linear-gradient(135deg, #000, #ff6600);
    padding: 50px 0 40px;
    color: #fff;
    text-align: center;
}
.search-hero h1 { font-size: 2rem; font-weight: 800; }

/* Barre de recherche hero */
.search-bar-big {
    max-width: 600px;
    margin: 20px auto 0;
    display: flex;
    gap: 0;
    border-radius: 50px;
    overflow: hidden;
    box-shadow: 0 10px 30px rgba(0,0,0,0.3);
}
.search-bar-big input {
    flex: 1;
    border: none;
    padding: 16px 25px;
    font-size: 1rem;
    outline: none;
    color: #333;
}
.search-bar-big button {
    background: #ff6600;
    border: none;
    padding: 16px 25px;
    color: #fff;
    font-size: 1.1rem;
    cursor: pointer;
    transition: .3s;
}
.search-bar-big button:hover { background: #000; }

/* Résultats */
.results-info {
    background: #fff;
    border-radius: 12px;
    padding: 14px 20px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.06);
    margin-bottom: 25px;
    display: flex;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
}
.results-info .keyword {
    background: #ff6600;
    color: #fff;
    padding: 3px 12px;
    border-radius: 20px;
    font-weight: 700;
    font-size: .9rem;
}
.results-info .count { color: #555; font-size: .95rem; }
.results-info .count strong { color: #ff6600; }

/* Cards */
.product-card {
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
.product-card:hover {
    transform: translateY(-6px);
    box-shadow: 0 15px 35px rgba(0,0,0,0.14);
}
.product-card img { width:100%; height:200px; object-fit:cover; }
.card-body-custom { padding:15px; flex:1; display:flex; flex-direction:column; }
.prod-name {
    font-weight:700; font-size:1rem; color:#222; margin-bottom:5px;
    white-space:nowrap; overflow:hidden; text-overflow:ellipsis;
}
.prod-desc {
    font-size:.83rem; color:#777; margin-bottom:8px;
    display:-webkit-box; -webkit-line-clamp:2;
    -webkit-box-orient:vertical; overflow:hidden; flex:1;
}
.prod-price { font-weight:800; color:#ff6600; font-size:1.1rem; }
.badge-cat {
    position:absolute; top:12px; left:12px;
    background:rgba(0,0,0,.55); color:#fff;
    font-size:.7rem; padding:3px 10px; border-radius:20px;
}
.fav-icon {
    position:absolute; top:12px; right:14px; font-size:20px;
    color:#fff; text-shadow:0 1px 4px rgba(0,0,0,.5);
    cursor:pointer; transition:.3s; z-index:2;
}
.fav-icon.active { color:red; }
.btn-add {
    background:#ff6600; color:#fff; border:none; border-radius:30px;
    padding:9px; width:100%; font-weight:600; transition:.3s;
    margin-top:10px; font-size:.9rem; cursor:pointer;
}
.btn-add:hover   { background:#000; }
.btn-add.in-cart { background:#000; cursor:not-allowed; }
.btn-add.rupture { background:#ccc; color:#666; cursor:not-allowed; }

/* Highlight mot recherché */
.highlight { background:#fff3cd; padding:1px 3px; border-radius:3px; font-weight:600; }

/* État vide / initial */
.empty-state {
    text-align:center; padding:80px 20px; color:#aaa;
}
.empty-state i { font-size:60px; color:#ff6600; margin-bottom:20px; display:block; }
.empty-state h4 { color:#555; }

/* Suggestions */
.suggestions a {
    display:inline-block; background:#f0f0f0; color:#333;
    padding:6px 15px; border-radius:20px; font-size:.85rem;
    margin:4px; text-decoration:none; transition:.3s;
}
.suggestions a:hover { background:#ff6600; color:#fff; }

/* Toast */
.toast-custom {
    position:fixed; bottom:25px; right:25px; background:#111; color:#fff;
    padding:13px 22px; border-radius:30px; opacity:0;
    transform:translateY(20px); transition:.4s; z-index:9999;
}
.toast-custom.show { opacity:1; transform:translateY(0); }

@media(max-width:768px){
    .search-hero h1 { font-size:1.5rem; }
    .search-bar-big input { padding:12px 15px; }
}
</style>
</head>
<body>

<!-- NAVBAR -->
<nav class="navbar navbar-expand-lg navbar-dark sticky-top">
<div class="container">
    <a class="navbar-brand fw-bold" href="index.php">E-SHOP</a>
    <button class="navbar-toggler" data-bs-toggle="collapse" data-bs-target="#menu">
        <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="menu">
        <ul class="navbar-nav ms-auto align-items-center gap-2">
            <li class="nav-item"><a class="nav-link" href="index.php">Accueil</a></li>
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
                    <input class="form-control form-control-sm search-input" type="search"
                           name="q" placeholder="Rechercher..."
                           value="<?php echo htmlspecialchars($q); ?>">
                    <button class="btn search-btn" type="submit">
                        <i class="fa-solid fa-magnifying-glass"></i>
                    </button>
                </form>
            </li>
        </ul>
    </div>
</div>
</nav>

<!-- HERO RECHERCHE -->
<div class="search-hero">
    <h1><i class="fa fa-magnifying-glass me-2"></i>Recherche</h1>
    <form class="search-bar-big" action="recherche.php" method="GET">
        <input type="text" name="q" placeholder="Que recherchez-vous ?"
               value="<?php echo htmlspecialchars($q); ?>" autofocus>
        <button type="submit"><i class="fa fa-magnifying-glass"></i></button>
    </form>
</div>

<!-- CONTENU -->
<div class="container py-5">

<?php if ($q === ''): ?>
    <!-- Aucune recherche encore -->
    <div class="empty-state">
        <i class="fa-solid fa-magnifying-glass"></i>
        <h4>Que recherchez-vous ?</h4>
        <p>Tapez un nom de produit, une catégorie ou une description.</p>
        <div class="suggestions mt-3">
            <p class="text-muted mb-2" style="font-size:.85rem;">Suggestions :</p>
            <a href="recherche.php?q=laptop">Laptop</a>
            <a href="recherche.php?q=téléphone">Téléphone</a>
            <a href="recherche.php?q=accessoire">Accessoire</a>
            <a href="recherche.php?q=casque">Casque</a>
        </div>
    </div>

<?php elseif ($total === 0): ?>
    <!-- Aucun résultat -->
    <div class="empty-state">
        <i class="fa-solid fa-box-open"></i>
        <h4>Aucun résultat pour « <?php echo htmlspecialchars($q); ?> »</h4>
        <p>Essayez avec d'autres mots-clés ou parcourez nos catégories.</p>
        <a href="produits.php" class="btn btn-orange mt-3">
            <i class="fa fa-bag-shopping me-1"></i> Voir tous les produits
        </a>
    </div>

<?php else: ?>
    <!-- Résultats trouvés -->
    <div class="results-info">
        <i class="fa fa-circle-check" style="color:#ff6600;"></i>
        <span class="count">
            <strong><?php echo $total; ?></strong>
            résultat<?php echo $total > 1 ? 's' : ''; ?> pour
        </span>
        <span class="keyword"><?php echo htmlspecialchars($q); ?></span>
    </div>

    <div class="row g-4">
    <?php while ($p = $result->fetch()):
        $inCart    = isset($_SESSION['panier'][$p['id']]);
        $enRupture = ($p['stock'] <= 0);
        // Mettre en surbrillance le mot recherché dans le nom
        $nomHL = preg_replace('/('.preg_quote($q,'/').')/i',
                     '<span class="highlight">$1</span>',
                     htmlspecialchars($p['nom']));
    ?>
    <div class="col-sm-6 col-lg-4 col-xl-3">
    <div class="product-card">

        <?php if ($p['categorie_nom']): ?>
        <span class="badge-cat"><?php echo htmlspecialchars($p['categorie_nom']); ?></span>
        <?php endif; ?>

        <i class="fa-regular fa-heart fav-icon" onclick="toggleFav(this,<?php echo $p['id']; ?>)"></i>

        <a href="produit.php?id=<?php echo $p['id']; ?>">
            <img src="<?php echo htmlspecialchars($p['image']); ?>"
                 alt="<?php echo htmlspecialchars($p['nom']); ?>">
        </a>

        <div class="card-body-custom">
            <div class="prod-name"><?php echo $nomHL; ?></div>
            <div class="prod-desc"><?php echo htmlspecialchars($p['description']); ?></div>
            <div class="prod-price"><?php echo number_format($p['prix'], 0, ',', ' '); ?> FCFA</div>

            <?php if ($enRupture): ?>
            <span class="badge bg-danger mt-1" style="font-size:.75rem;">Rupture de stock</span>
            <?php elseif ($p['stock'] <= 5): ?>
            <span class="badge bg-warning text-dark mt-1" style="font-size:.75rem;">Plus que <?php echo $p['stock']; ?> en stock</span>
            <?php else: ?>
            <span class="badge bg-success mt-1" style="font-size:.75rem;">En stock</span>
            <?php endif; ?>

            <?php if ($enRupture): ?>
            <button class="btn-add rupture" disabled>
                <i class="fa fa-ban me-1"></i> Indisponible
            </button>
            <?php elseif ($inCart): ?>
            <button class="btn-add in-cart" disabled>
                <i class="fa fa-check me-1"></i> Déjà dans le panier
            </button>
            <?php else: ?>
            <form method="POST" action="ajouterpanier.php">
                <input type="hidden" name="id"    value="<?php echo $p['id']; ?>">
                <input type="hidden" name="nom"   value="<?php echo htmlspecialchars($p['nom']); ?>">
                <input type="hidden" name="prix"  value="<?php echo $p['prix']; ?>">
                <input type="hidden" name="image" value="<?php echo htmlspecialchars($p['image']); ?>">
                <button type="submit" class="btn-add">
                    <i class="fa-solid fa-cart-plus me-1"></i> Ajouter au panier
                </button>
            </form>
            <?php endif; ?>
        </div>
    </div>
    </div>
    <?php endwhile; ?>
    </div>
<?php endif; ?>

</div>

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
            <li><a href="panier.php">Panier</a></li>
            <li><a href="contact.php">Contact</a></li>
        </ul>
    </div>
    <div class="col-md-4">
        <h5 class="footer-title">Contact</h5>
        <p><i class="bi bi-geo-alt"></i> Cotonou</p>
        <p><i class="bi bi-envelope"></i> contact@eshop.com</p>
    </div>
</div>
<hr>
<div class="text-center"><p>© 2026 — E-SHOP | BluekCode</p></div>
</div>
</footer>

<div id="toast" class="toast-custom"></div>
<script src="assets/js/bootstrap.bundle.min.js"></script>
<script>
function toggleFav(el, id) {
    let favs = JSON.parse(localStorage.getItem('favoris') || '[]');
    if (favs.includes(id)) {
        favs = favs.filter(f => f !== id);
        el.classList.remove('active');
        el.classList.replace('fa-solid','fa-regular');
        showToast('Retiré des favoris');
    } else {
        favs.push(id);
        el.classList.add('active');
        el.classList.replace('fa-regular','fa-solid');
        showToast('❤️ Ajouté aux favoris !');
    }
    localStorage.setItem('favoris', JSON.stringify(favs));
}
document.addEventListener('DOMContentLoaded', () => {
    const favs = JSON.parse(localStorage.getItem('favoris') || '[]');
    document.querySelectorAll('.fav-icon').forEach(el => {
        const m = el.getAttribute('onclick').match(/\d+/);
        if (m && favs.includes(parseInt(m[0]))) {
            el.classList.add('active');
            el.classList.replace('fa-regular','fa-solid');
        }
    });
});
function showToast(msg) {
    const t = document.getElementById('toast');
    t.textContent = msg;
    t.classList.add('show');
    setTimeout(() => t.classList.remove('show'), 2500);
}
</script>
</body>
</html>
