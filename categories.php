<?php
require_once("layout-admin.php");
require_once("connect.php");

// Suppression
if (isset($_GET['supprimer'])) {
    $id = intval($_GET['supprimer']);
    $pdo->query("DELETE FROM categories WHERE id = $id");
    header("Location: categories.php?success=supprimee");
    exit();
}

// Récupérer toutes les catégories avec le nb de produits
$categories_all = $pdo->query("
    SELECT c.id, c.nom, c.image, c.created_at,
           COUNT(p.id) AS nb_produits
    FROM categories c
    LEFT JOIN produits p ON p.categorie_id = c.id
    GROUP BY c.id
    ORDER BY c.created_at DESC
")->fetchAll();
?>

<div class="container-fluid">

    <!-- HEADER -->
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <h3 class="fw-bold mb-0">
            <i class="fa fa-list me-2" style="color:#ff6600;"></i>Gestion des catégories
        </h3>
        <a href="ajoutercategorie.php" class="btn btn-sm text-white fw-bold px-4"
           style="background:#ff6600; border-radius:30px;">
            <i class="fa fa-plus me-1"></i> Nouvelle catégorie
        </a>
    </div>

    <!-- ALERTES -->
    <?php if (isset($_GET['success'])): ?>
    <div class="alert alert-success alert-dismissible fade show rounded shadow-sm" role="alert">
        <?php
        $msg = [
            'supprimee' => '✅ Catégorie supprimée avec succès.',
            'ajoutee'   => '✅ Catégorie ajoutée avec succès.',
        ];
        echo $msg[$_GET['success']] ?? '✅ Opération réussie.';
        ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <!-- TABLEAU -->
    <div class="card shadow-sm border-0 rounded-3">
    <div class="card-body p-0">
    <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
        <thead style="background:#111; color:#fff;">
            <tr>
                <th class="ps-4">#</th>
                <th>Image</th>
                <th>Nom</th>
                <th>Produits</th>
                <th>Créée le</th>
                <th class="text-center">Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php if (!empty($categories_all)):
              foreach ($categories_all as $cat): ?>
        <tr>
            <td class="ps-4 text-muted"><?php echo $cat['id']; ?></td>
            <td>
                <?php if ($cat['image']): ?>
                <img src="<?php echo htmlspecialchars($cat['image']); ?>"
                     style="width:55px; height:45px; object-fit:cover; border-radius:8px;">
                <?php else: ?>
                <div style="width:55px;height:45px;background:#f0f0f0;border-radius:8px;
                            display:flex;align-items:center;justify-content:center;color:#aaa;">
                    <i class="fa fa-image"></i>
                </div>
                <?php endif; ?>
            </td>
            <td class="fw-semibold"><?php echo htmlspecialchars($cat['nom']); ?></td>
            <td>
                <span class="badge rounded-pill"
                      style="background:<?php echo $cat['nb_produits'] > 0 ? '#ff6600' : '#ccc'; ?>; color:#fff;">
                    <?php echo $cat['nb_produits']; ?> produit<?php echo $cat['nb_produits'] > 1 ? 's' : ''; ?>
                </span>
            </td>
            <td class="text-muted" style="font-size:.85rem;">
                <?php echo date('d/m/Y', strtotime($cat['created_at'])); ?>
            </td>
            <td class="text-center">
                <div class="d-flex justify-content-center gap-2">
                    <!-- Voir les produits de cette catégorie -->
                    <a href="categorie.php?id=<?php echo $cat['id']; ?>"
                       class="btn btn-sm btn-outline-secondary" title="Voir produits" target="_blank">
                        <i class="fa fa-eye"></i>
                    </a>
                    <!-- Supprimer -->
                    <?php if ($cat['nb_produits'] == 0): ?>
                    <a href="categories.php?supprimer=<?php echo $cat['id']; ?>"
                       class="btn btn-sm btn-outline-danger"
                       title="Supprimer"
                       onclick="return confirm('Supprimer la catégorie « <?php echo htmlspecialchars($cat['nom']); ?> » ?')">
                        <i class="fa fa-trash"></i>
                    </a>
                    <?php else: ?>
                    <button class="btn btn-sm btn-outline-danger" disabled
                            title="Impossible : cette catégorie contient des produits">
                        <i class="fa fa-lock"></i>
                    </button>
                    <?php endif; ?>
                </div>
            </td>
        </tr>
        <?php endforeach;
        else: ?>
        <tr>
            <td colspan="6" class="text-center py-5 text-muted">
                <i class="fa fa-list fa-2x mb-2 d-block" style="color:#ff6600;"></i>
                Aucune catégorie pour le moment.
                <br>
                <a href="ajoutercategorie.php" class="btn btn-sm mt-3 text-white"
                   style="background:#ff6600; border-radius:20px;">
                    <i class="fa fa-plus me-1"></i> Ajouter une catégorie
                </a>
            </td>
        </tr>
        <?php endif; ?>
        </tbody>
    </table>
    </div>
    </div>
    </div>

</div><!-- /container-fluid -->

<!-- Fermer le layout -->
</div><!-- .content -->
<script src="assets/js/bootstrap.bundle.min.js"></script>
</body>
</html>
