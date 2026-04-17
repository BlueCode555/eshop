<?php
session_start();
require_once("connect.php");
require_once("config.php");

if (!isset($_SESSION['panier'])) $_SESSION['panier'] = [];

// Vider le panier
if (isset($_POST['vider_panier'])) {
    $_SESSION['panier'] = [];
    header("Location: panier.php"); exit();
}

// Mise à jour quantité
if (isset($_POST['update_qty']) && isset($_POST['update_id'])) {
    $pid = $_POST['update_id'];
    $qty = max(1, intval($_POST['update_qty']));
    if (isset($_SESSION['panier'][$pid])) {
        $_SESSION['panier'][$pid]['quantite'] = $qty;
    }
    header("Location: panier.php"); exit();
}

// Supprimer un article (via panier_action.php — géré ici aussi)
if (isset($_POST['delete_id'])) {
    unset($_SESSION['panier'][$_POST['delete_id']]);
    header("Location: panier.php"); exit();
}

// Calcul totaux
$total       = 0;
$nb_articles = 0;
foreach ($_SESSION['panier'] as $item) {
    $total       += $item['prix'] * $item['quantite'];
    $nb_articles += $item['quantite'];
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Mon Panier — E-SHOP</title>
<link rel="stylesheet" href="assets/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="assets/css/perstyle.css">
<style>
body { background: #f8f9fa; }
.cart-hero {
    background: linear-gradient(135deg, #000, #ff6600);
    color: #fff; padding: 40px 0 30px; text-align: center;
}
.cart-hero h1 { font-size: 2rem; font-weight: 800; }

/* TABLE */
.cart-wrapper { background: #fff; border-radius: 16px; box-shadow: 0 8px 30px rgba(0,0,0,0.08); overflow:hidden; }
.cart-table thead th { background:#111; color:#fff; font-size:.82rem; padding:14px 16px; border:none; }
.cart-table tbody tr { border-bottom:1px solid #f5f5f5; }
.cart-table tbody tr:last-child { border-bottom:none; }
.cart-table td { padding:14px 16px; vertical-align:middle; border:none; }

.cart-img { width:68px; height:62px; object-fit:cover; border-radius:10px; box-shadow:0 3px 10px rgba(0,0,0,0.1); }

.qty-group { display:flex; align-items:center; border:1px solid #ddd; border-radius:8px; overflow:hidden; width:fit-content; }
.qty-btn { background:#f8f9fa; border:none; width:30px; height:30px; font-size:.95rem; cursor:pointer; transition:.2s; }
.qty-btn:hover { background:#ff6600; color:#fff; }
.qty-val { width:38px; text-align:center; border:none; border-left:1px solid #ddd; border-right:1px solid #ddd; font-weight:700; font-size:.88rem; height:30px; outline:none; }

.subtotal-cell { font-weight:800; color:#ff6600; white-space:nowrap; }
.btn-del { background:transparent; border:1px solid #ffcdd2; color:#dc3545; border-radius:8px; width:32px; height:32px; display:flex; align-items:center; justify-content:center; cursor:pointer; transition:.2s; font-size:.82rem; }
.btn-del:hover { background:#dc3545; color:#fff; }

/* RÉCAP */
.recap-card { background:#fff; border-radius:16px; box-shadow:0 8px 30px rgba(0,0,0,0.08); padding:25px; position:sticky; top:80px; }
.recap-row { display:flex; justify-content:space-between; align-items:center; margin-bottom:12px; font-size:.9rem; color:#555; }
.recap-total { display:flex; justify-content:space-between; align-items:center; margin-top:16px; padding-top:16px; border-top:2px solid #f0f0f0; font-size:1.1rem; font-weight:800; }
.recap-total span:last-child { color:#ff6600; font-size:1.3rem; }

.btn-whatsapp-cmd {
    background: #25D366; color:#fff; border:none;
    border-radius:30px; padding:14px; width:100%;
    font-weight:700; font-size:1rem; transition:.3s; cursor:pointer; margin-top:15px;
}
.btn-whatsapp-cmd:hover { background:#128C7E; }

.btn-continue-shopping {
    display:block; text-align:center; background:#f8f9fa; color:#333;
    border-radius:30px; padding:11px; font-weight:600; font-size:.9rem;
    text-decoration:none; margin-top:10px; transition:.3s; border:1px solid #ddd;
}
.btn-continue-shopping:hover { background:#000; color:#fff; }

.btn-vider { display:block; text-align:center; color:#dc3545; font-size:.82rem;
             cursor:pointer; background:none; border:none; width:100%; margin-top:12px; }
.btn-vider:hover { text-decoration:underline; }

/* Vide */
.empty-cart { text-align:center; padding:80px 20px; }
.empty-cart i { font-size:70px; color:#ff6600; display:block; margin-bottom:20px; opacity:.3; }
.empty-cart h4 { color:#555; font-weight:700; }

.toast-custom { position:fixed; bottom:25px; right:25px; background:#111; color:#fff; padding:12px 22px; border-radius:30px; opacity:0; transform:translateY(20px); transition:.4s; z-index:9999; font-size:.9rem; }
.toast-custom.show { opacity:1; transform:translateY(0); }

@media(max-width:768px){
    .hide-mobile { display:none !important; }
    .cart-img { width:52px; height:48px; }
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
                    <span class="cart-count"><?php echo $nb_articles; ?></span>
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

<div class="cart-hero">
    <h1><i class="fa fa-cart-shopping me-2"></i>Mon Panier</h1>
    <p><?php echo $nb_articles > 0 ? "$nb_articles article".($nb_articles>1?'s':'')." dans votre panier" : "Votre panier est vide"; ?></p>
</div>

<div class="container py-5">

<?php if (count($_SESSION['panier']) > 0): ?>

<div class="row g-4 align-items-start">

    <!-- LISTE -->
    <div class="col-lg-8">
    <div class="cart-wrapper">
    <table class="table cart-table mb-0">
        <thead>
            <tr>
                <th colspan="2">Produit</th>
                <th class="hide-mobile">Prix unit.</th>
                <th>Quantité</th>
                <th>Sous-total</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($_SESSION['panier'] as $key => $item):
            $subtotal = $item['prix'] * $item['quantite'];
        ?>
        <tr>
            <td style="width:85px;">
                <?php if ($item['image']): ?>
                <img src="<?php echo htmlspecialchars($item['image']); ?>" class="cart-img">
                <?php else: ?>
                <div class="cart-img" style="background:#eee;display:flex;align-items:center;justify-content:center;color:#ccc;">
                    <i class="fa fa-image"></i>
                </div>
                <?php endif; ?>
            </td>
            <td>
                <div style="font-weight:700;font-size:.93rem;"><?php echo htmlspecialchars($item['nom']); ?></div>
                <div style="font-size:.78rem;color:#aaa;"><?php echo number_format($item['prix'],0,',',' '); ?> FCFA / unité</div>
            </td>
            <td class="hide-mobile" style="color:#666;font-size:.9rem;">
                <?php echo number_format($item['prix'],0,',',' '); ?> FCFA
            </td>
            <td>
                <!-- Quantité avec form hidden -->
                <form method="POST" action="panier.php" style="display:inline;">
                    <input type="hidden" name="update_id" value="<?php echo $key; ?>">
                    <div class="qty-group">
                        <button type="button" class="qty-btn" onclick="changeQty('<?php echo $key; ?>',-1)">−</button>
                        <input type="number" name="update_qty" class="qty-val"
                               id="qty-<?php echo $key; ?>"
                               value="<?php echo $item['quantite']; ?>" min="1" max="99"
                               onchange="this.form.submit()">
                        <button type="button" class="qty-btn" onclick="changeQty('<?php echo $key; ?>',1)">+</button>
                    </div>
                    <button type="submit" id="sbm-<?php echo $key; ?>" style="display:none;"></button>
                </form>
            </td>
            <td class="subtotal-cell"><?php echo number_format($subtotal,0,',',' '); ?> F</td>
            <td>
                <form method="POST" action="panier.php">
                    <input type="hidden" name="delete_id" value="<?php echo $key; ?>">
                    <button type="submit" class="btn-del"><i class="fa fa-trash"></i></button>
                </form>
            </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
    <div class="mt-3">
        <a href="produits.php" style="color:#ff6600;font-size:.88rem;text-decoration:none;">
            <i class="fa fa-arrow-left me-1"></i>Continuer mes achats
        </a>
    </div>
    </div>

    <!-- RÉCAPITULATIF -->
    <div class="col-lg-4">
    <div class="recap-card">
        <h5 class="fw-bold mb-4"><i class="fa fa-receipt me-2" style="color:#ff6600;"></i>Récapitulatif</h5>

        <div class="recap-row">
            <span>Articles</span>
            <span><?php echo $nb_articles; ?> article<?php echo $nb_articles>1?'s':''; ?></span>
        </div>
        <div class="recap-row">
            <span>Sous-total</span>
            <span><?php echo number_format($total,0,',',' '); ?> FCFA</span>
        </div>
        <div class="recap-row">
            <span>Livraison</span>
            <span class="text-success fw-semibold">Gratuite</span>
        </div>

        <div class="recap-total">
            <span>Total</span>
            <span><?php echo number_format($total,0,',',' '); ?> FCFA</span>
        </div>

        <!-- Payer par MoMo -->
        <a href="paiement.php" class="btn-whatsapp-cmd text-decoration-none text-center d-block"
           style="background:linear-gradient(135deg,#FFCC00,#ff6600);color:#000;">
            <i class="fa fa-mobile-screen-button me-2"></i>
            Payer par Mobile Money
        </a>

        <!-- Commander via WhatsApp -->
        <button class="btn-whatsapp-cmd mt-2" onclick="commanderWhatsApp()">
            <i class="fa-brands fa-whatsapp me-2" style="font-size:1.1rem;"></i>
            Commander via WhatsApp
        </button>

        <a href="produits.php" class="btn-continue-shopping">
            <i class="fa fa-bag-shopping me-1"></i>Continuer mes achats
        </a>

        <form method="POST" action="panier.php"
              onsubmit="return confirm('Vider tout le panier ?')">
            <button type="submit" name="vider_panier" class="btn-vider">
                <i class="fa fa-trash me-1"></i>Vider le panier
            </button>
        </form>
    </div>
    </div>

</div>

<?php else: ?>
<div class="empty-cart">
    <i class="fa fa-cart-shopping"></i>
    <h4>Votre panier est vide</h4>
    <p>Ajoutez des produits pour commencer vos achats !</p>
    <a href="produits.php" class="btn btn-orange mt-3 px-5 py-2">
        <i class="fa fa-bag-shopping me-2"></i>Découvrir les produits
    </a>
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
            <li><a href="panier.php">Panier</a></li>
        </ul>
    </div>
    <div class="col-md-4">
        <h5 class="footer-title">Contact</h5>
        <p><i class="bi bi-geo-alt"></i> Cotonou, Bénin</p>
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
const WHATSAPP = '<?php echo ADMIN_WHATSAPP; ?>';

// Panier JSON pour WhatsApp
const panierData = <?php
    $items = [];
    foreach ($_SESSION['panier'] as $item) {
        $items[] = [
            'nom'      => $item['nom'],
            'prix'     => $item['prix'],
            'quantite' => $item['quantite'],
            'subtotal' => $item['prix'] * $item['quantite']
        ];
    }
    echo json_encode($items);
?>;
const totalGeneral = <?php echo $total; ?>;

function commanderWhatsApp() {
    if (panierData.length === 0) return;

    let msg = "Bonjour E-SHOP 👋\n\nJe souhaite passer la commande suivante :\n\n";
    panierData.forEach((item, i) => {
        msg += `${i+1}. *${item.nom}*\n`;
        msg += `   Qté: ${item.quantite} × ${item.prix.toLocaleString('fr-FR')} FCFA`;
        msg += ` = ${item.subtotal.toLocaleString('fr-FR')} FCFA\n\n`;
    });
    msg += `━━━━━━━━━━━━━━\n`;
    msg += `*TOTAL : ${totalGeneral.toLocaleString('fr-FR')} FCFA*\n\n`;
    msg += `Merci de me confirmer la disponibilité et les modalités de livraison. 🙏`;

    window.open(`https://wa.me/${WHATSAPP}?text=${encodeURIComponent(msg)}`, '_blank');
}

function changeQty(key, delta) {
    const input = document.getElementById('qty-' + key);
    let val = parseInt(input.value) + delta;
    if (val < 1) val = 1;
    input.value = val;
    clearTimeout(input._t);
    input._t = setTimeout(() => {
        document.getElementById('sbm-' + key).click();
    }, 700);
}

function showToast(msg) {
    const t = document.getElementById('toast');
    t.textContent = msg;
    t.classList.add('show');
    setTimeout(() => t.classList.remove('show'), 2500);
}
</script>
</body>
</html>