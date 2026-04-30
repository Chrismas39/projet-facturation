<?php
require_once __DIR__ . '/../config/config.php';

if (is_logged_in()) {
    header('Location: ' . base_url(role_home_path(current_user()['role'])));
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $identifier = trim($_POST['identifiant'] ?? '');
    $password = $_POST['mot_de_passe'] ?? '';

    if ($identifier === '' || $password === '') {
        $error = 'Veuillez remplir tous les champs.';
    } else {
        $users = read_json_file(USERS_FILE);
        foreach ($users as $user) {
            if (($user['identifiant'] ?? '') === $identifier && ($user['actif'] ?? false)) {
                if (password_verify($password, $user['mot_de_passe'] ?? '')) {
                    $_SESSION['user'] = [
                        'identifiant' => $user['identifiant'],
                        'nom_complet' => $user['nom_complet'],
                        'role' => $user['role'],
                    ];

                    header('Location: ' . base_url(role_home_path($user['role'])));
                    exit;
                }
            }
        }

        $error = 'Identifiants invalides ou compte inactif.';
    }
}
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Connexion - <?= e(APP_NAME) ?></title>
    <link rel="stylesheet" href="<?= e(base_url('assets/css/style.css')) ?>">
</head>
<body>
    <main class="container auth-box">
        <h1>Connexion</h1>
        <?php if ($error): ?>
            <p class="alert error"><?= e($error) ?></p>
        <?php endif; ?>
        <form method="post">
            <label>Identifiant
                <input type="text" name="identifiant" required>
            </label>
            <label>Mot de passe
                <input type="password" name="mot_de_passe" required>
            </label>
            <button type="submit">Se connecter</button>
        </form>
        <p class="hint">Comptes demo: caissier.demo / 123456, manager.demo / 123456, admin.demo / admin123</p>
    </main>
</body>
</html>
