<?php
include("conexion.php");

header("Content-Type: application/vnd.ms-excel");
header("Content-Disposition: attachment; filename=reportes.xls");

echo "ID\tEquipo\tTecnico\tTipo\tPrioridad\tFecha\n";

$sql = "SELECT reportes.*, equipos.nombre AS equipo, usuarios.nombre AS tecnico
FROM reportes
JOIN equipos ON reportes.equipo_id = equipos.id
JOIN usuarios ON reportes.tecnico_id = usuarios.id";

$res = $conexion->query($sql);

while($row = $res->fetch_assoc()){
    echo "{$row['id']}\t{$row['equipo']}\t{$row['tecnico']}\t{$row['tipo']}\t{$row['prioridad']}\t{$row['fecha']}\n";
}