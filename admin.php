<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/vehiculos_data.php';

requerir_admin();

$mensaje = '';
$esError = false;
$vehiculos = cargar_vehiculos();
$vehiculoEditando = null;

function limpiar_texto(string $valor): string
{
    return trim($valor);
}

function subir_imagen_vehiculo(array $archivo): ?string
{
    if (($archivo['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    if (($archivo['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        throw new RuntimeException('No se pudo subir la imagen.');
    }

    $extension = strtolower(pathinfo($archivo['name'] ?? '', PATHINFO_EXTENSION));
    $permitidas = ['jpg', 'jpeg', 'png', 'webp'];

    if (!in_array($extension, $permitidas, true)) {
        throw new RuntimeException('La imagen debe ser JPG, PNG o WEBP.');
    }

    $nombreArchivo = 'vehiculo-' . date('Ymd-His') . '-' . bin2hex(random_bytes(4)) . '.' . $extension;
    $rutaRelativa = 'imagenes/' . $nombreArchivo;
    $rutaCompleta = __DIR__ . '/' . $rutaRelativa;

    if (!move_uploaded_file($archivo['tmp_name'], $rutaCompleta)) {
        throw new RuntimeException('No se pudo guardar la imagen subida.');
    }

    return $rutaRelativa;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';

    try {
        if ($accion === 'guardar') {
            $idOriginal = (int) ($_POST['id_original'] ?? 0);
            $nombre = limpiar_texto($_POST['nombre'] ?? '');
            $precio = limpiar_texto($_POST['precio'] ?? '');
            $anio = limpiar_texto($_POST['anio'] ?? '');
            $traccion = limpiar_texto($_POST['traccion'] ?? '');
            $estado = limpiar_texto($_POST['estado'] ?? 'Disponible');
            $descripcion = limpiar_texto($_POST['descripcion'] ?? '');
            $imagenActual = limpiar_texto($_POST['imagen_actual'] ?? 'imagenes/Jeep.jpeg');

            if ($nombre === '' || $precio === '') {
                throw new RuntimeException('El nombre y el precio son obligatorios.');
            }

            $imagenNueva = subir_imagen_vehiculo($_FILES['imagen'] ?? []);
            $imagen = $imagenNueva ?? ($imagenActual !== '' ? $imagenActual : 'imagenes/Jeep.jpeg');

            $vehiculoNormalizado = vehiculos_default_item([
              'id' => $idOriginal,
                'nombre' => $nombre,
                'precio' => $precio,
                'imagen' => $imagen,
                'anio' => $anio !== '' ? $anio : '2024',
                'traccion' => $traccion !== '' ? $traccion : 'AWD',
                'estado' => $estado !== '' ? $estado : 'Disponible',
                'descripcion' => $descripcion,
                'mostrar_en_inicio' => isset($_POST['mostrar_en_inicio']),
                'mostrar_en_catalogo' => isset($_POST['mostrar_en_catalogo']),
                'destacado' => isset($_POST['destacado']),
                'tipo' => 'venta',
            ]);

              if ($idOriginal <= 0) {
                if (!guardar_vehiculo($vehiculoNormalizado)) {
                  throw new RuntimeException('No se pudieron guardar los cambios.');
                }
                $mensaje = 'Vehiculo agregado correctamente.';
            } else {
                if (!guardar_vehiculo($vehiculoNormalizado, $idOriginal)) {
                  throw new RuntimeException('No se encontro el vehiculo para editar.');
                }

                $mensaje = 'Vehiculo actualizado correctamente.';
            }
        }

        if ($accion === 'eliminar') {
              $idEliminar = (int) ($_POST['id'] ?? 0);

              if (!eliminar_vehiculo($idEliminar)) {
                throw new RuntimeException('No se pudo eliminar el vehiculo.');
            }

            $mensaje = 'Vehiculo eliminado correctamente.';
        }

        $vehiculos = cargar_vehiculos();
    } catch (Throwable $error) {
        $mensaje = $error->getMessage();
        $esError = true;
    }
}

$editarId = (int) ($_GET['editar'] ?? 0);
if ($editarId > 0) {
  $vehiculoEditando = buscar_vehiculo_por_id($editarId);
}

$formulario = vehiculos_default_item($vehiculoEditando ?? [
  'id' => 0,
    'nombre' => '',
    'precio' => '',
    'imagen' => 'imagenes/Jeep.jpeg',
    'anio' => '',
    'traccion' => '',
    'estado' => 'Disponible',
    'descripcion' => '',
    'destacado' => false,
    'mostrar_en_inicio' => false,
    'mostrar_en_catalogo' => true,
]);
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Panel Admin - Juanca Auto Import</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
  :root {
    --bg: #0b0d12;
    --panel: #131722;
    --panel-2: #1b2130;
    --line: #293245;
    --text: #f5f7fb;
    --muted: #9ba8c0;
    --accent: #d90429;
    --accent-2: #ffb703;
  }

  body {
    background: radial-gradient(circle at top, #182033 0%, var(--bg) 45%);
    color: var(--text);
    min-height: 100vh;
  }

  .navbar {
    background: rgba(8, 10, 15, 0.9) !important;
    border-bottom: 1px solid rgba(255, 255, 255, 0.08);
    backdrop-filter: blur(12px);
  }

  .shell {
    padding: 32px 0 60px;
  }

  .admin-card {
    background: linear-gradient(180deg, rgba(19, 23, 34, 0.96) 0%, rgba(13, 17, 25, 0.98) 100%);
    border: 1px solid var(--line);
    border-radius: 20px;
    box-shadow: 0 24px 60px rgba(0, 0, 0, 0.35);
  }

  .admin-title {
    font-size: clamp(2rem, 3.5vw, 3rem);
    font-weight: 800;
    letter-spacing: 0.04em;
  }

  .admin-subtitle {
    color: var(--muted);
    max-width: 720px;
  }

  .form-label,
  .table {
    color: var(--text);
  }

  .form-control,
  .form-select {
    background-color: var(--panel-2);
    border-color: var(--line);
    color: var(--text);
  }

  .form-control:focus,
  .form-select:focus {
    background-color: var(--panel-2);
    border-color: var(--accent-2);
    color: var(--text);
    box-shadow: 0 0 0 0.2rem rgba(255, 183, 3, 0.16);
  }

  .table thead th {
    color: var(--muted);
    border-bottom-color: var(--line);
  }

  .table tbody td {
    border-color: rgba(255, 255, 255, 0.06);
    vertical-align: middle;
  }

  .thumb {
    width: 72px;
    height: 52px;
    object-fit: cover;
    border-radius: 10px;
    border: 1px solid rgba(255, 255, 255, 0.08);
  }

  .badge-soft {
    background: rgba(255, 183, 3, 0.12);
    color: #ffd166;
    border: 1px solid rgba(255, 183, 3, 0.18);
  }

  .btn-accent {
    background: var(--accent);
    border-color: var(--accent);
    color: white;
  }

  .btn-accent:hover {
    background: #ab031f;
    border-color: #ab031f;
    color: white;
  }

  .btn-logout {
    border-color: rgba(255, 255, 255, 0.2);
    color: var(--text);
  }

  .btn-logout:hover {
    background: rgba(255, 255, 255, 0.08);
    border-color: rgba(255, 255, 255, 0.28);
    color: var(--text);
  }

  .helper {
    color: var(--muted);
    font-size: 0.9rem;
  }

  @media (max-width: 767.98px) {
    .shell {
      padding-top: 20px;
    }

    .table-responsive {
      font-size: 0.92rem;
    }
  }
</style>
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark">
  <div class="container">
    <a class="navbar-brand fw-bold" href="index.html">Juanca Auto Import</a>
    <button class="navbar-toggler" data-bs-toggle="collapse" data-bs-target="#menuAdmin">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="menuAdmin">
      <ul class="navbar-nav ms-auto">
        <li class="nav-item"><a class="nav-link" href="index.html">Inicio</a></li>
        <li class="nav-item"><a class="nav-link" href="catalogo.html">Catalogo</a></li>
        <li class="nav-item"><a class="nav-link active" href="admin.php">Admin</a></li>
        <li class="nav-item"><span class="nav-link text-white-50"><?php echo htmlspecialchars($_SESSION['correo'] ?? '', ENT_QUOTES, 'UTF-8'); ?></span></li>
        <li class="nav-item ms-lg-2"><a class="btn btn-sm btn-outline-light btn-logout mt-2 mt-lg-0" href="logout.php">Cerrar sesion</a></li>
      </ul>
    </div>
  </div>
</nav>

<main class="shell">
  <div class="container">
    <div class="admin-card p-4 p-lg-5 mb-4">
      <p class="text-uppercase text-warning fw-semibold mb-2">Panel admin</p>
      <h1 class="admin-title mb-3">Gestion de vehiculos</h1>
      <p class="admin-subtitle mb-0">Desde aqui puedes agregar, editar o quitar carros del sitio. Los cambios actualizan el inicio, el catalogo y la pagina de compra usando la misma fuente de datos.</p>
    </div>

    <?php if ($mensaje !== ''): ?>
      <div class="alert <?php echo $esError ? 'alert-danger' : 'alert-success'; ?> mb-4" role="alert">
        <?php echo htmlspecialchars($mensaje, ENT_QUOTES, 'UTF-8'); ?>
      </div>
    <?php endif; ?>

    <div class="row g-4">
      <div class="col-12 col-lg-5">
        <div class="admin-card p-4 h-100">
          <div class="d-flex justify-content-between align-items-center mb-3">
            <h2 class="h4 mb-0"><?php echo $formulario['id'] > 0 ? 'Editar vehiculo' : 'Agregar vehiculo'; ?></h2>
            <?php if ($formulario['id'] > 0): ?>
              <a href="admin.php" class="btn btn-sm btn-outline-light">Nuevo</a>
            <?php endif; ?>
          </div>

          <form action="admin.php<?php echo $formulario['id'] > 0 ? '?editar=' . urlencode((string) $formulario['id']) : ''; ?>" method="post" enctype="multipart/form-data" class="row g-3">
            <input type="hidden" name="accion" value="guardar">
            <input type="hidden" name="id_original" value="<?php echo htmlspecialchars($formulario['id'], ENT_QUOTES, 'UTF-8'); ?>">
            <input type="hidden" name="imagen_actual" value="<?php echo htmlspecialchars($formulario['imagen'], ENT_QUOTES, 'UTF-8'); ?>">

            <div class="col-12">
              <label class="form-label">Nombre</label>
              <input type="text" name="nombre" class="form-control" required value="<?php echo htmlspecialchars($formulario['nombre'], ENT_QUOTES, 'UTF-8'); ?>">
            </div>

            <div class="col-md-6">
              <label class="form-label">Precio</label>
              <input type="text" name="precio" class="form-control" required value="<?php echo htmlspecialchars($formulario['precio'], ENT_QUOTES, 'UTF-8'); ?>" placeholder="Ej: 29,000">
            </div>

            <div class="col-md-6">
              <label class="form-label">Ano</label>
              <input type="text" name="anio" class="form-control" value="<?php echo htmlspecialchars($formulario['anio'], ENT_QUOTES, 'UTF-8'); ?>">
            </div>

            <div class="col-md-6">
              <label class="form-label">Traccion</label>
              <input type="text" name="traccion" class="form-control" value="<?php echo htmlspecialchars($formulario['traccion'], ENT_QUOTES, 'UTF-8'); ?>" placeholder="4x4, AWD...">
            </div>

            <div class="col-md-6">
              <label class="form-label">Estado</label>
              <select name="estado" class="form-select">
                <option value="Disponible" <?php echo $formulario['estado'] === 'Disponible' ? 'selected' : ''; ?>>Disponible</option>
                <option value="Vendido" <?php echo $formulario['estado'] === 'Vendido' ? 'selected' : ''; ?>>Vendido</option>
              </select>
            </div>

            <div class="col-12">
              <label class="form-label">Descripcion</label>
              <textarea name="descripcion" rows="4" class="form-control"><?php echo htmlspecialchars($formulario['descripcion'], ENT_QUOTES, 'UTF-8'); ?></textarea>
            </div>

            <div class="col-12">
              <label class="form-label">Imagen</label>
              <input type="file" name="imagen" class="form-control" accept=".jpg,.jpeg,.png,.webp">
              <div class="helper mt-2">Si no subes una nueva imagen, se conserva la actual.</div>
            </div>

            <div class="col-12">
              <div class="row g-2">
                <div class="col-12 col-sm-4 form-check">
                  <input class="form-check-input" type="checkbox" name="mostrar_en_inicio" id="mostrarInicio" <?php echo $formulario['mostrar_en_inicio'] ? 'checked' : ''; ?>>
                  <label class="form-check-label" for="mostrarInicio">Mostrar en inicio</label>
                </div>
                <div class="col-12 col-sm-4 form-check">
                  <input class="form-check-input" type="checkbox" name="mostrar_en_catalogo" id="mostrarCatalogo" <?php echo $formulario['mostrar_en_catalogo'] ? 'checked' : ''; ?>>
                  <label class="form-check-label" for="mostrarCatalogo">Mostrar en catalogo</label>
                </div>
                <div class="col-12 col-sm-4 form-check">
                  <input class="form-check-input" type="checkbox" name="destacado" id="destacado" <?php echo $formulario['destacado'] ? 'checked' : ''; ?>>
                  <label class="form-check-label" for="destacado">Destacado</label>
                </div>
              </div>
            </div>

            <div class="col-12 d-grid">
              <button type="submit" class="btn btn-accent btn-lg">Guardar cambios</button>
            </div>
          </form>
        </div>
      </div>

      <div class="col-12 col-lg-7">
        <div class="admin-card p-4 h-100">
          <div class="d-flex justify-content-between align-items-center mb-3">
            <h2 class="h4 mb-0">Vehiculos cargados</h2>
            <span class="badge badge-soft rounded-pill"><?php echo count($vehiculos); ?> registrados</span>
          </div>

          <div class="table-responsive">
            <table class="table align-middle mb-0">
              <thead>
                <tr>
                  <th>Imagen</th>
                  <th>Nombre</th>
                  <th>Precio</th>
                  <th>Estado</th>
                  <th class="text-end">Acciones</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($vehiculos as $vehiculo): ?>
                  <tr>
                    <td><img src="<?php echo htmlspecialchars($vehiculo['imagen'], ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($vehiculo['nombre'], ENT_QUOTES, 'UTF-8'); ?>" class="thumb"></td>
                    <td>
                      <strong class="d-block"><?php echo htmlspecialchars($vehiculo['nombre'], ENT_QUOTES, 'UTF-8'); ?></strong>
                      <small class="text-secondary"><?php echo htmlspecialchars($vehiculo['id'], ENT_QUOTES, 'UTF-8'); ?></small>
                    </td>
                    <td>$<?php echo htmlspecialchars($vehiculo['precio'], ENT_QUOTES, 'UTF-8'); ?></td>
                    <td><?php echo htmlspecialchars($vehiculo['estado'], ENT_QUOTES, 'UTF-8'); ?></td>
                    <td class="text-end">
                      <a href="admin.php?editar=<?php echo urlencode($vehiculo['id']); ?>" class="btn btn-sm btn-outline-light">Editar</a>
                      <form action="admin.php" method="post" class="d-inline-block" onsubmit="return confirm('¿Seguro que quieres eliminar este vehiculo?');">
                        <input type="hidden" name="accion" value="eliminar">
                        <input type="hidden" name="id" value="<?php echo htmlspecialchars($vehiculo['id'], ENT_QUOTES, 'UTF-8'); ?>">
                        <button type="submit" class="btn btn-sm btn-outline-danger">Eliminar</button>
                      </form>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </div>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>