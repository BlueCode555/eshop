<?php
require_once("layout-admin.php");
require_once("connect.php");

$errors  = [];
$success = false;

// Charger catégories
$categories = $pdo->query("SELECT id, nom FROM categories ORDER BY nom")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $nom         = trim($_POST['nom']         ?? '');
    $description = trim($_POST['description'] ?? '');
    $prix        = trim($_POST['prix']        ?? '');
    $stock       = trim($_POST['stock']       ?? '0');
    $categorie   = intval($_POST['categorie'] ?? 0);

    // Validations
    if ($nom === '')                        $errors[] = "Le nom du produit est obligatoire.";
    if ($prix === '' || !is_numeric($prix)) $errors[] = "Le prix doit être un nombre valide.";
    if ((float)$prix <= 0)                  $errors[] = "Le prix doit être supérieur à 0.";
    if (!is_numeric($stock) || (int)$stock < 0) $errors[] = "Le stock doit être un entier positif ou nul.";

    // Upload image
    $image_path = '';
    if (empty($errors)) {
        if (!isset($_FILES['image']) || $_FILES['image']['error'] !== 0) {
            $errors[] = "L'image du produit est obligatoire.";
        } else {
            $allowed  = ['image/jpeg','image/png','image/webp'];
            $max_size = 3 * 1024 * 1024;

            if (!in_array($_FILES['image']['type'], $allowed)) {
                $errors[] = "Format non supporté. Utilisez JPG, PNG ou WEBP.";
            } elseif ($_FILES['image']['size'] > $max_size) {
                $errors[] = "L'image ne doit pas dépasser 3 Mo.";
            } else {
                $ext      = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
                $filename = time() . '_' . uniqid() . '.' . $ext;
                $dest     = 'assets/img/produits/' . $filename;

                if (!is_dir('assets/img/produits/')) {
                    mkdir('assets/img/produits/', 0755, true);
                }

                if (move_uploaded_file($_FILES['image']['tmp_name'], $dest)) {
                    $image_path = $dest;
                } else {
                    $errors[] = "Erreur lors de l'upload de l'image.";
                }
            }
        }
    }

    // Insertion BD
    if (empty($errors)) {
        $cat_id = $categorie > 0 ? $categorie : null;
        $stmt = $pdo->prepare("
            INSERT INTO produits (nom, description, prix, stock, image, categorie_id)
            VALUES (?, ?, ?, ?, ?, ?)
        ");

        if ($stmt->execute([$nom, $description, (float)$prix, (int)$stock, $image_path, $cat_id])) {
            $success = true;
            // Reset champs après succès
            $nom = $description = $prix = $stock = '';
            $categorie = 0;
        } else {
            $errors[] = "Erreur base de données.";
        }
        $stmt->close();
    }
}
?>

<div class="container-fluid">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3 class="fw-bold mb-0">
            <i class="fa fa-plus me-2" style="color:#ff6600;"></i>Ajouter un produit
        </h3>
        <a href="produits.php" class="btn btn-sm btn-outline-secondary" style="border-radius:20px;">
            <i class="fa fa-box me-1"></i> Voir les produits
        </a>
    </div>

    <?php if ($success): ?>
    <div class="alert alert-success border-0 shadow-sm" style="border-radius:12px;">
        <i class="fa fa-circle-check me-2"></i>
        Produit ajouté avec succès !
        <a href="ajouter-produit.php" class="ms-3 fw-bold" style="color:#198754;">
            + Ajouter un autre
        </a>
    </div>
    <?php endif; ?>

    <?php if (!empty($errors)): ?>
    <div class="alert alert-danger border-0 shadow-sm" style="border-radius:12px;">
        <i class="fa fa-triangle-exclamation me-2"></i>
        <ul class="mb-0 mt-1">
            <?php foreach ($errors as $e): ?>
            <li><?php echo htmlspecialchars($e); ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
    <?php endif; ?>

    <div class="card border-0 shadow-sm" style="border-radius:16px;">
    <div class="card-body p-4">
    <form method="POST" enctype="multipart/form-data">
    <div class="row g-4">

        <!-- Colonne gauche -->
        <div class="col-lg-8">

            <div class="mb-3">
                <label class="form-label fw-bold">Nom du produit <span class="text-danger">*</span></label>
                <input type="text" name="nom" class="form-control"
                       placeholder="Ex: iPhone 15 Pro, Samsung Galaxy..."
                       value="<?php echo htmlspecialchars($nom ?? ''); ?>"
                       style="border-radius:10px;padding:12px;" required>
            </div>

            <div class="mb-3">
                <label class="form-label fw-bold">Description</label>
                <textarea name="description" class="form-control" rows="4"
                          placeholder="Décrivez le produit..."
                          style="border-radius:10px;padding:12px;"><?php echo htmlspecialchars($description ?? ''); ?></textarea>
            </div>

            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label fw-bold">Prix (FCFA) <span class="text-danger">*</span></label>
                    <input type="number" name="prix" class="form-control" placeholder="0"
                           min="1" step="1"
                           value="<?php echo htmlspecialchars($prix ?? ''); ?>"
                           style="border-radius:10px;padding:12px;" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-bold">Stock <span class="text-danger">*</span></label>
                    <input type="number" name="stock" class="form-control" placeholder="0"
                           min="0" step="1"
                           value="<?php echo htmlspecialchars($stock ?? '0'); ?>"
                           style="border-radius:10px;padding:12px;" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-bold">Catégorie</label>
                    <select name="categorie" class="form-select" style="border-radius:10px;padding:12px;">
                        <option value="0">-- Sans catégorie --</option>
                        <?php
                        if ($categories) {
                            $categories->data_seek(0);
                            foreach ($categories as $cat):
                        ?>
                        <option value="<?php echo $cat['id']; ?>"
                            <?php echo (isset($categorie) && $categorie == $cat['id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($cat['nom']); ?>
                        </option>
                        <?php endwhile; } ?>
                    </select>
                </div>
            </div>
        </div>

        <!-- Colonne droite : image -->
        <div class="col-lg-4">
            <label class="form-label fw-bold">Image du produit <span class="text-danger">*</span></label>
            <div id="drop-zone"
                 style="border:2px dashed #ddd;border-radius:14px;padding:30px;text-align:center;
                        cursor:pointer;transition:.3s;min-height:220px;
                        display:flex;flex-direction:column;align-items:center;justify-content:center;">
                <i class="fa fa-cloud-arrow-up fa-2x mb-2" style="color:#ff6600;"></i>
                <p class="mb-1 fw-semibold">Glisser-déposer ou</p>
                <label for="imageInput" class="btn btn-sm text-white"
                       style="background:#ff6600;border-radius:20px;cursor:pointer;">
                    Parcourir
                </label>
                <input type="file" name="image" id="imageInput" accept="image/*" style="display:none;" required>
                <small class="text-muted mt-2">JPG, PNG, WEBP — max 3 Mo</small>
            </div>
            <!-- Aperçu -->
            <div id="preview-wrap" class="mt-3 text-center" style="display:none;">
                <img id="preview-img" src="" alt="Aperçu"
                     style="max-width:100%;max-height:180px;border-radius:12px;
                            box-shadow:0 4px 15px rgba(0,0,0,0.12);">
            </div>
        </div>

        <!-- Bouton submit -->
        <div class="col-12">
            <button type="submit" class="btn text-white fw-bold px-5 py-3"
                    style="background:#ff6600;border-radius:30px;font-size:1rem;">
                <i class="fa fa-plus me-2"></i>Ajouter le produit
            </button>
        </div>

    </div>
    </form>
    </div>
    </div>

</div>

</div><!-- /content -->
</body>
</html>

<script>
const input    = document.getElementById('imageInput');
const dropZone = document.getElementById('drop-zone');

// Click sur zone
dropZone.addEventListener('click', () => input.click());

// Drag & Drop
dropZone.addEventListener('dragover', e => {
    e.preventDefault();
    dropZone.style.borderColor = '#ff6600';
    dropZone.style.background  = '#fff8f5';
});
dropZone.addEventListener('dragleave', () => {
    dropZone.style.borderColor = '#ddd';
    dropZone.style.background  = '';
});
dropZone.addEventListener('drop', e => {
    e.preventDefault();
    dropZone.style.borderColor = '#ddd';
    dropZone.style.background  = '';
    if (e.dataTransfer.files.length) {
        input.files = e.dataTransfer.files;
        showPreview(e.dataTransfer.files[0]);
    }
});

// Preview
input.addEventListener('change', () => {
    if (input.files[0]) showPreview(input.files[0]);
});

function showPreview(file) {
    const reader = new FileReader();
    reader.onload = e => {
        document.getElementById('preview-img').src = e.target.result;
        document.getElementById('preview-wrap').style.display = 'block';
    };
    reader.readAsDataURL(file);
}
</script>
