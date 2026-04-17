<?php
require_once("layout-admin.php");
require_once("connect.php");

// Stats dynamiques
$nb_produits   = $pdo->query("SELECT COUNT(*) as n FROM produits")->fetchColumn();
$nb_categories = $pdo->query("SELECT COUNT(*) as n FROM categories")->fetchColumn();
// Table visiteurs peut ne pas exister
$r_vis = $pdo->query("SELECT COUNT(*) as n FROM visiteurs");
$nb_visiteurs = $r_vis ? $r_vis->fetch()['n'] : 0;

// Table panier en BD peut ne pas exister (panier géré en session)
$r_pan = $pdo->query("SELECT COUNT(DISTINCT session_id) as n FROM panier");
$nb_panier = $r_pan ? $r_pan->fetch()['n'] : 0;
$stock_faible  = $pdo->query("SELECT COUNT(*) as n FROM produits WHERE stock > 0 AND stock <= 5")->fetchColumn();
$en_rupture    = $pdo->query("SELECT COUNT(*) as n FROM produits WHERE stock = 0")->fetchColumn();
$valeur_stock  = $pdo->query("SELECT COALESCE(SUM(prix * stock),0) as total FROM produits")->fetchColumn();

// Vérifier colonne promotion
$cols = $pdo->query("SHOW COLUMNS FROM produits LIKE 'promotion'");
$has_promo = ($cols && $cols->rowCount() > 0);
$nb_promo = $has_promo ? $pdo->query("SELECT COUNT(*) as n FROM produits WHERE promotion=1")->fetchColumn() : 0;

// Produits récents
$produits_recents_all = $pdo->query("
    SELECT p.id, p.nom, p.prix, p.stock, p.image, c.nom AS categorie
    FROM produits p LEFT JOIN categories c ON c.id = p.categorie_id
    ORDER BY p.created_at DESC LIMIT 6
")->fetchAll();

// Top 5 plus vus
$top_vus_all = $pdo->query("SELECT id, nom, vues, prix FROM produits ORDER BY vues DESC LIMIT 5")->fetchAll();

// Favoris par produit (depuis localStorage côté serveur on ne peut pas → on affiche depuis table favoris BD)
// Table favoris peut ne pas exister
$top_favoris = null;
$check_fav = $pdo->query("SHOW TABLES LIKE 'favoris'");
if ($check_fav && $check_fav->rowCount() > 0) {
    $top_favoris_all = $pdo->query("
        SELECT p.id, p.nom, p.prix, p.image, COUNT(f.id) as nb_favs
        FROM favoris f
        JOIN produits p ON p.id = f.produit_id
        GROUP BY f.produit_id
        ORDER BY nb_favs DESC
        LIMIT 5
    ")->fetchAll();
}

// Stock par catégorie
$stock_cats_all = $pdo->query("
    SELECT c.nom, COALESCE(SUM(p.stock),0) as total_stock, COUNT(p.id) as nb_prod
    FROM categories c
    LEFT JOIN produits p ON p.categorie_id = c.id
    GROUP BY c.id ORDER BY total_stock DESC LIMIT 6
")->fetchAll();
$cat_labels = []; $cat_stock = []; $cat_nb = [];
foreach ($stock_cats_all as $r) {

    $cat_labels[] = $r['nom'];
    $cat_stock[]  = (int)$r['total_stock'];
    $cat_nb[]     = (int)$r['nb_prod'];
}

// Graphe produits par catégorie (pour le bar chart)
$cat_prods_all = $pdo->query("
    SELECT c.nom, COUNT(p.id) as nb
    FROM categories c LEFT JOIN produits p ON p.categorie_id = c.id
    GROUP BY c.id ORDER BY nb DESC LIMIT 6
")->fetchAll();
$bar_labels = []; $bar_data = [];
foreach ($cat_prods_all as $r) {
    $bar_labels[] = $r['nom']; $bar_data[] = (int)$r['nb'];
}
?>

<!-- ALERTES -->
<?php if ($en_rupture > 0 || $stock_faible > 0): ?>
<div class="alert mb-4" style="background:#fff3cd;border-left:4px solid #ff6600;border-radius:10px;">
    <i class="fa fa-triangle-exclamation me-2" style="color:#ff6600;"></i>
    <?php if ($en_rupture > 0): ?><strong><?php echo $en_rupture; ?> produit<?php echo $en_rupture>1?'s':''; ?> en rupture</strong> &nbsp;|&nbsp;<?php endif; ?>
    <?php if ($stock_faible > 0): ?><strong><?php echo $stock_faible; ?> produit<?php echo $stock_faible>1?'s':''; ?> stock faible</strong><?php endif; ?>
    &nbsp;— <a href="modifier-produit.php" style="color:#ff6600;">Gérer →</a>
</div>
<?php endif; ?>

<!-- STATS -->
<div class="row g-3 mb-4">
<?php
$cards = [
    ['label'=>'Produits',      'val'=>$nb_produits,   'icon'=>'fa-box',          'color'=>'#ff6600','url'=>'ajouter-produit.php'],
    ['label'=>'Catégories',    'val'=>$nb_categories, 'icon'=>'fa-list',         'color'=>'#198754','url'=>'categories.php'],
    ['label'=>'Visiteurs',     'val'=>number_format($nb_visiteurs,0,',',' '), 'icon'=>'fa-users','color'=>'#0d6efd','url'=>'#'],
    ['label'=>'Paniers actifs','val'=>$nb_panier,     'icon'=>'fa-cart-shopping','color'=>'#dc3545','url'=>'#'],
    ['label'=>'En promotion',  'val'=>$nb_promo,      'icon'=>'fa-tags',         'color'=>'#cc0000','url'=>'gerer-promotions.php'],
    ['label'=>'Valeur stock',  'val'=>number_format($valeur_stock,0,',',' ').' F','icon'=>'fa-coins','color'=>'#6f42c1','url'=>'#'],
];
foreach ($cards as $c): ?>
<div class="col-6 col-lg-4 col-xl-2">
<a href="<?php echo $c['url']; ?>" class="card border-0 shadow-sm p-3 text-decoration-none"
   style="border-radius:14px;border-left:4px solid <?php echo $c['color']; ?> !important;display:block;">
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <div class="text-muted" style="font-size:.75rem;"><?php echo $c['label']; ?></div>
            <div class="fw-bold" style="font-size:1.3rem;color:#222;"><?php echo $c['val']; ?></div>
        </div>
        <div style="width:40px;height:40px;background:<?php echo $c['color']; ?>22;border-radius:10px;display:flex;align-items:center;justify-content:center;">
            <i class="fa <?php echo $c['icon']; ?>" style="color:<?php echo $c['color']; ?>;font-size:1.1rem;"></i>
        </div>
    </div>
</a>
</div>
<?php endforeach; ?>
</div>

<!-- GRAPHES -->
<div class="row g-3 mb-4">

    <!-- Bar : produits par catégorie -->
    <div class="col-lg-5">
    <div class="card border-0 shadow-sm p-3" style="border-radius:14px;">
        <h6 class="fw-bold mb-3"><i class="fa fa-chart-bar me-2" style="color:#ff6600;"></i>Produits par catégorie</h6>
        <canvas id="catChart" height="200"></canvas>
    </div>
    </div>

    <!-- Stock par catégorie -->
    <div class="col-lg-4">
    <div class="card border-0 shadow-sm p-3" style="border-radius:14px;">
        <h6 class="fw-bold mb-3"><i class="fa fa-layer-group me-2" style="color:#ff6600;"></i>Stock par catégorie</h6>
        <?php if (!empty($cat_labels)): ?>
        <?php foreach ($cat_labels as $i => $label): ?>
        <?php $pct = $cat_stock[0] > 0 ? round(($cat_stock[$i] / max($cat_stock)) * 100) : 0; ?>
        <div class="mb-2">
            <div class="d-flex justify-content-between" style="font-size:.8rem;">
                <span class="text-truncate" style="max-width:120px;"><?php echo htmlspecialchars($label); ?></span>
                <span class="fw-bold"><?php echo number_format($cat_stock[$i],0,',',' '); ?> unités</span>
            </div>
            <div style="height:8px;background:#f0f0f0;border-radius:10px;overflow:hidden;">
                <div style="height:100%;width:<?php echo $pct; ?>%;background:#ff6600;border-radius:10px;transition:.5s;"></div>
            </div>
        </div>
        <?php endforeach; ?>
        <?php else: ?>
        <p class="text-muted small">Aucune catégorie.</p>
        <?php endif; ?>
    </div>
    </div>

    <!-- Indicateurs -->
    <div class="col-lg-3">
    <div class="card border-0 shadow-sm p-3 h-100" style="border-radius:14px;">
        <h6 class="fw-bold mb-3"><i class="fa fa-gauge me-2" style="color:#ff6600;"></i>Indicateurs</h6>
        <ul class="list-group list-group-flush">
            <li class="list-group-item d-flex justify-content-between px-0 py-2">
                <span style="font-size:.82rem;"><i class="fa fa-box-open me-1 text-warning"></i>Stock faible</span>
                <span class="badge bg-warning text-dark"><?php echo $stock_faible; ?></span>
            </li>
            <li class="list-group-item d-flex justify-content-between px-0 py-2">
                <span style="font-size:.82rem;"><i class="fa fa-ban me-1 text-danger"></i>Rupture</span>
                <span class="badge bg-danger"><?php echo $en_rupture; ?></span>
            </li>
            <li class="list-group-item d-flex justify-content-between px-0 py-2">
                <span style="font-size:.82rem;"><i class="fa fa-tags me-1" style="color:#cc0000;"></i>En promo</span>
                <span class="badge" style="background:#cc0000;"><?php echo $nb_promo; ?></span>
            </li>
            <li class="list-group-item d-flex justify-content-between px-0 py-2">
                <span style="font-size:.82rem;"><i class="fa fa-cart-shopping me-1 text-primary"></i>Paniers</span>
                <span class="badge bg-primary"><?php echo $nb_panier; ?></span>
            </li>
        </ul>
    </div>
    </div>

</div>

<!-- PRODUITS RÉCENTS + TOP FAVORIS + TOP VUS -->
<div class="row g-3 mb-4">

    <!-- Produits récents -->
    <div class="col-lg-6">
    <div class="card border-0 shadow-sm" style="border-radius:14px;">
    <div class="card-body p-3">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h6 class="fw-bold mb-0"><i class="fa fa-clock me-2" style="color:#ff6600;"></i>Produits récents</h6>
            <a href="ajouter-produit.php" class="btn btn-sm text-white px-3" style="background:#ff6600;border-radius:20px;font-size:.78rem;">
                <i class="fa fa-plus me-1"></i>Ajouter
            </a>
        </div>
        <div class="table-responsive">
        <table class="table table-hover align-middle mb-0" style="font-size:.83rem;">
            <thead class="table-light">
                <tr><th>Image</th><th>Nom</th><th>Prix</th><th>Stock</th><th></th></tr>
            </thead>
            <tbody>
            <?php if (!empty($produits_recents_all)):
                  foreach ($produits_recents_all as $p): ?>
            <tr>
                <td>
                    <?php if ($p['image'] && file_exists($p['image'])): ?>
                    <img src="<?php echo htmlspecialchars($p['image']); ?>" style="width:38px;height:34px;object-fit:cover;border-radius:7px;">
                    <?php else: ?>
                    <div style="width:38px;height:34px;background:#f0f0f0;border-radius:7px;display:flex;align-items:center;justify-content:center;color:#ccc;"><i class="fa fa-image" style="font-size:.75rem;"></i></div>
                    <?php endif; ?>
                </td>
                <td class="fw-semibold text-truncate" style="max-width:120px;"><?php echo htmlspecialchars($p['nom']); ?></td>
                <td style="color:#ff6600;font-weight:700;"><?php echo number_format($p['prix'],0,',',' '); ?></td>
                <td>
                    <?php if ($p['stock']==0): ?><span class="badge bg-danger" style="font-size:.7rem;">Rupture</span>
                    <?php elseif ($p['stock']<=5): ?><span class="badge bg-warning text-dark" style="font-size:.7rem;"><?php echo $p['stock']; ?></span>
                    <?php else: ?><span class="badge bg-success" style="font-size:.7rem;"><?php echo $p['stock']; ?></span>
                    <?php endif; ?>
                </td>
                <td>
                    <div class="d-flex gap-1">
                        <a href="modifier-produit.php?id=<?php echo $p['id']; ?>" class="btn btn-sm btn-outline-warning"><i class="fa fa-edit"></i></a>
                        <a href="supprimer-produit.php?id=<?php echo $p['id']; ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Supprimer ?')"><i class="fa fa-trash"></i></a>
                    </div>
                </td>
            </tr>
            <?php endforeach; else: ?>
            <tr><td colspan="5" class="text-center text-muted py-3">Aucun produit.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
        </div>
    </div>
    </div>
    </div>

    <!-- Top Favoris -->
    <div class="col-lg-3">
    <div class="card border-0 shadow-sm p-3 h-100" style="border-radius:14px;">
        <h6 class="fw-bold mb-3"><i class="fa fa-heart me-2 text-danger"></i>Top Favoris</h6>
        <?php
        if (!empty($top_favoris_all)):
        $rang = 1;
        foreach ($top_favoris_all as $f): ?>
        <div class="d-flex align-items-center gap-2 mb-2">
            <span style="width:24px;height:24px;min-width:24px;background:<?php echo $rang==1?'#dc3545':($rang==2?'#888':'#ddd'); ?>;border-radius:50%;display:flex;align-items:center;justify-content:center;color:<?php echo $rang<=2?'#fff':'#666'; ?>;font-size:.7rem;font-weight:700;">
                <?php echo $rang; ?>
            </span>
            <?php if ($f['image'] && file_exists($f['image'])): ?>
            <img src="<?php echo htmlspecialchars($f['image']); ?>" style="width:30px;height:28px;object-fit:cover;border-radius:6px;">
            <?php endif; ?>
            <div style="flex:1;min-width:0;">
                <div class="fw-semibold text-truncate" style="font-size:.8rem;"><?php echo htmlspecialchars($f['nom']); ?></div>
                <div style="font-size:.7rem;color:#aaa;"><?php echo $f['nb_favs']; ?> ❤️</div>
            </div>
        </div>
        <?php $rang++; endforeach;
        else: ?>
        <p class="text-muted small">Aucun favori enregistré.</p>
        <small class="text-muted">Les favoris apparaissent lorsque des clients ajoutent des produits à leurs favoris.</small>
        <?php endif; ?>
    </div>
    </div>

    <!-- Top Vus -->
    <div class="col-lg-3">
    <div class="card border-0 shadow-sm p-3 h-100" style="border-radius:14px;">
        <h6 class="fw-bold mb-3"><i class="fa fa-fire me-2" style="color:#ff6600;"></i>Top Vus</h6>
        <?php
        $rang = 1;
        if (!empty($top_vus_all)):
        foreach ($top_vus_all as $t): ?>
        <div class="d-flex align-items-center gap-2 mb-2">
            <span style="width:24px;height:24px;min-width:24px;background:<?php echo $rang==1?'#ff6600':($rang==2?'#888':'#ddd'); ?>;border-radius:50%;display:flex;align-items:center;justify-content:center;color:<?php echo $rang<=2?'#fff':'#666'; ?>;font-size:.7rem;font-weight:700;">
                <?php echo $rang; ?>
            </span>
            <div style="flex:1;min-width:0;">
                <div class="fw-semibold text-truncate" style="font-size:.8rem;"><?php echo htmlspecialchars($t['nom']); ?></div>
                <div style="font-size:.7rem;color:#aaa;"><?php echo number_format($t['prix'],0,',',' '); ?> F</div>
            </div>
            <span class="badge" style="background:#fff3e0;color:#ff6600;font-size:.7rem;"><?php echo $t['vues']; ?> vues</span>
        </div>
        <?php $rang++; endforeach;
        else: ?>
        <p class="text-muted small">Aucune vue.</p>
        <?php endif; ?>
    </div>
    </div>

</div>

<!-- ACCÈS RAPIDES -->
<div class="row g-3 mb-2">
<?php
$shortcuts = [
    ['icon'=>'fa-plus',       'label'=>'Ajouter produit',    'url'=>'ajouter-produit.php',  'color'=>'#ff6600'],
    ['icon'=>'fa-edit',       'label'=>'Modifier produit',   'url'=>'modifier-produit.php', 'color'=>'#0d6efd'],
    ['icon'=>'fa-trash',      'label'=>'Supprimer produit',  'url'=>'supprimer-produit.php','color'=>'#dc3545'],
    ['icon'=>'fa-tags',       'label'=>'Gérer promotions',   'url'=>'gerer-promotions.php', 'color'=>'#cc0000'],
    ['icon'=>'fa-list',       'label'=>'Catégories',         'url'=>'categories.php',       'color'=>'#6f42c1'],
    ['icon'=>'fa-globe',      'label'=>'Voir boutique',      'url'=>'index.php',            'color'=>'#198754'],
];
foreach ($shortcuts as $s): ?>
<div class="col-6 col-md-4 col-lg-2">
<a href="<?php echo $s['url']; ?>" class="card border-0 shadow-sm text-decoration-none text-center p-3 h-100"
   style="border-radius:14px;transition:.25s;"
   onmouseover="this.style.transform='translateY(-4px)'"
   onmouseout="this.style.transform='translateY(0)'">
    <div style="width:44px;height:44px;background:<?php echo $s['color']; ?>22;border-radius:12px;display:flex;align-items:center;justify-content:center;margin:0 auto 8px;">
        <i class="fa <?php echo $s['icon']; ?>" style="color:<?php echo $s['color']; ?>;font-size:1.1rem;"></i>
    </div>
    <div class="fw-semibold" style="font-size:.79rem;color:#333;"><?php echo $s['label']; ?></div>
</a>
</div>
<?php endforeach; ?>
</div>

</div>
</body>
</html>

<script src="assets/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
new Chart(document.getElementById('catChart'), {
    type: 'bar',
    data: {
        labels: <?php echo json_encode($bar_labels); ?>,
        datasets: [{ label: 'Produits', data: <?php echo json_encode($bar_data); ?>,
            backgroundColor: ['rgba(255,102,0,.8)','rgba(13,110,253,.7)','rgba(25,135,84,.7)',
                              'rgba(220,53,69,.7)','rgba(111,66,193,.7)','rgba(108,117,125,.7)'],
            borderRadius: 8, borderSkipped: false }]
    },
    options: { responsive: true, plugins: { legend: { display: false } },
        scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } }, x: { grid: { display: false } } }
    }
});
</script>
