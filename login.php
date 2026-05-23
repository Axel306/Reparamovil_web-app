<?php
session_start();
include("conexion.php");

if(isset($_POST['login'])){

    $correo = trim($_POST['correo']);
    $password = $_POST['password'];

    $sql = "SELECT * FROM usuarios WHERE correo=?";
    $stmt = $conexion->prepare($sql);

    if(!$stmt){
        die("Error SQL: " . $conexion->error);
    }

    $stmt->bind_param("s", $correo);
    $stmt->execute();
    $result = $stmt->get_result();

    if($result->num_rows > 0){

        $row = $result->fetch_assoc();

        if(password_verify($password, $row['password'])){

            // 🔐 SESIONES IMPORTANTES
            $_SESSION['id'] = $row['id'];       // 🔥 CLAVE PARA TECNICO
            $_SESSION['usuario'] = $row['nombre'];
            $_SESSION['rol'] = $row['rol'];

            // 🔀 REDIRECCIÓN POR ROL
            if($row['rol'] == 'admin'){
                header("Location: dashboard.php");
            } elseif($row['rol'] == 'tecnico'){
                header("Location: tecnico.php");
            } else {
                header("Location: dashboard.php");
            }

            exit();

        } else {
            header("Location: index.php?error=1");
            exit();
        }

    } else {
        header("Location: index.php?error=1");
        exit();
    }
}
?>