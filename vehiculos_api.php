<?php
require_once __DIR__ . '/includes/vehiculos_data.php';

header('Content-Type: application/json; charset=UTF-8');
echo json_encode(cargar_vehiculos(), JSON_UNESCAPED_SLASHES);