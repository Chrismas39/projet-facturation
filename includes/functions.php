<?php

function base_url(string $path = ''): string
{
    $baseDir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
    if ($baseDir === '/') {
        $baseDir = '';
    }
    return $baseDir . '/' . ltrim($path, '/');
}

function init_data_files(): void
{
    if (!is_dir(DATA_PATH)) {
        mkdir(DATA_PATH, 0777, true);
    }

    ensure_json_file(PRODUCTS_FILE, []);
    ensure_json_file(INVOICES_FILE, []);

    if (!file_exists(USERS_FILE) || filesize(USERS_FILE) === 0) {
        $defaultUsers = [
            [
                'identifiant' => 'caissier.demo',
                'mot_de_passe' => password_hash('123456', PASSWORD_DEFAULT),
                'role' => 'caissier',
                'nom_complet' => 'Caissier Demo',
                'actif' => true,
            ],
            [
                'identifiant' => 'manager.demo',
                'mot_de_passe' => password_hash('123456', PASSWORD_DEFAULT),
                'role' => 'manager',
                'nom_complet' => 'Manager Demo',
                'actif' => true,
            ],
            [
                'identifiant' => 'admin.demo',
                'mot_de_passe' => password_hash('admin123', PASSWORD_DEFAULT),
                'role' => 'admin',
                'nom_complet' => 'Administrateur Demo',
                'actif' => true,
            ],
        ];
        write_json_file(USERS_FILE, $defaultUsers);
    }
}

function ensure_json_file(string $filePath, array $default): void
{
    if (!file_exists($filePath) || filesize($filePath) === 0) {
        write_json_file($filePath, $default);
    }
}

function read_json_file(string $filePath): array
{
    if (!file_exists($filePath)) {
        return [];
    }

    $content = file_get_contents($filePath);
    if ($content === false || trim($content) === '') {
        return [];
    }

    $data = json_decode($content, true);
    return is_array($data) ? $data : [];
}

function write_json_file(string $filePath, array $data): bool
{
    $fp = fopen($filePath, 'c+');
    if ($fp === false) {
        return false;
    }

    if (!flock($fp, LOCK_EX)) {
        fclose($fp);
        return false;
    }

    ftruncate($fp, 0);
    rewind($fp);
    $written = fwrite($fp, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    fflush($fp);
    flock($fp, LOCK_UN);
    fclose($fp);

    return $written !== false;
}

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function is_logged_in(): bool
{
    return isset($_SESSION['user']);
}

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function require_login(): void
{
    if (!is_logged_in()) {
        header('Location: ' . base_url('auth/login.php'));
        exit;
    }
}

function require_role(array $allowedRoles): void
{
    require_login();

    $role = current_user()['role'] ?? '';
    if (!in_array($role, $allowedRoles, true)) {
        http_response_code(403);
        echo 'Acces refuse.';
        exit;
    }
}

function role_home_path(string $role): string
{
    return match ($role) {
        'caissier' => 'modules/facturation/index.php',
        'manager' => 'modules/produits/index.php',
        'admin' => 'modules/admin/users.php',
        default => 'auth/login.php',
    };
}

function generate_csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function verify_csrf_token(?string $token): bool
{
    return isset($_SESSION['csrf_token']) && is_string($token) && hash_equals($_SESSION['csrf_token'], $token);
}

function find_product_by_barcode(string $barcode): ?array
{
    $products = read_json_file(PRODUCTS_FILE);
    foreach ($products as $product) {
        if (($product['code_barre'] ?? '') === $barcode) {
            return $product;
        }
    }

    return null;
}

function update_product_stock(string $barcode, int $newStock): bool
{
    $products = read_json_file(PRODUCTS_FILE);

    foreach ($products as &$product) {
        if (($product['code_barre'] ?? '') === $barcode) {
            $product['quantite_stock'] = max(0, $newStock);
            return write_json_file(PRODUCTS_FILE, $products);
        }
    }

    return false;
}

function cdf(float $amount): string
{
    return number_format($amount, 0, ',', ' ') . ' CDF';
}
