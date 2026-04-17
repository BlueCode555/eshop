<?php
require_once("layout-admin.php");
require_once("connect.php");

$errors  = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $nom = trim($_POST['nom'] ?? '');

    // Validation
    if ($nom === '') {
        $errors[] = "Le nom de la catégorie est obligatoire.";
    } elseif (strlen($nom) > 150) {
        $errors[] = "Le nom ne doit pas dépasser 150 caractères.";
    }

    // Vérifier doublon
    if (empty($errors)) {
        $stmt = $pdo->prepare("SELECT id FROM categories WHERE nom = ?");
        $stmt->execute([$nom]);
        if ($stmt->rowCount() > 0) {
            $errors[] = "Une catégorie avec ce nom existe déjà.";
        }
        
    }

    // Upload image
    $image_path = '';
    if (empty($errors) && isset($_FILES['image']) && $_FILES['image']['error'] === 0) {
        $allowed = ['image/jpeg','image/png','image/webp','image/gif'];
        $max_size = 2 * 1024 * 1024; // 2 Mo

        if (!in_array($_FILES['image']['type'], $allowed)) {
            $errors[] = "Format image non supporté. Utilisez JPG, PNG ou WEBP.";
        } elseif ($_FILES['image']['size'] > $max_size) {
            $errors[] = "L'image ne doit pas dépasser 2 Mo.";
        } else {
            $ext      = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
            $filename = time() . '_' . uniqid() . '.' . $ext;
            $dest     = 'assets/img/categories/' . $filename;

            if (!is_dir('assets/img/categories/')) {
                mkdir('assets/img/categories/', 0755, true);
            }

            if (move_uploaded_file($_FILES['image']['tmp_name'], $dest)) {
                $image_path = $dest;
            } else {
                $errors[] = "Erreur lors de l'upload de l'image.";
            }
        }
    }

    // Insertion en BD
    if (empty($errors)) {
        $stmt = $pdo->prepare("INSERT INTO categories (nom, image) VALUES (?, ?)");

        if ($stmt->execute([$nom, $image_path])) {
            $success = true;
        } else {
            $errors[] = "Erreur base de données : " . $pdo->error;
        }
        
    }
}
?>

<div class="container-fluid">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3 class="fw-bold mb-0">
            <i class="fa fa-layer-group me-2" style="color:#ff6600;"></i>Ajouter une catégorie
        </h3>
        <a href="categories.php" class="btn btn-sm btn-outline-secondary" style="border-radius:20px;">
            <i class="fa fa-arrow-left me-1"></i> Voir les catégories
        </a>
    </div>

    <?php if ($success): ?>
    <div class="alert alert-success border-0 shadow-sm" style="border-radius:12px;">
        <i class="fa fa-circle-check me-2"></i>
        Catégorie <strong><?php echo htmlspecialchars($nom); ?></strong> ajoutée avec succès !
        <a href="ajoutercategorie.php" class="ms-3 fw-bold" style="color:#198754;">
            + Ajouter une autre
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

    <div class="row justify-content-center">
    <div class="col-lg-6">
    <div class="card border-0 shadow-sm" style="border-radius:16px;">
    <div class="card-body p-4">

        <form method="POST" enctype="multipart/form-data">

            <!-- NOM -->
            <div class="mb-4">
                <label class="form-label fw-bold">Nom de la catégorie <span class="text-danger">*</span></label>
                <input type="text" name="nom" class="form-control" placeholder="Ex: Téléphones, Laptops..."
                       value="<?php echo htmlspecialchars($_POST['nom'] ?? ''); ?>"
                       style="border-radius:10px; padding:12px;" required>
            </div>

            <!-- IMAGE -->
            <div class="mb-4">
                <label class="form-label fw-bold">Image <span class="text-muted fw-normal">(optionnelle)</span></label>
                <input type="file" name="image" id="imageInput" class="form-control" accept="image/*"
                       style="border-radius:10px; padding:10px;">
                <small class="text-muted">JPG, PNG ou WEBP — max 2 Mo</small>

                <!-- Aperçu -->
                <div id="preview-wrap" class="mt-3" style="display:none;">
                    <img id="preview-img" src="" alt="Aperçu"
                         style="max-width:150px;border-radius:12px;box-shadow:0 4px 15px rgba(0,0,0,0.1);">
                </div>
            </div>

            <!-- BOUTON -->
            <button type="submit" class="btn w-100 text-white fw-bold py-3"
                    style="background:#ff6600;border-radius:30px;font-size:1rem;">
                <i class="fa fa-plus me-2"></i>Ajouter la catégorie
            </button>

        </form>
    </div>
    </div>
    </div>
    </div>

</div>

</div><!-- /content -->
</body>
</html>

<script>
document.getElementById('imageInput').addEventListener('change', function () {
    const file = this.files[0];
    if (!file) return;
    const reader = new FileReader();
    reader.onload = e => {
        document.getElementById('preview-img').src = e.target.result;
        document.getElementById('preview-wrap').style.display = 'block';
    };
    reader.readAsDataURL(file);
});
</script>
