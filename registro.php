<?php
include(__DIR__ . "/includes/conexion.php");

$nombre = trim($_POST['nombre'] ?? '');
$correo = strtolower(trim($_POST['correo'] ?? ''));
$passwordPlano = $_POST['password'] ?? '';

if ($nombre === '' || $correo === '' || $passwordPlano === '') {
    header('Location: registro.html?mensaje=' . urlencode('Completa todos los campos.'));
    exit();
}

$stmtVerificar = $conn->prepare("SELECT id FROM usuarios WHERE LOWER(correo) = ? LIMIT 1");
$stmtVerificar->bind_param("s", $correo);
$stmtVerificar->execute();
$result = $stmtVerificar->get_result();

if ($result->num_rows > 0) {
    $stmtVerificar->close();
    $conn->close();
    header('Location: login.html?mensaje=' . urlencode('Ese correo ya esta registrado. Inicia sesion.') . '&correo=' . urlencode($correo));
    exit();
}

$stmtVerificar->close();

$password = password_hash($passwordPlano, PASSWORD_DEFAULT);
$stmtInsert = $conn->prepare("INSERT INTO usuarios (nombre, correo, password, is_admin) VALUES (?, ?, ?, 0)");
$stmtInsert->bind_param("sss", $nombre, $correo, $password);

if ($stmtInsert->execute()) {
    $stmtInsert->close();
    $conn->close();
    header('Location: login.html?mensaje=' . urlencode('Cuenta creada correctamente. Ahora inicia sesion.') . '&correo=' . urlencode($correo));
    exit();
}

$error = $conn->error;
$stmtInsert->close();
$conn->close();
header('Location: registro.html?mensaje=' . urlencode('No se pudo crear la cuenta: ' . $error));
exit();
?>