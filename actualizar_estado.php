<?php
include("conexion.php");

$id = intval($_POST['id']);
$estado = $_POST['estado'];

$stmt = $conexion->prepare("UPDATE reportes SET estado=? WHERE id=?");
$stmt->bind_param("si", $estado, $id);
$stmt->execute();

header("Location: tecnico.php");
?>