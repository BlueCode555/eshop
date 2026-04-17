<?php
require_once("layout-admin.php");
require_once("connect.php");

$errors       = [];
$success      = false;
$produit      = null;
$categories   = $pdo->query("SELECT id, nom FROM categories ORDER BY nom")->fetchAll();
$all_produits = $pdo->query("SELECT id, nom FROM produits ORDER BY nom")->fetchAll();

$id = intval($_GET['id'] ?? $_POST['id'] ?? 0);

// Charger le produit sélectionné
if ($id > 0) {
    $stmt = $pdo->prepare("SELECT * FROM produits WHERE id = ?");
    $stmt->execute([$id]);
    $produit = $stmt->fetch();
    
    if (!$produit) {
        $errors[] = "Produit introuvable.";
        $id = 0;
    }
}

// Traitement modification
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save']) && $id > 0 && $produit) {

    $nom         = trim($_POST['nom']         ?? '');
    $description = trim($_POST['description'] ?? '');
    $prix        = trim($_POST['prix']        ?? '');
    $stock       = trim($_POST['stock']       ?? '0');
    $categorie   = intval($_POST['categorie'] ?? 0);

    // Validations
    if ($nom === '')                          $errors[] = "Le nom est obligatoire.";
    if (!is_numeric($prix) || (float)$prix <= 0) $errors[] = "Le prix est invalide.";
    if (!is_numeric($stock) || (int)$stock < 0)  $errors[] = "Le stock est invalide.";

    // Gestion image (optionnelle)
    $image_path = $produit['image']; // conserver l'ancienne par défaut
    if (isset($_FILES['image']) && $_FILES['image']['error'] === 0) {
        $allowed_types = ['image/jpeg', 'image/png', 'image/webp'];
        $max_size      = 3 * 1024 * 1024;

        if (!in_array($_FILES['image']['type'], $allowed_types)) {
            $errors[] = "Format image non supporté (JPG, PNG, WEBP).";
        } elseif ($_FILES['image']['size'] > $max_size) {
            $errors[] = "Image trop lourde (max 3 Mo).";
        } else {
            $ext  = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
            $dir  = 'assets/img/produits/';
            $dest = $dir . time() . '_' . uniqid() . '.' . $ext;
            if (!is_dir($dir)) mkdir($dir, 0755, true);
            if (move_uploaded_file($_FILES['image']['tmp_name'], $dest)) {
                // Supprimer l'ancienne image
                if (!empty($produit['image']) && file_exists($produit['image'])) {
                    @unlink($produit['image']);
                }
                $image_path = $dest;
            } else {
                $errors[] = "Erreur lors de l'upload de l'image.";
            }
        }
    }

    if (empty($errors)) {
        $prix_f  = (float)$prix;
        $stock_i = (int)$stock;

        $cat_id = $categorie > 0 ? $categorie : null;
        $stmt = $pdo->prepare("
            UPDATE produits SET nom=?, description=?, prix=?, stock=?, image=?, categorie_id=?
            WHERE id=?
        ");

        if ($stmt->execute([$nom, $description, (float)$prix, (int)$stock, $image_path, $cat_id, $id])) {
            $success = true;
            $s2 = $pdo->prepare("SELECT * FROM produits WHERE id = ?");
            $s2->execute([$id]);
            $produit = $s2->fetch();
        } else {
            $errors[] = "Erreur base de données.";
        }
        
    }
}
?>

<div class="container-fluid">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3 class="fw-bold mb-0">
            <i class="fa fa-edit me-2" style="color:#ff6600;"></i>Modifier un produit
        </h3>
        <a href="dashboard.php" class="btn btn-sm btn-outline-secondary" style="border-radius:20px;">
            <i class="fa fa-gauge me-1"></i> Dashboard
        </a>
    </div>

    <?php if ($success): ?>
    <div class="alert alert-success border-0 shadow-sm" style="border-radius:12px;">
        <i class="fa fa-circle-check me-2"></i>
        <strong><?php echo htmlspecialchars($produit['nom']); ?></strong> modifié avec succès !
    </div>
    <?php endif; ?>

    <?php if (!empty($errors)): ?>
    <div class="alert alert-danger border-0 shadow-sm" style="border-radius:12px;">
        <ul class="mb-0">
            <?php foreach ($errors as $e): ?>
            <li><?php echo htmlspecialchars($e); ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
    <?php endif; ?>

    <!-- ÉTAPE 1 : Choisir le produit -->
    <?php if (!$produit): ?>
    <div class="card border-0 shadow-sm p-4" style="border-radius:16px; max-width:600px;">
        <h6 class="fw-bold mb-3">
            <i class="fa fa-hand-pointer me-2" style="color:#ff6600;"></i>Choisir le produit à modifier :
        </h6>
        <form method="GET" action="modifier-produit.php">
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
                        style="background:#ff6600; border-radius:10px; white-space:nowrap;">
                    <i class="fa fa-arrow-right"></i>
                </button>
            </div>
        </form>
    </div>

    <!-- ÉTAPE 2 : Formulaire de modification -->
    <?php else: ?>
    <div class="card border-0 shadow-sm" style="border-radius:16px;">
    <div class="card-body p-4">
    <form method="POST" enctype="multipart/form-data" action="modifier-produit.php">
        <input type="hidden" name="id"   value="<?php echo $id; ?>">
        <input type="hidden" name="save" value="1">

        <div class="row g-4">

            <!-- Champs texte -->
            <div class="col-lg-8">

                <div class="mb-3">
                    <label class="form-label fw-bold">
                        Nom du produit <span class="text-danger">*</span>
                    </label>
                    <input type="text" name="nom" class="form-control"
                           value="<?php echo htmlspecialchars($produit['nom']); ?>"
                           style="border-radius:10px; padding:12px;" required>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-bold">Description</label>
                    <textarea name="description" class="form-control" rows="4"
                              style="border-radius:10px; padding:12px;"><?php
                        echo htmlspecialchars($produit['description'] ?? '');
                    ?></textarea>
                </div>

                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label fw-bold">
                            Prix (FCFA) <span class="text-danger">*</span>
                        </label>
                        <input type="number" name="prix" class="form-control"
                               value="<?php echo $produit['prix']; ?>"
                               min="1" step="1"
                               style="border-radius:10px; padding:12px;" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-bold">Stock</label>
                        <input type="number" name="stock" class="form-control"
                               value="<?php echo $produit['stock']; ?>"
                               min="0" step="1"
                               style="border-radius:10px; padding:12px;">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-bold">Catégorie</label>
                        <select name="categorie" class="form-select"
                                style="border-radius:10px; padding:12px;">
                            <option value="0">-- Sans catégorie --</option>
                            <?php
                            $categories->data_seek(0);
                            foreach ($categories as $cat):
                            ?>
                            <option value="<?php echo $cat['id']; ?>"
                                <?php echo ($produit['categorie_id'] == $cat['id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($cat['nom']); ?>
                            </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                </div>

            </div>

            <!-- Image -->
            <div class="col-lg-4 text-center">
                <label class="form-label fw-bold d-block mb-2">Image actuelle</label>

                <?php if (!empty($produit['image']) && file_exists($produit['image'])): ?>
                <img src="<?php echo htmlspecialchars($produit['image']); ?>"
                     id="preview-img"
                     style="max-width:100%; max-height:180px; border-radius:12px;
                            box-shadow:0 4px 15px rgba(0,0,0,.12);">
                <?php else: ?>
                <div id="preview-img"
                     style="width:100%; height:140px; background:#f0f0f0; border-radius:12px;
                            display:flex; align-items:center; justify-content:center; color:#bbb;">
                    <i class="fa fa-image fa-2x"></i>
                </div>
                <?php endif; ?>

                <div class="mt-3 text-start">
                    <label class="form-label fw-bold" style="font-size:.88rem;">
                        Nouvelle image <span class="text-muted fw-normal">(optionnel)</span>
                    </label>
                    <input type="file" name="image" id="imgInput" class="form-control"
                           accept="image/jpeg,image/png,image/webp"
                           style="border-radius:10px;">
                    <small class="text-muted">Laisser vide pour garder l'image actuelle</small>
                </div>
            </div>

            <!-- Boutons -->
            <div class="col-12 d-flex gap-3 flex-wrap">
                <button type="submit" class="btn text-white fw-bold px-5 py-3"
                        style="background:#ff6600; border-radius:30px; font-size:1rem;">
                    <i class="fa fa-save me-2"></i>Enregistrer les modifications
                </button>
                <a href="modifier-produit.php"
                   class="btn btn-outline-secondary fw-bold py-3 px-4"
                   style="border-radius:30px;">
                    <i class="fa fa-rotate-left me-1"></i>Changer de produit
                </a>
            </div>

        </div>
    </form>
    </div>
    </div>
    <?php endif; ?>

</div>
</div></body></html>

<script>
document.getElementById('imgInput')?.addEventListener('change', function () {
    if (!this.files[0]) return;
    const reader = new FileReader();
    reader.onload = e => {
        const el = document.getElementById('preview-img');
        if (el.tagName === 'IMG') {
            el.src = e.target.result;
        } else {
            const img = document.createElement('img');
            img.id    = 'preview-img';
            img.src   = e.target.result;
            img.style.cssText = 'max-width:100%;max-height:180px;border-radius:12px;box-shadow:0 4px 15px rgba(0,0,0,.12);';
            el.replaceWith(img);
        }
    };
    reader.readAsDataURL(this.files[0]);
});
</script>
