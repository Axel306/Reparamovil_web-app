<?php

header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");

include("../conexion.php");

$correo = $_POST['correo'];
$password = $_POST['password'];

$stmt = $conexion->prepare("
SELECT * FROM usuarios
WHERE correo = ?
");

$stmt->bind_param("s",$correo);
$stmt->execute();

$resultado = $stmt->get_result();

if($row = $resultado->fetch_assoc()){

    if(password_verify($password, $row['password'])){

        echo json_encode([
            "success" => true,
            "id" => $row['id'],
            "nombre" => $row['nombre'],
            "rol" => $row['rol']
        ]);

    }else{

        echo json_encode([
            "success" => false,
            "message" => "Contraseña incorrecta"
        ]);
    }

}else{

    echo json_encode([
        "success" => false,
        "message" => "Usuario no encontrado"
    ]);
}
?>