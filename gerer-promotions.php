<?php
require_once("layout-admin.php");
require_once("connect.php");

$errors  = [];
$success = '';

// Vérifier colonnes promo
$cols = $pdo->query("SHOW COLUMNS FROM produits LIKE 'promotion'")->fetchAll();
if (empty($cols)) {
    // Créer les colonnes automatiquement
    $pdo->query("ALTER TABLE produits ADD COLUMN promotion TINYINT(1) DEFAULT 0");
    $pdo->query("ALTER TABLE produits ADD COLUMN prix_promo DECIMAL(10,2) DEFAULT NULL");
}

// Activer / désactiver / mettre à jour une promo
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pid       = intval($_POST['produit_id']  ?? 0);
    $action    = $_POST['action']             ?? '';
    $prix_promo = floatval($_POST['prix_promo'] ?? 0);

    if ($pid > 0) {
        if ($action === 'activer') {
            if ($prix_promo <= 0) {
                $errors[] = "Le prix promotionnel doit être supérieur à 0.";
            } else {
                $stmt = $pdo->prepare("UPDATE produits SET promotion=1, prix_promo=? WHERE id=?");
                $stmt->execute([(float)$prix_promo, $pid]);
                
                $success = "Promotion activée avec succès !";
            }
        } elseif ($action === 'desactiver') {
            $stmt = $pdo->prepare("UPDATE produits SET promotion=0, prix_promo=NULL WHERE id=?");
            $stmt->execute([$pid]);
            
            $success = "Promotion désactivée.";
        }
    }
}

// Charger produits en promo
$en_promo_all = $pdo->query("
    SELECT p.id, p.nom, p.prix, p.prix_promo, p.image, p.stock, c.nom AS cat
    FROM produits p
    LEFT JOIN categories c ON c.id = p.categorie_id
    WHERE p.promotion = 1
    ORDER BY p.nom
")->fetchAll();

// Charger produits sans promo
$sans_promo_all = $pdo->query("
    SELECT p.id, p.nom, p.prix, p.image, c.nom AS cat
    FROM produits p
    LEFT JOIN categories c ON c.id = p.categorie_id
    WHERE p.promotion = 0 OR p.promotion IS NULL
    ORDER BY p.nom
")->fetchAll();
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3 class="fw-bold mb-0"><i class="fa fa-tags me-2" style="color:#ff6600;"></i>Gérer les promotions</h3>
        <a href="dashboard.php" class="btn btn-sm btn-outline-secondary" style="border-radius:20px;">
            <i class="fa fa-gauge me-1"></i> Dashboard
        </a>
    </div>

    <?php if ($success): ?>
    <div class="alert alert-success border-0 shadow-sm" style="border-radius:12px;">
        <i class="fa fa-circle-check me-2"></i><?php echo htmlspecialchars($success); ?>
    </div>
    <?php endif; ?>
    <?php if (!empty($errors)): ?>
    <div class="alert alert-danger border-0 shadow-sm" style="border-radius:12px;">
        <?php foreach($errors as $e): ?><div><i class="fa fa-exclamation me-1"></i><?php echo htmlspecialchars($e); ?></div><?php endforeach; ?>
    </div>
    <?php endif; ?>

    <div class="row g-4">

        <!-- Produits EN PROMOTION -->
        <div class="col-lg-6">
        <div class="card border-0 shadow-sm" style="border-radius:16px;">
        <div class="card-body p-0">
            <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
                <h6 class="fw-bold mb-0"><i class="fa fa-fire me-2" style="color:#cc0000;"></i>
                    En promotion (<?php echo $en_promo ? $en_promo->rowCount() : 0; ?>)
                </h6>
            </div>
            <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" style="font-size:.85rem;">
                <thead class="table-light">
                    <tr><th>Produit</th><th>Prix normal</th><th>Prix promo</th><th>Réduction</th><th>Action</th></tr>
                </thead>
                <tbody>
                <?php if (!empty($en_promo_all)):
                      foreach ($en_promo_all as $p):
                    $remise = $p['prix_promo'] ? round((($p['prix'] - $p['prix_promo']) / $p['prix']) * 100) : 0;
                ?>
                <tr>
                    <td>
                        <div class="d-flex align-items-center gap-2">
                            <?php if ($p['image'] && file_exists($p['image'])): ?>
                            <img src="<?php echo htmlspecialchars($p['image']); ?>" style="width:38px;height:35px;object-fit:cover;border-radius:6px;">
                            <?php endif; ?>
                            <span class="fw-semibold"><?php echo htmlspecialchars($p['nom']); ?></span>
                        </div>
                    </td>
                    <td class="text-muted text-decoration-line-through"><?php echo number_format($p['prix'],0,',',' '); ?> F</td>
                    <td style="color:#ff6600;font-weight:700;"><?php echo number_format($p['prix_promo'],0,',',' '); ?> F</td>
                    <td><span class="badge bg-danger">-<?php echo $remise; ?>%</span></td>
                    <td>
                        <form method="POST">
                            <input type="hidden" name="produit_id" value="<?php echo $p['id']; ?>">
                            <input type="hidden" name="action"     value="desactiver">
                            <button type="submit" class="btn btn-sm btn-outline-secondary" style="border-radius:20px;"
                                    onclick="return confirm('Désactiver cette promo ?')">
                                <i class="fa fa-xmark me-1"></i>Retirer
                            </button>
                        </form>
                    </td>
                </tr>
                <?php endforeach;
                else: ?>
                <tr><td colspan="5" class="text-center py-4 text-muted">Aucun produit en promotion.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
            </div>
        </div>
        </div>
        </div>

        <!-- Ajouter une promo -->
        <div class="col-lg-6">
        <div class="card border-0 shadow-sm" style="border-radius:16px;">
        <div class="card-body p-4">
            <h6 class="fw-bold mb-3"><i class="fa fa-plus me-2" style="color:#ff6600;"></i>Mettre un produit en promotion</h6>
            <form method="POST">
                <input type="hidden" name="action" value="activer">
                <div class="mb-3">
                    <label class="form-label fw-bold" style="font-size:.88rem;">Choisir le produit</label>
                    <select name="produit_id" id="selectProd" class="form-select" style="border-radius:10px;" required onchange="updatePrix(this)">
                        <option value="">-- Sélectionner --</option>
                        <?php if ($sans_promo) foreach ($sans_promo_all as $p): ?>
                        <option value="<?php echo $p['id']; ?>" data-prix="<?php echo $p['prix']; ?>">
                            <?php echo htmlspecialchars($p['nom']); ?> — <?php echo number_format($p['prix'],0,',',' '); ?> FCFA
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-bold" style="font-size:.88rem;">Prix normal</label>
                    <input type="text" id="prixNormal" class="form-control" style="border-radius:10px;" disabled placeholder="Sélectionner un produit d'abord">
                </div>
                <div class="mb-4">
                    <label class="form-label fw-bold" style="font-size:.88rem;">Prix promotionnel (FCFA) <span class="text-danger">*</span></label>
                    <input type="number" name="prix_promo" id="prixPromo" class="form-control" style="border-radius:10px;padding:12px;" min="1" step="1" required placeholder="Ex: 15000">
                    <small class="text-muted" id="remiseInfo"></small>
                </div>
                <button type="submit" class="btn text-white fw-bold w-100 py-3" style="background:#ff6600;border-radius:30px;">
                    <i class="fa fa-tags me-2"></i>Activer la promotion
                </button>
            </form>
        </div>
        </div>
        </div>

    </div>
</div>

</div></body></html>
<script>
function updatePrix(sel) {
    const opt = sel.options[sel.selectedIndex];
    const prix = parseFloat(opt.dataset.prix || 0);
    document.getElementById('prixNormal').value = prix > 0 ? prix.toLocaleString('fr-FR') + ' FCFA' : '';
    document.getElementById('prixPromo').addEventListener('input', function() {
        if (prix > 0 && this.value > 0) {
            const remise = Math.round(((prix - parseFloat(this.value)) / prix) * 100);
            document.getElementById('remiseInfo').textContent = remise > 0 ? `→ Réduction de ${remise}%` : '';
        }
    });
}
</script>
