<?php
session_start();
require_once("connect.php");

if (!isset($_SESSION['panier'])) $_SESSION['panier'] = [];

// ── FILTRES depuis GET ──────────────────────────────────────
$search   = trim($_GET['q']         ?? '');
$cat_id   = intval($_GET['categorie'] ?? 0);
$tri      = $_GET['tri']            ?? 'recent';
$prix_min = intval($_GET['prix_min'] ?? 0);
$prix_max = intval($_GET['prix_max'] ?? 0); // 0 = pas de limite

// Catégories pour le filtre
$cats_sidebar = $pdo->query("SELECT id, nom FROM categories ORDER BY nom")->fetchAll();

// ── CONSTRUCTION REQUÊTE ───────────────────────────────────
$conditions = [];

if ($search !== '')
    $conditions[] = "(p.nom LIKE '%" . addslashes($search) . "%' OR p.description LIKE '%" . addslashes($search) . "%')";

if ($cat_id > 0)
    $conditions[] = "p.categorie_id = $cat_id";

if ($prix_min > 0)
    $conditions[] = "p.prix >= $prix_min";

if ($prix_max > 0)
    $conditions[] = "p.prix <= $prix_max";

$where = !empty($conditions) ? "WHERE " . implode(" AND ", $conditions) : "";

$order = match($tri) {
    'prix_asc'  => "ORDER BY p.prix ASC",
    'prix_desc' => "ORDER BY p.prix DESC",
    'nom'       => "ORDER BY p.nom ASC",
    'vues'      => "ORDER BY p.vues DESC",
    default     => "ORDER BY p.id DESC"
};

$sql = "
    SELECT p.id, p.nom, p.description, p.prix, p.image, p.stock, p.vues,
           c.nom AS categorie_nom
    FROM produits p
    LEFT JOIN categories c ON c.id = p.categorie_id
    $where $order
";

$result         = $pdo->query($sql);
$total_produits = $result ? $result->rowCount() : 0;

// Prix min/max global pour les sliders
$prix_range = $pdo->query("SELECT MIN(prix) as pmin, MAX(prix) as pmax FROM produits")->fetch();
$global_min = (int)($prix_range['pmin'] ?? 0);
$global_max = (int)($prix_range['pmax'] ?? 100000);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Produits — E-SHOP</title>
<link rel="stylesheet" href="assets/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="assets/css/perstyle.css">
<style>
body { background:#f8f9fa; }
.page-hero { background:linear-gradient(135deg,#ff6600,#000); color:#fff; padding:50px 0 40px; text-align:center; }
.page-hero h1 { font-size:2.2rem; font-weight:800; }

/* ── SIDEBAR FILTRE ── */
.filter-card {
    background:#fff; border-radius:15px; padding:22px;
    box-shadow:0 6px 20px rgba(0,0,0,.08);
    position:sticky; top:80px;
}
.filter-card .filter-title {
    color:#ff6600; font-weight:700; font-size:.95rem;
    border-bottom:2px solid #ff6600; padding-bottom:8px; margin-bottom:15px;
    display:flex; align-items:center; gap:6px;
}
.filter-card label { font-weight:600; font-size:.83rem; color:#555; margin-bottom:4px; display:block; }
.filter-card .form-control,
.filter-card .form-select {
    border-radius:8px; padding:9px 12px;
    border:1.5px solid #e5e5e5; font-size:.88rem; transition:.2s;
}
.filter-card .form-control:focus,
.filter-card .form-select:focus { border-color:#ff6600; box-shadow:0 0 0 3px rgba(255,102,0,.1); }

/* Catégorie pills */
.cat-pills { display:flex; flex-direction:column; gap:4px; }
.cat-pill {
    display:flex; align-items:center; gap:8px;
    padding:7px 12px; border-radius:8px; cursor:pointer;
    font-size:.85rem; color:#444; transition:.2s;
    border:1.5px solid transparent; text-decoration:none;
}
.cat-pill:hover   { background:#fff5f0; border-color:#ff6600; color:#ff6600; }
.cat-pill.active  { background:#ff6600; color:#fff; font-weight:700; }
.cat-pill .dot    { width:8px; height:8px; border-radius:50%; background:#ff6600; flex-shrink:0; }
.cat-pill.active .dot { background:#fff; }

/* Tri pills */
.tri-pills { display:flex; flex-direction:column; gap:4px; }
.tri-pill {
    padding:7px 12px; border-radius:8px; cursor:pointer;
    font-size:.84rem; color:#444; transition:.2s;
    border:1.5px solid transparent; text-decoration:none;
    display:flex; align-items:center; gap:6px;
}
.tri-pill:hover  { background:#fff5f0; border-color:#ff6600; color:#ff6600; }
.tri-pill.active { background:#ff6600; color:#fff; font-weight:700; }

/* Prix range */
.prix-inputs { display:flex; gap:8px; align-items:center; }
.prix-inputs input { flex:1; }
.prix-sep { color:#aaa; font-size:.8rem; }
.btn-apply {
    background:#ff6600; color:#fff; border:none;
    border-radius:8px; padding:9px; width:100%;
    font-weight:600; font-size:.88rem; transition:.3s; cursor:pointer; margin-top:8px;
}
.btn-apply:hover { background:#000; }
.btn-reset-link {
    display:block; text-align:center; color:#aaa;
    font-size:.8rem; margin-top:8px; text-decoration:none; transition:.2s;
}
.btn-reset-link:hover { color:#ff6600; }

/* Barre résultats */
.results-bar {
    background:#fff; border-radius:12px; padding:12px 18px;
    box-shadow:0 4px 15px rgba(0,0,0,.05);
    display:flex; justify-content:space-between;
    align-items:center; flex-wrap:wrap; gap:8px; margin-bottom:20px;
}
.results-bar .count { font-weight:700; color:#333; font-size:.92rem; }
.results-bar .count span { color:#ff6600; font-size:1.1rem; }

/* Filtres actifs */
.active-filters { display:flex; flex-wrap:wrap; gap:6px; margin-bottom:15px; }
.filter-tag {
    background:#fff3e0; color:#ff6600; border:1px solid #ff6600;
    padding:3px 10px; border-radius:20px; font-size:.78rem; font-weight:600;
    display:flex; align-items:center; gap:5px;
}
.filter-tag a { color:#ff6600; text-decoration:none; font-weight:700; }

/* Cards */
.product-card {
    background:#fff; border-radius:15px; overflow:hidden;
    box-shadow:0 8px 25px rgba(0,0,0,.07);
    transition:transform .3s, box-shadow .3s;
    position:relative; height:100%; display:flex; flex-direction:column;
}
.product-card:hover { transform:translateY(-6px); box-shadow:0 15px 35px rgba(0,0,0,.13); }
.product-card img { width:100%; height:195px; object-fit:cover; transition:transform .4s; }
.product-card:hover img { transform:scale(1.04); }
.card-body-custom { padding:14px; flex:1; display:flex; flex-direction:column; }
.prod-name { font-weight:700; font-size:.97rem; color:#222; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; margin-bottom:4px; }
.prod-desc { font-size:.82rem; color:#777; display:-webkit-box; -webkit-line-clamp:2; -webkit-box-orient:vertical; overflow:hidden; flex:1; margin-bottom:8px; }
.prod-price { font-weight:800; color:#ff6600; font-size:1.05rem; }
.badge-cat-mini { position:absolute; top:10px; left:10px; background:rgba(0,0,0,.55); color:#fff; font-size:.68rem; padding:3px 9px; border-radius:20px; }
.fav-icon { position:absolute; top:10px; right:12px; font-size:18px; color:#fff; text-shadow:0 1px 4px rgba(0,0,0,.5); cursor:pointer; transition:.3s; z-index:2; }
.fav-icon.active { color:red; }
.btn-add { background:#ff6600; color:#fff; border:none; border-radius:30px; padding:8px; width:100%; font-weight:600; transition:.3s; margin-top:8px; font-size:.88rem; cursor:pointer; }
.btn-add:hover { background:#000; }
.btn-add.in-cart { background:#000; cursor:not-allowed; }
.btn-add.rupture { background:#ccc; color:#666; cursor:not-allowed; }
.btn-detail { display:block; text-align:center; color:#ff6600; font-size:.75rem; text-decoration:none; margin-top:4px; }
.btn-detail:hover { color:#000; }

.empty-state { text-align:center; padding:70px 20px; color:#aaa; }
.empty-state i { font-size:60px; color:#ff6600; margin-bottom:20px; display:block; opacity:.3; }

.toast-custom { position:fixed; bottom:25px; right:25px; background:#111; color:#fff; padding:12px 22px; border-radius:30px; opacity:0; transform:translateY(20px); transition:.4s; z-index:9999; }
.toast-custom.show { opacity:1; transform:translateY(0); }

@media(max-width:991px){ .filter-card { position:static; margin-bottom:20px; } }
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
            <li class="nav-item"><a class="nav-link active" href="produits.php">Produits</a></li>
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
                           value="<?php echo htmlspecialchars($search); ?>">
                    <button class="btn search-btn" type="submit">
                        <i class="fa-solid fa-magnifying-glass"></i>
                    </button>
                </form>
            </li>
        </ul>
    </div>
</div>
</nav>

<!-- HERO -->
<div class="page-hero">
    <h1><i class="fa-solid fa-bag-shopping me-2"></i>Nos Produits</h1>
    <p>Qualité garantie — prix compétitifs</p>
</div>

<div class="container py-4">
<div class="row g-4">

    <!-- ══ SIDEBAR FILTRE ══════════════════════════════ -->
    <div class="col-lg-3">
    <div class="filter-card">

        <div class="filter-title"><i class="fa fa-sliders"></i> Filtres</div>

        <!-- 1. Recherche rapide -->
        <div class="mb-3">
            <label>Recherche</label>
            <div class="input-group">
                <input type="text" id="searchInput" class="form-control"
                       placeholder="Nom, description..."
                       value="<?php echo htmlspecialchars($search); ?>">
                <button class="btn" style="background:#ff6600;color:#fff;border-radius:0 8px 8px 0;"
                        onclick="applyFilter()">
                    <i class="fa fa-search"></i>
                </button>
            </div>
        </div>

        <!-- 2. Catégories -->
        <div class="mb-3">
            <label>Catégorie</label>
            <div class="cat-pills">
                <a href="<?php echo buildUrl(['categorie'=>null]); ?>"
                   class="cat-pill <?php echo $cat_id===0?'active':''; ?>">
                    <span class="dot"></span> Toutes les catégories
                </a>
                <?php foreach ($cats_sidebar as $cat): ?>
                <a href="<?php echo buildUrl(['categorie'=>$cat['id']]); ?>"
                   class="cat-pill <?php echo $cat_id==$cat['id']?'active':''; ?>">
                    <span class="dot"></span>
                    <?php echo htmlspecialchars($cat['nom']); ?>
                </a>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- 3. Prix -->
        <div class="mb-3">
            <label>Fourchette de prix (FCFA)</label>
            <div class="prix-inputs">
                <input type="number" id="prixMin" class="form-control" placeholder="Min"
                       value="<?php echo $prix_min > 0 ? $prix_min : ''; ?>"
                       min="0">
                <span class="prix-sep">—</span>
                <input type="number" id="prixMax" class="form-control" placeholder="Max"
                       value="<?php echo $prix_max > 0 ? $prix_max : ''; ?>"
                       min="0">
            </div>
            <button class="btn-apply" onclick="applyFilter()">
                <i class="fa fa-check me-1"></i>Appliquer le prix
            </button>
        </div>

        <!-- 4. Tri -->
        <div class="mb-2">
            <label>Trier par</label>
            <div class="tri-pills">
                <?php
                $tris = [
                    'recent'    => ['<i class="fa fa-clock"></i>', 'Plus récents'],
                    'vues'      => ['<i class="fa fa-fire"></i>',  'Plus populaires'],
                    'prix_asc'  => ['<i class="fa fa-arrow-up"></i>',   'Prix croissant'],
                    'prix_desc' => ['<i class="fa fa-arrow-down"></i>', 'Prix décroissant'],
                    'nom'       => ['<i class="fa fa-font"></i>', 'Nom A–Z'],
                ];
                foreach ($tris as $val => [$icon, $label]):
                ?>
                <a href="<?php echo buildUrl(['tri'=>$val]); ?>"
                   class="tri-pill <?php echo $tri===$val?'active':''; ?>">
                    <?php echo $icon; ?> <?php echo $label; ?>
                </a>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Reset -->
        <a href="produits.php" class="btn-reset-link">
            <i class="fa fa-rotate-left me-1"></i>Réinitialiser tous les filtres
        </a>

    </div>
    </div>

    <!-- ══ GRILLE PRODUITS ══════════════════════════════ -->
    <div class="col-lg-9">

        <!-- Filtres actifs -->
        <?php
        $active = [];
        if ($search !== '') $active[] = ['Recherche: '.$search, buildUrl(['q'=>null])];
        if ($cat_id > 0) {
            $cn = $pdo->query("SELECT nom FROM categories WHERE id=$cat_id")->fetch();
            $active[] = ['Catégorie: '.($cn['nom']??''), buildUrl(['categorie'=>null])];
        }
        if ($prix_min > 0) $active[] = ['Min: '.number_format($prix_min,0,',',' ').' F', buildUrl(['prix_min'=>null])];
        if ($prix_max > 0) $active[] = ['Max: '.number_format($prix_max,0,',',' ').' F', buildUrl(['prix_max'=>null])];
        if ($tri !== 'recent') $active[] = ['Tri: '.$tris[$tri][1], buildUrl(['tri'=>null])];
        ?>
        <?php if (!empty($active)): ?>
        <div class="active-filters">
            <?php foreach ($active as [$label, $url]): ?>
            <span class="filter-tag">
                <?php echo htmlspecialchars($label); ?>
                <a href="<?php echo $url; ?>">✕</a>
            </span>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <!-- Barre résultats -->
        <div class="results-bar">
            <span class="count">
                <span><?php echo $total_produits; ?></span>
                produit<?php echo $total_produits > 1 ? 's' : ''; ?> trouvé<?php echo $total_produits > 1 ? 's' : ''; ?>
                <?php if ($search): ?>
                    pour « <em><?php echo htmlspecialchars($search); ?></em> »
                <?php endif; ?>
            </span>
            <span style="font-size:.8rem;color:#999;">
                <?php echo $tris[$tri][1] ?? 'Plus récents'; ?>
            </span>
        </div>

        <?php if ($total_produits > 0): ?>
        <div class="row g-3">
        <?php foreach ($all_products as $p):
            $inCart   = isset($_SESSION['panier'][$p['id']]);
            $rupture  = ($p['stock'] <= 0);
        ?>
        <div class="col-sm-6 col-xl-4">
        <div class="product-card">
            <?php if ($p['categorie_nom']): ?>
            <span class="badge-cat-mini"><?php echo htmlspecialchars($p['categorie_nom']); ?></span>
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

                <?php if ($rupture): ?>
                    <span class="badge bg-danger mt-1" style="font-size:.72rem;">Rupture</span>
                <?php elseif ($p['stock'] <= 5): ?>
                    <span class="badge bg-warning text-dark mt-1" style="font-size:.72rem;">Plus que <?php echo $p['stock']; ?> en stock</span>
                <?php else: ?>
                    <span class="badge bg-success mt-1" style="font-size:.72rem;">En stock</span>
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
            <i class="fa-solid fa-box-open"></i>
            <h4>Aucun produit trouvé</h4>
            <p>Essayez de modifier vos filtres.</p>
            <a href="produits.php" class="btn btn-orange mt-2">
                <i class="fa fa-rotate-left me-1"></i>Réinitialiser
            </a>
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
// ── Construire URL avec paramètres mis à jour ───────────────
// (version JS pour la recherche et les prix)
function applyFilter() {
    const params = new URLSearchParams(window.location.search);

    const search  = document.getElementById('searchInput').value.trim();
    const prixMin = document.getElementById('prixMin').value.trim();
    const prixMax = document.getElementById('prixMax').value.trim();

    if (search) params.set('q', search); else params.delete('q');
    if (prixMin) params.set('prix_min', prixMin); else params.delete('prix_min');
    if (prixMax) params.set('prix_max', prixMax); else params.delete('prix_max');

    window.location = 'produits.php?' + params.toString();
}

// Appliquer avec la touche Entrée dans la recherche
document.getElementById('searchInput').addEventListener('keydown', e => {
    if (e.key === 'Enter') applyFilter();
});

// Favoris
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

<?php
// ── Fonction utilitaire : construire URL en gardant les params actifs ──
function buildUrl(array $overrides): string {
    $params = [];
    if (!empty($_GET['q']))         $params['q']         = $_GET['q'];
    if (!empty($_GET['categorie'])) $params['categorie'] = $_GET['categorie'];
    if (!empty($_GET['tri']))       $params['tri']        = $_GET['tri'];
    if (!empty($_GET['prix_min']))  $params['prix_min']   = $_GET['prix_min'];
    if (!empty($_GET['prix_max']))  $params['prix_max']   = $_GET['prix_max'];

    foreach ($overrides as $k => $v) {
        if ($v === null) unset($params[$k]);
        else $params[$k] = $v;
    }
    return 'produits.php' . (!empty($params) ? '?' . http_build_query($params) : '');
}
?>
