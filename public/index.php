<?php

session_start();

require_once __DIR__ . '/../vendor/autoload.php';

use App\Database;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;

$loader = new FilesystemLoader(__DIR__ . '/../templates');
$twig = new Environment($loader, [
    'autoescape' => 'html',
    'cache' => false
]);

$pdo = null;
$errors = [];
$success = '';
$old = [];

function db(): PDO
{
    global $pdo;

    if ($pdo === null) {
        $pdo = Database::connect();
    }

    return $pdo;
}

function redirectTo(string $page): void
{
    header('Location: /glowsalon/public/?page=' . urlencode($page));
    exit;
}

function csrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function checkCsrf(): bool
{
    return isset($_POST['csrf_token'], $_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $_POST['csrf_token']);
}

$page = $_GET['page'] ?? 'home';

$allowedPages = [
    'home', 'about', 'services', 'gallery', 'contacts',
    'feedback', 'upload', 'register', 'login', 'logout', 'profile', 'booking'
];

if (!in_array($page, $allowedPages, true)) {
    http_response_code(404);
    $page = 'home';
    $errors[] = 'Р—Р°РїСЂР°С€РёРІР°РµРјР°СЏ СЃС‚СЂР°РЅРёС†Р° РЅРµ РЅР°Р№РґРµРЅР°.';
}

$user = $_SESSION['user'] ?? null;

// РћР±СЂР°Р±РѕС‚РєР° POST-Р·Р°РїСЂРѕСЃРѕРІ
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!checkCsrf()) {
        $errors[] = 'РЎРµСЃСЃРёСЏ С„РѕСЂРјС‹ СѓСЃС‚Р°СЂРµР»Р°. РћР±РЅРѕРІРёС‚Рµ СЃС‚СЂР°РЅРёС†Сѓ Рё РїРѕРїСЂРѕР±СѓР№С‚Рµ СЃРЅРѕРІР°.';
    } elseif ($page === 'register') {

        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $passwordRepeat = $_POST['password_repeat'] ?? '';

        $old = ['name' => $name, 'email' => $email];

        if ($name === '' || mb_strlen($name) > 100) {
            $errors[] = 'РРјСЏ РѕР±СЏР·Р°С‚РµР»СЊРЅРѕ Рё РЅРµ РґРѕР»Р¶РЅРѕ РїСЂРµРІС‹С€Р°С‚СЊ 100 СЃРёРјРІРѕР»РѕРІ.';
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 150) {
            $errors[] = 'Р’РІРµРґРёС‚Рµ РєРѕСЂСЂРµРєС‚РЅС‹Р№ Р°РґСЂРµСЃ СЌР»РµРєС‚СЂРѕРЅРЅРѕР№ РїРѕС‡С‚С‹.';
        }

        if (strlen($password) < 8) {
            $errors[] = 'РџР°СЂРѕР»СЊ РґРѕР»Р¶РµРЅ СЃРѕРґРµСЂР¶Р°С‚СЊ РЅРµ РјРµРЅРµРµ 8 СЃРёРјРІРѕР»РѕРІ.';
        }

        if ($password !== $passwordRepeat) {
            $errors[] = 'РџР°СЂРѕР»Рё РЅРµ СЃРѕРІРїР°РґР°СЋС‚.';
        }

        if (!$errors) {
            try {
                $stmt = db()->prepare('SELECT id FROM users WHERE email = ?');
                $stmt->execute([$email]);

                if ($stmt->fetch()) {
                    $errors[] = 'РџРѕР»СЊР·РѕРІР°С‚РµР»СЊ СЃ С‚Р°РєРѕР№ РїРѕС‡С‚РѕР№ СѓР¶Рµ Р·Р°СЂРµРіРёСЃС‚СЂРёСЂРѕРІР°РЅ.';
                } else {
                    $stmt = db()->prepare(
                        'INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)'
                    );
                    $stmt->execute([
                        $name,
                        $email,
                        password_hash($password, PASSWORD_DEFAULT),
                        'client'
                    ]);

                    session_regenerate_id(true);

                    $_SESSION['user'] = [
                        'id' => (int) db()->lastInsertId(),
                        'name' => $name,
                        'email' => $email,
                        'role' => 'client'
                    ];

                    redirectTo('profile');
                }
            } catch (PDOException $e) {
                error_log($e->getMessage());
                $errors[] = 'РќРµ СѓРґР°Р»РѕСЃСЊ Р·Р°СЂРµРіРёСЃС‚СЂРёСЂРѕРІР°С‚СЊСЃСЏ. РџРѕРїСЂРѕР±СѓР№С‚Рµ РїРѕР·Р¶Рµ.';
            }
        }

    } elseif ($page === 'login') {

        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $old = ['email' => $email];

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Р’РІРµРґРёС‚Рµ РєРѕСЂСЂРµРєС‚РЅСѓСЋ СЌР»РµРєС‚СЂРѕРЅРЅСѓСЋ РїРѕС‡С‚Сѓ.';
        }

        if ($password === '') {
            $errors[] = 'Р’РІРµРґРёС‚Рµ РїР°СЂРѕР»СЊ.';
        }

        if (!$errors) {
            try {
                $stmt = db()->prepare(
                    'SELECT id, name, email, password, role FROM users WHERE email = ? LIMIT 1'
                );
                $stmt->execute([$email]);
                $account = $stmt->fetch();

                if (!$account || !password_verify($password, $account['password'])) {
                    $errors[] = 'РќРµРІРµСЂРЅР°СЏ РїРѕС‡С‚Р° РёР»Рё РїР°СЂРѕР»СЊ.';
                } else {
                    session_regenerate_id(true);

                    $_SESSION['user'] = [
                        'id' => (int) $account['id'],
                        'name' => $account['name'],
                        'email' => $account['email'],
                        'role' => $account['role'] ?? 'client'
                    ];

                    redirectTo('profile');
                }
            } catch (PDOException $e) {
                error_log($e->getMessage());
                $errors[] = 'РќРµ СѓРґР°Р»РѕСЃСЊ РІС‹РїРѕР»РЅРёС‚СЊ РІС…РѕРґ.';
            }
        }

    } elseif ($page === 'logout') {

        $_SESSION = [];
        session_regenerate_id(true);
        redirectTo('home');

    } elseif ($page === 'upload') {

        // После обработки возвращаемся на страницу галереи
        $page = 'gallery';

        // Проверяем права администратора
        if (($user['role'] ?? '') !== 'admin') {
            $errors[] = 'Загружать фотографии может только администратор.';
        } else {
            $title = trim($_POST['title'] ?? '');
            $file = $_FILES['image'] ?? null;

            if ($title === '' || mb_strlen($title) > 150) {
                $errors[] = 'Введите название фотографии (до 150 символов).';
            }

            if (!$file || $file['error'] !== UPLOAD_ERR_OK) {
                $errors[] = 'Не удалось получить файл. Попробуйте загрузить его снова.';
            } elseif ($file['size'] > 5 * 1024 * 1024) {
                $errors[] = 'Размер фотографии не должен превышать 5 МБ.';
            }

            if (!$errors) {
                $finfo = new finfo(FILEINFO_MIME_TYPE);
                $mime = $finfo->file($file['tmp_name']);

                $allowedTypes = [
                    'image/jpeg' => 'jpg',
                    'image/png' => 'png',
                    'image/webp' => 'webp'
                ];

                if (!isset($allowedTypes[$mime]) || @getimagesize($file['tmp_name']) === false) {
                    $errors[] = 'Можно загружать только настоящие изображения JPG, PNG или WebP.';
                } else {
                    $uploadDirectory = __DIR__ . '/uploads/';

                    if (!is_dir($uploadDirectory)) {
                        mkdir($uploadDirectory, 0755, true);
                    }

                    $fileName = bin2hex(random_bytes(16)) . '.' . $allowedTypes[$mime];
                    $filePath = $uploadDirectory . $fileName;

                    if (move_uploaded_file($file['tmp_name'], $filePath)) {
                        try {
                            $stmt = db()->prepare(
                                'INSERT INTO gallery (title, image) VALUES (?, ?)'
                            );

                            $stmt->execute([
                                $title,
                                'uploads/' . $fileName
                            ]);

                            redirectTo('gallery');
                        } catch (PDOException $e) {
                            if (file_exists($filePath)) {
                                unlink($filePath);
                            }

                            error_log($e->getMessage());
                            $errors[] = 'Не удалось сохранить фотографию в базе данных.';
                        }
                    } else {
                        $errors[] = 'Не удалось сохранить загруженный файл.';
                    }
                }
            }
        }
    } elseif ($page === 'feedback') {

        $name = trim($_POST['name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $message = trim($_POST['message'] ?? '');

        $old = ['name' => $name, 'phone' => $phone, 'message' => $message];

        if ($name === '' || mb_strlen($name) > 100) {
            $errors[] = 'РџСЂРѕРІРµСЂСЊС‚Рµ РёРјСЏ: РѕРЅРѕ РѕР±СЏР·Р°С‚РµР»СЊРЅРѕ Рё РЅРµ РґРѕР»Р¶РЅРѕ Р±С‹С‚СЊ РґР»РёРЅРЅРµРµ 100 СЃРёРјРІРѕР»РѕРІ.';
        }

        if (!preg_match('/^[0-9+\-\s()]{7,30}$/', $phone)) {
            $errors[] = 'Р’РІРµРґРёС‚Рµ РєРѕСЂСЂРµРєС‚РЅС‹Р№ РЅРѕРјРµСЂ С‚РµР»РµС„РѕРЅР°.';
        }

        if ($message === '' || mb_strlen($message) > 3000) {
            $errors[] = 'РЎРѕРѕР±С‰РµРЅРёРµ РѕР±СЏР·Р°С‚РµР»СЊРЅРѕ Рё РЅРµ РґРѕР»Р¶РЅРѕ РїСЂРµРІС‹С€Р°С‚СЊ 3000 СЃРёРјРІРѕР»РѕРІ.';
        }

        if (!$errors) {
            try {
                $stmt = db()->prepare(
                    'INSERT INTO feedback (name, phone, message) VALUES (?, ?, ?)'
                );
                $stmt->execute([$name, $phone, $message]);
                $success = 'РЎРїР°СЃРёР±Рѕ! Р’Р°С€Рµ СЃРѕРѕР±С‰РµРЅРёРµ СѓСЃРїРµС€РЅРѕ РѕС‚РїСЂР°РІР»РµРЅРѕ.';
                $old = [];
            } catch (PDOException $e) {
                error_log($e->getMessage());
                $errors[] = 'РќРµ СѓРґР°Р»РѕСЃСЊ РѕС‚РїСЂР°РІРёС‚СЊ СЃРѕРѕР±С‰РµРЅРёРµ.';
            }
        }

    } elseif ($page === 'booking') {

        $serviceId = (int) ($_POST['service_id'] ?? 0);
        $clientName = trim($_POST['client_name'] ?? '');
        $clientPhone = trim($_POST['client_phone'] ?? '');
        $date = $_POST['appointment_date'] ?? '';
        $time = $_POST['appointment_time'] ?? '';

        $old = [
            'service_id' => $serviceId,
            'client_name' => $clientName,
            'client_phone' => $clientPhone,
            'appointment_date' => $date,
            'appointment_time' => $time
        ];

        if ($clientName === '' || mb_strlen($clientName) > 100) {
            $errors[] = 'Р’РІРµРґРёС‚Рµ РёРјСЏ (РЅРµ Р±РѕР»РµРµ 100 СЃРёРјРІРѕР»РѕРІ).';
        }

        if (!preg_match('/^[0-9+\-\s()]{7,30}$/', $clientPhone)) {
            $errors[] = 'Р’РІРµРґРёС‚Рµ РєРѕСЂСЂРµРєС‚РЅС‹Р№ РЅРѕРјРµСЂ С‚РµР»РµС„РѕРЅР°.';
        }

        $dateObject = DateTime::createFromFormat('Y-m-d', $date);
        if (!$dateObject || $dateObject->format('Y-m-d') !== $date || $date < date('Y-m-d')) {
            $errors[] = 'Р’С‹Р±РµСЂРёС‚Рµ РєРѕСЂСЂРµРєС‚РЅСѓСЋ РґР°С‚Сѓ РЅРµ СЂР°РЅСЊС€Рµ СЃРµРіРѕРґРЅСЏС€РЅРµРіРѕ РґРЅСЏ.';
        }

        if (!preg_match('/^(09|1[0-9]|2[0-0]):[0-5][0-9]$/', $time)) {
            $errors[] = 'Р’С‹Р±РµСЂРёС‚Рµ РІСЂРµРјСЏ СЃ 09:00 РґРѕ 20:59.';
        }

        if ($serviceId < 1) {
            $errors[] = 'Р’С‹Р±РµСЂРёС‚Рµ СѓСЃР»СѓРіСѓ.';
        }

        if (!$errors) {
            try {
                $stmt = db()->prepare('SELECT id FROM services WHERE id = ? AND is_active = 1');
                $stmt->execute([$serviceId]);

                if (!$stmt->fetch()) {
                    $errors[] = 'Р’С‹Р±СЂР°РЅРЅР°СЏ СѓСЃР»СѓРіР° РЅРµ РЅР°Р№РґРµРЅР°.';
                } else {
                    $stmt = db()->prepare(
                        'INSERT INTO appointments
                        (user_id, service_id, client_name, client_phone, appointment_date, appointment_time)
                        VALUES (?, ?, ?, ?, ?, ?)'
                    );

                    $stmt->execute([
                        $user['id'] ?? null,
                        $serviceId,
                        $clientName,
                        $clientPhone,
                        $date,
                        $time
                    ]);

                    $success = 'Р’Р°С€Р° Р·Р°СЏРІРєР° РЅР° Р·Р°РїРёСЃСЊ РїСЂРёРЅСЏС‚Р°!';
                    $old = [];
                }
            } catch (PDOException $e) {
                error_log($e->getMessage());
                $errors[] = 'РќРµ СѓРґР°Р»РѕСЃСЊ СЃРѕС…СЂР°РЅРёС‚СЊ Р·Р°РїРёСЃСЊ. РџРѕРїСЂРѕР±СѓР№С‚Рµ РїРѕР·Р¶Рµ.';
            }
        }
    }
}

// Р”Р°РЅРЅС‹Рµ РґР»СЏ СЃС‚СЂР°РЅРёС†
$data = [
    'title' => 'GlowSalon',
    'current_page' => $page,
    'user' => $user,
    'errors' => $errors,
    'success' => $success,
    'old' => $old,
    'csrf_token' => csrfToken()
];

try {
    if ($page === 'services' || $page === 'booking') {
        $data['services'] = db()->query(
            'SELECT id, title, description, price, duration
             FROM services WHERE is_active = 1 ORDER BY id'
        )->fetchAll();
    }

    if ($page === 'gallery') {
        $perPage = 6;
        $currentPage = max(1, (int) ($_GET['p'] ?? 1));

        $total = (int) db()->query('SELECT COUNT(*) FROM gallery')->fetchColumn();
        $totalPages = max(1, (int) ceil($total / $perPage));
        $currentPage = min($currentPage, $totalPages);
        $offset = ($currentPage - 1) * $perPage;

        $stmt = db()->prepare(
            'SELECT id, title, image FROM gallery ORDER BY created_at DESC LIMIT :limit OFFSET :offset'
        );
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        $data['gallery'] = $stmt->fetchAll();
        $data['current_gallery_page'] = $currentPage;
        $data['total_gallery_pages'] = $totalPages;
        $data['is_admin'] = ($user['role'] ?? '') === 'admin';
    }

    if ($page === 'profile' && $user) {
        $stmt = db()->prepare(
            'SELECT a.id, a.appointment_date, a.appointment_time, a.status,
                    s.title AS service_title
             FROM appointments a
             JOIN services s ON s.id = a.service_id
             WHERE a.user_id = ?
             ORDER BY a.appointment_date DESC, a.appointment_time DESC'
        );
        $stmt->execute([$user['id']]);
        $data['appointments'] = $stmt->fetchAll();
    }

} catch (PDOException $e) {
    error_log($e->getMessage());
    $data['databaseError'] = 'РќРµ СѓРґР°Р»РѕСЃСЊ Р·Р°РіСЂСѓР·РёС‚СЊ РґР°РЅРЅС‹Рµ. РџСЂРѕРІРµСЂСЊС‚Рµ РїРѕРґРєР»СЋС‡РµРЅРёРµ Рє Р±Р°Р·Рµ РґР°РЅРЅС‹С….';
}

if ($page === 'logout' && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirectTo('home');
}

if ($page === 'profile' && !$user) {
    redirectTo('login');
}

echo $twig->render('pages/' . $page . '.twig', $data);
