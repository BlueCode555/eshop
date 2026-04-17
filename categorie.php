<?php
session_start();
require_once("connect.php");
require_once("config.php");

if (!isset($_SESSION['panier'])) $_SESSION['panier'] = [];

// Vérification ID catégorie
$id = intval($_GET['id'] ?? 0);
if ($id <= 0) { header("Location: produits.php"); exit(); }

// Charger la catégorie depuis la VRAIE table
$stmt = $pdo->prepare("SELECT id, nom, image FROM categories WHERE id = ?");
$stmt->execute([$id]);
$categorie = $stmt->fetch();
$stmt->close();

if (!$categorie) { header("Location: produits.php"); exit(); }

// Tri
$tri = $_GET['tri'] ?? 'recent';
$order = match($tri) {
    'prix_asc'  => "ORDER BY p.prix ASC",
    'prix_desc' => "ORDER BY p.prix DESC",
    'nom'       => "ORDER BY p.nom ASC",
    'vues'      => "ORDER BY p.vues DESC",
    default     => "ORDER BY p.id DESC"
};

// Produits de cette catégorie
$stmt2 = $pdo->prepare("SELECT p.id, p.nom, p.description, p.prix, p.image, p.stock, p.vues FROM produits p WHERE p.categorie_id = ? $order");
$stmt2->execute([$id]);
$result = $stmt2;
$total  = $result->rowCount();
$stmt2->close();

// Toutes les catégories pour sidebar
$all_cats_arr = $pdo->query("SELECT id, nom FROM categories ORDER BY nom")->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo htmlspecialchars($categorie['nom']); ?> — E-SHOP</title>
<link rel="stylesheet" href="assets/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="assets/css/perstyle.css">
<style>
body { background: #f8f9fa; }
.cat-hero {
    background: linear-gradient(135deg, #000, #ff6600);
    color: #fff; padding: 50px 0 40px; text-align: center;
}
.cat-hero h1 { font-size: 2.2rem; font-weight: 800; }
.cat-hero p  { opacity: .8; }

.filter-bar {
    background: #fff; border-radius: 12px;
    padding: 14px 20px; box-shadow: 0 4px 15px rgba(0,0,0,0.06);
    display: flex; justify-content: space-between;
    align-items: center; flex-wrap: wrap; gap: 10px;
    margin-bottom: 25px;
}
.filter-bar .count { font-weight: 700; color: #333; }
.filter-bar .count span { color: #ff6600; }

/* Sidebar catégories */
.cats-sidebar { background: #fff; border-radius: 14px; padding: 20px; box-shadow: 0 6px 20px rgba(0,0,0,0.07); }
.cats-sidebar h6 { color: #ff6600; font-weight: 700; border-bottom: 2px solid #ff6600; padding-bottom: 6px; margin-bottom: 15px; }
.cats-sidebar a {
    display: flex; align-items: center; gap: 10px;
    padding: 9px 12px; border-radius: 10px; text-decoration: none;
    color: #444; font-size: .88rem; transition: .2s; margin-bottom: 4px;
}
.cats-sidebar a:hover, .cats-sidebar a.active {
    background: rgba(255,102,0,.1); color: #ff6600; font-weight: 600;
}
.cats-sidebar a img {
    width: 32px; height: 28px; object-fit: cover; border-radius: 6px;
}
.cats-sidebar a .cat-icon-placeholder {
    width: 32px; height: 28px; background: #f0f0f0;
    border-radius: 6px; display: flex; align-items: center;
    justify-content: center; color: #ccc; font-size: .75rem;
}

/* Product cards */
.product-card {
    background: #fff; border-radius: 15px; overflow: hidden;
    box-shadow: 0 8px 25px rgba(0,0,0,0.08);
    transition: transform .3s, box-shadow .3s;
    position: relative; height: 100%; display: flex; flex-direction: column;
}
.product-card:hover { transform: translateY(-6px); box-shadow: 0 15px 35px rgba(0,0,0,0.14); }
.product-card img   { width: 100%; height: 200px; object-fit: cover; transition: transform .4s; }
.product-card:hover img { transform: scale(1.04); }
.card-body-custom   { padding: 14px; flex: 1; display: flex; flex-direction: column; }
.prod-name  { font-weight: 700; font-size: .97rem; color: #222; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; margin-bottom: 5px; }
.prod-desc  { font-size: .82rem; color: #777; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; flex: 1; margin-bottom: 8px; }
.prod-price { font-weight: 800; color: #ff6600; font-size: 1.05rem; }
.stock-badge { font-size: .73rem; margin: 4px 0; }

.fav-icon { position: absolute; top: 11px; right: 13px; font-size: 19px; color: #fff; text-shadow: 0 1px 4px rgba(0,0,0,.5); cursor: pointer; transition: .3s; z-index: 2; }
.fav-icon.active { color: red; }

.btn-add {
    background: #ff6600; color: #fff; border: none;
    border-radius: 30px; padding: 8px; width: 100%;
    font-weight: 600; transition: .3s; margin-top: 8px;
    font-size: .88rem; cursor: pointer;
}
.btn-add:hover   { background: #000; }
.btn-add.in-cart { background: #000; cursor: not-allowed; }
.btn-add.rupture { background: #ccc; color: #666; cursor: not-allowed; }

/* Voir détail */
.btn-detail {
    display: block; text-align: center;
    color: #ff6600; font-size: .78rem; text-decoration: none;
    margin-top: 5px; transition: .2s;
}
.btn-detail:hover { color: #000; }

.empty-state { text-align: center; padding: 70px 20px; color: #aaa; }
.empty-state i { font-size: 60px; color: #ff6600; margin-bottom: 20px; display: block; opacity: .4; }

.toast-custom { position: fixed; bottom: 25px; right: 25px; background: #111; color: #fff; padding: 12px 22px; border-radius: 30px; opacity: 0; transform: translateY(20px); transition: .4s; z-index: 9999; }
.toast-custom.show { opacity: 1; transform: translateY(0); }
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
                    <input class="form-control form-control-sm search-input" type="search" name="q" placeholder="Rechercher...">
                    <button class="btn search-btn" type="submit"><i class="fa-solid fa-magnifying-glass"></i></button>
                </form>
            </li>
        </ul>
    </div>
</div>
</nav>

<!-- HERO -->
<div class="cat-hero">
    <h1>
        <i class="fa fa-tag me-2"></i>
        <?php echo htmlspecialchars($categorie['nom']); ?>
    </h1>
    <p><?php echo $total; ?> produit<?php echo $total > 1 ? 's' : ''; ?> dans cette catégorie</p>
</div>

<!-- CONTENU -->
<div class="container py-5">
<div class="row g-4">

    <!-- SIDEBAR -->
    <div class="col-lg-3">
    <div class="cats-sidebar">
        <h6><i class="fa fa-list me-1"></i> Catégories</h6>
        <a href="produits.php"><i class="fa fa-border-all" style="color:#ff6600;font-size:.8rem;"></i> Tous les produits</a>
        <?php foreach ($all_cats_arr as $c): ?>
        <a href="categorie.php?id=<?php echo $c['id']; ?>"
           class="<?php echo ($c['id'] == $id) ? 'active' : ''; ?>">
            <i class="fa fa-tag" style="color:#ff6600;font-size:.75rem;"></i>
            <?php echo htmlspecialchars($c['nom']); ?>
        </a>
        <?php endforeach; ?>
    </div>

    <!-- Tri -->
    <div class="cats-sidebar mt-3">
        <h6><i class="fa fa-sort me-1"></i> Trier par</h6>
        <?php
        $tris = ['recent'=>'Plus récents','prix_asc'=>'Prix croissant','prix_desc'=>'Prix décroissant','nom'=>'Nom A–Z','vues'=>'Plus populaires'];
        foreach ($tris as $val => $label):
        ?>
        <a href="categorie.php?id=<?php echo $id; ?>&tri=<?php echo $val; ?>"
           class="<?php echo ($tri == $val) ? 'active' : ''; ?>">
            <?php echo $label; ?>
        </a>
        <?php endforeach; ?>
    </div>
    </div>

    <!-- PRODUITS -->
    <div class="col-lg-9">

        <!-- Barre filtre -->
        <div class="filter-bar">
            <span class="count">
                <span><?php echo $total; ?></span>
                produit<?php echo $total > 1 ? 's' : ''; ?> —
                <strong><?php echo htmlspecialchars($categorie['nom']); ?></strong>
            </span>
        </div>

        <?php if ($total > 0): ?>
        <div class="row g-4">
        <?php foreach ($all_prods as $p):
            $inCart   = isset($_SESSION['panier'][$p['id']]);
            $rupture  = ($p['stock'] <= 0);
        ?>
        <div class="col-sm-6 col-xl-4">
        <div class="product-card">
            <i class="fa-regular fa-heart fav-icon" onclick="toggleFav(this,<?php echo $p['id']; ?>)"></i>
            <a href="produit.php?id=<?php echo $p['id']; ?>">
                <img src="<?php echo htmlspecialchars($p['image']); ?>"
                     alt="<?php echo htmlspecialchars($p['nom']); ?>">
            </a>
            <div class="card-body-custom">
                <div class="prod-name"><?php echo htmlspecialchars($p['nom']); ?></div>
                <div class="prod-desc"><?php echo htmlspecialchars($p['description']); ?></div>
                <div class="prod-price"><?php echo number_format($p['prix'],0,',',' '); ?> FCFA</div>
                <?php if ($rupture): ?>
                    <span class="badge bg-danger stock-badge">Rupture</span>
                <?php elseif ($p['stock'] <= 5): ?>
                    <span class="badge bg-warning text-dark stock-badge">Plus que <?php echo $p['stock']; ?> en stock</span>
                <?php else: ?>
                    <span class="badge bg-success stock-badge">En stock</span>
                <?php endif; ?>

                <?php if ($rupture): ?>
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
                        <i class="fa fa-cart-plus me-1"></i>Ajouter au panier
                    </button>
                </form>
                <?php endif; ?>
                <a href="produit.php?id=<?php echo $p['id']; ?>" class="btn-detail">
                    <i class="fa fa-eye me-1"></i>Voir le détail
                </a>
            </div>
        </div>
        </div>
        <?php endforeach; ?>
        </div>

        <?php else: ?>
        <div class="empty-state">
            <i class="fa fa-box-open"></i>
            <h4>Aucun produit dans cette catégorie</h4>
            <a href="produits.php" class="btn btn-orange mt-3">Voir tous les produits</a>
        </div>
        <?php endif; ?>
    </div>

</div>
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
            <li><a href="panier.php">Panier</a></li>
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
