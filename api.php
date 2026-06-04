<?php
session_start();

header('Content-Type: application/json');

$host = 'localhost';
$dbname = 'u82293';
$user = 'u82293';
$pass = '7537172';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database connection failed']);
    exit;
}

// --- Функции валидации (те же, что в задании 5) ---
function validateFullName($name, &$errors) {
    if (empty($name)) $errors['full_name'] = 'ФИО обязательно.';
    elseif (strlen($name) > 150) $errors['full_name'] = 'Не более 150 символов.';
    elseif (!preg_match('/^[a-zA-Zа-яА-ЯёЁ\s\-]+$/u', $name)) $errors['full_name'] = 'Только буквы, пробелы, дефис.';
}
function validatePhone($phone, &$errors) {
    if (empty($phone)) $errors['phone'] = 'Телефон обязателен.';
    elseif (!preg_match('/^[\+0-9\(\)\s\-]{5,20}$/', $phone)) $errors['phone'] = 'Некорректный формат телефона.';
}
function validateEmail($email, &$errors) {
    if (empty($email)) $errors['email'] = 'Email обязателен.';
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors['email'] = 'Некорректный email.';
}
function validateBirthDate($date, &$errors) {
    if (empty($date)) $errors['birth_date'] = 'Дата рождения обязательна.';
    else {
        $d = DateTime::createFromFormat('Y-m-d', $date);
        if (!$d || $d->format('Y-m-d') !== $date) $errors['birth_date'] = 'Неверный формат (ГГГГ-ММ-ДД).';
        elseif ($d->diff(new DateTime())->y > 120) $errors['birth_date'] = 'Возраст не может быть больше 120 лет.';
    }
}
function validateGender($gender, &$errors) {
    if (!in_array($gender, ['male', 'female', 'other'])) $errors['gender'] = 'Выберите пол.';
}
function validateLanguages($langs, $pdo, &$errors) {
    if (empty($langs)) $errors['languages'] = 'Выберите хотя бы один язык.';
    else {
        $stmt = $pdo->query("SELECT name FROM programming_languages");
        $allowed = $stmt->fetchAll(PDO::FETCH_COLUMN);
        foreach ($langs as $lang) {
            if (!in_array($lang, $allowed)) { $errors['languages'] = 'Недопустимый язык.'; break; }
        }
    }
}
function validateBiography($bio, &$errors) {
    if (strlen($bio) > 5000) $errors['biography'] = 'Не более 5000 символов.';
}
function validateContract($contract, &$errors) {
    if (!$contract) $errors['contract'] = 'Необходимо согласие с контрактом.';
}

function generateLogin($full_name, $pdo) {
    $base = preg_replace('/[^a-zA-Z0-9]/', '', strtolower($full_name));
    $base = substr($base, 0, 10);
    if (strlen($base) < 3) $base = 'user';
    $login = $base . '_' . bin2hex(random_bytes(4));
    $stmt = $pdo->prepare("SELECT id FROM users WHERE login = ?");
    while (true) {
        $stmt->execute([$login]);
        if (!$stmt->fetch()) break;
        $login = $base . '_' . bin2hex(random_bytes(4));
    }
    return $login;
}
function generatePassword($length = 10) {
    return bin2hex(random_bytes($length));
}

$method = $_SERVER['REQUEST_METHOD'];
$request_uri = $_SERVER['REQUEST_URI'];
$path = parse_url($request_uri, PHP_URL_PATH);
$parts = explode('/', trim($path, '/'));
$id = isset($parts[1]) ? (int)$parts[1] : null; // поддержка /api.php/123

// Если передан параметр id в GET-строке
if (!$id && isset($_GET['id'])) $id = (int)$_GET['id'];

// Обработка методов
if ($method === 'POST') {
    // Создание нового пользователя (неавторизованный)
    $input = json_decode(file_get_contents('php://input'), true);
    if (!$input) {
        http_response_code(400);
        echo json_encode(['error' => 'Invalid JSON']);
        exit;
    }
    $errors = [];
    validateFullName($input['full_name'] ?? '', $errors);
    validatePhone($input['phone'] ?? '', $errors);
    validateEmail($input['email'] ?? '', $errors);
    validateBirthDate($input['birth_date'] ?? '', $errors);
    validateGender($input['gender'] ?? '', $errors);
    validateLanguages($input['languages'] ?? [], $pdo, $errors);
    validateBiography($input['biography'] ?? '', $errors);
    validateContract($input['contract'] ?? false, $errors);
    
    if (!empty($errors)) {
        http_response_code(422);
        echo json_encode(['errors' => $errors]);
        exit;
    }
    
    try {
        $pdo->beginTransaction();
        $sql = "INSERT INTO users (full_name, phone, email, birth_date, gender, biography, contract_accepted)
                VALUES (?, ?, ?, ?, ?, ?, ?)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            $input['full_name'], $input['phone'], $input['email'], $input['birth_date'],
            $input['gender'], $input['biography'] ?? '', $input['contract'] ? 1 : 0
        ]);
        $user_id = $pdo->lastInsertId();
        
        $login = generateLogin($input['full_name'], $pdo);
        $plain_password = generatePassword();
        $hash = password_hash($plain_password, PASSWORD_DEFAULT);
        $pdo->prepare("UPDATE users SET login=?, password_hash=? WHERE id=?")->execute([$login, $hash, $user_id]);
        
        // Сохраняем языки
        $lang_stmt = $pdo->prepare("INSERT INTO user_languages (user_id, language_id) SELECT ?, id FROM programming_languages WHERE name = ?");
        foreach ($input['languages'] as $lang) {
            $lang_stmt->execute([$user_id, $lang]);
        }
        $pdo->commit();
        
        // Автоматически авторизуем пользователя после создания?
        $_SESSION['user_id'] = $user_id;
        
        $profile_url = "/web-project/?id=$user_id";
        http_response_code(201);
        echo json_encode([
            'success' => true,
            'login' => $login,
            'password' => $plain_password,
            'profile_url' => $profile_url
        ]);
        exit;
    } catch (PDOException $e) {
        $pdo->rollBack();
        http_response_code(500);
        echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
        exit;
    }
}
elseif ($method === 'PUT') {
    // Обновление данных авторизованного пользователя
    if (!$id) {
        http_response_code(400);
        echo json_encode(['error' => 'Missing user id']);
        exit;
    }
    // Проверка авторизации
    if (!isset($_SESSION['user_id']) || $_SESSION['user_id'] != $id) {
        http_response_code(401);
        echo json_encode(['error' => 'Unauthorized']);
        exit;
    }
    $input = json_decode(file_get_contents('php://input'), true);
    if (!$input) {
        http_response_code(400);
        echo json_encode(['error' => 'Invalid JSON']);
        exit;
    }
    $errors = [];
    validateFullName($input['full_name'] ?? '', $errors);
    validatePhone($input['phone'] ?? '', $errors);
    validateEmail($input['email'] ?? '', $errors);
    validateBirthDate($input['birth_date'] ?? '', $errors);
    validateGender($input['gender'] ?? '', $errors);
    validateLanguages($input['languages'] ?? [], $pdo, $errors);
    validateBiography($input['biography'] ?? '', $errors);
    validateContract($input['contract'] ?? false, $errors);
    
    if (!empty($errors)) {
        http_response_code(422);
        echo json_encode(['errors' => $errors]);
        exit;
    }
    try {
        $pdo->beginTransaction();
        $sql = "UPDATE users SET full_name=?, phone=?, email=?, birth_date=?, gender=?, biography=?, contract_accepted=? WHERE id=?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            $input['full_name'], $input['phone'], $input['email'], $input['birth_date'],
            $input['gender'], $input['biography'] ?? '', $input['contract'] ? 1 : 0, $id
        ]);
        // Обновляем языки
        $pdo->prepare("DELETE FROM user_languages WHERE user_id = ?")->execute([$id]);
        $lang_stmt = $pdo->prepare("INSERT INTO user_languages (user_id, language_id) SELECT ?, id FROM programming_languages WHERE name = ?");
        foreach ($input['languages'] as $lang) {
            $lang_stmt->execute([$id, $lang]);
        }
        $pdo->commit();
        http_response_code(200);
        echo json_encode(['success' => true, 'message' => 'User updated']);
        exit;
    } catch (PDOException $e) {
        $pdo->rollBack();
        http_response_code(500);
        echo json_encode(['error' => 'Update failed: ' . $e->getMessage()]);
        exit;
    }
}
elseif ($method === 'GET') {
    // Получение данных пользователя (для авторизованных)
    if (!$id) {
        http_response_code(400);
        echo json_encode(['error' => 'Missing user id']);
        exit;
    }
    if (!isset($_SESSION['user_id']) || $_SESSION['user_id'] != $id) {
        http_response_code(401);
        echo json_encode(['error' => 'Unauthorized']);
        exit;
    }
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$user) {
        http_response_code(404);
        echo json_encode(['error' => 'User not found']);
        exit;
    }
    // Получаем языки
    $stmt = $pdo->prepare("SELECT name FROM user_languages JOIN programming_languages ON language_id = programming_languages.id WHERE user_id = ?");
    $stmt->execute([$id]);
    $langs = $stmt->fetchAll(PDO::FETCH_COLUMN);
    $user['languages'] = $langs;
    // Удаляем чувствительные данные
    unset($user['password_hash']);
    unset($user['login']);
    http_response_code(200);
    echo json_encode($user);
    exit;
}
else {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
}
?>
