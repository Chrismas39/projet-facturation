<?php
require_once __DIR__ . '/../../config/config.php';
require_role(['manager', 'admin']);

$message = '';
$error = '';
$barcodeQuery = trim($_GET['code_barre'] ?? '');
$foundProduct = $barcodeQuery !== '' ? find_product_by_barcode($barcodeQuery) : null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $error = 'Jeton CSRF invalide.';
    } else {
        $codeBarre = trim($_POST['code_barre'] ?? '');
        $nom = trim($_POST['nom'] ?? '');
        $prix = (float) ($_POST['prix_unitaire_ht'] ?? 0);
        $expiration = trim($_POST['date_expiration'] ?? '');
        $stock = (int) ($_POST['quantite_stock'] ?? 0);

        if (!preg_match('/^[0-9]{8,14}$/', $codeBarre)) {
            $error = 'Code-barres invalide (8 a 14 chiffres).';
        } elseif ($nom === '' || $prix <= 0 || $expiration === '' || $stock < 0) {
            $error = 'Tous les champs sont obligatoires et valides.';
        } elseif (!strtotime($expiration)) {
            $error = 'Date expiration invalide.';
        } else {
            $products = read_json_file(PRODUCTS_FILE);
            $exists = false;
            foreach ($products as $p) {
                if (($p['code_barre'] ?? '') === $codeBarre) {
                    $exists = true;
                    break;
                }
            }

            if ($exists) {
                $error = 'Ce produit existe deja.';
            } else {
                $products[] = [
                    'code_barre' => $codeBarre,
                    'nom' => $nom,
                    'prix_unitaire_ht' => $prix,
                    'date_expiration' => $expiration,
                    'quantite_stock' => $stock,
                    'date_enregistrement' => date('Y-m-d'),
                ];

                if (write_json_file(PRODUCTS_FILE, $products)) {
                    $message = 'Produit enregistre avec succes.';
                    $foundProduct = find_product_by_barcode($codeBarre);
                } else {
                    $error = 'Erreur lors de l enregistrement.';
                }
            }
        }
    }
}

$allProducts = read_json_file(PRODUCTS_FILE);
$csrf = generate_csrf_token();
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Produits - <?= e(APP_NAME) ?></title>
    <link rel="stylesheet" href="<?= e(base_url('assets/css/style.css')) ?>">
</head>
<body>
    <main class="container">
        <header class="topbar">
            <h1>Gestion des produits</h1>
            <nav>
                <a href="<?= e(base_url('modules/facturation/index.php')) ?>">Facturation</a>
                <?php if (current_user()['role'] === 'admin'): ?>
                    <a href="<?= e(base_url('modules/admin/users.php')) ?>">Admin</a>
                <?php endif; ?>
                <a href="<?= e(base_url('auth/logout.php')) ?>">Deconnexion</a>
            </nav>
        </header>

        <?php if ($message): ?><p class="alert success"><?= e($message) ?></p><?php endif; ?>
        <?php if ($error): ?><p class="alert error"><?= e($error) ?></p><?php endif; ?>

        <section class="card">
            <h2>Scanner / Rechercher un produit</h2>
            <form method="get" class="inline-form">
                <input id="barcode-input" type="text" name="code_barre" placeholder="Code-barres" value="<?= e($barcodeQuery) ?>">
                <button type="button" id="start-scan">Demarrer scanner</button>
                <button type="submit">Verifier</button>
            </form>
            <div id="scanner-preview" class="scanner-preview"></div>

            <?php if ($barcodeQuery !== ''): ?>
                <?php if ($foundProduct): ?>
                    <p class="alert success">Produit trouve: <?= e($foundProduct['nom']) ?> (stock: <?= (int) $foundProduct['quantite_stock'] ?>)</p>
                <?php else: ?>
                    <p class="alert warning">Nouveau code-barres. Veuillez enregistrer le produit.</p>
                <?php endif; ?>
            <?php endif; ?>
        </section>

        <section class="card">
            <h2>Ajouter un nouveau produit</h2>
            <form method="post" class="grid-form">
                <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                <label>Code-barres <input type="text" name="code_barre" value="<?= e($barcodeQuery) ?>" required></label>
                <label>Nom <input type="text" name="nom" required></label>
                <label>Prix unitaire HT (CDF) <input type="number" min="1" name="prix_unitaire_ht" required></label>
                <label>Date expiration <input type="date" name="date_expiration" required></label>
                <label>Quantite stock <input type="number" min="0" name="quantite_stock" required></label>
                <button type="submit">Enregistrer</button>
            </form>
        </section>

        <section class="card">
            <h2>Catalogue</h2>
            <table>
                <thead><tr><th>Code-barres</th><th>Nom</th><th>Prix HT</th><th>Expiration</th><th>Stock</th></tr></thead>
                <tbody>
                <?php foreach ($allProducts as $p): ?>
                    <tr>
                        <td><?= e((string) $p['code_barre']) ?></td>
                        <td><?= e((string) $p['nom']) ?></td>
                        <td><?= e(cdf((float) $p['prix_unitaire_ht'])) ?></td>
                        <td><?= e((string) $p['date_expiration']) ?></td>
                        <td><?= (int) $p['quantite_stock'] ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </section>
    </main>

    <script src="https://unpkg.com/@zxing/library@latest"></script>
    <script src="<?= e(base_url('assets/js/scanner.js')) ?>"></script>
</body>
</html>
