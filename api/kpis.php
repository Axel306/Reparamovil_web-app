<?php

header('Content-Type: application/json');

include("../conexion.php");

$pendientes = $conexion->query("
SELECT COUNT(*) total
FROM reportes
WHERE estado='pendiente'
")->fetch_assoc()['total'];

$proceso = $conexion->query("
SELECT COUNT(*) total
FROM reportes
WHERE estado='en proceso'
")->fetch_assoc()['total'];

$terminados = $conexion->query("
SELECT COUNT(*) total
FROM reportes
WHERE estado='terminado'
")->fetch_assoc()['total'];

echo json_encode([
    "success" => true,
    "pendientes" => $pendientes,
    "proceso" => $proceso,
    "terminados" => $terminados
]);