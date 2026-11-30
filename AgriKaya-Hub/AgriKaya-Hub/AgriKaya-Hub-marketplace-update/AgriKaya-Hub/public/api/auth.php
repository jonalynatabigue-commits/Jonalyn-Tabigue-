
<?php

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();

header('Content-Type: application/json');

require_once __DIR__ . '/database.php';

function respond($success, $message, $data = null, $status = 200) {
    http_response_code($status);

    echo json_encode([
        'success' => $success,
        'message' => $message,
        'data' => $data
    ]);

    exit;
}

$action = $_GET['action'] ?? '';

$input = json_decode(file_get_contents('php://input'), true);

if (!is_array($input)) {
    $input = [];
}

try {

    // REGISTER
    if ($action === 'register') {

        $fullName = trim($input['full_name'] ?? '');
        $mobile = trim($input['mobile'] ?? '');
        $username = trim($input['username'] ?? '');
        $password = $input['password'] ?? '';
        $category = $input['category'] ?? '';

        $farmLocation = trim($input['farm_location'] ?? '');
        $businessName = trim($input['business_name'] ?? '');

        if (
            $fullName === '' ||
            $mobile === '' ||
            $username === '' ||
            $password === '' ||
            !in_array($category, ['Farmer', 'Buyer'], true)
        ) {
            respond(false, 'Please complete all required fields.', null, 400);
        }

        if (strlen($password) < 8) {
            respond(false, 'Password must be at least 8 characters.', null, 400);
        }

        $passwordHash = password_hash($password, PASSWORD_DEFAULT);

        $stmt = $pdo->prepare(
            "INSERT INTO users
            (full_name, mobile, username, password_hash, category,
             farm_location, business_name)
            VALUES (?, ?, ?, ?, ?, ?, ?)"
        );

        try {
            $stmt->execute([
                $fullName,
                $mobile,
                $username,
                $passwordHash,
                $category,
                $category === 'Farmer' ? $farmLocation : null,
                $category === 'Buyer' ? $businessName : null
            ]);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                respond(false, 'That username is already registered.', null, 409);
            }

            throw $e;
        }

        respond(true, 'Registration successful.');
    }

    // LOGIN
    elseif ($action === 'login') {

        $username = trim($input['username'] ?? '');
        $password = $input['password'] ?? '';

        if ($username === '' || $password === '') {
            respond(false, 'Please enter your username and password.', null, 400);
        }

        $stmt = $pdo->prepare(
            "SELECT * FROM users WHERE username = ? LIMIT 1"
        );

        $stmt->execute([$username]);

        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password_hash'])) {
            respond(false, 'Invalid username or password.', null, 401);
        }

        session_regenerate_id(true);

        unset($user['password_hash']);

        $_SESSION['user'] = $user;

        respond(true, 'Login successful.', $user);
    }

    // CHECK CURRENT SESSION
    elseif ($action === 'me') {

        if (!isset($_SESSION['user'])) {
            respond(false, 'Not logged in.', null, 401);
        }

        respond(true, 'User session found.', $_SESSION['user']);
    }

    // LOGOUT
    elseif ($action === 'logout') {

        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();

            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }

        session_destroy();

        respond(true, 'Logged out successfully.');
    }

    else {
        respond(false, 'Invalid API action.', null, 404);
    }

} catch (Throwable $e) {

    error_log($e->getMessage());

    respond(false, 'A server error occurred.', null, 500);
}
