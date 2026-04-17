<?php
if (!isset($_SESSION)) session_start();

if (!isset($_SESSION['admin'])) {
    header("Location: login-admin.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin — E-SHOP</title>
<link rel="stylesheet" href="assets/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
* { box-sizing: border-box; }
body { background: #f4f6f9; margin: 0; font-family: 'Segoe UI', sans-serif; }

/* ── SIDEBAR ── */
.sidebar {
    width: 240px;
    min-height: 100vh;
    background: #111;
    color: #fff;
    position: fixed;
    top: 0; left: 0;
    display: flex;
    flex-direction: column;
    z-index: 100;
}
.sidebar-brand {
    padding: 20px 15px;
    text-align: center;
    border-bottom: 1px solid #222;
}
.sidebar-brand span {
    font-size: 1.4rem;
    font-weight: 800;
    color: #ff6600;
    letter-spacing: 1px;
}
.sidebar-brand small {
    display: block;
    color: #888;
    font-size: .72rem;
    margin-top: 2px;
}
.sidebar-menu { flex: 1; padding: 10px 0; overflow-y: auto; }
.sidebar-menu a {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px 20px;
    color: #ccc;
    text-decoration: none;
    font-size: .88rem;
    transition: .2s;
    border-left: 3px solid transparent;
}
.sidebar-menu a:hover,
.sidebar-menu a.active {
    background: rgba(255,102,0,.1);
    color: #ff6600;
    border-left-color: #ff6600;
}
.sidebar-menu a i { width: 18px; text-align: center; font-size: .95rem; }
.sidebar-sep {
    padding: 8px 20px 4px;
    font-size: .7rem;
    color: #555;
    text-transform: uppercase;
    letter-spacing: 1px;
}
.sidebar-footer {
    padding: 15px;
    border-top: 1px solid #222;
}
.sidebar-footer a {
    display: flex; align-items: center; gap: 10px;
    color: #888; text-decoration: none; font-size: .85rem; transition: .2s;
}
.sidebar-footer a:hover { color: #ff4444; }

/* ── TOPBAR ── */
.topbar {
    position: fixed;
    top: 0; left: 240px;
    right: 0; height: 60px;
    background: #fff;
    box-shadow: 0 2px 10px rgba(0,0,0,0.07);
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 0 25px;
    z-index: 99;
}
.topbar .page-title { font-weight: 700; color: #333; font-size: 1rem; }
.topbar .topbar-right { display: flex; align-items: center; gap: 15px; }
.topbar .admin-badge {
    background: rgba(255,102,0,.1);
    color: #ff6600;
    font-size: .8rem;
    font-weight: 600;
    padding: 5px 14px;
    border-radius: 20px;
}
.topbar .view-site {
    background: #ff6600;
    color: #fff;
    font-size: .8rem;
    font-weight: 600;
    padding: 6px 14px;
    border-radius: 20px;
    text-decoration: none;
    transition: .2s;
}
.topbar .view-site:hover { background: #000; }

/* ── CONTENT ── */
.content {
    margin-left: 240px;
    margin-top: 60px;
    padding: 28px;
    min-height: calc(100vh - 60px);
}

/* ── RESPONSIVE ── */
@media(max-width: 768px) {
    .sidebar { width: 200px; }
    .topbar  { left: 200px; }
    .content { margin-left: 200px; }
}
</style>
</head>
<body>

<!-- ── SIDEBAR ────────────────────────────────────────── -->
<div class="sidebar">
    <div class="sidebar-brand">
        <span>E-SHOP</span>
        <small>Administration</small>
    </div>

    <div class="sidebar-menu">
        <div class="sidebar-sep">Principal</div>
        <a href="commandes.php"><i class="fa fa-chart-line"></i> Suivi des ventes</a>
        <a href="dashboard.php"><i class="fa fa-gauge"></i> Dashboard</a>

        <div class="sidebar-sep">Produits</div>
        <a href="produits.php" id="lnk-produits"><i class="fa fa-box"></i> Voir les produits</a>
        <a href="ajouter-produit.php"><i class="fa fa-plus"></i> Ajouter produit</a>
        <a href="modifier-produit.php"><i class="fa fa-edit"></i> Modifier produit</a>
        <a href="supprimer-produit.php"><i class="fa fa-trash"></i> Supprimer produit</a>

        <div class="sidebar-sep">Catégories</div>
        <a href="gerer-promotions.php"><i class="fa fa-tags"></i> Gérer promotions</a>
        <a href="categories.php"><i class="fa fa-list"></i> Voir catégories</a>
        <a href="ajoutercategorie.php"><i class="fa fa-layer-group"></i> Ajouter catégorie</a>
    </div>

    <div class="sidebar-footer">
        <a href="index.php" target="_blank" style="margin-bottom:10px;">
            <i class="fa fa-globe"></i> Voir la boutique
        </a>
        <a href="logout-admin.php" style="margin-top:8px;">
            <i class="fa fa-sign-out-alt"></i> Déconnexion
        </a>
    </div>
</div>

<!-- ── TOPBAR ─────────────────────────────────────────── -->
<div class="topbar">
    <span class="page-title">
        <i class="fa fa-gauge me-2" style="color:#ff6600;"></i>
        <?php echo isset($page_title) ? $page_title : 'Administration'; ?>
    </span>
    <div class="topbar-right">
        <span class="admin-badge"><i class="fa fa-user me-1"></i> Admin</span>
        <a href="index.php" target="_blank" class="view-site">
            <i class="fa fa-eye me-1"></i> Voir la boutique
        </a>
    </div>
</div>

<!-- ── CONTENT (ouvert ici, fermé dans chaque page) ── -->
<div class="content">
