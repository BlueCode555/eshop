<?php
require_once("layout-admin.php");
require_once("connect.php");

$produit      = null;
$success      = false;
$error        = '';
$all_produits = $pdo->query("SELECT id, nom FROM produits ORDER BY nom")->fetchAll();
$id           = intval($_GET['id'] ?? $_POST['id'] ?? 0);

// Charger le produit
if ($id > 0) {
    $stmt = $pdo->prepare("SELECT id, nom, prix, stock, image FROM produits WHERE id = ?");
    $stmt->execute([$id]);
    $produit = $stmt->fetch();
    
    if (!$produit) { $error = "Produit introuvable."; $id = 0; }
}

// Suppression confirmée
if (
    $_SERVER['REQUEST_METHOD'] === 'POST'
    && !empty($_POST['confirm_delete'])
    && $id > 0
    && $produit
) {
    // Supprimer l'image du serveur
    if (!empty($produit['image']) && file_exists($produit['image'])) {
        @unlink($produit['image']);
    }

    // Supprimer en BD — pas besoin de vérifier affected_rows
    $stmt = $pdo->prepare("DELETE FROM produits WHERE id = ?");
    $ok = $stmt->execute([$id]);
    

    if ($ok) {
        $success = true;
        $produit = null;
        $id      = 0;
        // Recharger la liste
        $all_produits = $pdo->query("SELECT id, nom FROM produits ORDER BY nom")->fetchAll();
    } else {
        $error = "Erreur lors de la suppression : " . "Erreur base de données";
    }
}
?>

<div class="container-fluid">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3 class="fw-bold mb-0">
            <i class="fa fa-trash me-2 text-danger"></i>Supprimer un produit
        </h3>
        <a href="dashboard.php" class="btn btn-sm btn-outline-secondary" style="border-radius:20px;">
            <i class="fa fa-gauge me-1"></i> Dashboard
        </a>
    </div>

    <?php if ($success): ?>
    <div class="alert alert-success border-0 shadow-sm" style="border-radius:12px;">
        <i class="fa fa-circle-check me-2"></i>
        Produit supprimé avec succès.
        <a href="supprimer-produit.php" class="ms-3 fw-bold" style="color:#198754;">
            Supprimer un autre
        </a>
    </div>
    <?php endif; ?>

    <?php if ($error): ?>
    <div class="alert alert-danger border-0 shadow-sm" style="border-radius:12px;">
        <i class="fa fa-triangle-exclamation me-2"></i>
        <?php echo htmlspecialchars($error); ?>
    </div>
    <?php endif; ?>

    <!-- ÉTAPE 1 : Choisir -->
    <?php if (!$produit): ?>
    <div class="card border-0 shadow-sm p-4" style="border-radius:16px; max-width:600px;">
        <h6 class="fw-bold mb-3">
            <i class="fa fa-hand-pointer me-2" style="color:#dc3545;"></i>Choisir le produit à supprimer :
        </h6>
        <form method="GET" action="supprimer-produit.php">
            <div class="d-flex gap-2">
                <select name="id" class="form-select" style="border-radius:10px;" required>
                    <option value="">-- Sélectionner un produit --</option>
                    <?php if ($all_produits) foreach ($all_produits as $p): ?>
                    <option value="<?php echo $p['id']; ?>">
                        <?php echo htmlspecialchars($p['nom']); ?>
                    </option>
                    <?php endwhile; ?>
                </select>
                <button type="submit" class="btn text-white px-4 fw-bold"
                        style="background:#dc3545; border-radius:10px; white-space:nowrap;">
                    <i class="fa fa-arrow-right"></i>
                </button>
            </div>
        </form>
    </div>

    <!-- ÉTAPE 2 : Confirmation -->
    <?php else: ?>
    <div class="row justify-content-center">
    <div class="col-lg-5">
    <div class="card border-0 shadow-sm" style="border-radius:16px; overflow:hidden;">

        <div style="background:#dc3545; padding:18px 25px; color:#fff;">
            <h5 class="mb-0 fw-bold">
                <i class="fa fa-triangle-exclamation me-2"></i>Confirmer la suppression
            </h5>
        </div>

        <div class="card-body p-4">

            <!-- Aperçu produit -->
            <div class="d-flex align-items-center gap-3 mb-4 p-3"
                 style="background:#fff5f5; border-radius:12px; border:1px solid #ffcdd2;">
                <?php if (!empty($produit['image']) && file_exists($produit['image'])): ?>
                <img src="<?php echo htmlspecialchars($produit['image']); ?>"
                     style="width:70px; height:64px; object-fit:cover; border-radius:10px;">
                <?php else: ?>
                <div style="width:70px; height:64px; background:#eee; border-radius:10px;
                            display:flex; align-items:center; justify-content:center; color:#bbb;">
                    <i class="fa fa-image fa-xl"></i>
                </div>
                <?php endif; ?>
                <div>
                    <div class="fw-bold fs-6"><?php echo htmlspecialchars($produit['nom']); ?></div>
                    <div style="color:#ff6600; font-weight:700;">
                        <?php echo number_format($produit['prix'], 0, ',', ' '); ?> FCFA
                    </div>
                    <div class="text-muted" style="font-size:.82rem;">
                        Stock : <?php echo $produit['stock']; ?> unité(s)
                    </div>
                </div>
            </div>

            <div class="alert alert-warning border-0 mb-4" style="border-radius:10px; font-size:.9rem;">
                <i class="fa fa-exclamation-circle me-2"></i>
                Cette suppression est <strong>définitive</strong>. Le produit sera retiré
                de la boutique et de tous les paniers.
            </div>

            <!-- Formulaire confirmation -->
            <form method="POST" action="supprimer-produit.php">
                <input type="hidden" name="id"             value="<?php echo $id; ?>">
                <input type="hidden" name="confirm_delete" value="1">
                <div class="d-flex gap-3">
                    <button type="submit" class="btn btn-danger fw-bold py-3 flex-fill"
                            style="border-radius:30px;">
                        <i class="fa fa-trash me-2"></i>Oui, supprimer
                    </button>
                    <a href="supprimer-produit.php"
                       class="btn btn-outline-secondary fw-bold py-3 px-4"
                       style="border-radius:30px; text-align:center; flex:1;">
                        <i class="fa fa-xmark me-1"></i>Annuler
                    </a>
                </div>
            </form>

        </div>
    </div>
    </div>
    </div>
    <?php endif; ?>

</div>
</div></body></html>
