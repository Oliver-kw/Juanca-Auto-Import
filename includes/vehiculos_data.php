<?php

require_once __DIR__ . '/conexion.php';

function vehiculos_default_item(array $vehiculo = []): array
{
    return [
        'id' => isset($vehiculo['id']) ? (int) $vehiculo['id'] : 0,
        'nombre' => $vehiculo['nombre'] ?? 'Vehiculo no disponible',
        'precio' => $vehiculo['precio'] ?? '0',
        'imagen' => $vehiculo['imagen'] ?? 'imagenes/Jeep.jpeg',
        'anio' => $vehiculo['anio'] ?? '2024',
        'traccion' => $vehiculo['traccion'] ?? 'AWD',
        'estado' => normalizar_estado_salida($vehiculo['estado'] ?? 'disponible'),
        'descripcion' => $vehiculo['descripcion'] ?? 'Consulta este vehiculo con nuestro equipo para obtener detalles completos.',
        'destacado' => (bool) ($vehiculo['destacado'] ?? false),
        'mostrar_en_inicio' => (bool) ($vehiculo['mostrar_en_inicio'] ?? false),
        'mostrar_en_catalogo' => (bool) ($vehiculo['mostrar_en_catalogo'] ?? true),
        'tipo' => $vehiculo['tipo'] ?? 'venta',
    ];
}

function normalizar_estado_db(string $estado): string
{
    $estado = strtolower(trim($estado));

    return match ($estado) {
        'vendido' => 'vendido',
        default => 'disponible',
    };
}

function normalizar_estado_salida(string $estado): string
{
    return match (strtolower(trim($estado))) {
        'vendido' => 'Vendido',
        default => 'Disponible',
    };
}

function precio_a_numero(string $precio): float
{
    $normalizado = preg_replace('/[^0-9.]/', '', str_replace(',', '', $precio)) ?? '0';
    return (float) $normalizado;
}

function precio_a_texto(float $precio): string
{
    return number_format($precio, 0, '.', ',');
}

function asegurar_columnas_vehiculos(): void
{
    global $conn;

    $columnasNecesarias = [
        'descripcion' => "ALTER TABLE vehiculos ADD COLUMN descripcion TEXT NULL AFTER imagen",
        'anio' => "ALTER TABLE vehiculos ADD COLUMN anio VARCHAR(4) NOT NULL DEFAULT '2024' AFTER descripcion",
        'traccion' => "ALTER TABLE vehiculos ADD COLUMN traccion VARCHAR(20) NOT NULL DEFAULT 'AWD' AFTER anio",
        'destacado' => "ALTER TABLE vehiculos ADD COLUMN destacado TINYINT(1) NOT NULL DEFAULT 0 AFTER traccion",
        'mostrar_en_inicio' => "ALTER TABLE vehiculos ADD COLUMN mostrar_en_inicio TINYINT(1) NOT NULL DEFAULT 0 AFTER destacado",
        'mostrar_en_catalogo' => "ALTER TABLE vehiculos ADD COLUMN mostrar_en_catalogo TINYINT(1) NOT NULL DEFAULT 1 AFTER mostrar_en_inicio",
    ];

    $resultado = $conn->query('SHOW COLUMNS FROM vehiculos');
    $existentes = [];
    while ($fila = $resultado->fetch_assoc()) {
        $existentes[] = $fila['Field'];
    }

    foreach ($columnasNecesarias as $columna => $sql) {
        if (!in_array($columna, $existentes, true)) {
            $conn->query($sql);
        }
    }
}

function cargar_vehiculos(bool $soloVenta = true): array
{
    global $conn;
    asegurar_columnas_vehiculos();

    $sql = 'SELECT id, nombre, precio, estado, tipo, imagen, descripcion, anio, traccion, destacado, mostrar_en_inicio, mostrar_en_catalogo FROM vehiculos';
    if ($soloVenta) {
        $sql .= " WHERE tipo = 'venta'";
    }
    $sql .= ' ORDER BY mostrar_en_inicio DESC, id ASC';

    $resultado = $conn->query($sql);
    if (!$resultado) {
        return [];
    }

    $vehiculos = [];
    while ($fila = $resultado->fetch_assoc()) {
        $fila['precio'] = precio_a_texto((float) $fila['precio']);
        $vehiculos[] = vehiculos_default_item($fila);
    }

    return $vehiculos;
}

function guardar_vehiculo(array $vehiculo, ?int $id = null): bool
{
    global $conn;
    asegurar_columnas_vehiculos();

    $nombre = $vehiculo['nombre'];
    $precio = precio_a_numero((string) $vehiculo['precio']);
    $imagen = $vehiculo['imagen'];
    $descripcion = $vehiculo['descripcion'];
    $anio = $vehiculo['anio'];
    $traccion = $vehiculo['traccion'];
    $estado = normalizar_estado_db((string) $vehiculo['estado']);
    $destacado = !empty($vehiculo['destacado']) ? 1 : 0;
    $mostrarEnInicio = !empty($vehiculo['mostrar_en_inicio']) ? 1 : 0;
    $mostrarEnCatalogo = !empty($vehiculo['mostrar_en_catalogo']) ? 1 : 0;
    $tipo = $vehiculo['tipo'] ?? 'venta';

    if ($id !== null && $id > 0) {
        $stmt = $conn->prepare('UPDATE vehiculos SET nombre = ?, precio = ?, estado = ?, tipo = ?, imagen = ?, descripcion = ?, anio = ?, traccion = ?, destacado = ?, mostrar_en_inicio = ?, mostrar_en_catalogo = ? WHERE id = ?');
        $stmt->bind_param('sdssssssiiii', $nombre, $precio, $estado, $tipo, $imagen, $descripcion, $anio, $traccion, $destacado, $mostrarEnInicio, $mostrarEnCatalogo, $id);
    } else {
        $stmt = $conn->prepare('INSERT INTO vehiculos (nombre, precio, estado, tipo, imagen, descripcion, anio, traccion, destacado, mostrar_en_inicio, mostrar_en_catalogo) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $stmt->bind_param('sdssssssiii', $nombre, $precio, $estado, $tipo, $imagen, $descripcion, $anio, $traccion, $destacado, $mostrarEnInicio, $mostrarEnCatalogo);
    }

    $ok = $stmt->execute();
    $stmt->close();

    return $ok;
}

function eliminar_vehiculo(int $id): bool
{
    global $conn;
    $stmt = $conn->prepare('DELETE FROM vehiculos WHERE id = ?');
    $stmt->bind_param('i', $id);
    $ok = $stmt->execute();
    $stmt->close();

    return $ok;
}

function buscar_vehiculo_por_id(int $id): ?array
{
    global $conn;
    asegurar_columnas_vehiculos();

    $stmt = $conn->prepare('SELECT id, nombre, precio, estado, tipo, imagen, descripcion, anio, traccion, destacado, mostrar_en_inicio, mostrar_en_catalogo FROM vehiculos WHERE id = ? LIMIT 1');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $resultado = $stmt->get_result();
    $fila = $resultado ? $resultado->fetch_assoc() : null;
    $stmt->close();

    if (!$fila) {
        return null;
    }

    $fila['precio'] = precio_a_texto((float) $fila['precio']);
    return vehiculos_default_item($fila);
}

function generar_id_unico(array $vehiculos, string $base): string
{
    return $base;
}

function crear_slug_vehiculo(string $nombre): string
{
    return $nombre;
}