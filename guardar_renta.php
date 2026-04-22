<?php
include __DIR__ . '/includes/conexion.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: formulario.html');
    exit();
}

$nombre = trim($_POST['Nombre'] ?? '');
$apellido = trim($_POST['Apellido'] ?? '');
$direccion = trim($_POST['Direccion'] ?? '');
$correo = trim($_POST['Correo'] ?? '');
$telefono = trim($_POST['Telefono'] ?? '');

if ($nombre === '' || $apellido === '' || $direccion === '' || $correo === '' || $telefono === '') {
    header('Location: formulario.html?status=error');
    exit();
}

$crearTabla = "CREATE TABLE IF NOT EXISTS solicitudes_renta (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    apellido VARCHAR(100) NOT NULL,
    direccion VARCHAR(255) NOT NULL,
    correo VARCHAR(150) NOT NULL,
    telefono VARCHAR(30) NOT NULL,
    fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";

if (!$conn->query($crearTabla)) {
    header('Location: formulario.html?status=error');
    exit();
}

$stmt = $conn->prepare('INSERT INTO solicitudes_renta (nombre, apellido, direccion, correo, telefono) VALUES (?, ?, ?, ?, ?)');

if (!$stmt) {
    header('Location: formulario.html?status=error');
    exit();
}

$stmt->bind_param('sssss', $nombre, $apellido, $direccion, $correo, $telefono);

if ($stmt->execute()) {
    $stmt->close();
    $conn->close();
    header('Location: formulario.html?status=ok');
    exit();
}

$stmt->close();
$conn->close();
header('Location: formulario.html?status=error');
exit();
?>