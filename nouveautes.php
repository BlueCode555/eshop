<?php
session_start();
require_once("connect.php");

if (!isset($_SESSION['panier'])) $_SESSION['panier'] = [];

// Nouveautés = tous les produits triés du plus récent au plus ancien
// Pas de limite de date — tous les produits sont affichés
// Le badge NEW = les 5 derniers ajoutés, les autres = "Récent"
$result = $pdo->query("
    SELECT p.id, p.nom, p.description, p.prix, p.image, p.stock,
           p.vues, p.created_at, c.nom AS categorie_nom
    FROM produits p
    LEFT JOIN categories c ON c.id = p.categorie_id
    ORDER BY p.created_at DESC
");
$total = $result ? $result->rowCount() : 0;

// IDs des 5 plus récents pour badge NEW
$ids_new = [];
$tmp = $pdo->query("SELECT id FROM produits ORDER BY created_at DESC LIMIT 5");
if ($tmp) while ($r = $tmp->fetch()) $ids_new[] = $r['id'];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Nouveautés — E-SHOP</title>
<link rel="stylesheet" href="assets/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="assets/css/perstyle.css">
<style>
body { background:#f8f9fa; }
.page-hero {
    background: linear-gradient(135deg, #000 0%, #ff6600 100%);
    color:#fff; padding:60px 0 45px; text-align:center; position:relative; overflow:hidden;
}
.page-hero::before {
    content:"NEW"; position:absolute; font-size:15rem; font-weight:900;
    color:rgba(255,255,255,.04); top:-30px; left:50%; transform:translateX(-50%);
    letter-spacing:20px; pointer-events:none;
}
.page-hero h1 { font-size:2.4rem; font-weight:800; position:relative; }
.page-hero p  { opacity:.85; position:relative; }
.hero-badge {
    display:inline-block; background:#fff; color:#ff6600;
    font-weight:800; font-size:.8rem; padding:5px 18px;
    border-radius:30px; margin-bottom:15px; letter-spacing:1px;
}
.section-label {
    display:flex; align-items:center; gap:12px; margin-bottom:25px;
}
.section-label strong { font-weight:700; font-size:1.05rem; color:#333; white-space:nowrap; }
.section-label::after { content:""; flex:1; height:2px; background:linear-gradient(to right,#ff6600,transparent); }

/* TRI */
.sort-bar {
    background:#fff; border-radius:12px; padding:12px 20px;
    box-shadow:0 4px 15px rgba(0,0,0,.06);
    display:flex; align-items:center; justify-content:space-between;
    flex-wrap:wrap; gap:10px; margin-bottom:25px;
}
.sort-bar select {
    border:1px solid #ddd; border-radius:8px; padding:6px 12px;
    font-size:.88rem; color:#333; cursor:pointer; outline:none;
}
.sort-bar select:focus { border-color:#ff6600; }

.product-card {
    background:#fff; border-radius:16px; overflow:hidden;
    box-shadow:0 8px 25px rgba(0,0,0,.08);
    transition:transform .3s, box-shadow .3s;
    position:relative; height:100%; display:flex; flex-direction:column;
}
.product-card:hover { transform:translateY(-7px); box-shadow:0 18px 40px rgba(0,0,0,.14); }
.product-card img { width:100%; height:210px; object-fit:cover; }
.card-body-custom { padding:15px; flex:1; display:flex; flex-direction:column; }
.prod-name { font-weight:700; font-size:1rem; color:#222; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; margin-bottom:5px; }
.prod-desc { font-size:.83rem; color:#777; margin-bottom:8px; display:-webkit-box; -webkit-line-clamp:2; -webkit-box-orient:vertical; overflow:hidden; flex:1; }
.prod-price { font-weight:800; color:#ff6600; font-size:1.1rem; }
.prod-date { font-size:.75rem; color:#aaa; margin-top:3px; margin-bottom:6px; }
.btn-add { background:#ff6600; color:#fff; border:none; border-radius:30px; padding:9px; width:100%; font-weight:600; transition:.3s; margin-top:10px; font-size:.9rem; cursor:pointer; }
.btn-add:hover { background:#000; }
.btn-add.in-cart { background:#000; cursor:not-allowed; }
.btn-add.rupture { background:#ccc; color:#666; cursor:not-allowed; }
.badge-new { position:absolute; top:12px; left:12px; background:#ff6600; color:#fff; font-size:.72rem; font-weight:700; padding:4px 12px; border-radius:20px; z-index:2; }
.badge-recent { position:absolute; top:12px; left:12px; background:#555; color:#fff; font-size:.72rem; font-weight:700; padding:4px 12px; border-radius:20px; z-index:2; }
.badge-cat { position:absolute; top:42px; left:12px; background:rgba(0,0,0,.55); color:#fff; font-size:.7rem; padding:3px 10px; border-radius:20px; }
.fav-icon { position:absolute; top:12px; right:14px; font-size:20px; color:#fff; text-shadow:0 1px 4px rgba(0,0,0,.5); cursor:pointer; transition:.3s; z-index:2; }
.fav-icon.active { color:red; }
.stock-badge { font-size:.75rem; margin-top:4px; margin-bottom:4px; }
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
    <button class="navbar-toggler" data-bs-toggle="collapse" data-bs-target="#menu">
        <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="menu">
        <ul class="navbar-nav ms-auto align-items-center gap-2">
            <li class="nav-item"><a class="nav-link" href="index.php">Accueil</a></li>
            <li class="nav-item"><a class="nav-link" href="produits.php">Produits</a></li>
            <li class="nav-item"><a class="nav-link" href="promotions.php">Promotions</a></li>
            <li class="nav-item"><a class="nav-link active" href="nouveautes.php">Nouveautés</a></li>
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
                    <button class="btn search-btn" type="submit"><i class="fa-solid fa-magnifying-glass"></i></button>
                </form>
            </li>
        </ul>
    </div>
</div>
</nav>

<!-- HERO -->
<div class="page-hero">
    <div class="hero-badge">✨ NOUVEAUTÉS</div>
    <h1><i class="fa-solid fa-star me-2"></i>Nos produits</h1>
    <p>Découvrez tous nos produits, du plus récent au plus ancien</p>
</div>

<div class="container py-5">

    <!-- Barre tri + compteur -->
    <div class="sort-bar">
        <div class="section-label mb-0" style="flex:1;">
            <strong>
                <i class="fa fa-clock me-2" style="color:#ff6600;"></i>
                <?php echo $total; ?> produit<?php echo $total > 1 ? 's' : ''; ?> disponible<?php echo $total > 1 ? 's' : ''; ?>
            </strong>
        </div>
        <div class="d-flex align-items-center gap-2">
            <label style="font-size:.85rem;color:#666;white-space:nowrap;">Trier par :</label>
            <select id="triSelect" onchange="window.location='nouveautes.php?tri='+this.value">
                <option value="recent"    <?php echo (!isset($_GET['tri']) || $_GET['tri']==='recent')   ?'selected':''; ?>>Plus récents</option>
                <option value="ancien"    <?php echo (($_GET['tri']??'')==='ancien')  ?'selected':''; ?>>Plus anciens</option>
                <option value="prix_asc"  <?php echo (($_GET['tri']??'')==='prix_asc') ?'selected':''; ?>>Prix croissant</option>
                <option value="prix_desc" <?php echo (($_GET['tri']??'')==='prix_desc')?'selected':''; ?>>Prix décroissant</option>
                <option value="nom"       <?php echo (($_GET['tri']??'')==='nom')      ?'selected':''; ?>>Nom A–Z</option>
            </select>
        </div>
    </div>

    <?php if ($total > 0): ?>
    <div class="row g-4">
    <?php
    // Appliquer le tri GET
    $tri = $_GET['tri'] ?? 'recent';
    if ($tri !== 'recent') {
        // Re-requêter avec le bon tri
        $order2 = match($tri) {
            'ancien'    => "ORDER BY p.created_at ASC",
            'prix_asc'  => "ORDER BY p.prix ASC",
            'prix_desc' => "ORDER BY p.prix DESC",
            'nom'       => "ORDER BY p.nom ASC",
            default     => "ORDER BY p.created_at DESC"
        };
        $result = $pdo->query("
            SELECT p.id, p.nom, p.description, p.prix, p.image, p.stock,
                   p.vues, p.created_at, c.nom AS categorie_nom
            FROM produits p
            LEFT JOIN categories c ON c.id = p.categorie_id
            $order2
        ");
    }

    while ($p = $result->fetch()):
        $inCart   = isset($_SESSION['panier'][$p['id']]);
        $enRupture = ($p['stock'] <= 0);
        $isNew    = in_array($p['id'], $ids_new);
        $dateAjout = date('d/m/Y', strtotime($p['created_at']));
    ?>
    <div class="col-sm-6 col-lg-4 col-xl-3">
    <div class="product-card">

        <?php if ($isNew): ?>
        <span class="badge-new">🆕 NEW</span>
        <?php else: ?>
        <span class="badge-recent">Récent</span>
        <?php endif; ?>

        <?php if ($p['categorie_nom']): ?>
        <span class="badge-cat"><?php echo htmlspecialchars($p['categorie_nom']); ?></span>
        <?php endif; ?>

        <i class="fa-regular fa-heart fav-icon" onclick="toggleFav(this,<?php echo $p['id']; ?>)"></i>

        <a href="produit.php?id=<?php echo $p['id']; ?>">
            <img src="<?php echo htmlspecialchars($p['image']); ?>"
                 alt="<?php echo htmlspecialchars($p['nom']); ?>">
        </a>

        <div class="card-body-custom">
            <div class="prod-name"><?php echo htmlspecialchars($p['nom']); ?></div>
            <div class="prod-desc"><?php echo htmlspecialchars($p['description']); ?></div>
            <div class="prod-price"><?php echo number_format($p['prix'],0,',',' '); ?> FCFA</div>
            <div class="prod-date"><i class="fa fa-calendar-alt me-1"></i>Ajouté le <?php echo $dateAjout; ?></div>

            <?php if ($enRupture): ?>
                <span class="badge bg-danger stock-badge">Rupture de stock</span>
            <?php elseif ($p['stock'] <= 5): ?>
                <span class="badge bg-warning text-dark stock-badge">Plus que <?php echo $p['stock']; ?> en stock</span>
            <?php else: ?>
                <span class="badge bg-success stock-badge">En stock</span>
            <?php endif; ?>

            <?php if ($enRupture): ?>
            <button class="btn-add rupture" disabled><i class="fa fa-ban me-1"></i>Indisponible</button>
            <?php elseif ($inCart): ?>
            <button class="btn-add in-cart" disabled><i class="fa fa-check me-1"></i>Dans le panier</button>
            <?php else: ?>
            <form method="POST" action="ajouterpanier.php">
                <input type="hidden" name="id"    value="<?php echo $p['id']; ?>">
                <input type="hidden" name="nom"   value="<?php echo htmlspecialchars($p['nom']); ?>">
                <input type="hidden" name="prix"  value="<?php echo $p['prix']; ?>">
                <input type="hidden" name="image" value="<?php echo htmlspecialchars($p['image']); ?>">
                <button type="submit" class="btn-add">
                    <i class="fa-solid fa-cart-plus me-1"></i>Ajouter au panier
                </button>
            </form>
            <?php endif; ?>
        </div>
    </div>
    </div>
    <?php endforeach; ?>
    </div>

    <?php else: ?>
    <div class="empty-state">
        <i class="fa-solid fa-box-open"></i>
        <h4>Aucun produit disponible</h4>
        <p>Revenez bientôt !</p>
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
            <li><a href="index.php">Accueil</a></li>
            <li><a href="produits.php">Produits</a></li>
            <li><a href="nouveautes.php">Nouveautés</a></li>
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
function toggleFav(el,id){
    let favs=JSON.parse(localStorage.getItem('favoris')||'[]');
    if(favs.includes(id)){favs=favs.filter(f=>f!==id);el.classList.remove('active');el.classList.replace('fa-solid','fa-regular');showToast('Retiré des favoris');}
    else{favs.push(id);el.classList.add('active');el.classList.replace('fa-regular','fa-solid');showToast('❤️ Ajouté aux favoris !');}
    localStorage.setItem('favoris',JSON.stringify(favs));
}
document.addEventListener('DOMContentLoaded',()=>{
    const favs=JSON.parse(localStorage.getItem('favoris')||'[]');
    document.querySelectorAll('.fav-icon').forEach(el=>{
        const m=el.getAttribute('onclick').match(/\d+/);
        if(m&&favs.includes(parseInt(m[0]))){el.classList.add('active');el.classList.replace('fa-regular','fa-solid');}
    });
});
function showToast(msg){const t=document.getElementById('toast');t.textContent=msg;t.classList.add('show');setTimeout(()=>t.classList.remove('show'),2500);}
</script>
</body>
</html>
