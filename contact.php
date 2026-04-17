<?php
session_start();
require_once("connect.php");
require_once("config.php");

if (!isset($_SESSION['panier'])) $_SESSION['panier'] = [];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Contact — E-SHOP</title>
<link rel="stylesheet" href="assets/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="assets/css/perstyle.css">
<style>
body { background: #f8f9fa; }
.contact-hero {
    background: linear-gradient(135deg, #000, #ff6600);
    color: #fff; padding: 55px 0 40px; text-align: center;
}
.contact-hero h1 { font-size: 2.2rem; font-weight: 800; }
.contact-hero p  { opacity: .8; }

.contact-card {
    background: #fff; border-radius: 18px;
    box-shadow: 0 10px 35px rgba(0,0,0,0.09); padding: 35px;
}
.contact-card label { font-weight: 600; font-size: .9rem; margin-bottom: 5px; }
.contact-card .form-control, .contact-card .form-select {
    border-radius: 10px; padding: 12px 15px; border: 1px solid #ddd; font-size: .95rem;
}
.contact-card .form-control:focus { border-color: #ff6600; box-shadow: 0 0 0 3px rgba(255,102,0,.15); }

.btn-whatsapp {
    background: #25D366; color: #fff; border: none;
    border-radius: 30px; padding: 14px 30px;
    font-weight: 700; font-size: 1rem; width: 100%;
    transition: .3s; cursor: pointer;
}
.btn-whatsapp:hover { background: #128C7E; }

.info-card {
    background: #fff; border-radius: 18px;
    box-shadow: 0 10px 35px rgba(0,0,0,0.09);
    padding: 30px; height: 100%;
}
.info-item {
    display: flex; align-items: flex-start;
    gap: 15px; margin-bottom: 25px;
}
.info-icon {
    width: 46px; height: 46px; min-width: 46px;
    background: rgba(255,102,0,.1); border-radius: 12px;
    display: flex; align-items: center; justify-content: center;
    font-size: 1.1rem; color: #ff6600;
}
.info-item h6 { font-weight: 700; margin-bottom: 3px; color: #222; }
.info-item p  { color: #777; font-size: .88rem; margin: 0; }

.whatsapp-direct {
    background: linear-gradient(135deg, #25D366, #128C7E);
    border-radius: 15px; padding: 20px; color: #fff; text-align: center;
    margin-top: 20px;
}
.whatsapp-direct h6 { font-weight: 700; margin-bottom: 5px; }
.whatsapp-direct p  { opacity: .85; font-size: .85rem; margin-bottom: 15px; }
.whatsapp-direct a {
    display: inline-block; background: #fff; color: #25D366;
    font-weight: 700; padding: 10px 25px; border-radius: 30px;
    text-decoration: none; transition: .3s;
}
.whatsapp-direct a:hover { background: #000; color: #fff; }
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
            <li class="nav-item"><a class="nav-link active" href="contact.php">Contact</a></li>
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
<div class="contact-hero">
    <h1><i class="fa fa-envelope me-2"></i>Contactez-nous</h1>
    <p>Notre équipe est disponible pour répondre à toutes vos questions</p>
</div>

<!-- CONTENU -->
<div class="container py-5">
<div class="row g-4">

    <!-- FORMULAIRE -->
    <div class="col-lg-7">
    <div class="contact-card">
        <h5 class="fw-bold mb-4"><i class="fa fa-message me-2" style="color:#ff6600;"></i>Envoyer un message</h5>

        <div class="row g-3 mb-3">
            <div class="col-md-6">
                <label>Votre nom <span class="text-danger">*</span></label>
                <input type="text" class="form-control" id="nom" placeholder="Ex: Jean Dupont">
            </div>
            <div class="col-md-6">
                <label>Votre numéro WhatsApp <span class="text-danger">*</span></label>
                <input type="tel" class="form-control" id="tel" placeholder="Ex: +229 97 00 00 00">
            </div>
        </div>

        <div class="mb-3">
            <label>Sujet <span class="text-danger">*</span></label>
            <select class="form-select" id="sujet">
                <option value="">-- Choisir un sujet --</option>
                <option value="Commande">Question sur une commande</option>
                <option value="Produit">Renseignement produit</option>
                <option value="Livraison">Livraison</option>
                <option value="Paiement">Paiement</option>
                <option value="Autre">Autre</option>
            </select>
        </div>

        <div class="mb-4">
            <label>Message <span class="text-danger">*</span></label>
            <textarea class="form-control" id="message" rows="5"
                      placeholder="Décrivez votre demande en détail..."></textarea>
        </div>

        <div id="form-error" class="alert alert-danger d-none" style="border-radius:10px;"></div>

        <button class="btn-whatsapp" onclick="envoyerWhatsApp()">
            <i class="fa-brands fa-whatsapp me-2" style="font-size:1.2rem;"></i>
            Envoyer via WhatsApp
        </button>
        <p class="text-muted text-center mt-3" style="font-size:.82rem;">
            Votre message sera envoyé directement à notre équipe sur WhatsApp
        </p>
    </div>
    </div>

    <!-- INFOS + WHATSAPP DIRECT -->
    <div class="col-lg-5">
    <div class="info-card">
        <h5 class="fw-bold mb-4"><i class="fa fa-circle-info me-2" style="color:#ff6600;"></i>Nos coordonnées</h5>

        <div class="info-item">
            <div class="info-icon"><i class="fa fa-location-dot"></i></div>
            <div>
                <h6>Adresse</h6>
                <p><?php echo SHOP_ADRESSE; ?></p>
            </div>
        </div>

        <div class="info-item">
            <div class="info-icon"><i class="fa-brands fa-whatsapp"></i></div>
            <div>
                <h6>WhatsApp</h6>
                <p><?php echo ADMIN_WHATSAPP_DISPLAY; ?></p>
            </div>
        </div>

        <div class="info-item">
            <div class="info-icon"><i class="fa fa-envelope"></i></div>
            <div>
                <h6>Email</h6>
                <p><?php echo ADMIN_EMAIL; ?></p>
            </div>
        </div>

        <div class="info-item mb-0">
            <div class="info-icon"><i class="fa fa-clock"></i></div>
            <div>
                <h6>Disponibilité</h6>
                <p>Lun – Sam : 8h00 – 20h00<br>Dimanche : 10h00 – 18h00</p>
            </div>
        </div>

        <!-- Bouton WhatsApp direct -->
        <div class="whatsapp-direct">
            <h6><i class="fa-brands fa-whatsapp me-2"></i>Contact rapide</h6>
            <p>Cliquez pour nous écrire directement</p>
            <a href="https://wa.me/<?php echo ADMIN_WHATSAPP; ?>" target="_blank">
                <i class="fa-brands fa-whatsapp me-2"></i>Ouvrir WhatsApp
            </a>
        </div>
    </div>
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
            <li><a href="contact.php">Contact</a></li>
        </ul>
    </div>
    <div class="col-md-4">
        <h5 class="footer-title">Contact</h5>
        <p><i class="bi bi-geo-alt"></i> <?php echo SHOP_ADRESSE; ?></p>
        <p><i class="bi bi-envelope"></i> <?php echo ADMIN_EMAIL; ?></p>
    </div>
</div>
<hr>
<div class="text-center"><p>© 2026 — E-SHOP | BluekCode</p></div>
</div>
</footer>

<script src="assets/js/bootstrap.bundle.min.js"></script>
<script>
const WHATSAPP_NUM = '<?php echo ADMIN_WHATSAPP; ?>';

function envoyerWhatsApp() {
    const nom     = document.getElementById('nom').value.trim();
    const tel     = document.getElementById('tel').value.trim();
    const sujet   = document.getElementById('sujet').value;
    const message = document.getElementById('message').value.trim();
    const errDiv  = document.getElementById('form-error');

    // Validation
    if (!nom || !sujet || !message) {
        errDiv.textContent = 'Veuillez remplir tous les champs obligatoires (nom, sujet, message).';
        errDiv.classList.remove('d-none');
        return;
    }
    errDiv.classList.add('d-none');

    // Composition du message WhatsApp
    const texte = `Bonjour E-SHOP 👋\n\n`
        + `*Nom :* ${nom}\n`
        + (tel ? `*Téléphone :* ${tel}\n` : '')
        + `*Sujet :* ${sujet}\n\n`
        + `*Message :*\n${message}`;

    const url = `https://wa.me/${WHATSAPP_NUM}?text=${encodeURIComponent(texte)}`;
    window.open(url, '_blank');
}
</script>
</body>
</html>
