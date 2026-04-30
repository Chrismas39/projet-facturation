<?php
require_once __DIR__ . '/../../config/config.php';
require_role(['admin']);

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $error = 'Jeton CSRF invalide.';
    } else {
        $action = $_POST['action'] ?? '';
        $users = read_json_file(USERS_FILE);

        if ($action === 'add') {
            $identifiant = trim($_POST['identifiant'] ?? '');
            $nom = trim($_POST['nom_complet'] ?? '');
            $role = trim($_POST['role'] ?? '');
            $password = $_POST['mot_de_passe'] ?? '';

            if ($identifiant === '' || $nom === '' || $password === '' || !in_array($role, ['caissier', 'manager', 'admin'], true)) {
                $error = 'Champs utilisateur invalides.';
            } else {
                foreach ($users as $u) {
                    if (($u['identifiant'] ?? '') === $identifiant) {
                        $error = 'Identifiant deja utilise.';
                        break;
                    }
                }

                if ($error === '') {
                    $users[] = [
                        'identifiant' => $identifiant,
                        'mot_de_passe' => password_hash($password, PASSWORD_DEFAULT),
                        'role' => $role,
                        'nom_complet' => $nom,
                        'actif' => true,
                    ];
                    write_json_file(USERS_FILE, $users);
                    $message = 'Utilisateur ajoute.';
                }
            }
        }

        if ($action === 'toggle') {
            $id = $_POST['identifiant'] ?? '';
            foreach ($users as &$u) {
                if (($u['identifiant'] ?? '') === $id) {
                    $u['actif'] = !($u['actif'] ?? false);
                    break;
                }
            }
            write_json_file(USERS_FILE, $users);
            $message = 'Statut utilisateur mis a jour.';
        }
    }
}

$users = read_json_file(USERS_FILE);
$csrf = generate_csrf_token();
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Admin - Utilisateurs</title>
    <link rel="stylesheet" href="<?= e(base_url('assets/css/style.css')) ?>">
</head>
<body>
    <main class="container">
        <header class="topbar">
            <h1>Administration des comptes</h1>
            <nav>
                <a href="<?= e(base_url('modules/produits/index.php')) ?>">Produits</a>
                <a href="<?= e(base_url('modules/facturation/index.php')) ?>">Facturation</a>
                <a href="<?= e(base_url('modules/admin/rapports.php')) ?>">Rapports</a>
                <a href="<?= e(base_url('auth/logout.php')) ?>">Deconnexion</a>
            </nav>
        </header>

        <?php if ($message): ?><p class="alert success"><?= e($message) ?></p><?php endif; ?>
        <?php if ($error): ?><p class="alert error"><?= e($error) ?></p><?php endif; ?>

        <section class="card">
            <h2>Ajouter un utilisateur</h2>
            <form method="post" class="grid-form">
                <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                <input type="hidden" name="action" value="add">
                <label>Identifiant <input type="text" name="identifiant" required></label>
                <label>Nom complet <input type="text" name="nom_complet" required></label>
                <label>Role
                    <select name="role" required>
                        <option value="caissier">Caissier</option>
                        <option value="manager">Manager</option>
                        <option value="admin">Admin</option>
                    </select>
                </label>
                <label>Mot de passe <input type="password" name="mot_de_passe" required></label>
                <button type="submit">Creer</button>
            </form>
        </section>

        <section class="card">
            <h2>Utilisateurs existants</h2>
            <table>
                <thead><tr><th>Identifiant</th><th>Nom</th><th>Role</th><th>Actif</th><th>Action</th></tr></thead>
                <tbody>
                <?php foreach ($users as $u): ?>
                    <tr>
                        <td><?= e((string) $u['identifiant']) ?></td>
                        <td><?= e((string) $u['nom_complet']) ?></td>
                        <td><?= e((string) $u['role']) ?></td>
                        <td><?= ($u['actif'] ?? false) ? 'Oui' : 'Non' ?></td>
                        <td>
                            <form method="post">
                                <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                                <input type="hidden" name="action" value="toggle">
                                <input type="hidden" name="identifiant" value="<?= e((string) $u['identifiant']) ?>">
                                <button type="submit">Activer/Desactiver</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </section>
    </main>
</body>
</html>
