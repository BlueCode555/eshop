<?php
require_once("layout-admin.php");
require_once("connect.php");

// Vérifier table commandes
$has_table = ($pdo->query("SHOW TABLES LIKE 'commandes'")->rowCount() > 0);

if (!$has_table) {
    echo '<div class="container-fluid">
        <div class="alert alert-warning border-0 shadow-sm" style="border-radius:12px;">
            <i class="fa fa-triangle-exclamation me-2"></i>
            La table <strong>commandes</strong> n\'existe pas encore.
            <a href="commandes_table.sql" download class="btn btn-sm btn-warning ms-3" style="border-radius:20px;">
                <i class="fa fa-download me-1"></i>Télécharger le SQL
            </a>
            <div class="mt-2 small">Importez ce fichier dans phpMyAdmin pour activer le suivi des ventes.</div>
        </div>
    </div></div></body></html>';
    exit();
}

// ── FILTRES ──────────────────────────────────────────────
$statut     = $_GET['statut']     ?? '';
$mode       = $_GET['mode']       ?? '';
$search     = trim($_GET['q']     ?? '');
$date_debut = $_GET['date_debut'] ?? '';
$date_fin   = $_GET['date_fin']   ?? '';

// Mise à jour statut
if (isset($_POST['update_statut'])) {
    $cid = intval($_POST['commande_id']);
    $nst = $_POST['nouveau_statut'];
    $allowed = ['en_attente','confirmee','payee','livree','annulee'];
    if (in_array($nst, $allowed) && $cid > 0) {
        $pdo->prepare("UPDATE commandes SET statut=? WHERE id=?")->execute([$nst, $cid]);
        
    }
    header("Location: commandes.php?" . http_build_query($_GET));
    exit();
}

// ── STATS GLOBALES ────────────────────────────────────────
$stats = $pdo->query("
    SELECT
        COUNT(*) as total,
        SUM(CASE WHEN statut='en_attente' THEN 1 ELSE 0 END) as en_attente,
        SUM(CASE WHEN statut='confirmee'  THEN 1 ELSE 0 END) as confirmee,
        SUM(CASE WHEN statut='payee'      THEN 1 ELSE 0 END) as payee,
        SUM(CASE WHEN statut='livree'     THEN 1 ELSE 0 END) as livree,
        SUM(CASE WHEN statut='annulee'    THEN 1 ELSE 0 END) as annulee,
        COALESCE(SUM(CASE WHEN statut != 'annulee' THEN montant_total ELSE 0 END),0) as ca_total,
        COALESCE(SUM(CASE WHEN statut IN ('payee','livree') THEN montant_total ELSE 0 END),0) as ca_confirme,
        SUM(CASE WHEN mode_paiement='mtn_momo'   THEN 1 ELSE 0 END) as nb_mtn,
        SUM(CASE WHEN mode_paiement='moov_money' THEN 1 ELSE 0 END) as nb_moov,
        SUM(CASE WHEN mode_paiement='celtis'     THEN 1 ELSE 0 END) as nb_celtis
    FROM commandes
")->fetch();

// ── REQUÊTE COMMANDES ─────────────────────────────────────
$conds = [];
if ($statut !== '')     $conds[] = "c.statut = '"     . addslashes($statut) . "'";
if ($mode !== '')       $conds[] = "c.mode_paiement = '" . addslashes($mode) . "'";
if ($search !== '')     $conds[] = "(c.nom_client LIKE '%" . addslashes($search) . "%' OR c.reference LIKE '%" . addslashes($search) . "%' OR c.telephone LIKE '%" . addslashes($search) . "%')";
if ($date_debut !== '') $conds[] = "DATE(c.created_at) >= '" . addslashes($date_debut) . "'";
if ($date_fin !== '')   $conds[] = "DATE(c.created_at) <= '" . addslashes($date_fin) . "'";
$where = !empty($conds) ? "WHERE " . implode(" AND ", $conds) : "";

$commandes_all = $pdo->query("SELECT c.* FROM commandes c $where ORDER BY c.created_at DESC")->fetchAll();

// ── TOP PRODUITS ──────────────────────────────────────────
$top_produits_all = $pdo->query("
    SELECT cp.nom_produit,
           SUM(cp.quantite)   as total_vendu,
           SUM(cp.sous_total) as ca_produit
    FROM commande_produits cp
    JOIN commandes c ON c.id = cp.commande_id
    WHERE c.statut != 'annulee'
    GROUP BY cp.nom_produit
    ORDER BY total_vendu DESC
    LIMIT 8
")->fetchAll();

// ── ÉVOLUTION 7 JOURS ─────────────────────────────────────
$evolution_all = $pdo->query("
    SELECT DATE(created_at) as jour,
           COUNT(*) as nb_commandes,
           COALESCE(SUM(montant_total),0) as ca_jour
    FROM commandes
    WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
      AND statut != 'annulee'
    GROUP BY DATE(created_at)
    ORDER BY jour ASC
")->fetchAll();
$evo_labels = []; $evo_nb = []; $evo_ca = [];
foreach ($evolution_all as $r) {
    $evo_labels[] = date('d/m', strtotime($r['jour']));
    $evo_nb[]     = (int)$r['nb_commandes'];
    $evo_ca[]     = (float)$r['ca_jour'];
}

// Config opérateurs
$op_config = [
    'mtn_momo'   => ['label'=>'MTN MoMo',   'emoji'=>'🟡', 'color'=>'#997700', 'bg'=>'#fff8dc'],
    'moov_money' => ['label'=>'Moov Money', 'emoji'=>'🔵', 'color'=>'#0057A8', 'bg'=>'#e8f0fe'],
    'celtis'     => ['label'=>'Celtis',     'emoji'=>'🟢', 'color'=>'#1a7a1a', 'bg'=>'#e8f5e9'],
];

// URL export CSV (vers fichier séparé)
$export_params = http_build_query(array_filter([
    'statut'     => $statut,
    'mode'       => $mode,
    'q'          => $search,
    'date_debut' => $date_debut,
    'date_fin'   => $date_fin,
]));
$export_url = 'export-commandes.php' . ($export_params ? "?$export_params" : '');
?>

<div class="container-fluid">

<!-- HEADER -->
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <h3 class="fw-bold mb-0">
            <i class="fa fa-chart-line me-2" style="color:#ff6600;"></i>Suivi des ventes
        </h3>
        <small class="text-muted">Gestion et suivi de toutes les commandes</small>
    </div>
    <a href="<?php echo $export_url; ?>"
       class="btn btn-sm fw-bold px-4"
       style="background:#198754;color:#fff;border-radius:20px;text-decoration:none;">
        <i class="fa fa-file-csv me-2"></i>Exporter CSV
    </a>
</div>

<!-- STATS CARDS -->
<div class="row g-3 mb-4">
<?php
$scards = [
    ['Total',         $stats['total'],                                        'fa-receipt',      '#ff6600'],
    ['En attente',    $stats['en_attente'],                                   'fa-clock',        '#ffc107'],
    ['Confirmées',    $stats['confirmee'],                                    'fa-thumbs-up',    '#0d6efd'],
    ['Payées',        $stats['payee'],                                        'fa-circle-check', '#198754'],
    ['Livrées',       $stats['livree'],                                       'fa-truck',        '#20c997'],
    ['CA confirmé',   number_format($stats['ca_confirme'],0,',',' ').' F',   'fa-coins',        '#6f42c1'],
];
foreach ($scards as [$label, $val, $icon, $color]):
?>
<div class="col-6 col-md-4 col-lg-2">
<div class="card border-0 shadow-sm p-3" style="border-radius:14px;border-left:4px solid <?php echo $color; ?> !important;">
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <div class="text-muted" style="font-size:.73rem;"><?php echo $label; ?></div>
            <div class="fw-bold" style="font-size:1.2rem;color:#222;"><?php echo $val; ?></div>
        </div>
        <div style="width:36px;height:36px;background:<?php echo $color; ?>22;border-radius:10px;display:flex;align-items:center;justify-content:center;">
            <i class="fa <?php echo $icon; ?>" style="color:<?php echo $color; ?>;font-size:.95rem;"></i>
        </div>
    </div>
</div>
</div>
<?php endforeach; ?>
</div>

<!-- GRAPHES -->
<div class="row g-3 mb-4">

    <!-- Évolution -->
    <div class="col-lg-7">
    <div class="card border-0 shadow-sm p-3" style="border-radius:14px;">
        <h6 class="fw-bold mb-3">
            <i class="fa fa-chart-line me-2" style="color:#ff6600;"></i>Évolution (7 derniers jours)
        </h6>
        <canvas id="evoChart" height="150"></canvas>
    </div>
    </div>

    <!-- Top produits + opérateurs -->
    <div class="col-lg-5">
    <div class="card border-0 shadow-sm p-3" style="border-radius:14px;height:100%;">

        <h6 class="fw-bold mb-3">
            <i class="fa fa-trophy me-2" style="color:#ff6600;"></i>Top produits
        </h6>

        <?php if (!empty($top_produits_all)):
            $rang = 1;
            foreach ($top_produits_all as $tp):
        ?>
        <div class="d-flex align-items-center gap-2 mb-2">
            <span style="width:22px;height:22px;min-width:22px;border-radius:50%;
                         background:<?php echo $rang==1?'#ff6600':($rang==2?'#888':'#ddd'); ?>;
                         display:flex;align-items:center;justify-content:center;
                         color:<?php echo $rang<=2?'#fff':'#666'; ?>;font-size:.7rem;font-weight:700;">
                <?php echo $rang; ?>
            </span>
            <div style="flex:1;min-width:0;">
                <div class="fw-semibold text-truncate" style="font-size:.82rem;">
                    <?php echo htmlspecialchars($tp['nom_produit']); ?>
                </div>
                <div style="font-size:.7rem;color:#aaa;">
                    <?php echo number_format($tp['ca_produit'],0,',',' '); ?> FCFA
                </div>
            </div>
            <span class="badge" style="background:#fff3e0;color:#ff6600;font-size:.7rem;">
                <?php echo $tp['total_vendu']; ?> vendus
            </span>
        </div>
        <?php $rang++; endforeach;
        else: ?>
        <p class="text-muted small">Aucune vente enregistrée.</p>
        <?php endif; ?>

        <hr class="my-2">

        <!-- Répartition opérateurs -->
        <h6 class="fw-bold mb-2" style="font-size:.83rem;">
            <i class="fa fa-mobile-screen-button me-1" style="color:#ff6600;"></i>Opérateurs
        </h6>
        <div class="d-flex flex-column gap-1">
            <div class="d-flex justify-content-between align-items-center p-2" style="background:#fff8dc;border-radius:8px;">
                <span style="font-size:.82rem;font-weight:600;color:#997700;">🟡 MTN MoMo</span>
                <span class="badge" style="background:#FFCC00;color:#000;"><?php echo $stats['nb_mtn']; ?> cmd</span>
            </div>
            <div class="d-flex justify-content-between align-items-center p-2" style="background:#e8f0fe;border-radius:8px;">
                <span style="font-size:.82rem;font-weight:600;color:#0057A8;">🔵 Moov Money</span>
                <span class="badge bg-primary"><?php echo $stats['nb_moov']; ?> cmd</span>
            </div>
            <div class="d-flex justify-content-between align-items-center p-2" style="background:#e8f5e9;border-radius:8px;">
                <span style="font-size:.82rem;font-weight:600;color:#1a7a1a;">🟢 Celtis</span>
                <span class="badge" style="background:#009900;color:#fff;"><?php echo $stats['nb_celtis']; ?> cmd</span>
            </div>
        </div>

    </div>
    </div>

</div>

<!-- FILTRES -->
<div class="card border-0 shadow-sm p-3 mb-3" style="border-radius:14px;">
<form method="GET" action="commandes.php" class="row g-2 align-items-end">
    <div class="col-md-3">
        <label class="form-label fw-semibold" style="font-size:.8rem;">Recherche</label>
        <input type="text" name="q" class="form-control form-control-sm" style="border-radius:8px;"
               placeholder="Nom, référence, tél..." value="<?php echo htmlspecialchars($search); ?>">
    </div>
    <div class="col-md-2">
        <label class="form-label fw-semibold" style="font-size:.8rem;">Statut</label>
        <select name="statut" class="form-select form-select-sm" style="border-radius:8px;">
            <option value="">Tous les statuts</option>
            <option value="en_attente" <?php echo $statut==='en_attente'?'selected':''; ?>>En attente</option>
            <option value="confirmee"  <?php echo $statut==='confirmee' ?'selected':''; ?>>Confirmée</option>
            <option value="payee"      <?php echo $statut==='payee'     ?'selected':''; ?>>Payée</option>
            <option value="livree"     <?php echo $statut==='livree'    ?'selected':''; ?>>Livrée</option>
            <option value="annulee"    <?php echo $statut==='annulee'   ?'selected':''; ?>>Annulée</option>
        </select>
    </div>
    <div class="col-md-2">
        <label class="form-label fw-semibold" style="font-size:.8rem;">Opérateur</label>
        <select name="mode" class="form-select form-select-sm" style="border-radius:8px;">
            <option value="">Tous</option>
            <option value="mtn_momo"   <?php echo $mode==='mtn_momo'  ?'selected':''; ?>>🟡 MTN MoMo</option>
            <option value="moov_money" <?php echo $mode==='moov_money'?'selected':''; ?>>🔵 Moov Money</option>
            <option value="celtis"     <?php echo $mode==='celtis'    ?'selected':''; ?>>🟢 Celtis</option>
        </select>
    </div>
    <div class="col-md-2">
        <label class="form-label fw-semibold" style="font-size:.8rem;">Du</label>
        <input type="date" name="date_debut" class="form-control form-control-sm" style="border-radius:8px;"
               value="<?php echo htmlspecialchars($date_debut); ?>">
    </div>
    <div class="col-md-2">
        <label class="form-label fw-semibold" style="font-size:.8rem;">Au</label>
        <input type="date" name="date_fin" class="form-control form-control-sm" style="border-radius:8px;"
               value="<?php echo htmlspecialchars($date_fin); ?>">
    </div>
    <div class="col-md-1 d-flex gap-1">
        <button type="submit" class="btn btn-sm text-white flex-fill" style="background:#ff6600;border-radius:8px;">
            <i class="fa fa-search"></i>
        </button>
        <a href="commandes.php" class="btn btn-sm btn-outline-secondary" style="border-radius:8px;" title="Reset">
            <i class="fa fa-rotate-left"></i>
        </a>
    </div>
</form>
</div>

<!-- TABLEAU COMMANDES -->
<div class="card border-0 shadow-sm" style="border-radius:14px;">
<div class="card-body p-0">
<div class="table-responsive">
<table class="table table-hover align-middle mb-0" style="font-size:.83rem;">
    <thead style="background:#111;color:#fff;">
        <tr>
            <th class="ps-3" style="width:130px;">Référence</th>
            <th>Client</th>
            <th>Opérateur</th>
            <th>Montant</th>
            <th>Statut</th>
            <th>Date</th>
            <th class="text-center" style="width:200px;">Actions</th>
        </tr>
    </thead>
    <tbody>
    <?php if (!empty($commandes_all)):
          foreach ($commandes_all as $cmd):
        $op  = $op_config[$cmd['mode_paiement']] ?? ['label'=>$cmd['mode_paiement'],'emoji'=>'?','color'=>'#666','bg'=>'#f0f0f0'];
        $statut_cfg = [
            'en_attente' => ['bg'=>'#fff3cd','color'=>'#856404','label'=>'En attente'],
            'confirmee'  => ['bg'=>'#cfe2ff','color'=>'#084298','label'=>'Confirmée'],
            'payee'      => ['bg'=>'#d1e7dd','color'=>'#0a3622','label'=>'Payée'],
            'livree'     => ['bg'=>'#d1ecf1','color'=>'#0c5460','label'=>'Livrée'],
            'annulee'    => ['bg'=>'#f8d7da','color'=>'#842029','label'=>'Annulée'],
        ];
        $sc = $statut_cfg[$cmd['statut']] ?? ['bg'=>'#f0f0f0','color'=>'#666','label'=>ucfirst($cmd['statut'])];
    ?>
    <tr>
        <td class="ps-3">
            <span class="fw-bold" style="color:#ff6600;font-size:.82rem;"><?php echo $cmd['reference']; ?></span><br>
            <span style="font-size:.72rem;color:#aaa;"><?php echo date('d/m/Y', strtotime($cmd['created_at'])); ?></span>
        </td>
        <td>
            <div class="fw-semibold"><?php echo htmlspecialchars($cmd['nom_client']); ?></div>
            <div style="font-size:.77rem;color:#888;">📞 <?php echo htmlspecialchars($cmd['telephone']); ?></div>
            <?php if ($cmd['adresse']): ?>
            <div style="font-size:.75rem;color:#aaa;">📍 <?php echo htmlspecialchars($cmd['adresse']); ?></div>
            <?php endif; ?>
        </td>
        <td>
            <div class="d-flex align-items-center gap-1 px-2 py-1 rounded"
                 style="background:<?php echo $op['bg']; ?>;width:fit-content;">
                <span><?php echo $op['emoji']; ?></span>
                <span style="font-size:.78rem;font-weight:700;color:<?php echo $op['color']; ?>;">
                    <?php echo $op['label']; ?>
                </span>
            </div>
            <?php if ($cmd['numero_momo']): ?>
            <div style="font-size:.73rem;color:#aaa;margin-top:3px;">
                📱 <?php echo $cmd['numero_momo']; ?>
            </div>
            <?php endif; ?>
        </td>
        <td>
            <span class="fw-bold" style="color:#ff6600;font-size:.92rem;">
                <?php echo number_format($cmd['montant_total'],0,',',' '); ?>
            </span>
            <span style="font-size:.72rem;color:#aaa;"> FCFA</span>
        </td>
        <td>
            <span class="badge fw-semibold" style="background:<?php echo $sc['bg']; ?>;color:<?php echo $sc['color']; ?>;padding:5px 10px;border-radius:20px;font-size:.75rem;">
                <?php echo $sc['label']; ?>
            </span>
        </td>
        <td style="color:#888;font-size:.78rem;">
            <?php echo date('H:i', strtotime($cmd['created_at'])); ?>
        </td>
        <td class="text-center">
            <div class="d-flex gap-1 justify-content-center">
                <!-- Voir détail -->
                <button class="btn btn-sm btn-outline-secondary" style="border-radius:8px;"
                        onclick="voirDetail(<?php echo htmlspecialchars(json_encode($cmd), ENT_QUOTES); ?>)"
                        title="Détail">
                    <i class="fa fa-eye"></i>
                </button>
                <!-- Changer statut -->
                <form method="POST">
                    <input type="hidden" name="commande_id" value="<?php echo $cmd['id']; ?>">
                    <input type="hidden" name="update_statut" value="1">
                    <select name="nouveau_statut" class="form-select form-select-sm d-inline-block"
                            style="width:auto;border-radius:8px;font-size:.75rem;"
                            onchange="this.form.submit()">
                        <option value="">Statut...</option>
                        <option value="en_attente">En attente</option>
                        <option value="confirmee">Confirmée</option>
                        <option value="payee">Payée ✅</option>
                        <option value="livree">Livrée 🚚</option>
                        <option value="annulee">Annulée ❌</option>
                    </select>
                </form>
                <!-- Appeler client -->
                <?php if ($cmd['telephone']): ?>
                <a href="tel:<?php echo preg_replace('/\D/','',$cmd['telephone']); ?>"
                   class="btn btn-sm" style="background:#25D366;color:#fff;border-radius:8px;" title="Appeler">
                    <i class="fa fa-phone"></i>
                </a>
                <?php endif; ?>
            </div>
        </td>
    </tr>
    <?php endforeach;
    else: ?>
    <tr>
        <td colspan="7" class="text-center py-5 text-muted">
            <i class="fa fa-inbox fa-2x d-block mb-2" style="color:#ff6600;opacity:.3;"></i>
            Aucune commande<?php echo $statut ? " avec ce statut" : ""; ?>.
        </td>
    </tr>
    <?php endif; ?>
    </tbody>
</table>
</div>
</div>
</div>

</div><!-- /container-fluid -->

<!-- MODAL DÉTAIL -->
<div class="modal fade" id="detailModal" tabindex="-1">
<div class="modal-dialog modal-lg">
<div class="modal-content" style="border-radius:16px;">
    <div class="modal-header" style="background:#111;color:#fff;border-radius:16px 16px 0 0;">
        <h5 class="modal-title fw-bold">
            <i class="fa fa-receipt me-2" style="color:#ff6600;"></i>Détail commande
        </h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
    </div>
    <div class="modal-body p-4" id="modalContent"></div>
</div>
</div>
</div>

</div><!-- /content -->
</body>
</html>

<script src="assets/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// Graphe évolution
const ctx = document.getElementById('evoChart');
if (ctx) {
    new Chart(ctx, {
        type: 'line',
        data: {
            labels: <?php echo json_encode($evo_labels); ?>,
            datasets: [
                {
                    label: 'Commandes',
                    data: <?php echo json_encode($evo_nb); ?>,
                    borderColor: '#ff6600',
                    backgroundColor: 'rgba(255,102,0,.12)',
                    fill: true, tension: 0.4, yAxisID: 'y'
                },
                {
                    label: 'CA (FCFA)',
                    data: <?php echo json_encode($evo_ca); ?>,
                    borderColor: '#198754',
                    backgroundColor: 'rgba(25,135,84,.08)',
                    fill: true, tension: 0.4, yAxisID: 'y1'
                }
            ]
        },
        options: {
            responsive: true,
            interaction: { mode: 'index', intersect: false },
            plugins: { legend: { position: 'bottom', labels: { font: { size: 11 } } } },
            scales: {
                y:  { type: 'linear', position: 'left',  beginAtZero: true, ticks: { stepSize: 1 } },
                y1: { type: 'linear', position: 'right', beginAtZero: true, grid: { drawOnChartArea: false } }
            }
        }
    });
}

// Modal détail
function voirDetail(cmd) {
    const ops = {
        mtn_momo:   '🟡 MTN MoMo',
        moov_money: '🔵 Moov Money',
        celtis:     '🟢 Celtis',
    };
    const statuts = {
        en_attente: '⏳ En attente',
        confirmee:  '✅ Confirmée',
        payee:      '💰 Payée',
        livree:     '🚚 Livrée',
        annulee:    '❌ Annulée',
    };

    let details = [];
    try { details = JSON.parse(cmd.details || '[]'); } catch(e) {}

    let rows = '';
    details.forEach(d => {
        rows += `<tr>
            <td>${d.nom}</td>
            <td class="text-center">${d.quantite}</td>
            <td class="text-end">${parseFloat(d.prix).toLocaleString('fr-FR')} F</td>
            <td class="text-end fw-bold" style="color:#ff6600;">${parseFloat(d.sous_total).toLocaleString('fr-FR')} F</td>
        </tr>`;
    });

    document.getElementById('modalContent').innerHTML = `
        <div class="row g-3 mb-3">
            <div class="col-md-6">
                <div style="background:#f8f9fa;border-radius:10px;padding:15px;">
                    <div style="font-size:.75rem;color:#888;margin-bottom:8px;font-weight:700;text-transform:uppercase;">Client</div>
                    <div class="fw-bold">${cmd.nom_client}</div>
                    <div>📞 ${cmd.telephone || '—'}</div>
                    ${cmd.adresse ? `<div>📍 ${cmd.adresse}</div>` : ''}
                </div>
            </div>
            <div class="col-md-6">
                <div style="background:#f8f9fa;border-radius:10px;padding:15px;">
                    <div style="font-size:.75rem;color:#888;margin-bottom:8px;font-weight:700;text-transform:uppercase;">Commande</div>
                    <div class="fw-bold" style="color:#ff6600;">${cmd.reference}</div>
                    <div>${ops[cmd.mode_paiement] || cmd.mode_paiement}</div>
                    ${cmd.numero_momo ? `<div>📱 ${cmd.numero_momo}</div>` : ''}
                    <div>${statuts[cmd.statut] || cmd.statut}</div>
                </div>
            </div>
        </div>
        ${rows ? `
        <table class="table table-bordered table-sm" style="font-size:.84rem;">
            <thead class="table-dark">
                <tr><th>Produit</th><th class="text-center">Qté</th><th class="text-end">Prix unit.</th><th class="text-end">Sous-total</th></tr>
            </thead>
            <tbody>${rows}</tbody>
            <tfoot>
                <tr>
                    <td colspan="3" class="text-end fw-bold">Total</td>
                    <td class="text-end fw-bold" style="color:#ff6600;">${parseFloat(cmd.montant_total).toLocaleString('fr-FR')} FCFA</td>
                </tr>
            </tfoot>
        </table>` : '<p class="text-muted small">Détail produits non disponible.</p>'}
        ${cmd.telephone ? `
        <a href="tel:${cmd.telephone.replace(/\D/g,'')}"
           class="btn w-100 fw-bold mt-2" style="background:#ff6600;color:#fff;border-radius:30px;">
            <i class="fa fa-phone me-2"></i>Appeler ${cmd.nom_client}
        </a>` : ''}
    `;
    new bootstrap.Modal(document.getElementById('detailModal')).show();
}
</script>
