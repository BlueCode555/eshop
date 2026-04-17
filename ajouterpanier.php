<?php
session_start();
require_once("connect.php");

if (!isset($_SESSION['panier'])) $_SESSION['panier'] = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id    = intval($_POST['id']       ?? 0);
    $nom   = trim($_POST['nom']        ?? '');
    $prix  = floatval($_POST['prix']   ?? 0);
    $image = trim($_POST['image']      ?? '');
    $qty   = max(1, intval($_POST['quantite'] ?? 1));

    if ($id > 0 && $nom !== '' && $prix > 0) {
        $stmt = $pdo->prepare("SELECT stock FROM produits WHERE id = ?");
        $stmt->execute([$id]);
        $row = $stmt->fetch();

        if ($row && $row['stock'] > 0) {
            if (isset($_SESSION['panier'][$id])) {
                $newQty = $_SESSION['panier'][$id]['quantite'] + $qty;
                $_SESSION['panier'][$id]['quantite'] = min($newQty, $row['stock']);
            } else {
                $_SESSION['panier'][$id] = [
                    'id'       => $id,
                    'nom'      => $nom,
                    'prix'     => $prix,
                    'image'    => $image,
                    'quantite' => min($qty, $row['stock'])
                ];
            }
        }
    }
}

$referer = $_SERVER['HTTP_REFERER'] ?? 'produits.php';
$allowed = ['index.php','produits.php','produit.php','categorie.php',
            'promotions.php','nouveautes.php','recherche.php','favoris.php'];
$ok = false;
foreach ($allowed as $a) {
    if (strpos($referer, $a) !== false) { $ok = true; break; }
}
header("Location: " . ($ok ? $referer : 'produits.php'));
exit();
?>
