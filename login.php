<?php
session_start();
include(__DIR__ . "/includes/conexion.php");

if (!isset($_POST['correo']) || !isset($_POST['password'])) {
    header('Location: login.html?mensaje=' . urlencode('Por favor, completa el formulario de login.'));
    exit();
}

$correo = strtolower(trim($_POST['correo']));
$password = $_POST['password'];
$redirect = trim($_POST['redirect'] ?? '');

if ($redirect === '') {
    $redirect = 'index.html';
}

if (preg_match('/^(?:https?:|\/\/)/i', $redirect)) {
    $redirect = 'index.html';
}


$stmt = $conn->prepare("SELECT * FROM usuarios WHERE LOWER(correo) = ? LIMIT 1");
$stmt->bind_param("s", $correo);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $user = $result->fetch_assoc();

    if (password_verify($password, $user['password'])) {
        $esAdmin = !empty($user['is_admin']);

        if ($redirect === 'index.html' && $esAdmin) {
            $redirect = 'admin.php';
        }

        $_SESSION['id_usuario'] = $user['id'];
        $_SESSION['nombre'] = $user['nombre'];
        $_SESSION['correo'] = $user['correo'];
        $_SESSION['is_admin'] = $esAdmin;

        header('Location: ' . $redirect);
        exit();
    } else {
        header('Location: login.html?mensaje=' . urlencode('Contrasena incorrecta.') . '&redirect=' . urlencode($redirect));
        exit();
    }

} else {
    header('Location: login.html?mensaje=' . urlencode('Usuario no existe.') . '&redirect=' . urlencode($redirect));
    exit();
}
$stmt->close();
$conn->close();
?>