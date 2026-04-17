<?php
session_start();
if (!isset($_SESSION['panier'])) $_SESSION['panier'] = [];
if (isset($_POST['delete_id'])) unset($_SESSION['panier'][intval($_POST['delete_id'])]);
header("Location: panier.php");
exit();
?>
