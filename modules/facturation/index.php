<?php
require_once __DIR__ . '/../../config/config.php';
require_role(['caissier', 'manager', 'admin']);

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

$message = '';
$error = '';
$invoiceCreated = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $error = 'Jeton CSRF invalide.';
    } else {
        $action = $_POST['action'] ?? '';

        if ($action === 'add') {
            $barcode = trim($_POST['code_barre'] ?? '');
            $qty = (int) ($_POST['quantite'] ?? 0);

            if (!preg_match('/^[0-9]{8,14}$/', $barcode) || $qty <= 0) {
                $error = 'Code-barres ou quantite invalide.';
            } else {
                $product = find_product_by_barcode($barcode);

                if (!$product) {
                    $error = 'Produit inexistant.';
                } else {
                    $already = $_SESSION['cart'][$barcode]['quantite'] ?? 0;
                    $wanted = $already + $qty;
                    $stock = (int) ($product['quantite_stock'] ?? 0);

                    if ($wanted > $stock) {
                        $error = 'Stock insuffisant pour ce produit.';
                    } else {
                        $_SESSION['cart'][$barcode] = [
                            'code_barre' => $barcode,
                            'nom' => $product['nom'],
                            'prix_unitaire_ht' => (float) $product['prix_unitaire_ht'],
                            'quantite' => $wanted,
                        ];
                        $message = 'Produit ajoute au panier.';
                    }
                }
            }
        }

        if ($action === 'remove') {
            $barcode = trim($_POST['code_barre'] ?? '');
            unset($_SESSION['cart'][$barcode]);
            $message = 'Produit retire du panier.';
        }

        if ($action === 'checkout') {
            $cart = $_SESSION['cart'];
            if (empty($cart)) {
                $error = 'Panier vide.';
            } else {
                foreach ($cart as $item) {
                    $live = find_product_by_barcode($item['code_barre']);
                    if (!$live || (int) $live['quantite_stock'] < (int) $item['quantite']) {
                        $error = 'Validation impossible: stock modifie ou produit indisponible.';
                        break;
                    }
                }

                if ($error === '') {
                    $totalHt = 0;
                    $lines = [];

                    foreach ($cart as $item) {
                        $subtotal = (float) $item['prix_unitaire_ht'] * (int) $item['quantite'];
                        $totalHt += $subtotal;
                        $lines[] = [
                            'designation' => $item['nom'],
                            'code_barre' => $item['code_barre'],
                            'prix_ht' => (float) $item['prix_unitaire_ht'],
                            'quantite' => (int) $item['quantite'],
                            'sous_total' => $subtotal,
                        ];
                    }

                    $tva = $totalHt * TVA_RATE;
                    $totalTtc = $totalHt + $tva;

                    $invoices = read_json_file(INVOICES_FILE);
                    $invoice = [
                        'numero' => 'FAC-' . date('Ymd-His'),
                        'date' => date('Y-m-d H:i:s'),
                        'caissier' => current_user()['identifiant'],
                        'lignes' => $lines,
                        'total_ht' => $totalHt,
                        'tva' => $tva,
                        'total_ttc' => $totalTtc,
                    ];
                    $invoices[] = $invoice;

                    if (write_json_file(INVOICES_FILE, $invoices)) {
                        foreach ($cart as $item) {
                            $prod = find_product_by_barcode($item['code_barre']);
                            $newStock = (int) $prod['quantite_stock'] - (int) $item['quantite'];
                            update_product_stock($item['code_barre'], $newStock);
                        }

                        $_SESSION['cart'] = [];
                        $invoiceCreated = $invoice;
                        $message = 'Facture generee et stock mis a jour.';
                    } else {
                        $error = 'Erreur pendant la sauvegarde de la facture.';
                    }
                }
            }
        }
    }
}

$cart = array_values($_SESSION['cart']);
$totalHt = 0;
foreach ($cart as $item) {
    $totalHt += (float) $item['prix_unitaire_ht'] * (int) $item['quantite'];
}
$tva = $totalHt * TVA_RATE;
$totalTtc = $totalHt + $tva;
$csrf = generate_csrf_token();
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Facturation - <?= e(APP_NAME) ?></title>
    <link rel="stylesheet" href="<?= e(base_url('assets/css/style.css')) ?>">
</head>
<body>
    <main class="container">
        <header class="topbar">
            <h1>Facturation</h1>
            <nav>
                <?php if (in_array(current_user()['role'], ['manager', 'admin'], true)): ?>
                    <a href="<?= e(base_url('modules/produits/index.php')) ?>">Produits</a>
                <?php endif; ?>
                <?php if (in_array(current_user()['role'], ['manager', 'admin'], true)): ?>
                    <a href="<?= e(base_url('modules/admin/rapports.php')) ?>">Rapports</a>
                <?php endif; ?>
                <a href="<?= e(base_url('auth/logout.php')) ?>">Deconnexion</a>
            </nav>
        </header>

        <?php if ($message): ?><p class="alert success"><?= e($message) ?></p><?php endif; ?>
        <?php if ($error): ?><p class="alert error"><?= e($error) ?></p><?php endif; ?>

        <section class="card">
            <h2>Scanner produit</h2>
            <form method="post" class="inline-form">
                <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                <input type="hidden" name="action" value="add">
                <input id="barcode-input" type="text" name="code_barre" placeholder="Code-barres" required>
                <input type="number" name="quantite" placeholder="Quantite" min="1" required>
                <button type="button" id="start-scan">Demarrer scanner</button>
                <button type="submit">Ajouter</button>
            </form>
            <div id="scanner-preview" class="scanner-preview"></div>
        </section>

        <section class="card">
            <h2>Panier</h2>
            <table>
                <thead><tr><th>Designation</th><th>Prix HT</th><th>Quantite</th><th>Sous-total</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($cart as $item): ?>
                    <?php $subtotal = (float) $item['prix_unitaire_ht'] * (int) $item['quantite']; ?>
                    <tr>
                        <td><?= e((string) $item['nom']) ?></td>
                        <td><?= e(cdf((float) $item['prix_unitaire_ht'])) ?></td>
                        <td><?= (int) $item['quantite'] ?></td>
                        <td><?= e(cdf($subtotal)) ?></td>
                        <td>
                            <form method="post">
                                <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                                <input type="hidden" name="action" value="remove">
                                <input type="hidden" name="code_barre" value="<?= e((string) $item['code_barre']) ?>">
                                <button type="submit">Retirer</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>

            <p><strong>Total HT :</strong> <?= e(cdf($totalHt)) ?></p>
            <p><strong>TVA (18%) :</strong> <?= e(cdf($tva)) ?></p>
            <p><strong>Total TTC :</strong> <?= e(cdf($totalTtc)) ?></p>

            <form method="post">
                <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                <input type="hidden" name="action" value="checkout">
                <button type="submit">Generer la facture</button>
            </form>
        </section>

        <?php if ($invoiceCreated): ?>
        <section class="card">
            <h2>Facture generee: <?= e($invoiceCreated['numero']) ?></h2>
            <p>Date: <?= e($invoiceCreated['date']) ?></p>
            <p>Caissier: <?= e($invoiceCreated['caissier']) ?></p>
            <p><strong>Total HT :</strong> <?= e(cdf((float) $invoiceCreated['total_ht'])) ?></p>
            <p><strong>TVA :</strong> <?= e(cdf((float) $invoiceCreated['tva'])) ?></p>
            <p><strong>Total TTC :</strong> <?= e(cdf((float) $invoiceCreated['total_ttc'])) ?></p>
        </section>
        <?php endif; ?>
    </main>

    <script src="https://unpkg.com/@zxing/library@latest"></script>
    <script src="<?= e(base_url('assets/js/scanner.js')) ?>"></script>
</body>
</html>
