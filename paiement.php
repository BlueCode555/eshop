<?php
session_start();
require_once("connect.php");
require_once("config.php");

if (!isset($_SESSION['panier']) || count($_SESSION['panier']) === 0) {
    header("Location: panier.php");
    exit();
}

// Calcul total
$total       = 0;
$nb_articles = 0;
foreach ($_SESSION['panier'] as $item) {
    $total       += $item['prix'] * $item['quantite'];
    $nb_articles += $item['quantite'];
}

$success  = false;
$errors   = [];
$commande = null;

function genRef(): string {
    return 'CMD-' . strtoupper(substr(md5(uniqid(mt_rand(), true)), 0, 8));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom       = trim($_POST['nom']        ?? '');
    $tel       = trim($_POST['telephone']  ?? '');
    $adresse   = trim($_POST['adresse']    ?? '');
    $mode      = $_POST['mode_paiement']   ?? '';
    $momo_num  = trim($_POST['momo_num']   ?? '');

    if ($nom === '')  $errors[] = "Votre nom complet est obligatoire.";
    if ($tel === '')  $errors[] = "Votre numéro de téléphone est obligatoire.";
    if (!in_array($mode, ['mtn_momo','moov_money','celtis'])) $errors[] = "Veuillez choisir un mode de paiement.";
    if ($momo_num === '') $errors[] = "Le numéro mobile money est obligatoire.";
    elseif (!preg_match('/^\d{8,10}$/', $momo_num)) $errors[] = "Numéro invalide (8 à 10 chiffres uniquement).";

    if (empty($errors)) {
        $op_val = match($mode) {
            'mtn_momo'   => 'mtn',
            'moov_money' => 'moov',
            'celtis'     => 'celtis',
            default      => ''
        };

        $details_arr = [];
        foreach ($_SESSION['panier'] as $item) {
            $details_arr[] = [
                'id'        => $item['id'],
                'nom'       => $item['nom'],
                'prix'      => $item['prix'],
                'quantite'  => $item['quantite'],
                'sous_total'=> $item['prix'] * $item['quantite'],
            ];
        }
        $details_json = json_encode($details_arr, JSON_UNESCAPED_UNICODE);
        $ref          = genRef();
        $session_id   = session_id();

        if ($pdo->query("SHOW TABLES LIKE 'commandes'")->rowCount() > 0) {
            $stmt = $pdo->prepare("
                INSERT INTO commandes (reference, nom_client, telephone, adresse, mode_paiement, numero_momo, operateur, montant_total, statut, details, session_id)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'en_attente', ?, ?)
            ");
            $stmt->execute([$ref, $nom, $tel, $adresse, $mode, $momo_num, $op_val, $total, $details_json, $session_id]);
            $commande_id = $pdo->lastInsertId();
            

            if ($pdo->query("SHOW TABLES LIKE 'commande_produits'")->rowCount() > 0) {
                foreach ($_SESSION['panier'] as $item) {
                    $pid  = intval($item['id']);
                    $pnom = $item['nom'];
                    $ppx  = floatval($item['prix']);
                    $pqty = intval($item['quantite']);
                    $psub = $ppx * $pqty;
                    $pdo->prepare("INSERT INTO commande_produits (commande_id, produit_id, nom_produit, prix, quantite, sous_total) VALUES (?,?,?,?,?,?)")->execute([(int)$commande_id, $pid, $pnom, $ppx, $pqty, $psub]);
                    
                    $pdo->prepare("UPDATE produits SET stock = stock - ? WHERE id = ? AND stock >= ?")->execute([$pqty, $pid, $pqty]);
                }
            }
        }

        $success  = true;
        $commande = compact('ref','nom','tel','adresse','mode','op_val','momo_num','total','details_arr');
        $_SESSION['panier'] = [];
        $nb_articles        = 0;
    }
}

$panier_snapshot = $_SESSION['panier'] ?? [];

// Infos opérateurs
$operateurs = [
    'mtn_momo'   => ['label'=>'MTN MoMo',   'emoji'=>'🟡', 'color'=>'#FFCC00', 'text'=>'#000', 'ussd'=>'*880#', 'bg'=>'#fffde7', 'border'=>'#FFCC00'],
    'moov_money' => ['label'=>'Moov Money', 'emoji'=>'🔵', 'color'=>'#0057A8', 'text'=>'#fff', 'ussd'=>'*155#', 'bg'=>'#e8f0fe', 'border'=>'#0057A8'],
    'celtis'     => ['label'=>'Celtis',     'emoji'=>'🟢', 'color'=>'#009900', 'text'=>'#fff', 'ussd'=>'*144#', 'bg'=>'#e8f5e9', 'border'=>'#009900'],
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Paiement Mobile Money — E-SHOP</title>
<link rel="stylesheet" href="assets/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="assets/css/perstyle.css">
<style>

/* ── GLOBAL ─────────────────────────────────────────── */
body { background: #f0f2f5; font-family: 'Segoe UI', sans-serif; }

/* ── HERO ───────────────────────────────────────────── */
.pay-hero {
    background: linear-gradient(135deg, #0a0a0a 0%, #1a1a1a 40%, #ff6600 100%);
    color: #fff;
    padding: 55px 0 100px;
    text-align: center;
    position: relative;
    overflow: hidden;
}
.pay-hero::before {
    content: "";
    position: absolute;
    width: 500px; height: 500px;
    background: radial-gradient(circle, rgba(255,102,0,.2) 0%, transparent 70%);
    top: -100px; right: -100px;
    border-radius: 50%;
}
.pay-hero::after {
    content: "";
    position: absolute;
    width: 300px; height: 300px;
    background: radial-gradient(circle, rgba(255,102,0,.15) 0%, transparent 70%);
    bottom: -50px; left: -50px;
    border-radius: 50%;
}
.pay-hero h1 { font-size: 2rem; font-weight: 800; position: relative; z-index: 1; }
.pay-hero p  { opacity: .75; position: relative; z-index: 1; font-size: .95rem; }
.hero-icons { display: flex; justify-content: center; gap: 15px; margin-top: 20px; position: relative; z-index: 1; }
.hero-op-pill {
    background: rgba(255,255,255,.12);
    backdrop-filter: blur(8px);
    border: 1px solid rgba(255,255,255,.2);
    border-radius: 30px; padding: 8px 18px;
    font-size: .82rem; font-weight: 600; color: #fff;
    display: flex; align-items: center; gap: 6px;
}

/* ── CARTE PRINCIPALE FLOTTANTE ─────────────────────── */
.main-card {
    background: #fff;
    border-radius: 24px;
    box-shadow: 0 25px 60px rgba(0,0,0,.12);
    margin-top: -60px;
    position: relative;
    z-index: 10;
    overflow: hidden;
}
.main-card-header {
    background: linear-gradient(90deg, #ff6600, #ff8c00);
    padding: 20px 28px;
    color: #fff;
}
.main-card-header h5 { margin: 0; font-weight: 800; font-size: 1.05rem; }
.main-card-body { padding: 28px; }

/* ── ÉTAPES ─────────────────────────────────────────── */
.steps-bar {
    display: flex;
    margin-bottom: 30px;
    position: relative;
}
.steps-bar::before {
    content: "";
    position: absolute;
    top: 20px; left: 20px; right: 20px;
    height: 2px; background: #e0e0e0; z-index: 0;
}
.step-item {
    flex: 1; text-align: center; position: relative; z-index: 1;
}
.step-circle {
    width: 40px; height: 40px; border-radius: 50%;
    background: #e0e0e0; color: #aaa;
    display: flex; align-items: center; justify-content: center;
    margin: 0 auto 8px; font-size: .9rem; font-weight: 700;
    transition: .3s;
}
.step-item.done   .step-circle { background: #198754; color: #fff; }
.step-item.active .step-circle { background: #ff6600; color: #fff; box-shadow: 0 0 0 4px rgba(255,102,0,.2); }
.step-label { font-size: .75rem; font-weight: 600; color: #aaa; }
.step-item.done   .step-label { color: #198754; }
.step-item.active .step-label { color: #ff6600; }

/* ── CHAMPS FORMULAIRE ──────────────────────────────── */
.field-group { margin-bottom: 20px; }
.field-group label {
    font-weight: 700; font-size: .83rem;
    color: #444; margin-bottom: 6px; display: flex;
    align-items: center; gap: 6px;
}
.field-group label i { color: #ff6600; width: 14px; }
.field-input {
    width: 100%; border: 2px solid #e8e8e8;
    border-radius: 12px; padding: 13px 16px;
    font-size: .95rem; transition: .25s; outline: none;
    background: #fafafa;
}
.field-input:focus {
    border-color: #ff6600;
    background: #fff;
    box-shadow: 0 0 0 4px rgba(255,102,0,.08);
}
.field-input.error { border-color: #dc3545; background: #fff5f5; }

/* ── SÉLECTEUR OPÉRATEUR ────────────────────────────── */
.op-grid { display: grid; grid-template-columns: repeat(3,1fr); gap: 12px; }
.op-card {
    border: 2px solid #e8e8e8; border-radius: 16px;
    padding: 16px 10px; text-align: center; cursor: pointer;
    transition: .25s; position: relative; background: #fafafa;
}
.op-card:hover { transform: translateY(-3px); box-shadow: 0 8px 20px rgba(0,0,0,.08); }
.op-card.selected { transform: translateY(-3px); }
.op-card input { display: none; }
.op-emoji { font-size: 2rem; display: block; margin-bottom: 6px; }
.op-name  { font-weight: 700; font-size: .82rem; color: #333; }
.op-sub   { font-size: .7rem; color: #999; margin-top: 2px; }
.op-check {
    position: absolute; top: -8px; right: -8px;
    width: 22px; height: 22px; border-radius: 50%;
    background: #ff6600; color: #fff;
    display: none; align-items: center; justify-content: center;
    font-size: .65rem;
}
.op-card.selected .op-check { display: flex; }

/* ── CHAMP NUMÉRO MOMO ──────────────────────────────── */
.momo-field-wrap {
    position: relative;
}
.momo-op-badge {
    position: absolute; left: 14px; top: 50%;
    transform: translateY(-50%);
    font-size: .8rem; font-weight: 700;
    padding: 4px 10px; border-radius: 20px;
    pointer-events: none;
}
.momo-field-wrap .field-input {
    padding-left: 90px;
}

/* ── BOUTON PAYER ───────────────────────────────────── */
.btn-pay-main {
    width: 100%; padding: 16px;
    background: linear-gradient(135deg, #ff6600, #ff8c00);
    color: #fff; border: none; border-radius: 16px;
    font-weight: 800; font-size: 1.05rem;
    cursor: pointer; transition: .3s;
    box-shadow: 0 8px 25px rgba(255,102,0,.35);
    display: flex; align-items: center; justify-content: center; gap: 10px;
    margin-top: 10px;
}
.btn-pay-main:hover {
    transform: translateY(-2px);
    box-shadow: 0 12px 35px rgba(255,102,0,.45);
}
.btn-pay-main:active { transform: translateY(0); }

/* ── RECAP SIDEBAR ──────────────────────────────────── */
.recap-sidebar {
    background: #fff;
    border-radius: 20px;
    box-shadow: 0 10px 30px rgba(0,0,0,.08);
    overflow: hidden;
    position: sticky; top: 20px;
}
.recap-header {
    background: #111; color: #fff;
    padding: 16px 20px;
}
.recap-header h6 { margin: 0; font-weight: 700; font-size: .92rem; }
.recap-body { padding: 20px; }
.recap-item {
    display: flex; justify-content: space-between;
    align-items: center; padding: 10px 0;
    border-bottom: 1px solid #f5f5f5; font-size: .86rem;
}
.recap-item:last-child { border: none; }
.recap-item-name { color: #444; flex: 1; padding-right: 10px; }
.recap-item-qty  { color: #aaa; font-size: .78rem; }
.recap-item-price{ font-weight: 700; color: #333; white-space: nowrap; }
.recap-divider { height: 1px; background: #f0f0f0; margin: 12px 0; }
.recap-total {
    display: flex; justify-content: space-between; align-items: center;
    padding: 12px 0 0;
}
.recap-total-label { font-weight: 800; color: #222; }
.recap-total-amount { font-weight: 900; font-size: 1.3rem; color: #ff6600; }

/* Sécurité badges */
.security-badges {
    display: flex; flex-direction: column; gap: 8px;
    padding: 16px 20px; background: #f8f9fa;
    border-top: 1px solid #f0f0f0;
}
.sec-badge {
    display: flex; align-items: center; gap: 8px;
    font-size: .78rem; color: #666;
}
.sec-badge i { width: 16px; }

/* Erreurs */
.error-box {
    background: #fff5f5; border: 1.5px solid #ffcdd2;
    border-radius: 12px; padding: 14px 16px; margin-bottom: 20px;
}
.error-box .err-item {
    display: flex; align-items: center; gap: 8px;
    font-size: .85rem; color: #c62828; margin-bottom: 4px;
}
.error-box .err-item:last-child { margin: 0; }

/* ── PAGE DE CONFIRMATION ───────────────────────────── */
.confirm-wrap { max-width: 600px; margin: -60px auto 0; position: relative; z-index: 10; }

.confirm-card {
    background: #fff; border-radius: 24px;
    box-shadow: 0 25px 60px rgba(0,0,0,.12);
    overflow: hidden;
}
.confirm-header {
    background: linear-gradient(135deg, #1a1a2e, #16213e);
    padding: 40px 30px; text-align: center; color: #fff;
}
.confirm-header .success-icon {
    width: 80px; height: 80px; border-radius: 50%;
    background: linear-gradient(135deg, #198754, #20c997);
    display: flex; align-items: center; justify-content: center;
    margin: 0 auto 20px; font-size: 2rem;
    box-shadow: 0 10px 30px rgba(25,135,84,.4);
}
.confirm-header h3 { font-weight: 800; margin-bottom: 8px; }
.confirm-ref {
    display: inline-block; background: #ff6600; color: #fff;
    padding: 6px 20px; border-radius: 30px; font-weight: 800;
    font-size: .95rem; margin-top: 10px; letter-spacing: 1px;
}
.confirm-amount { font-size: 2.8rem; font-weight: 900; color: #ff6600; margin: 15px 0 0; }
.confirm-amount small { font-size: 1rem; color: #aaa; }

.confirm-body { padding: 28px; }

.op-info-bar {
    display: flex; align-items: center; gap: 12px;
    padding: 14px 18px; border-radius: 14px; margin-bottom: 20px;
}
.op-info-bar .op-logo { font-size: 1.8rem; }
.op-info-bar .op-details h6 { margin: 0; font-weight: 800; font-size: .95rem; }
.op-info-bar .op-details span { font-size: .82rem; opacity: .7; }

.steps-guide {
    background: #f8f9fa; border-radius: 14px; padding: 18px; margin-bottom: 20px;
}
.steps-guide h6 { font-weight: 800; font-size: .88rem; margin-bottom: 12px; color: #333; }
.guide-step {
    display: flex; align-items: flex-start; gap: 12px; margin-bottom: 10px;
}
.guide-step:last-child { margin: 0; }
.guide-num {
    width: 26px; height: 26px; min-width: 26px; border-radius: 50%;
    background: #ff6600; color: #fff;
    display: flex; align-items: center; justify-content: center;
    font-size: .75rem; font-weight: 800; margin-top: 1px;
}
.guide-text { font-size: .86rem; color: #555; line-height: 1.5; }
.guide-text strong { color: #222; }

.order-summary {
    border: 1.5px solid #f0f0f0; border-radius: 14px; overflow: hidden; margin-bottom: 20px;
}
.order-summary-header {
    background: #f8f9fa; padding: 10px 16px;
    font-weight: 700; font-size: .82rem; color: #666;
}
.order-summary-body { padding: 4px 0; }
.order-line {
    display: flex; justify-content: space-between;
    padding: 8px 16px; font-size: .85rem; border-bottom: 1px solid #fafafa;
}
.order-line:last-child { border: none; }
.order-line .name { color: #444; }
.order-line .price { font-weight: 700; color: #333; }
.order-total {
    display: flex; justify-content: space-between;
    padding: 12px 16px; background: #fff8f5;
    font-weight: 800; font-size: 1rem;
}
.order-total .label { color: #333; }
.order-total .amount { color: #ff6600; font-size: 1.1rem; }

.btn-call-admin {
    width: 100%; padding: 14px; border-radius: 14px;
    border: 2px solid #ff6600; background: transparent;
    color: #ff6600; font-weight: 700; font-size: .95rem;
    cursor: pointer; transition: .3s; text-decoration: none;
    display: flex; align-items: center; justify-content: center; gap: 8px;
}
.btn-call-admin:hover { background: #ff6600; color: #fff; }

.btn-back-shop {
    display: block; text-align: center;
    color: #aaa; font-size: .82rem; text-decoration: none;
    margin-top: 15px; transition: .2s;
}
.btn-back-shop:hover { color: #ff6600; }

@media(max-width:768px){
    .op-grid { grid-template-columns: repeat(3,1fr); gap: 8px; }
    .main-card-body { padding: 20px; }
    .pay-hero { padding: 40px 0 80px; }
    .pay-hero h1 { font-size: 1.6rem; }
    .hero-icons { flex-wrap: wrap; gap: 8px; }
}
</style>
</head>
<body>

<!-- NAVBAR -->
<nav class="navbar navbar-expand-lg navbar-dark sticky-top">
<div class="container">
    <a class="navbar-brand fw-bold" href="index.php">E-SHOP</a>
    <div class="ms-auto d-flex align-items-center gap-3">
        <a href="panier.php" class="cart-premium">
            <i class="fa-solid fa-cart-shopping"></i>
            <span class="cart-count"><?php echo $nb_articles; ?></span>
        </a>
    </div>
</div>
</nav>

<!-- HERO -->
<div class="pay-hero">
    <h1><i class="fa fa-shield-halved me-2"></i>Paiement sécurisé</h1>
    <p>Choisissez votre opérateur et payez en quelques secondes</p>
    <div class="hero-icons">
        <div class="hero-op-pill">🟡 MTN MoMo</div>
        <div class="hero-op-pill">🔵 Moov Money</div>
        <div class="hero-op-pill">🟢 Celtis</div>
    </div>
</div>

<div class="container py-4">

<?php if ($success && $commande): ?>

<!-- ══════════════════════════════════════════════════
     PAGE DE CONFIRMATION
══════════════════════════════════════════════════ -->
<?php
$op = $operateurs[$commande['mode']] ?? $operateurs['mtn_momo'];
?>
<div class="confirm-wrap">
<div class="confirm-card">

    <!-- En-tête succès -->
    <div class="confirm-header">
        <div class="success-icon">✅</div>
        <h3>Commande enregistrée !</h3>
        <p style="opacity:.7;margin:0;">Votre commande a bien été prise en compte</p>
        <div class="confirm-ref"><?php echo $commande['ref']; ?></div>
        <div class="confirm-amount">
            <?php echo number_format($commande['total'],0,',',' '); ?>
            <small>FCFA</small>
        </div>
    </div>

    <div class="confirm-body">

        <!-- Infos opérateur -->
        <div class="op-info-bar" style="background:<?php echo $op['bg']; ?>;border:1.5px solid <?php echo $op['border']; ?>;">
            <div class="op-logo"><?php echo $op['emoji']; ?></div>
            <div class="op-details">
                <h6 style="color:<?php echo $op['color']==='#FFCC00'?'#997700':$op['color']; ?>;">
                    Paiement via <?php echo $op['label']; ?>
                </h6>
                <span>Numéro : <strong><?php echo htmlspecialchars($commande['momo_num']); ?></strong></span>
            </div>
        </div>

        <!-- Guide étapes -->
        <div class="steps-guide">
            <h6><i class="fa fa-list-ol me-2" style="color:#ff6600;"></i>Comment confirmer votre paiement</h6>
            <div class="guide-step">
                <div class="guide-num">1</div>
                <div class="guide-text">
                    Composez <strong><?php echo $op['ussd']; ?></strong> sur votre téléphone
                    ou ouvrez l'application <strong><?php echo $op['label']; ?></strong>
                </div>
            </div>
            <div class="guide-step">
                <div class="guide-num">2</div>
                <div class="guide-text">
                    Saisissez le montant : <strong><?php echo number_format($commande['total'],0,',',' '); ?> FCFA</strong>
                </div>
            </div>
            <div class="guide-step">
                <div class="guide-num">3</div>
                <div class="guide-text">
                    Entrez votre <strong>code PIN</strong> secret pour valider la transaction
                </div>
            </div>
            <div class="guide-step">
                <div class="guide-num">4</div>
                <div class="guide-text">
                    Vous recevrez un <strong>SMS de confirmation</strong> — appelez-nous pour finaliser la livraison
                </div>
            </div>
        </div>

        <!-- Récap commande -->
        <div class="order-summary">
            <div class="order-summary-header">
                <i class="fa fa-receipt me-1" style="color:#ff6600;"></i>
                Détail de la commande · <?php echo $commande['ref']; ?>
            </div>
            <div class="order-summary-body">
                <?php foreach ($commande['details_arr'] as $d): ?>
                <div class="order-line">
                    <span class="name"><?php echo htmlspecialchars($d['nom']); ?> <span style="color:#aaa;">×<?php echo $d['quantite']; ?></span></span>
                    <span class="price"><?php echo number_format($d['sous_total'],0,',',' '); ?> F</span>
                </div>
                <?php endforeach; ?>
            </div>
            <div class="order-total">
                <span class="label">Total à payer</span>
                <span class="amount"><?php echo number_format($commande['total'],0,',',' '); ?> FCFA</span>
            </div>
        </div>

        <!-- Client -->
        <div style="background:#f8f9fa;border-radius:12px;padding:14px;font-size:.84rem;color:#666;margin-bottom:20px;">
            <div><i class="fa fa-user me-2" style="color:#ff6600;"></i><strong><?php echo htmlspecialchars($commande['nom']); ?></strong></div>
            <div><i class="fa fa-phone me-2" style="color:#ff6600;"></i><?php echo htmlspecialchars($commande['tel']); ?></div>
            <?php if ($commande['adresse']): ?>
            <div><i class="fa fa-location-dot me-2" style="color:#ff6600;"></i><?php echo htmlspecialchars($commande['adresse']); ?></div>
            <?php endif; ?>
        </div>

        <!-- Appeler admin -->
        <a href="tel:+<?php echo ADMIN_WHATSAPP; ?>" class="btn-call-admin">
            <i class="fa fa-phone"></i>
            Appeler l'administrateur pour confirmer
        </a>

        <a href="index.php" class="btn-back-shop">
            <i class="fa fa-arrow-left me-1"></i>Retourner à la boutique
        </a>

    </div>
</div>
</div>

<?php else: ?>

<!-- ══════════════════════════════════════════════════
     FORMULAIRE DE PAIEMENT
══════════════════════════════════════════════════ -->
<div class="row g-4">

    <!-- FORMULAIRE -->
    <div class="col-lg-7">

        <!-- Étapes -->
        <div class="steps-bar mb-4">
            <div class="step-item done">
                <div class="step-circle"><i class="fa fa-check" style="font-size:.7rem;"></i></div>
                <div class="step-label">Panier</div>
            </div>
            <div class="step-item active">
                <div class="step-circle"><i class="fa fa-credit-card" style="font-size:.8rem;"></i></div>
                <div class="step-label">Paiement</div>
            </div>
            <div class="step-item">
                <div class="step-circle"><i class="fa fa-check-double" style="font-size:.75rem;"></i></div>
                <div class="step-label">Confirmation</div>
            </div>
        </div>

        <!-- Carte formulaire -->
        <div class="main-card">
            <div class="main-card-header">
                <h5><i class="fa fa-user me-2"></i>Vos informations</h5>
            </div>
            <div class="main-card-body">

                <!-- Erreurs -->
                <?php if (!empty($errors)): ?>
                <div class="error-box">
                    <?php foreach ($errors as $e): ?>
                    <div class="err-item">
                        <i class="fa fa-circle-exclamation"></i>
                        <?php echo htmlspecialchars($e); ?>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>

                <form method="POST" action="paiement.php" id="payForm">

                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="field-group">
                                <label><i class="fa fa-user"></i> Nom complet <span class="text-danger">*</span></label>
                                <input type="text" name="nom" class="field-input <?php echo (in_array('Votre nom complet est obligatoire.',$errors)?'error':''); ?>"
                                       placeholder="Ex: Jean Koffi Amoussouga"
                                       value="<?php echo htmlspecialchars($_POST['nom'] ?? ''); ?>" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="field-group">
                                <label><i class="fa fa-phone"></i> Téléphone <span class="text-danger">*</span></label>
                                <input type="tel" name="telephone" class="field-input"
                                       placeholder="Ex: 97 00 00 00"
                                       value="<?php echo htmlspecialchars($_POST['telephone'] ?? ''); ?>" required>
                            </div>
                        </div>
                    </div>

                    <div class="field-group">
                        <label><i class="fa fa-location-dot"></i> Adresse de livraison</label>
                        <input type="text" name="adresse" class="field-input"
                               placeholder="Quartier, ville..."
                               value="<?php echo htmlspecialchars($_POST['adresse'] ?? ''); ?>">
                    </div>

                    <!-- Choix opérateur -->
                    <div class="field-group">
                        <label><i class="fa fa-mobile-screen-button"></i> Opérateur Mobile Money <span class="text-danger">*</span></label>
                        <div class="op-grid">
                            <?php foreach ($operateurs as $val => $op): ?>
                            <div class="op-card <?php echo (($_POST['mode_paiement']??'')===$val)?'selected':''; ?>"
                                 id="card-<?php echo $val; ?>"
                                 onclick="selectOp('<?php echo $val; ?>')"
                                 style="<?php if (($_POST['mode_paiement']??'')===$val) echo "border-color:{$op['border']};background:{$op['bg']};"; ?>">
                                <div class="op-check"><i class="fa fa-check"></i></div>
                                <input type="radio" name="mode_paiement" value="<?php echo $val; ?>"
                                       <?php echo (($_POST['mode_paiement']??'')===$val)?'checked':''; ?>>
                                <span class="op-emoji"><?php echo $op['emoji']; ?></span>
                                <div class="op-name"><?php echo $op['label']; ?></div>
                                <div class="op-sub"><?php echo $op['ussd']; ?></div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- Numéro MoMo -->
                    <div class="field-group">
                        <label><i class="fa fa-sim-card"></i> Numéro à débiter <span class="text-danger">*</span></label>
                        <div class="momo-field-wrap">
                            <span class="momo-op-badge" id="momoBadge" style="background:#e0e0e0;color:#666;">
                                Numéro
                            </span>
                            <input type="text" name="momo_num" id="momoInput" class="field-input"
                                   placeholder="Ex: 97123456" maxlength="10"
                                   value="<?php echo htmlspecialchars($_POST['momo_num'] ?? ''); ?>"
                                   oninput="this.value=this.value.replace(/[^0-9]/g,'')"
                                   required>
                        </div>
                        <small style="color:#aaa;font-size:.77rem;margin-top:4px;display:block;">
                            <i class="fa fa-info-circle me-1"></i>Entrez le numéro depuis lequel vous souhaitez payer
                        </small>
                    </div>

                    <button type="submit" class="btn-pay-main" id="payBtn">
                        <i class="fa fa-lock"></i>
                        Payer <?php echo number_format($total,0,',',' '); ?> FCFA
                    </button>

                </form>

            </div>
        </div>

        <div class="text-center mt-3">
            <a href="panier.php" style="color:#aaa;font-size:.83rem;text-decoration:none;">
                <i class="fa fa-arrow-left me-1"></i>Retour au panier
            </a>
        </div>

    </div>

    <!-- SIDEBAR RÉCAP -->
    <div class="col-lg-5">
    <div class="recap-sidebar">
        <div class="recap-header">
            <h6><i class="fa fa-receipt me-2" style="color:#ff6600;"></i>Votre commande</h6>
        </div>
        <div class="recap-body">
            <?php foreach ($panier_snapshot as $item): ?>
            <div class="recap-item">
                <div>
                    <div class="recap-item-name"><?php echo htmlspecialchars($item['nom']); ?></div>
                    <div class="recap-item-qty">×<?php echo $item['quantite']; ?></div>
                </div>
                <div class="recap-item-price"><?php echo number_format($item['prix']*$item['quantite'],0,',',' '); ?> F</div>
            </div>
            <?php endforeach; ?>
            <div class="recap-divider"></div>
            <div class="recap-total">
                <div class="recap-total-label">Total à payer</div>
                <div class="recap-total-amount"><?php echo number_format($total,0,',',' '); ?> FCFA</div>
            </div>
        </div>
        <div class="security-badges">
            <div class="sec-badge"><i class="fa fa-shield-halved" style="color:#198754;"></i>Paiement 100% sécurisé</div>
            <div class="sec-badge"><i class="fa fa-clock" style="color:#ff6600;"></i>Confirmation en moins de 30 min</div>
            <div class="sec-badge"><i class="fa fa-rotate-left" style="color:#0d6efd;"></i>Satisfaction garantie</div>
            <div class="sec-badge"><i class="fa fa-headset" style="color:#6f42c1;"></i>Support disponible 24h/24</div>
        </div>
    </div>
    </div>

</div>
<?php endif; ?>

</div><!-- /container -->

<footer class="footer pt-4 pb-3 mt-5">
<div class="container">
<div class="text-center">
    <p class="mb-0" style="font-size:.83rem;">© 2026 — E-SHOP | BluekCode &nbsp;·&nbsp; Paiement sécurisé</p>
</div>
</div>
</footer>

<script src="assets/js/bootstrap.bundle.min.js"></script>
<script>
const operateurs = {
    mtn_momo:   { label:'MTN MoMo',   color:'#FFCC00', bg:'#fffde7', border:'#FFCC00', textColor:'#997700' },
    moov_money: { label:'Moov Money', color:'#0057A8', bg:'#e8f0fe', border:'#0057A8', textColor:'#0057A8' },
    celtis:     { label:'Celtis',     color:'#009900', bg:'#e8f5e9', border:'#009900', textColor:'#007700' },
};

function selectOp(val) {
    // Reset toutes les cartes
    document.querySelectorAll('.op-card').forEach(c => {
        c.classList.remove('selected');
        c.style.borderColor = '#e8e8e8';
        c.style.background  = '#fafafa';
    });

    // Activer la sélectionnée
    const card = document.getElementById('card-' + val);
    if (card) {
        card.classList.add('selected');
        const op = operateurs[val];
        card.style.borderColor = op.border;
        card.style.background  = op.bg;
        card.querySelector('input').checked = true;
    }

    // Mettre à jour le badge du numéro
    const badge = document.getElementById('momoBadge');
    const op    = operateurs[val];
    if (badge && op) {
        badge.textContent = op.label;
        badge.style.background = op.bg;
        badge.style.color      = op.textColor;
        badge.style.border     = `1px solid ${op.border}`;
    }

    // Focus sur le champ numéro
    document.getElementById('momoInput')?.focus();
}

// Initialiser si déjà sélectionné (après erreur)
document.addEventListener('DOMContentLoaded', () => {
    const checked = document.querySelector('input[name="mode_paiement"]:checked');
    if (checked) selectOp(checked.value);
});

// Animation bouton au submit
document.getElementById('payForm')?.addEventListener('submit', function() {
    const btn = document.getElementById('payBtn');
    if (btn) {
        btn.innerHTML = '<i class="fa fa-spinner fa-spin me-2"></i>Traitement en cours...';
        btn.style.opacity = '.8';
        btn.style.cursor  = 'not-allowed';
    }
});
</script>
</body>
</html>
