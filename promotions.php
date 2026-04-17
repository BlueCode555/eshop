<?php
session_start();
require_once("connect.php");
require_once("config.php");

if (!isset($_SESSION['panier'])) $_SESSION['panier'] = [];

// Produits en promotion = ceux avec promotion=1 (gérés par l'admin)
// Fallback : si la colonne n'existe pas encore, on affiche un message
$cols = $pdo->query("SHOW COLUMNS FROM produits LIKE 'promotion'");
$has_promo_col = ($cols && $cols->rowCount() > 0);

if ($has_promo_col) {
    $result = $pdo->query("
        SELECT p.id, p.nom, p.description, p.prix,
               p.prix_promo, p.image, p.stock,
               c.nom AS categorie_nom
        FROM produits p
        LEFT JOIN categories c ON c.id = p.categorie_id
        WHERE p.promotion = 1 AND p.stock > 0
        ORDER BY p.id DESC
    ");
    $total = $result ? $result->rowCount() : 0;
} else {
    $result = null;
    $total  = 0;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Promotions — E-SHOP</title>
<link rel="stylesheet" href="assets/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="assets/css/perstyle.css">
<style>
body { background: #f8f9fa; }
.page-hero { background: linear-gradient(135deg, #ff6600 0%, #cc0000 100%); color:#fff; padding:60px 0 45px; text-align:center; position:relative; overflow:hidden; }
.page-hero::before { content:"%"; position:absolute; font-size:20rem; font-weight:900; color:rgba(255,255,255,.05); top:-60px; right:-40px; pointer-events:none; line-height:1; }
.page-hero h1 { font-size:2.6rem; font-weight:800; position:relative; }
.page-hero p  { opacity:.85; position:relative; }
.hero-badge { display:inline-block; background:#fff; color:#cc0000; font-weight:800; font-size:.8rem; padding:5px 18px; border-radius:30px; margin-bottom:15px; }
.promo-banner { background:#111; color:#fff; text-align:center; padding:12px; font-size:.92rem; }
.promo-banner span { color:#ff6600; font-weight:700; }
.section-label { display:flex; align-items:center; gap:12px; margin-bottom:25px; }
.section-label strong { font-weight:700; font-size:1.05rem; color:#333; white-space:nowrap; }
.section-label::after { content:""; flex:1; height:2px; background:linear-gradient(to right,#ff6600,transparent); }

.product-card { background:#fff; border-radius:16px; overflow:hidden; box-shadow:0 8px 25px rgba(0,0,0,.08); transition:transform .3s,box-shadow .3s; position:relative; height:100%; display:flex; flex-direction:column; }
.product-card:hover { transform:translateY(-7px); box-shadow:0 18px 40px rgba(0,0,0,.15); }
.product-card img { width:100%; height:200px; object-fit:cover; }
.card-body-custom { padding:15px; flex:1; display:flex; flex-direction:column; }
.prod-name { font-weight:700; font-size:1rem; color:#222; margin-bottom:5px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
.prod-desc { font-size:.83rem; color:#777; margin-bottom:8px; display:-webkit-box; -webkit-line-clamp:2; -webkit-box-orient:vertical; overflow:hidden; flex:1; }
.price-block { display:flex; align-items:center; gap:8px; flex-wrap:wrap; }
.prod-price { font-weight:800; color:#ff6600; font-size:1.1rem; }
.prod-old-price { font-size:.85rem; color:#aaa; text-decoration:line-through; }
.discount-pill { background:#cc0000; color:#fff; font-size:.7rem; font-weight:700; padding:2px 8px; border-radius:20px; }
.badge-promo { position:absolute; top:12px; left:12px; background:#cc0000; color:#fff; font-size:.72rem; font-weight:700; padding:4px 12px; border-radius:20px; z-index:2; animation:pulse 1.8s infinite; }
@keyframes pulse { 0%,100%{transform:scale(1);} 50%{transform:scale(1.07);} }
.badge-cat { position:absolute; top:42px; left:12px; background:rgba(0,0,0,.55); color:#fff; font-size:.7rem; padding:3px 10px; border-radius:20px; }
.fav-icon { position:absolute; top:12px; right:14px; font-size:20px; color:#fff; text-shadow:0 1px 4px rgba(0,0,0,.5); cursor:pointer; transition:.3s; z-index:2; }
.fav-icon.active { color:red; }
.btn-add { background:#ff6600; color:#fff; border:none; border-radius:30px; padding:9px; width:100%; font-weight:600; transition:.3s; margin-top:10px; font-size:.9rem; cursor:pointer; }
.btn-add:hover { background:#000; }
.btn-add.in-cart { background:#000; cursor:not-allowed; }
.stock-badge { font-size:.75rem; margin-top:5px; margin-bottom:4px; }
.empty-state { text-align:center; padding:80px 20px; color:#aaa; }
.empty-state i { font-size:60px; color:#ff6600; margin-bottom:20px; display:block; opacity:.4; }
.toast-custom { position:fixed; bottom:25px; right:25px; background:#111; color:#fff; padding:13px 22px; border-radius:30px; opacity:0; transform:translateY(20px); transition:.4s; z-index:9999; }
.toast-custom.show { opacity:1; transform:translateY(0); }
</style>
</head>
<body>

<!-- NAVBAR -->
<nav class="navbar navbar-expand-lg navbar-dark sticky-top">
<div class="container">
    <a class="navbar-brand fw-bold" href="index.php">E-SHOP</a>
    <button class="navbar-toggler" data-bs-toggle="collapse" data-bs-target="#menu"><span class="navbar-toggler-icon"></span></button>
    <div class="collapse navbar-collapse" id="menu">
        <ul class="navbar-nav ms-auto align-items-center gap-2">
            <li class="nav-item"><a class="nav-link" href="index.php">Accueil</a></li>
            <li class="nav-item"><a class="nav-link" href="produits.php">Produits</a></li>
            <li class="nav-item"><a class="nav-link active" href="promotions.php">Promotions</a></li>
            <li class="nav-item"><a class="nav-link" href="nouveautes.php">Nouveautés</a></li>
            <li class="nav-item"><a class="nav-link" href="contact.php">Contact</a></li>
            <li class="nav-item"><a class="nav-link" href="about.php">À propos</a></li>
            <li class="nav-item">
                <a href="panier.php" class="cart-premium">
                    <i class="fa-solid fa-cart-shopping"></i>
                    <span class="cart-count"><?php echo count($_SESSION['panier']); ?></span>
                </a>
            </li>
            <li class="nav-item"><a href="login-admin.php" class="login-btn"><i class="fa-solid fa-user"></i><span class="login-text">Se connecter</span></a></li>
            <li class="nav-item">
                <form class="d-flex search-form" action="recherche.php" method="GET">
                    <input class="form-control form-control-sm search-input" type="search" name="q" placeholder="Rechercher...">
                    <button class="btn search-btn" type="submit"><i class="fa-solid fa-magnifying-glass"></i></button>
                </form>
            </li>
        </ul>
    </div>
</div>
</nav>

<div class="promo-banner">🔥 Offres spéciales — <span>Prix réduits</span> sélectionnés par notre équipe !</div>

<div class="page-hero">
    <div class="hero-badge">🔥 PROMOTIONS</div>
    <h1><i class="fa-solid fa-tags me-2"></i>Meilleures offres</h1>
    <p>Des réductions exclusives sur une sélection de produits</p>
</div>

<div class="container py-5">

    <?php if (!$has_promo_col): ?>
    <!-- Colonne pas encore créée -->
    <div class="alert alert-info border-0 shadow-sm" style="border-radius:12px;">
        <i class="fa fa-info-circle me-2"></i>
        Pour activer les promotions, exécutez ces requêtes SQL dans <strong>phpMyAdmin</strong> :
        <pre class="mt-2 mb-0 p-3" style="background:#f8f9fa;border-radius:8px;font-size:.85rem;">ALTER TABLE produits ADD COLUMN promotion TINYINT(1) DEFAULT 0;
ALTER TABLE produits ADD COLUMN prix_promo DECIMAL(10,2) DEFAULT NULL;</pre>
        <small>Ensuite, l'admin pourra mettre des produits en promotion depuis le dashboard.</small>
    </div>

    <?php elseif ($total > 0): ?>
    <div class="section-label">
        <strong><i class="fa fa-fire me-2" style="color:#ff6600;"></i><?php echo $total; ?> offre<?php echo $total>1?'s':''; ?> disponible<?php echo $total>1?'s':''; ?></strong>
    </div>
    <div class="row g-4">
    <?php while ($p = $result->fetch()):
        $inCart     = isset($_SESSION['panier'][$p['id']]);
        $prix_final = $p['prix_promo'] ?? $p['prix'];
        $prix_barre = $p['prix'];
        $remise     = ($prix_barre > $prix_final) ? round((($prix_barre - $prix_final) / $prix_barre) * 100) : 0;
    ?>
    <div class="col-sm-6 col-lg-4 col-xl-3">
    <div class="product-card">
        <span class="badge-promo">🏷️ <?php echo $remise > 0 ? "-$remise%" : "PROMO"; ?></span>
        <?php if ($p['categorie_nom']): ?>
        <span class="badge-cat"><?php echo htmlspecialchars($p['categorie_nom']); ?></span>
        <?php endif; ?>
        <i class="fa-regular fa-heart fav-icon" onclick="toggleFav(this,<?php echo $p['id']; ?>)"></i>
        <a href="produit.php?id=<?php echo $p['id']; ?>">
            <img src="<?php echo htmlspecialchars($p['image']); ?>" alt="<?php echo htmlspecialchars($p['nom']); ?>">
        </a>
        <div class="card-body-custom">
            <div class="prod-name"><?php echo htmlspecialchars($p['nom']); ?></div>
            <div class="prod-desc"><?php echo htmlspecialchars($p['description']); ?></div>
            <div class="price-block">
                <span class="prod-price"><?php echo number_format($prix_final,0,',',' '); ?> FCFA</span>
                <?php if ($remise > 0): ?>
                <span class="prod-old-price"><?php echo number_format($prix_barre,0,',',' '); ?></span>
                <span class="discount-pill">-<?php echo $remise; ?>%</span>
                <?php endif; ?>
            </div>
            <?php if ($p['stock'] <= 5): ?>
            <span class="badge bg-warning text-dark stock-badge">⚡ Plus que <?php echo $p['stock']; ?> en stock</span>
            <?php else: ?>
            <span class="badge bg-success stock-badge">En stock</span>
            <?php endif; ?>
            <?php if ($inCart): ?>
            <button class="btn-add in-cart" disabled><i class="fa fa-check me-1"></i>Dans le panier</button>
            <?php else: ?>
            <form method="POST" action="ajouterpanier.php">
                <input type="hidden" name="id"    value="<?php echo $p['id']; ?>">
                <input type="hidden" name="nom"   value="<?php echo htmlspecialchars($p['nom']); ?>">
                <input type="hidden" name="prix"  value="<?php echo $prix_final; ?>">
                <input type="hidden" name="image" value="<?php echo htmlspecialchars($p['image']); ?>">
                <button type="submit" class="btn-add"><i class="fa-solid fa-cart-plus me-1"></i>Profiter de l'offre</button>
            </form>
            <?php endif; ?>
        </div>
    </div>
    </div>
    <?php endforeach; ?>
    </div>
    <div class="text-center mt-5">
        <a href="produits.php" class="btn btn-orange px-5 py-2 shadow">
            <i class="fa fa-bag-shopping me-2"></i>Voir tous les produits
        </a>
    </div>

    <?php else: ?>
    <div class="empty-state">
        <i class="fa-solid fa-tags"></i>
        <h4>Aucune promotion disponible</h4>
        <p>Revenez bientôt, notre équipe prépare de nouvelles offres !</p>
        <a href="produits.php" class="btn btn-orange mt-2">Voir tous les produits</a>
    </div>
    <?php endif; ?>

</div>

<!-- FOOTER -->
<footer class="footer pt-5 pb-3">
<div class="container">
<div class="row g-4">
    <div class="col-md-4"><h4 class="footer-logo">E-SHOP</h4><p>Votre boutique en ligne de confiance.</p></div>
    <div class="col-md-4">
        <h5 class="footer-title">Navigation</h5>
        <ul class="list-unstyled footer-links">
            <li><a href="index.php">Accueil</a></li><li><a href="produits.php">Produits</a></li>
            <li><a href="promotions.php">Promotions</a></li><li><a href="contact.php">Contact</a></li>
        </ul>
    </div>
    <div class="col-md-4">
        <h5 class="footer-title">Contact</h5>
        <p><i class="bi bi-geo-alt"></i> Cotonou, Bénin</p>
        <p><i class="bi bi-envelope"></i> contact@eshop.com</p>
    </div>
</div>
<hr><div class="text-center"><p>© 2026 — E-SHOP | BluekCode</p></div>
</div>
</footer>
<div id="toast" class="toast-custom"></div>
<script src="assets/js/bootstrap.bundle.min.js"></script>
<script>
function toggleFav(el,id){let favs=JSON.parse(localStorage.getItem('favoris')||'[]');if(favs.includes(id)){favs=favs.filter(f=>f!==id);el.classList.remove('active');el.classList.replace('fa-solid','fa-regular');showToast('Retiré des favoris');}else{favs.push(id);el.classList.add('active');el.classList.replace('fa-regular','fa-solid');showToast('❤️ Ajouté aux favoris !');}localStorage.setItem('favoris',JSON.stringify(favs));}
document.addEventListener('DOMContentLoaded',()=>{const favs=JSON.parse(localStorage.getItem('favoris')||'[]');document.querySelectorAll('.fav-icon').forEach(el=>{const m=el.getAttribute('onclick').match(/\d+/);if(m&&favs.includes(parseInt(m[0]))){el.classList.add('active');el.classList.replace('fa-regular','fa-solid');}});});
function showToast(msg){const t=document.getElementById('toast');t.textContent=msg;t.classList.add('show');setTimeout(()=>t.classList.remove('show'),2500);}
</script>
</body>
</html>
