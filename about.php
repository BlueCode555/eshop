<?php
session_start();
require_once("connect.php");

if (!isset($_SESSION['panier'])) {
    $_SESSION['panier'] = [];
}

// Stats dynamiques depuis la BD
$nb_produits  = $pdo->query("SELECT COUNT(*) as n FROM produits")->fetch()['n'];
$nb_categories = $pdo->query("SELECT COUNT(*) as n FROM categories")->fetch()['n'];
$nb_visiteurs  = $pdo->query("SELECT COUNT(*) as n FROM visiteurs")->fetch()['n'];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>À propos — E-SHOP</title>
<link rel="stylesheet" href="assets/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="assets/css/perstyle.css">
<style>

/* HERO */
.about-hero {
    background: linear-gradient(135deg, #000 0%, #ff6600 100%);
    color: #fff;
    padding: 80px 0 60px;
    text-align: center;
    position: relative;
    overflow: hidden;
}
.about-hero::before {
    content: "E-SHOP";
    position: absolute;
    font-size: 12rem;
    font-weight: 900;
    color: rgba(255,255,255,0.04);
    top: 0; left: 50%;
    transform: translateX(-50%);
    white-space: nowrap;
    pointer-events: none;
}
.about-hero h1 { font-size: 2.8rem; font-weight: 800; position: relative; }
.about-hero p  { opacity: .85; font-size: 1.1rem; position: relative; max-width: 600px; margin: 0 auto; }
.hero-badge {
    display: inline-block;
    background: #fff;
    color: #ff6600;
    font-weight: 800;
    font-size: .8rem;
    padding: 5px 18px;
    border-radius: 30px;
    margin-bottom: 15px;
    letter-spacing: 1px;
}

/* STATS */
.stats-section {
    background: #ff6600;
    padding: 40px 0;
}
.stat-box {
    text-align: center;
    color: #fff;
    padding: 15px;
}
.stat-box .number {
    font-size: 2.8rem;
    font-weight: 900;
    line-height: 1;
    display: block;
}
.stat-box .label {
    font-size: .95rem;
    opacity: .9;
    margin-top: 5px;
}

/* SECTION COMMUNE */
.section-title {
    font-size: 1.8rem;
    font-weight: 800;
    color: #222;
    margin-bottom: 10px;
}
.section-title span { color: #ff6600; }
.section-divider {
    width: 50px;
    height: 4px;
    background: #ff6600;
    border-radius: 10px;
    margin-bottom: 20px;
}

/* NOTRE HISTOIRE */
.histoire-section { padding: 70px 0; background: #fff; }
.histoire-img {
    border-radius: 20px;
    overflow: hidden;
    box-shadow: 0 20px 50px rgba(0,0,0,0.12);
    background: linear-gradient(135deg, #ff6600, #000);
    height: 350px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #fff;
    font-size: 5rem;
}

/* VALEURS */
.valeurs-section { padding: 70px 0; background: #f8f9fa; }
.valeur-card {
    background: #fff;
    border-radius: 18px;
    padding: 35px 25px;
    text-align: center;
    box-shadow: 0 8px 25px rgba(0,0,0,0.07);
    transition: transform .3s, box-shadow .3s;
    height: 100%;
}
.valeur-card:hover {
    transform: translateY(-8px);
    box-shadow: 0 18px 40px rgba(0,0,0,0.13);
}
.valeur-card .icon-wrap {
    width: 70px;
    height: 70px;
    background: linear-gradient(135deg, #ff6600, #ff9900);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 20px;
    font-size: 1.7rem;
    color: #fff;
    box-shadow: 0 8px 20px rgba(255,102,0,.35);
}
.valeur-card h5 { font-weight: 700; color: #222; margin-bottom: 10px; }
.valeur-card p  { color: #777; font-size: .9rem; line-height: 1.6; }

/* ÉQUIPE */
.equipe-section { padding: 70px 0; background: #fff; }
.team-card {
    background: #fff;
    border-radius: 18px;
    overflow: hidden;
    box-shadow: 0 8px 25px rgba(0,0,0,0.08);
    transition: transform .3s;
    text-align: center;
}
.team-card:hover { transform: translateY(-6px); }
.team-avatar {
    width: 100%;
    height: 180px;
    background: linear-gradient(135deg, #000, #ff6600);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 4rem;
    color: #fff;
}
.team-card .info { padding: 20px; }
.team-card h6 { font-weight: 700; color: #222; margin-bottom: 4px; }
.team-card small { color: #ff6600; font-weight: 600; }
.team-card p { font-size: .83rem; color: #777; margin-top: 8px; }

/* POURQUOI NOUS */
.why-section { padding: 70px 0; background: #111; color: #fff; }
.why-item {
    display: flex;
    gap: 18px;
    align-items: flex-start;
    margin-bottom: 28px;
}
.why-item .why-icon {
    width: 50px;
    height: 50px;
    min-width: 50px;
    background: #ff6600;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.3rem;
    color: #fff;
}
.why-item h6 { font-weight: 700; margin-bottom: 5px; color: #fff; }
.why-item p  { color: #aaa; font-size: .88rem; margin: 0; }

/* CTA */
.cta-section {
    background: linear-gradient(135deg, #ff6600, #000);
    padding: 70px 0;
    text-align: center;
    color: #fff;
}
.cta-section h2 { font-size: 2rem; font-weight: 800; }
.cta-section p  { opacity: .85; margin-bottom: 30px; }
.btn-cta-white {
    background: #fff;
    color: #ff6600;
    border: none;
    border-radius: 30px;
    padding: 14px 40px;
    font-weight: 700;
    font-size: 1rem;
    transition: .3s;
    text-decoration: none;
    display: inline-block;
}
.btn-cta-white:hover { background: #000; color: #fff; }

@media(max-width:768px){
    .about-hero h1 { font-size: 1.9rem; }
    .stat-box .number { font-size: 2rem; }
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
            <li class="nav-item"><a class="nav-link active" href="about.php">À propos</a></li>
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
                           name="q" placeholder="Rechercher...">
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
<section class="about-hero">
    <div class="hero-badge">🏪 À PROPOS</div>
    <h1><i class="fa-solid fa-store me-2"></i>Notre histoire</h1>
    <p>Une boutique née à Cotonou, portée par la passion du commerce en ligne et le désir d'offrir le meilleur à nos clients.</p>
</section>

<!-- STATS DYNAMIQUES -->
<section class="stats-section">
<div class="container">
<div class="row g-3 justify-content-center">
    <div class="col-6 col-md-3">
        <div class="stat-box">
            <span class="number" data-target="<?php echo $nb_produits; ?>">0</span>
            <div class="label"><i class="fa fa-box me-1"></i> Produits</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat-box">
            <span class="number" data-target="<?php echo $nb_categories; ?>">0</span>
            <div class="label"><i class="fa fa-list me-1"></i> Catégories</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat-box">
            <span class="number" data-target="<?php echo $nb_visiteurs; ?>">0</span>
            <div class="label"><i class="fa fa-users me-1"></i> Visiteurs</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat-box">
            <span class="number" data-target="100">0</span>
            <div class="label"><i class="fa fa-star me-1"></i> % Satisfaction</div>
        </div>
    </div>
</div>
</div>
</section>

<!-- NOTRE HISTOIRE -->
<section class="histoire-section">
<div class="container">
<div class="row align-items-center g-5">
    <div class="col-lg-6">
        <div class="histoire-img">
            <i class="fa-solid fa-store"></i>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="section-title">Notre <span>histoire</span></div>
        <div class="section-divider"></div>
        <p class="text-muted lh-lg">
            E-SHOP est né d'une idée simple : rendre le commerce en ligne accessible, fiable et agréable pour tous les Béninois et au-delà. Fondée à <strong>Cotonou</strong>, notre boutique a été construite avec passion, un produit à la fois.
        </p>
        <p class="text-muted lh-lg">
            Depuis notre lancement, nous nous efforçons de proposer une sélection rigoureuse de produits tech de qualité, à des prix compétitifs, avec une expérience d'achat fluide et sécurisée.
        </p>
        <p class="text-muted lh-lg">
            Notre engagement est simple : <strong>votre satisfaction avant tout</strong>. Chaque commande est traitée avec soin, chaque client est important.
        </p>
        <a href="produits.php" class="btn btn-orange mt-3 px-4">
            <i class="fa fa-bag-shopping me-2"></i>Découvrir nos produits
        </a>
    </div>
</div>
</div>
</section>

<!-- NOS VALEURS -->
<section class="valeurs-section">
<div class="container">
    <div class="text-center mb-5">
        <div class="section-title">Nos <span>valeurs</span></div>
        <div class="section-divider mx-auto"></div>
        <p class="text-muted">Ce qui nous guide au quotidien dans notre mission</p>
    </div>
    <div class="row g-4">
        <div class="col-sm-6 col-lg-3">
            <div class="valeur-card">
                <div class="icon-wrap"><i class="fa fa-handshake"></i></div>
                <h5>Confiance</h5>
                <p>Chaque produit est vérifié. Chaque transaction est sécurisée. Vous pouvez acheter l'esprit tranquille.</p>
            </div>
        </div>
        <div class="col-sm-6 col-lg-3">
            <div class="valeur-card">
                <div class="icon-wrap"><i class="fa fa-shield-halved"></i></div>
                <h5>Qualité</h5>
                <p>Nous sélectionnons soigneusement nos produits pour vous garantir le meilleur rapport qualité-prix.</p>
            </div>
        </div>
        <div class="col-sm-6 col-lg-3">
            <div class="valeur-card">
                <div class="icon-wrap"><i class="fa fa-bolt"></i></div>
                <h5>Rapidité</h5>
                <p>Commandez en quelques clics. Nous traitons vos commandes dans les meilleurs délais possible.</p>
            </div>
        </div>
        <div class="col-sm-6 col-lg-3">
            <div class="valeur-card">
                <div class="icon-wrap"><i class="fa fa-headset"></i></div>
                <h5>Support</h5>
                <p>Notre équipe est disponible pour répondre à toutes vos questions et vous accompagner à chaque étape.</p>
            </div>
        </div>
    </div>
</div>
</section>

<!-- POURQUOI NOUS CHOISIR -->
<section class="why-section">
<div class="container">
<div class="row align-items-center g-5">
    <div class="col-lg-6">
        <div class="section-title" style="color:#fff;">Pourquoi choisir <span>E-SHOP</span> ?</div>
        <div class="section-divider"></div>

        <div class="why-item">
            <div class="why-icon"><i class="fa fa-lock"></i></div>
            <div>
                <h6>Paiement sécurisé</h6>
                <p>Vos données bancaires et personnelles sont protégées à chaque transaction.</p>
            </div>
        </div>
        <div class="why-item">
            <div class="why-icon"><i class="fa fa-tag"></i></div>
            <div>
                <h6>Meilleurs prix</h6>
                <p>Nous négocions pour vous proposer les tarifs les plus compétitifs du marché.</p>
            </div>
        </div>
        <div class="why-item">
            <div class="why-icon"><i class="fa fa-rotate-left"></i></div>
            <div>
                <h6>Satisfaction garantie</h6>
                <p>Votre satisfaction est notre priorité absolue. Nous sommes là pour vous.</p>
            </div>
        </div>
        <div class="why-item">
            <div class="why-icon"><i class="fa fa-globe-africa"></i></div>
            <div>
                <h6>Ancrage local</h6>
                <p>Une boutique 100% béninoise, qui comprend les besoins de sa communauté.</p>
            </div>
        </div>
    </div>
    <div class="col-lg-6 text-center">
        <div style="font-size:10rem; opacity:.15;">🛒</div>
        <p class="text-muted" style="color:#aaa !important; font-size:1.1rem;">
            Rejoignez les <strong style="color:#ff6600;"><?php echo number_format($nb_visiteurs, 0, ',', ' '); ?>+</strong> visiteurs qui nous font confiance.
        </p>
        <a href="contact.php" class="btn btn-orange mt-3 px-4">
            <i class="fa fa-envelope me-2"></i>Nous contacter
        </a>
    </div>
</div>
</div>
</section>

<!-- CTA FINAL -->
<section class="cta-section">
<div class="container">
    <h2>Prêt à commencer vos achats ?</h2>
    <p>Des centaines de produits vous attendent à des prix imbattables.</p>
    <a href="produits.php" class="btn-cta-white">
        <i class="fa fa-bag-shopping me-2"></i>Explorer la boutique
    </a>
</div>
</section>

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
            <li><a href="about.php">À propos</a></li>
            <li><a href="contact.php">Contact</a></li>
        </ul>
    </div>
    <div class="col-md-4">
        <h5 class="footer-title">Contact</h5>
        <p><i class="bi bi-geo-alt"></i> Cotonou, Bénin</p>
        <p><i class="bi bi-envelope"></i> contact@eshop.com</p>
    </div>
</div>
<hr>
<div class="text-center">
    <p>© 2026 — E-SHOP | BluekCode</p>
</div>
</div>
</footer>

<script src="assets/js/bootstrap.bundle.min.js"></script>
<script>
// Animation compteur chiffres
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.number[data-target]').forEach(el => {
        const target = parseInt(el.dataset.target);
        if (target === 0) { el.textContent = '0'; return; }
        let current = 0;
        const step = Math.ceil(target / 60);
        const timer = setInterval(() => {
            current += step;
            if (current >= target) { current = target; clearInterval(timer); }
            el.textContent = current.toLocaleString('fr-FR');
        }, 25);
    });
});
</script>
</body>
</html>