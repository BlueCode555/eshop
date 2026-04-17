<?php
// ══════════════════════════════════════════════════════
//  export-commandes.php — Export CSV séparé
//  DOIT être appelé SANS layout-admin.php
//  pour que les headers HTTP fonctionnent
// ══════════════════════════════════════════════════════
session_start();
if (!isset($_SESSION['admin'])) {
    header("Location: login-admin.php");
    exit();
}

require_once("connect.php");

$statut     = $_GET['statut']     ?? '';
$mode       = $_GET['mode']       ?? '';
$search     = trim($_GET['q']     ?? '');
$date_debut = $_GET['date_debut'] ?? '';
$date_fin   = $_GET['date_fin']   ?? '';

// Construction de la requête avec filtres
$conds = [];
if ($statut !== '')     $conds[] = "statut = '" . addslashes($statut) . "'";
if ($mode !== '')       $conds[] = "mode_paiement = '" . addslashes($mode) . "'";
if ($search !== '')     $conds[] = "(nom_client LIKE '%" . addslashes($search) . "%' OR reference LIKE '%" . addslashes($search) . "%')";
if ($date_debut !== '') $conds[] = "DATE(created_at) >= '" . addslashes($date_debut) . "'";
if ($date_fin !== '')   $conds[] = "DATE(created_at) <= '" . addslashes($date_fin) . "'";
$where = !empty($conds) ? "WHERE " . implode(" AND ", $conds) : "";

// Noms lisibles des opérateurs
$modes_labels = [
    'mtn_momo'   => 'MTN MoMo',
    'moov_money' => 'Moov Money',
    'celtis'     => 'Celtis',
];
$statuts_labels = [
    'en_attente' => 'En attente',
    'confirmee'  => 'Confirmée',
    'payee'      => 'Payée',
    'livree'     => 'Livrée',
    'annulee'    => 'Annulée',
];

// Headers CSV — AVANT tout output
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="commandes_' . date('Y-m-d') . '.csv"');
header('Cache-Control: no-cache, must-revalidate');
header('Pragma: no-cache');

$out = fopen('php://output', 'w');

// BOM UTF-8 pour Excel
fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF));

// En-têtes colonnes
fputcsv($out, [
    'Référence', 'Client', 'Téléphone', 'Adresse',
    'Mode paiement', 'Numéro MoMo', 'Montant (FCFA)',
    'Statut', 'Date commande'
], ';');

// Données
$rows = $pdo->query("SELECT * FROM commandes $where ORDER BY created_at DESC")->fetchAll();
foreach ($rows as $row) {
        fputcsv($out, [
            $row['reference'],
            $row['nom_client'],
            $row['telephone'],
            $row['adresse'] ?? '',
            $modes_labels[$row['mode_paiement']]   ?? $row['mode_paiement'],
            $row['numero_momo'] ?? '',
            number_format($row['montant_total'], 0, ',', ' '),
            $statuts_labels[$row['statut']] ?? $row['statut'],
            date('d/m/Y H:i', strtotime($row['created_at']))
        ], ';');
}

fclose($out);
exit();
?>
