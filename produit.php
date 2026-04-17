<?php
session_start();
require_once("connect.php");
require_once("config.php");

if (!isset($_SESSION['panier'])) $_SESSION['panier'] = [];

$id = intval($_GET['id'] ?? 0);
if ($id <= 0) { header("Location: produits.php"); exit(); }

// Charger le produit
$stmt = $pdo->prepare("
    SELECT p.*, c.nom AS categorie_nom
    FROM produits p
    LEFT JOIN categories c ON c.id = p.categorie_id
    WHERE p.id = ?
");
$stmt->execute([$id]);
$produit = $stmt->fetch();
if (!$produit) { header("Location: produits.php"); exit(); }

// Incrémenter vues
$pdo->prepare("UPDATE produits SET vues = vues + 1 WHERE id = ?")->execute([$id]);

// Produits similaires
$similaires = [];
if ($produit['categorie_id']) {
    $stmt2 = $pdo->prepare("
        SELECT id, nom, prix, image, stock
        FROM produits
        WHERE categorie_id = ? AND id != ?
        ORDER BY RAND() LIMIT 4
    ");
    $stmt2->execute([$produit['categorie_id'], $id]);
    $similaires = $stmt2->fetchAll();
}

$inCart    = isset($_SESSION['panier'][$id]);
$enRupture = ($produit['stock'] <= 0);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo htmlspecialchars($produit['nom']); ?> — E-SHOP</title>
<link rel="stylesheet" href="assets/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="assets/css/perstyle.css">
<style>
body { background: #f8f9fa; }
.product-img-wrap { background:#fff; border-radius:18px; overflow:hidden; box-shadow:0 10px 35px rgba(0,0,0,.1); position:relative; }
.product-img-wrap img { width:100%; height:420px; object-fit:cover; }
.badge-cat-det { position:absolute; top:15px; left:15px; background:rgba(0,0,0,.6); color:#fff; padding:5px 14px; border-radius:20px; font-size:.8rem; }
.product-info { background:#fff; border-radius:18px; box-shadow:0 10px 35px rgba(0,0,0,.08); padding:30px; }
.prod-title { font-size:1.7rem; font-weight:800; color:#222; }
.prod-price { font-size:2rem; font-weight:900; color:#ff6600; }
.prod-desc  { color:#666; line-height:1.7; font-size:.95rem; }
.stock-info { display:flex; align-items:center; gap:8px; margin:12px 0; }
.stock-dot  { width:10px; height:10px; border-radius:50%; }
.qty-group { display:flex; align-items:center; border:2px solid #ddd; border-radius:12px; overflow:hidden; width:fit-content; }
.qty-btn { background:#f8f9fa; border:none; width:40px; height:40px; font-size:1.1rem; cursor:pointer; transition:.2s; }
.qty-btn:hover { background:#ff6600; color:#fff; }
.qty-val { width:50px; text-align:center; border:none; border-left:2px solid #ddd; border-right:2px solid #ddd; font-weight:700; font-size:1rem; height:40px; outline:none; }
.btn-add-detail { background:#ff6600; color:#fff; border:none; border-radius:30px; padding:14px 30px; font-weight:700; font-size:1rem; transition:.3s; cursor:pointer; flex:1; }
.btn-add-detail:hover { background:#000; }
.btn-add-detail.in-cart { background:#000; cursor:not-allowed; }
.btn-add-detail.rupture { background:#ccc; color:#666; cursor:not-allowed; }
.detail-list li { padding:10px 0; border-bottom:1px solid #f0f0f0; display:flex; justify-content:space-between; font-size:.9rem; }
.detail-list li:last-child { border-bottom:none; }
.detail-list li span:first-child { color:#888; }
.detail-list li span:last-child  { font-weight:600; }
.mini-card { background:#fff; border-radius:14px; overflow:hidden; box-shadow:0 6px 20px rgba(0,0,0,.07); transition:transform .3s; height:100%; display:flex; flex-direction:column; }
.mini-card:hover { transform:translateY(-5px); }
.mini-card img { width:100%; height:160px; object-fit:cover; }
.mini-card .mc-body { padding:12px; flex:1; display:flex; flex-direction:column; }
.mini-card .mc-name { font-weight:700; font-size:.9rem; color:#222; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
.mini-card .mc-price { color:#ff6600; font-weight:800; font-size:.95rem; flex:1; }
.mc-btn { background:#ff6600; color:#fff; border:none; border-radius:30px; padding:8px; width:100%; font-size:.83rem; font-weight:600; transition:.3s; margin-top:8px; cursor:pointer; }
.mc-btn:hover { background:#000; }
.btn-fav { width:50px; height:50px; border-radius:50%; background:#f8f9fa; border:2px solid #ddd; display:flex; align-items:center; justify-content:center; font-size:1.2rem; cursor:pointer; color:#aaa; transition:.3s; }
.btn-fav.active { color:red; border-color:red; background:#fff0f0; }
.toast-custom { position:fixed; bottom:25px; right:25px; background:#111; color:#fff; padding:12px 22px; border-radius:30px; opacity:0; transform:translateY(20px); transition:.4s; z-index:9999; }
.toast-custom.show { opacity:1; transform:translateY(0); }
.breadcrumb-item a { color:#ff6600; text-decoration:none; }
</style>
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark sticky-top">
<div class="container">
    <a class="navbar-brand fw-bold" href="index.php">E-SHOP</a>
    <button class="navbar-toggler" data-bs-toggle="collapse" data-bs-target="#menu"><span class="navbar-toggler-icon"></span></button>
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

<div class="container py-4">
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="index.php">Accueil</a></li>
            <li class="breadcrumb-item"><a href="produits.php">Produits</a></li>
            <?php if ($produit['categorie_nom']): ?>
            <li class="breadcrumb-item"><a href="produits.php?categorie=<?php echo $produit['categorie_id']; ?>"><?php echo htmlspecialchars($produit['categorie_nom']); ?></a></li>
            <?php endif; ?>
            <li class="breadcrumb-item active"><?php echo htmlspecialchars($produit['nom']); ?></li>
        </ol>
    </nav>

    <div class="row g-4 mb-5">
        <div class="col-lg-5">
        <div class="product-img-wrap">
            <?php if ($produit['categorie_nom']): ?>
            <span class="badge-cat-det"><?php echo htmlspecialchars($produit['categorie_nom']); ?></span>
            <?php endif; ?>
            <img src="<?php echo htmlspecialchars($produit['image']); ?>" alt="<?php echo htmlspecialchars($produit['nom']); ?>">
        </div>
        </div>

        <div class="col-lg-7">
        <div class="product-info">
            <h1 class="prod-title"><?php echo htmlspecialchars($produit['nom']); ?></h1>
            <div class="stock-info">
                <?php if ($enRupture): ?>
                <span class="stock-dot" style="background:#dc3545;"></span>
                <span style="color:#dc3545;font-weight:600;font-size:.9rem;">Rupture de stock</span>
                <?php elseif ($produit['stock'] <= 5): ?>
                <span class="stock-dot" style="background:#ffc107;"></span>
                <span style="color:#e67e22;font-weight:600;font-size:.9rem;">Plus que <?php echo $produit['stock']; ?> en stock !</span>
                <?php else: ?>
                <span class="stock-dot" style="background:#198754;"></span>
                <span style="color:#198754;font-weight:600;font-size:.9rem;">En stock</span>
                <?php endif; ?>
            </div>
            <div class="prod-price mb-3"><?php echo number_format($produit['prix'],0,',',' '); ?> FCFA</div>
            <?php if ($produit['description']): ?>
            <p class="prod-desc mb-4"><?php echo nl2br(htmlspecialchars($produit['description'])); ?></p>
            <?php endif; ?>
            <ul class="detail-list list-unstyled mb-4">
                <?php if ($produit['categorie_nom']): ?>
                <li><span>Catégorie</span><span><?php echo htmlspecialchars($produit['categorie_nom']); ?></span></li>
                <?php endif; ?>
                <li><span>Disponibilité</span><span><?php echo $enRupture ? 'Indisponible' : $produit['stock'].' unité(s)'; ?></span></li>
                <li><span>Référence</span><span>#<?php echo str_pad($produit['id'],4,'0',STR_PAD_LEFT); ?></span></li>
            </ul>

            <?php if (!$enRupture && !$inCart): ?>
            <form method="POST" action="ajouterpanier.php">
                <input type="hidden" name="id"    value="<?php echo $produit['id']; ?>">
                <input type="hidden" name="nom"   value="<?php echo htmlspecialchars($produit['nom']); ?>">
                <input type="hidden" name="prix"  value="<?php echo $produit['prix']; ?>">
                <input type="hidden" name="image" value="<?php echo htmlspecialchars($produit['image']); ?>">
                <div class="mb-3">
                    <label class="form-label fw-semibold" style="font-size:.88rem;">Quantité</label>
                    <div class="qty-group">
                        <button type="button" class="qty-btn" onclick="changeQty(-1)">−</button>
                        <input type="number" class="qty-val" id="qty" name="quantite" value="1" min="1" max="<?php echo $produit['stock']; ?>">
                        <button type="button" class="qty-btn" onclick="changeQty(1)">+</button>
                    </div>
                </div>
                <div class="d-flex gap-3 flex-wrap">
                    <button type="submit" class="btn-add-detail"><i class="fa fa-cart-plus me-2"></i>Ajouter au panier</button>
                    <button type="button" class="btn-fav" id="btnFav" onclick="toggleFav(<?php echo $produit['id']; ?>)">
                        <i class="fa-regular fa-heart"></i>
                    </button>
                </div>
            </form>
            <?php elseif ($inCart): ?>
            <div class="d-flex gap-3">
                <button class="btn-add-detail in-cart" disabled><i class="fa fa-check me-2"></i>Déjà dans le panier</button>
                <a href="panier.php" class="btn-add-detail text-center text-decoration-none" style="background:#000;"><i class="fa fa-cart-shopping me-2"></i>Voir le panier</a>
            </div>
            <?php else: ?>
            <button class="btn-add-detail rupture" disabled><i class="fa fa-ban me-2"></i>Indisponible</button>
            <?php endif; ?>

            <div class="mt-3">
                <?php
                $msg = "Bonjour E-SHOP 👋\n\nJe suis intéressé par :\n• *".$produit['nom']."*\n• Prix : ".number_format($produit['prix'],0,',',' ')." FCFA\n• Réf : #".str_pad($produit['id'],4,'0',STR_PAD_LEFT)."\n\nPouvez-vous me donner plus d'informations ?";
                ?>
                <a href="https://wa.me/<?php echo ADMIN_WHATSAPP; ?>?text=<?php echo urlencode($msg); ?>"
                   target="_blank" class="btn w-100 text-white fw-bold mt-2"
                   style="background:#25D366;border-radius:30px;">
                    <i class="fa-brands fa-whatsapp me-2"></i>Commander via WhatsApp
                </a>
            </div>
        </div>
        </div>
    </div>

    <?php if (!empty($similaires)): ?>
    <div class="mb-5">
        <h4 class="fw-bold mb-4"><span style="color:#ff6600;">|</span> Produits similaires</h4>
        <div class="row g-3">
        <?php foreach ($similaires as $s):
            $sInCart  = isset($_SESSION['panier'][$s['id']]);
            $sRupture = ($s['stock'] <= 0);
        ?>
        <div class="col-6 col-md-3">
        <div class="mini-card">
            <a href="produit.php?id=<?php echo $s['id']; ?>"><img src="<?php echo htmlspecialchars($s['image']); ?>" alt="<?php echo htmlspecialchars($s['nom']); ?>"></a>
            <div class="mc-body">
                <div class="mc-name"><?php echo htmlspecialchars($s['nom']); ?></div>
                <div class="mc-price"><?php echo number_format($s['prix'],0,',',' '); ?> FCFA</div>
                <?php if ($sRupture): ?>
                <button class="mc-btn" style="background:#ccc;color:#666;" disabled>Indisponible</button>
                <?php elseif ($sInCart): ?>
                <button class="mc-btn" style="background:#000;" disabled><i class="fa fa-check me-1"></i>Dans le panier</button>
                <?php else: ?>
                <form method="POST" action="ajouterpanier.php">
                    <input type="hidden" name="id"    value="<?php echo $s['id']; ?>">
                    <input type="hidden" name="nom"   value="<?php echo htmlspecialchars($s['nom']); ?>">
                    <input type="hidden" name="prix"  value="<?php echo $s['prix']; ?>">
                    <input type="hidden" name="image" value="<?php echo htmlspecialchars($s['image']); ?>">
                    <button type="submit" class="mc-btn"><i class="fa fa-cart-plus me-1"></i>Ajouter</button>
                </form>
                <?php endif; ?>
            </div>
        </div>
        </div>
        <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>
</div>

<footer class="footer pt-5 pb-3">
<div class="container">
<div class="row g-4">
    <div class="col-md-4"><h4 class="footer-logo">E-SHOP</h4><p>Votre boutique en ligne de confiance.</p></div>
    <div class="col-md-4"><h5 class="footer-title">Navigation</h5><ul class="list-unstyled footer-links"><li><a href="index.php">Accueil</a></li><li><a href="produits.php">Produits</a></li><li><a href="panier.php">Panier</a></li></ul></div>
    <div class="col-md-4"><h5 class="footer-title">Contact</h5><p><i class="bi bi-geo-alt"></i> Cotonou, Bénin</p><p><i class="bi bi-envelope"></i> contact@eshop.com</p></div>
</div>
<hr><div class="text-center"><p>© 2026 — E-SHOP | BluekCode</p></div>
</div>
</footer>

<div id="toast" class="toast-custom"></div>
<script src="assets/js/bootstrap.bundle.min.js"></script>
<script>
function changeQty(delta) {
    const input = document.getElementById('qty');
    let val = parseInt(input.value) + delta;
    if (val < 1) val = 1;
    if (val > parseInt(input.max)) val = parseInt(input.max);
    input.value = val;
}
function toggleFav(id) {
    const btn = document.getElementById('btnFav');
    const icon = btn.querySelector('i');
    let favs = JSON.parse(localStorage.getItem('favoris') || '[]');
    if (favs.includes(id)) {
        favs = favs.filter(f => f !== id);
        btn.classList.remove('active');
        icon.classList.replace('fa-solid','fa-regular');
        showToast('Retiré des favoris');
    } else {
        favs.push(id);
        btn.classList.add('active');
        icon.classList.replace('fa-regular','fa-solid');
        showToast('❤️ Ajouté aux favoris !');
    }
    localStorage.setItem('favoris', JSON.stringify(favs));
}
document.addEventListener('DOMContentLoaded', () => {
    const id = <?php echo $produit['id']; ?>;
    const favs = JSON.parse(localStorage.getItem('favoris') || '[]');
    if (favs.includes(id)) {
        const btn = document.getElementById('btnFav');
        btn?.classList.add('active');
        btn?.querySelector('i')?.classList.replace('fa-regular','fa-solid');
    }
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
