<?php
include("conexion.php");

$id = intval($_GET['id']);

$data = $conexion->query("
SELECT r.*, e.nombre equipo, u.nombre tecnico
FROM reportes r
LEFT JOIN equipos e ON r.equipo_id = e.id
LEFT JOIN usuarios u ON r.tecnico_id = u.id
WHERE r.id = $id
")->fetch_assoc();
?>

<!DOCTYPE html>
<html>
<head>
<title>Detalle</title>
<style>
body{
    background:#020617;
    color:white;
    font-family:'Segoe UI';
    padding:30px;
}
.card{
    background:#0f172a;
    padding:25px;
    border-radius:12px;
}
</style>
</head>
<body>

<div class="card">
<h2>📄 Detalle del Reporte</h2>

<p><b>Equipo:</b> <?php echo $data['equipo']; ?></p>
<p><b>Técnico:</b> <?php echo $data['tecnico']; ?></p>
<p><b>Tipo:</b> <?php echo $data['tipo']; ?></p>
<p><b>Prioridad:</b> <?php echo $data['prioridad']; ?></p>
<p><b>Estado:</b> <?php echo $data['estado']; ?></p>
<p><b>Fecha:</b> <?php echo $data['fecha']; ?></p>

<hr>

<p><b>Descripción:</b></p>
<p><?php echo $data['descripcion']; ?></p>

</div>

</body>
</html>