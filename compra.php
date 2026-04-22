<?php
session_start();

require_once __DIR__ . '/includes/vehiculos_data.php';

$vehiculos = [];
foreach (cargar_vehiculos() as $vehiculo) {
  $vehiculos[(string) $vehiculo['id']] = $vehiculo;
}

$compraMensaje = '';
$compraError = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_SESSION['id_usuario'])) {
        $compraMensaje = 'Debes iniciar sesion primero para completar la compra.';
        $compraError = true;
    } elseif (empty($_POST['id_vehiculo']) || empty($_POST['metodo_pago'])) {
        $compraMensaje = 'Completa los datos de compra antes de continuar.';
        $compraError = true;
    } else {
        include __DIR__ . '/includes/conexion.php';

        $idUsuario = $_SESSION['id_usuario'];
        $idVehiculo = (int) $_POST['id_vehiculo'];
        $metodoPago = $_POST['metodo_pago'];

        $stmtVehiculo = $conn->prepare('SELECT precio, estado FROM vehiculos WHERE id = ?');
        $stmtVehiculo->bind_param('i', $idVehiculo);
        $stmtVehiculo->execute();
        $resultadoVehiculo = $stmtVehiculo->get_result();

        if ($resultadoVehiculo->num_rows === 0) {
            $compraMensaje = 'Vehiculo no encontrado en la base de datos.';
            $compraError = true;
        } else {
            $vehiculoDb = $resultadoVehiculo->fetch_assoc();

            if ($vehiculoDb['estado'] === 'vendido') {
                $compraMensaje = 'Este vehiculo ya fue vendido.';
                $compraError = true;
            } else {
                $total = $vehiculoDb['precio'];
                $stmtVenta = $conn->prepare('INSERT INTO ventas (id_usuario, id_vehiculo, fecha_venta, total, metodo_pago) VALUES (?, ?, NOW(), ?, ?)');
                $stmtVenta->bind_param('iids', $idUsuario, $idVehiculo, $total, $metodoPago);

                if ($stmtVenta->execute()) {
                    $stmtUpdate = $conn->prepare("UPDATE vehiculos SET estado = 'vendido' WHERE id = ?");
                  $stmtUpdate->bind_param('i', $idVehiculo);
                    $stmtUpdate->execute();
                    $stmtUpdate->close();
                    $compraMensaje = 'Compra realizada con exito.';
                } else {
                    $compraMensaje = 'No se pudo registrar la compra.';
                    $compraError = true;
                }

                $stmtVenta->close();
            }
        }

        $stmtVehiculo->close();
        $conn->close();
    }
}

$vehiculoId = (string) ($_GET['id'] ?? $_POST['id_vehiculo'] ?? '4');

$vehiculoActual = $vehiculos[$vehiculoId] ?? null;

if ($vehiculoActual === null) {
  $vehiculoActual = vehiculos_default_item([
    'id' => $vehiculoId,
    'nombre' => $_GET['nombre'] ?? 'Vehiculo no disponible',
    'precio' => $_GET['precio'] ?? '0',
  ]);
}

$estaLogueado = isset($_SESSION['id_usuario']);
$queryLogin = http_build_query([
  'redirect' => 'compra.php?' . http_build_query([
    'id' => $vehiculoActual['id'],
    'nombre' => $vehiculoActual['nombre'],
    'precio' => $vehiculoActual['precio'],
  ]),
]);
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Detalle del Vehiculo - Juanca Auto Import</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@400;600;700;800&family=Barlow:wght@300;400;500&display=swap" rel="stylesheet">

<style>
  :root {
    --rojo: #d90429;
    --rojo-oscuro: #a6031f;
    --negro: #000000;
    --negro-suave: #0d0d0d;
    --gris-medio: #1c1c1c;
    --blanco: #ffffff;
  }

  * { box-sizing: border-box; margin: 0; padding: 0; }

  body {
    background-color: var(--negro-suave);
    font-family: 'Barlow', sans-serif;
    color: var(--blanco);
    min-height: 100vh;
  }

  .navbar {
    background-color: var(--negro) !important;
    border-bottom: 2px solid var(--rojo);
  }
  .navbar-brand {
    color: var(--rojo) !important;
    font-family: 'Barlow Condensed', sans-serif;
    font-weight: 800;
    font-size: 1.5rem;
    letter-spacing: 1px;
  }
  .nav-link {
    color: var(--blanco) !important;
    font-family: 'Barlow Condensed', sans-serif;
    font-weight: 600;
    letter-spacing: 1px;
    text-transform: uppercase;
    font-size: 0.9rem;
  }
  .nav-link:hover, .nav-link.active { color: var(--rojo) !important; }

  .page-header {
    background: linear-gradient(180deg, #0d0d0d 0%, #111 100%);
    border-bottom: 1px solid #1a1a1a;
    padding: 50px 0 40px;
    text-align: center;
  }
  .page-header h1 {
    font-family: 'Barlow Condensed', sans-serif;
    font-weight: 800;
    font-size: 2.8rem;
    color: var(--rojo);
    letter-spacing: 3px;
    text-transform: uppercase;
  }
  .page-header p { color: #666; font-size: 0.9rem; letter-spacing: 1px; margin-top: 6px; }

  .detalle-section { padding: 60px 0; }

  .detalle-card {
    background: var(--gris-medio);
    border: 1px solid #2a2a2a;
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 20px 50px rgba(0,0,0,0.5);
    max-width: 980px;
    margin: 0 auto;
  }

  .detalle-grid {
    display: grid;
    grid-template-columns: minmax(280px, 420px) 1fr;
  }

  .detalle-imagen {
    width: 100%;
    height: 100%;
    min-height: 380px;
    object-fit: cover;
    display: block;
    border-right: 1px solid #2a2a2a;
  }

  .detalle-body { padding: 40px 44px; }

  .vehiculo-badge {
    display: inline-block;
    background: rgba(217,4,41,0.15);
    border: 1px solid rgba(217,4,41,0.4);
    color: var(--rojo);
    font-family: 'Barlow Condensed', sans-serif;
    font-size: 0.75rem;
    font-weight: 700;
    letter-spacing: 2px;
    text-transform: uppercase;
    padding: 4px 12px;
    border-radius: 4px;
    margin-bottom: 14px;
  }

  .vehiculo-nombre {
    font-family: 'Barlow Condensed', sans-serif;
    font-weight: 800;
    font-size: 2.4rem;
    color: var(--blanco);
    letter-spacing: 1px;
    line-height: 1.1;
    margin-bottom: 10px;
  }

  .vehiculo-precio {
    font-family: 'Barlow Condensed', sans-serif;
    font-size: 2rem;
    font-weight: 700;
    color: var(--rojo);
    margin-bottom: 20px;
  }

  .vehiculo-descripcion {
    color: #bbbbbb;
    line-height: 1.7;
    margin-bottom: 28px;
  }

  .vehiculo-specs {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 16px;
    margin-bottom: 32px;
  }
  .spec-item {
    background: #0d0d0d;
    border: 1px solid #2a2a2a;
    border-radius: 8px;
    padding: 14px 16px;
    text-align: center;
  }
  .spec-label {
    color: #555;
    font-size: 0.7rem;
    font-weight: 600;
    letter-spacing: 1.5px;
    text-transform: uppercase;
    margin-bottom: 4px;
  }
  .spec-value {
    color: var(--blanco);
    font-family: 'Barlow Condensed', sans-serif;
    font-size: 1.1rem;
    font-weight: 700;
  }

  .mensaje-compra {
    border-radius: 8px;
    padding: 14px 18px;
    margin-bottom: 22px;
    border: 1px solid rgba(217,4,41,0.28);
    background: rgba(217,4,41,0.08);
    color: #ffd7de;
  }
  .mensaje-compra.ok {
    border-color: rgba(0, 204, 102, 0.35);
    background: rgba(0, 204, 102, 0.08);
    color: #a5f0c2;
  }

  .compra-form label {
    display: block;
    color: #aaa;
    font-size: 0.78rem;
    font-weight: 500;
    letter-spacing: 1.5px;
    text-transform: uppercase;
    margin-bottom: 8px;
  }

  .compra-form select {
    width: 100%;
    background: #0d0d0d;
    border: 1px solid #333;
    border-radius: 6px;
    color: var(--blanco);
    padding: 13px 16px;
    font-size: 0.95rem;
    font-family: 'Barlow', sans-serif;
    outline: none;
    margin-bottom: 20px;
  }
  .compra-form select:focus {
    border-color: var(--rojo);
    box-shadow: 0 0 0 3px rgba(217,4,41,0.12);
  }

  .acciones {
    display: flex;
    gap: 16px;
    flex-wrap: wrap;
  }

  .btn-comprar,
  .btn-volver {
    padding: 16px 28px;
    border-radius: 6px;
    font-family: 'Barlow Condensed', sans-serif;
    font-weight: 700;
    font-size: 1rem;
    letter-spacing: 1px;
    text-transform: uppercase;
    text-decoration: none;
    display: inline-block;
    border: none;
  }
  .btn-comprar {
    background: var(--rojo);
    color: var(--blanco);
  }
  .btn-comprar:hover {
    background: var(--rojo-oscuro);
    color: var(--blanco);
  }
  .btn-volver {
    background: transparent;
    border: 2px solid #333;
    color: #888;
  }
  .btn-volver:hover {
    border-color: #666;
    color: var(--blanco);
  }

  footer {
    background-color: var(--negro);
    color: #555;
    text-align: center;
    padding: 20px;
    font-size: 0.8rem;
    border-top: 1px solid #1a1a1a;
    margin-top: 80px;
  }

  @media (max-width: 768px) {
    .detalle-grid { grid-template-columns: 1fr; }
    .detalle-imagen { min-height: 260px; border-right: none; border-bottom: 1px solid #2a2a2a; }
    .detalle-body { padding: 28px 22px; }
    .vehiculo-specs { grid-template-columns: repeat(2, 1fr); }
    .vehiculo-nombre { font-size: 1.9rem; }
  }
</style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark">
  <div class="container">
    <a class="navbar-brand" href="index.html">Juanca Auto Import</a>
    <button class="navbar-toggler" data-bs-toggle="collapse" data-bs-target="#menu">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="menu">
      <ul class="navbar-nav ms-auto">
        <li class="nav-item"><a class="nav-link" href="index.html">Inicio</a></li>
        <li class="nav-item"><a class="nav-link active" href="catalogo.html">Catalogo</a></li>
        <li class="nav-item"><a class="nav-link" href="renta.html">Renta</a></li>
        <li class="nav-item"><a class="nav-link" href="login.html">Iniciar Sesion</a></li>
        <li class="nav-item"><a class="nav-link" href="registro.html">Registrarse</a></li>
      </ul>
    </div>
  </div>
</nav>

<div class="page-header">
  <h1>Detalle del Vehiculo</h1>
  <p>Consulta la informacion del carro y continua con la compra</p>
</div>

<div class="detalle-section">
  <div class="container">
    <div class="detalle-card">
      <div class="detalle-grid">
        <img src="<?php echo htmlspecialchars($vehiculoActual['imagen']); ?>" alt="<?php echo htmlspecialchars($vehiculoActual['nombre']); ?>" class="detalle-imagen">

        <div class="detalle-body">
          <div class="vehiculo-badge"><?php echo htmlspecialchars($vehiculoActual['estado']); ?></div>
          <h2 class="vehiculo-nombre"><?php echo htmlspecialchars($vehiculoActual['nombre']); ?></h2>
          <div class="vehiculo-precio">$<?php echo htmlspecialchars($vehiculoActual['precio']); ?></div>
          <p class="vehiculo-descripcion"><?php echo htmlspecialchars($vehiculoActual['descripcion']); ?></p>

          <div class="vehiculo-specs">
            <div class="spec-item">
              <div class="spec-label">Ano</div>
              <div class="spec-value"><?php echo htmlspecialchars($vehiculoActual['anio']); ?></div>
            </div>
            <div class="spec-item">
              <div class="spec-label">Traccion</div>
              <div class="spec-value"><?php echo htmlspecialchars($vehiculoActual['traccion']); ?></div>
            </div>
            <div class="spec-item">
              <div class="spec-label">Estado</div>
              <div class="spec-value"><?php echo htmlspecialchars($vehiculoActual['estado']); ?></div>
            </div>
          </div>

          <?php if ($compraMensaje !== ''): ?>
          <div class="mensaje-compra<?php echo $compraError ? '' : ' ok'; ?>">
            <?php echo htmlspecialchars($compraMensaje); ?>
          </div>
          <?php endif; ?>

          <?php if ($estaLogueado): ?>
          <form action="compra.php?id=<?php echo urlencode($vehiculoActual['id']); ?>" method="POST" class="compra-form">
            <input type="hidden" name="id_vehiculo" value="<?php echo htmlspecialchars($vehiculoActual['id']); ?>">

            <label for="metodo_pago">Metodo de pago</label>
            <select name="metodo_pago" id="metodo_pago">
              <option value="efectivo">Efectivo</option>
              <option value="transferencia">Transferencia bancaria</option>
              <option value="financiamiento">Financiamiento</option>
            </select>

            <div class="acciones">
              <button type="submit" class="btn-comprar">Comprar ahora</button>
              <a href="catalogo.html" class="btn-volver">Volver al catalogo</a>
            </div>
          </form>
          <?php else: ?>
          <div class="acciones">
            <a href="login.html?<?php echo htmlspecialchars($queryLogin); ?>" class="btn-comprar">Comprar ahora</a>
            <a href="catalogo.html" class="btn-volver">Volver al catalogo</a>
          </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</div>

<footer>
  <p>Juanca Auto Import © 2026 — Todos los derechos reservados</p>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>