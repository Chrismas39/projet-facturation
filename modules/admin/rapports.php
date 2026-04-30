<?php
require_once __DIR__ . '/../../config/config.php';
require_role(['manager', 'admin']);

$invoices = read_json_file(INVOICES_FILE);
$totalSales = 0;
$totalTax = 0;
$invoiceCount = count($invoices);

foreach ($invoices as $inv) {
    $totalSales += (float) ($inv['total_ttc'] ?? 0);
    $totalTax += (float) ($inv['tva'] ?? 0);
}
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Rapports - <?= e(APP_NAME) ?></title>
    <link rel="stylesheet" href="<?= e(base_url('assets/css/style.css')) ?>">
</head>
<body>
    <main class="container">
        <header class="topbar">
            <h1>Rapports de ventes</h1>
            <nav>
                <a href="<?= e(base_url('modules/produits/index.php')) ?>">Produits</a>
                <a href="<?= e(base_url('modules/facturation/index.php')) ?>">Facturation</a>
                <?php if (current_user()['role'] === 'admin'): ?>
                    <a href="<?= e(base_url('modules/admin/users.php')) ?>">Admin</a>
                <?php endif; ?>
                <a href="<?= e(base_url('auth/logout.php')) ?>">Deconnexion</a>
            </nav>
        </header>

        <section class="card">
            <h2>Indicateurs</h2>
            <p><strong>Nombre de factures:</strong> <?= $invoiceCount ?></p>
            <p><strong>TVA cumulee:</strong> <?= e(cdf($totalTax)) ?></p>
            <p><strong>Chiffre d affaires TTC:</strong> <?= e(cdf($totalSales)) ?></p>
        </section>

        <section class="card">
            <h2>Dernieres factures</h2>
            <table>
                <thead><tr><th>Numero</th><th>Date</th><th>Caissier</th><th>Total HT</th><th>TVA</th><th>Total TTC</th></tr></thead>
                <tbody>
                <?php foreach (array_reverse($invoices) as $inv): ?>
                    <tr>
                        <td><?= e((string) ($inv['numero'] ?? '')) ?></td>
                        <td><?= e((string) ($inv['date'] ?? '')) ?></td>
                        <td><?= e((string) ($inv['caissier'] ?? '')) ?></td>
                        <td><?= e(cdf((float) ($inv['total_ht'] ?? 0))) ?></td>
                        <td><?= e(cdf((float) ($inv['tva'] ?? 0))) ?></td>
                        <td><?= e(cdf((float) ($inv['total_ttc'] ?? 0))) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </section>
    </main>
</body>
</html>
