<?php
session_start();
include("conexion.php");

if(!isset($_SESSION['usuario']) || $_SESSION['rol'] != 'admin'){
    header("Location: index.php");
    exit();
}

$mensaje = "";

// ================= REGISTRAR USUARIO =================

if(isset($_POST['registrar'])){

    $nombre = trim($_POST['nombre']);
    $correo = trim($_POST['correo']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $rol = $_POST['rol'];
    $num = trim($_POST['num_empleado']);

    // VALIDAR CORREO
    $check = $conexion->prepare("
    SELECT id FROM usuarios
    WHERE correo = ?
    ");

    $check->bind_param("s",$correo);
    $check->execute();
    $resCheck = $check->get_result();

    if($resCheck->num_rows > 0){

        $mensaje = "❌ El correo ya existe";

    }else{

        $stmt = $conexion->prepare("
        INSERT INTO usuarios
        (nombre, correo, password, rol, num_empleado)
        VALUES (?,?,?,?,?)
        ");

        $stmt->bind_param(
            "sssss",
            $nombre,
            $correo,
            $password,
            $rol,
            $num
        );

        if($stmt->execute()){

            header("Location: usuarios.php?ok=1");
            exit();

        }else{

            $mensaje = "❌ Error al crear usuario";

        }
    }
}

// ================= ELIMINAR =================

if(isset($_GET['eliminar'])){

    $id = intval($_GET['eliminar']);

    if($id != $_SESSION['id']){

        $stmt = $conexion->prepare("
        DELETE FROM usuarios
        WHERE id = ?
        ");

        $stmt->bind_param("i",$id);
        $stmt->execute();
    }

    header("Location: usuarios.php?del=1");
    exit();
}

// ================= MENSAJES =================

if(isset($_GET['ok'])){
    $mensaje = "✅ Usuario creado correctamente";
}

if(isset($_GET['del'])){
    $mensaje = "🗑️ Usuario eliminado";
}

// ================= KPIS =================

$totalUsuarios = $conexion->query("
SELECT COUNT(*) total
FROM usuarios
")->fetch_assoc()['total'] ?? 0;

$totalAdmins = $conexion->query("
SELECT COUNT(*) total
FROM usuarios
WHERE rol='admin'
")->fetch_assoc()['total'] ?? 0;

$totalTecnicos = $conexion->query("
SELECT COUNT(*) total
FROM usuarios
WHERE rol='tecnico'
")->fetch_assoc()['total'] ?? 0;

?>

<!DOCTYPE html>
<html lang="es">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>REPARAMOVIL | Usuarios</title>

<link rel="stylesheet"
href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"/>

<style>

*{
    margin:0;
    padding:0;
    box-sizing:border-box;
    font-family:'Segoe UI';
}

body{
    background:#020617;
    color:white;
    display:flex;
}

/* ================= SIDEBAR ================= */

.sidebar{
    width:270px;
    height:100vh;
    position:fixed;
    top:0;
    left:0;
    background:linear-gradient(180deg,#020617,#0f172a);
    border-right:1px solid #1e293b;
    padding:25px;
}

.logo{
    font-size:28px;
    font-weight:bold;
    color:#00ffc3;
    margin-bottom:40px;
}

.menu-title{
    color:#64748b;
    font-size:12px;
    letter-spacing:2px;
    margin-bottom:18px;
}

.menu a{
    display:flex;
    align-items:center;
    gap:12px;
    padding:15px;
    margin-bottom:12px;
    border-radius:16px;
    text-decoration:none;
    color:#cbd5e1;
    transition:0.3s;
    font-weight:600;
}

.menu a:hover{
    background:#00ffc320;
    color:#00ffc3;
    transform:translateX(5px);
}

/* ================= MAIN ================= */

.main{
    margin-left:270px;
    width:100%;
    padding:35px;
}

/* ================= TOPBAR ================= */

.topbar{
    display:flex;
    justify-content:space-between;
    align-items:center;
    margin-bottom:35px;
}

.topbar h1{
    font-size:38px;
    font-weight:700;
}

.user{
    background:#0f172a;
    border:1px solid #1e293b;
    padding:14px 20px;
    border-radius:16px;
    color:#cbd5e1;
}

/* ================= KPIS ================= */

.kpis{
    display:grid;
    grid-template-columns:repeat(auto-fit,minmax(240px,1fr));
    gap:20px;
    margin-bottom:30px;
}

.kpi{
    background:linear-gradient(145deg,#0f172a,#111827);
    border:1px solid #1e293b;
    border-radius:24px;
    padding:25px;
    transition:0.3s;
    position:relative;
    overflow:hidden;
}

.kpi::before{
    content:'';
    position:absolute;
    width:120px;
    height:120px;
    background:#00ffc310;
    border-radius:50%;
    top:-40px;
    right:-40px;
}

.kpi:hover{
    transform:translateY(-6px);
    border-color:#00ffc3;
}

.kpi-top{
    display:flex;
    justify-content:space-between;
    align-items:center;
}

.kpi-top i{
    font-size:28px;
    color:#00ffc3;
}

.kpi h2{
    margin-top:18px;
    font-size:42px;
    color:#00ffc3;
}

.kpi p{
    margin-top:6px;
    color:#94a3b8;
}

/* ================= GRID ================= */

.grid{
    display:grid;
    grid-template-columns:360px 1fr;
    gap:25px;
}

/* ================= CARDS ================= */

.card{
    background:linear-gradient(145deg,#0f172a,#111827);
    border:1px solid #1e293b;
    border-radius:24px;
    padding:28px;
    box-shadow:0 0 30px rgba(0,0,0,0.25);
}

.card h3{
    font-size:26px;
    margin-bottom:22px;
}

/* ================= FORM ================= */

.input-group{
    margin-bottom:18px;
}

.label{
    display:block;
    margin-bottom:8px;
    color:#94a3b8;
    font-size:14px;
}

input,
select{
    width:100%;
    padding:16px;
    border-radius:16px;
    border:1px solid #1e293b;
    background:#020617;
    color:white;
    outline:none;
    transition:0.3s;
    font-size:15px;
}

input:focus,
select:focus{
    border-color:#00ffc3;
    box-shadow:0 0 15px rgba(0,255,195,0.15);
}

/* ================= BUTTON ================= */

button{
    width:100%;
    padding:16px;
    border:none;
    border-radius:18px;
    background:linear-gradient(135deg,#00ffc3,#00c896);
    color:black;
    font-size:16px;
    font-weight:bold;
    cursor:pointer;
    transition:0.3s;
    margin-top:10px;
}

button:hover{
    transform:translateY(-3px);
    box-shadow:0 10px 25px rgba(0,255,195,0.2);
}

/* ================= ALERT ================= */

.msg{
    background:#00ffc320;
    border:1px solid #00ffc3;
    color:#00ffc3;
    padding:14px;
    border-radius:14px;
    margin-bottom:20px;
}

/* ================= TABLE ================= */

.table-container{
    overflow:auto;
    border-radius:18px;
}

table{
    width:100%;
    border-collapse:collapse;
    min-width:800px;
}

th{
    background:#00ffc3;
    color:black;
    padding:18px;
    font-size:14px;
    text-transform:uppercase;
    letter-spacing:1px;
}

td{
    padding:18px;
    border-bottom:1px solid #1e293b;
    text-align:center;
    color:#e2e8f0;
}

tr{
    transition:0.3s;
}

tr:hover{
    background:#172033;
}

/* ================= BADGES ================= */

.badge{
    padding:10px 16px;
    border-radius:30px;
    font-size:12px;
    font-weight:bold;
    display:inline-block;
    text-transform:uppercase;
    letter-spacing:1px;
}

.admin{
    background:#6366f133;
    color:#818cf8;
}

.tecnico{
    background:#22c55e33;
    color:#22c55e;
}

/* ================= DELETE BUTTON ================= */

.delete-btn{
    width:42px;
    height:42px;
    border-radius:14px;
    display:flex;
    align-items:center;
    justify-content:center;
    margin:auto;
    text-decoration:none;
    background:#ef444420;
    color:#ef4444;
    transition:0.3s;
}

.delete-btn:hover{
    background:#ef4444;
    color:white;
    transform:scale(1.08);
}

/* ================= SCROLL ================= */

::-webkit-scrollbar{
    width:8px;
    height:8px;
}

::-webkit-scrollbar-thumb{
    background:#00ffc3;
    border-radius:20px;
}

::-webkit-scrollbar-track{
    background:#020617;
}

/* ================= RESPONSIVE ================= */

@media(max-width:1100px){

    .grid{
        grid-template-columns:1fr;
    }
}

@media(max-width:900px){

    .sidebar{
        display:none;
    }

    .main{
        margin-left:0;
        padding:20px;
    }

    .topbar{
        flex-direction:column;
        align-items:flex-start;
        gap:15px;
    }

    .topbar h1{
        font-size:30px;
    }
}

</style>

</head>

<body>

<!-- ================= SIDEBAR ================= -->

<div class="sidebar">

    <div class="logo">
        ⚡ REPARAMOVIL
    </div>

    <div class="menu">

        <div class="menu-title">
            MENÚ PRINCIPAL
        </div>

        <a href="dashboard.php">
            <i class="fa-solid fa-chart-line"></i>
            Iniio
        </a>

        <a href="equipos.php">
            <i class="fa-solid fa-computer"></i>
            Equipos
        </a>

        <a href="reportes.php">
            <i class="fa-solid fa-file-lines"></i>
            Reportes
        </a>

        <a href="usuarios.php" style="background:#00ffc320;color:#00ffc3;">
            <i class="fa-solid fa-users"></i>
            Usuarios
        </a>

        <a href="logout.php">
            <i class="fa-solid fa-right-from-bracket"></i>
            Salir
        </a>

    </div>

</div>

<!-- ================= MAIN ================= -->

<div class="main">

    <!-- TOPBAR -->

    <div class="topbar">

        <div>
            <h1>👤 Gestión de Usuarios</h1>
        </div>

        <div class="user">
            👑 <?php echo $_SESSION['usuario']; ?>
        </div>

    </div>

    <!-- KPIS -->

    <div class="kpis">

        <div class="kpi">

            <div class="kpi-top">
                <h3>Usuarios</h3>
                <i class="fa-solid fa-users"></i>
            </div>

            <h2><?php echo $totalUsuarios; ?></h2>

            <p>Total registrados</p>

        </div>

        <div class="kpi">

            <div class="kpi-top">
                <h3>Admins</h3>
                <i class="fa-solid fa-user-shield"></i>
            </div>

            <h2><?php echo $totalAdmins; ?></h2>

            <p>Administradores</p>

        </div>

        <div class="kpi">

            <div class="kpi-top">
                <h3>Técnicos</h3>
                <i class="fa-solid fa-screwdriver-wrench"></i>
            </div>

            <h2><?php echo $totalTecnicos; ?></h2>

            <p>Usuarios técnicos</p>

        </div>

    </div>

    <!-- GRID -->

    <div class="grid">

        <!-- FORM -->

        <div class="card">

            <h3>➕ Crear Usuario</h3>

            <?php if($mensaje){ ?>

                <div class="msg">
                    <?php echo $mensaje; ?>
                </div>

            <?php } ?>

            <form method="POST">

                <div class="input-group">
                    <label class="label">Nombre completo</label>

                    <input
                    type="text"
                    name="nombre"
                    placeholder="Ejemplo: Axel Nuñez"
                    required>
                </div>

                <div class="input-group">
                    <label class="label">Correo electrónico</label>

                    <input
                    type="email"
                    name="correo"
                    placeholder="correo@empresa.com"
                    required>
                </div>

                <div class="input-group">
                    <label class="label">Número de empleado</label>

                    <input
                    type="text"
                    name="num_empleado"
                    placeholder="Ejemplo: 10234"
                    required>
                </div>

                <div class="input-group">
                    <label class="label">Contraseña</label>

                    <input
                    type="password"
                    name="password"
                    placeholder="********"
                    required>
                </div>

                <div class="input-group">
                    <label class="label">Rol</label>

                    <select name="rol">

                        <option value="tecnico">
                            Técnico
                        </option>

                        <option value="admin">
                            Administrador
                        </option>

                    </select>
                </div>

                <button name="registrar">

                    <i class="fa-solid fa-user-plus"></i>
                    Crear Usuario

                </button>

            </form>

        </div>

        <!-- TABLA -->

        <div class="card">

            <h3>📋 Usuarios Registrados</h3>

            <div class="table-container">

            <table>

                <tr>

                    <th>ID</th>
                    <th>Nombre</th>
                    <th>Correo</th>
                    <th>No. Empleado</th>
                    <th>Rol</th>
                    <th>Eliminar</th>

                </tr>

                <?php

                $res = $conexion->query("
                SELECT *
                FROM usuarios
                ORDER BY id DESC
                ");

                while($row = $res->fetch_assoc()){

                    echo "

                    <tr>

                        <td>{$row['id']}</td>

                        <td>{$row['nombre']}</td>

                        <td>{$row['correo']}</td>

                        <td>{$row['num_empleado']}</td>

                        <td>

                            <span class='badge {$row['rol']}'>

                                {$row['rol']}

                            </span>

                        </td>

                        <td>";

                        if($row['id'] != $_SESSION['id']){

                            echo "

                            <a class='delete-btn'
                            href='?eliminar={$row['id']}'
                            onclick=\"return confirm('¿Eliminar usuario?')\">

                            <i class='fa-solid fa-trash'></i>

                            </a>

                            ";

                        }else{

                            echo "<span style='color:#64748b;'>Actual</span>";
                        }

                        echo "

                        </td>

                    </tr>

                    ";
                }

                ?>

            </table>

            </div>

        </div>

    </div>

</div>

</body>
</html>