<?php
// Incluir conexión a la BD (o definirla como en register.php)
session_start();

// --- [CONFIGURACIÓN DE CONEXIÓN DB AQUÍ, COMO EN register.php] ---
// ... (Define $pdo aquí) ...
// -----------------------------------------------------------------

// Configuración de bloqueo
$MAX_ATTEMPTS = 3;
$LOCKOUT_DURATION = 15; // minutos

function redirectWithError($message) {
    // Para simplificar, usamos un parámetro GET para mostrar el error en login.html
    header("Location: login.html?error=" . urlencode($message));
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $email = trim($_POST['email']);
    $password = $_POST['password'];

    // ... dentro de login.php, antes de buscar el usuario en la BD ...

// 4. Verificación de Captcha (Paso 4)
if (!isset($_POST['g-recaptcha-response']) || empty($_POST['g-recaptcha-response'])) {
    redirectWithError("Por favor, completa el CAPTCHA.");
}

$captcha_response = $_POST['g-recaptcha-response'];
$secret_key = "TU_SECRET_KEY"; // Clave secreta de Google reCAPTCHA

$response = file_get_contents("https://www.google.com/recaptcha/api/siteverify?secret=$secret_key&response=$captcha_response");
$response_keys = json_decode($response, true);

if (intval($response_keys["success"]) !== 1) {
    redirectWithError("Error de verificación CAPTCHA. Inténtalo de nuevo.");
}

// ... Continúa con el resto de la lógica de login ...

    // 1. Buscar usuario
    $stmt = $pdo->prepare("SELECT id, password, failed_attempts, lockout_time, nombre FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    // 2. Comprobar bloqueo (Paso 3)
    if ($user) {
        if ($user['lockout_time'] !== NULL && strtotime($user['lockout_time']) > time()) {
            $remaining_time = ceil((strtotime($user['lockout_time']) - time()) / 60);
            redirectWithError("Tu cuenta está bloqueada temporalmente. Inténtalo de nuevo en $remaining_time minutos.");
        }
    }

    // 3. Validar credenciales
    if ($user && password_verify($password, $user['password'])) {
        // --- LOGIN EXITOSO ---
        
        // 4. Resetear intentos fallidos (Paso 3)
        $stmt = $pdo->prepare("UPDATE users SET failed_attempts = 0, lockout_time = NULL WHERE id = ?");
        $stmt->execute([$user['id']]);

        // 5. Iniciar Sesión
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['nombre'];
        
        // Redirigir al panel de control
        header("Location: home.html");
        exit();

    } else {
        // --- LOGIN FALLIDO ---
        
        // 6. Mensaje de rechazo genérico (Paso 2)
        $errorMessage = "El correo electrónico o la contraseña son incorrectos.";

        if ($user) {
            // 7. Aumentar intentos fallidos (Paso 3)
            $new_attempts = $user['failed_attempts'] + 1;
            $lockout_time = NULL;

            if ($new_attempts >= $MAX_ATTEMPTS) {
                // Bloquear la cuenta
                $lockout_time = date('Y-m-d H:i:s', time() + ($LOCKOUT_DURATION * 60));
                $errorMessage = "Has excedido el límite de intentos ($MAX_ATTEMPTS). Tu cuenta ha sido bloqueada por $LOCKOUT_DURATION minutos.";
            }

            // Actualizar DB
            $stmt = $pdo->prepare("UPDATE users SET failed_attempts = ?, lockout_time = ? WHERE id = ?");
            $stmt->execute([$new_attempts, $lockout_time, $user['id']]);
        }
        
        // 8. Redirigir con error
        redirectWithError($errorMessage);
    }
}
?>