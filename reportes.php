<?php
session_start();
include("conexion.php");

if(!isset($_SESSION['usuario'])){
    header("Location: index.php");
    exit();
}

$mensaje = "";

if(isset($_GET['ok'])){
    $mensaje = "✅ Reporte creado correctamente";
}

// ================= CREAR REPORTE =================

if(isset($_POST['crear'])){

    $equipo = intval($_POST['equipo']);
    $tecnico = intval($_POST['tecnico']);
    $tipo = $_POST['tipo'];
    $prioridad = $_POST['prioridad'];
    $descripcion = trim($_POST['descripcion']);

    if($equipo && $tecnico && $descripcion){

        $stmt = $conexion->prepare("
        INSERT INTO reportes
        (equipo_id, tecnico_id, tipo, prioridad, descripcion)
        VALUES (?,?,?,?,?)
        ");

        $stmt->bind_param(
            "iisss",
            $equipo,
            $tecnico,
            $tipo,
            $prioridad,
            $descripcion
        );

        $stmt->execute();

        header("Location: reportes.php?ok=1");
        exit();
    }
}

// ================= KPIS =================

$totalReportes = $conexion->query("
SELECT COUNT(*) total FROM reportes
")->fetch_assoc()['total'] ?? 0;

$criticos = $conexion->query("
SELECT COUNT(*) total FROM reportes
WHERE prioridad='critica'
")->fetch_assoc()['total'] ?? 0;

$preventivos = $conexion->query("
SELECT COUNT(*) total FROM reportes
WHERE tipo='preventivo'
")->fetch_assoc()['total'] ?? 0;

$correctivos = $conexion->query("
SELECT COUNT(*) total FROM reportes
WHERE tipo='correctivo'
")->fetch_assoc()['total'] ?? 0;

?>

<!DOCTYPE html>
<html lang="es">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>REPARAMOVIL | Reportes</title>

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
    background:
    radial-gradient(circle at top left,#0f172a,#020617 60%);
    color:white;
    display:flex;
    overflow-x:hidden;
}

/* ================= SIDEBAR ================= */

.sidebar{
    width:270px;
    height:100vh;
    position:fixed;
    background:rgba(15,23,42,0.92);
    backdrop-filter:blur(20px);
    border-right:1px solid rgba(255,255,255,0.06);
    padding:25px;
}

.logo{
    display:flex;
    align-items:center;
    gap:12px;
    font-size:26px;
    font-weight:bold;
    color:#14f1c6;
    margin-bottom:45px;
}

.logo i{
    font-size:28px;
}

.menu-title{
    color:#64748b;
    font-size:12px;
    margin-bottom:18px;
    letter-spacing:2px;
}

.menu a{
    display:flex;
    align-items:center;
    gap:14px;
    padding:15px 18px;
    margin-bottom:14px;
    border-radius:16px;
    text-decoration:none;
    color:#cbd5e1;
    transition:0.35s;
    font-weight:600;
    border:1px solid transparent;
}

.menu a:hover{
    background:linear-gradient(90deg,#00ffc322,#00ffc311);
    border:1px solid #00ffc344;
    color:#14f1c6;
    transform:translateX(5px);
}

.menu .active{
    background:linear-gradient(90deg,#00ffc344,#00ffc311);
    border:1px solid #00ffc355;
    color:#14f1c6;
    box-shadow:0 0 20px rgba(0,255,195,0.08);
}

/* ================= MAIN ================= */

.main{
    margin-left:270px;
    width:100%;
    padding:30px;
}

/* ================= TOPBAR ================= */

.topbar{
    display:flex;
    justify-content:space-between;
    align-items:center;
    margin-bottom:30px;
}

.topbar-left h1{
    font-size:34px;
    margin-bottom:8px;
}

.topbar-left p{
    color:#94a3b8;
}

.user-box{
    display:flex;
    align-items:center;
    gap:12px;
    background:rgba(17,24,39,0.8);
    border:1px solid #1e293b;
    padding:12px 18px;
    border-radius:18px;
    backdrop-filter:blur(12px);
}

.user-icon{
    width:42px;
    height:42px;
    border-radius:50%;
    background:linear-gradient(135deg,#00ffc3,#00c896);
    display:flex;
    align-items:center;
    justify-content:center;
    color:black;
    font-weight:bold;
}

/* ================= KPIS ================= */

.kpis{
    display:grid;
    grid-template-columns:repeat(auto-fit,minmax(240px,1fr));
    gap:22px;
    margin-bottom:30px;
}

.kpi{
    background:rgba(15,23,42,0.75);
    border:1px solid rgba(255,255,255,0.05);
    border-radius:24px;
    padding:24px;
    position:relative;
    overflow:hidden;
    transition:0.35s;
    backdrop-filter:blur(14px);
}

.kpi::before{
    content:'';
    position:absolute;
    top:-50px;
    right:-50px;
    width:120px;
    height:120px;
    background:rgba(0,255,195,0.08);
    border-radius:50%;
}

.kpi:hover{
    transform:translateY(-6px);
    border:1px solid rgba(0,255,195,0.25);
    box-shadow:0 10px 30px rgba(0,255,195,0.08);
}

.kpi-top{
    display:flex;
    justify-content:space-between;
    align-items:center;
}

.kpi-icon{
    width:58px;
    height:58px;
    border-radius:18px;
    display:flex;
    align-items:center;
    justify-content:center;
    font-size:24px;
}

.icon-blue{
    background:#2563eb22;
    color:#60a5fa;
}

.icon-red{
    background:#ef444422;
    color:#f87171;
}

.icon-green{
    background:#22c55e22;
    color:#4ade80;
}

.icon-orange{
    background:#f9731622;
    color:#fb923c;
}

.kpi h2{
    margin-top:18px;
    font-size:40px;
    color:white;
}

.kpi p{
    margin-top:8px;
    color:#94a3b8;
}

/* ================= GRID ================= */

.grid{
    display:grid;
    grid-template-columns:380px 1fr;
    gap:25px;
}

/* ================= CARD ================= */

.card{
    background:rgba(15,23,42,0.75);
    border:1px solid rgba(255,255,255,0.05);
    backdrop-filter:blur(18px);
    border-radius:28px;
    padding:28px;
    box-shadow:0 10px 40px rgba(0,0,0,0.25);
}

.card-title{
    display:flex;
    align-items:center;
    gap:12px;
    margin-bottom:25px;
}

.card-title i{
    color:#14f1c6;
    font-size:22px;
}

.card-title h3{
    font-size:30px;
}

/* ================= INPUTS ================= */

.input-group{
    margin-bottom:18px;
}

.input-group label{
    display:block;
    margin-bottom:10px;
    color:#cbd5e1;
    font-size:14px;
    font-weight:600;
}

input,
select,
textarea{
    width:100%;
    padding:16px;
    border-radius:18px;
    border:1px solid #1e293b;
    background:#020617;
    color:white;
    outline:none;
    transition:0.3s;
    font-size:15px;
}

textarea{
    min-height:150px;
    resize:none;
}

input:focus,
select:focus,
textarea:focus{
    border:1px solid #00ffc3;
    box-shadow:0 0 0 4px rgba(0,255,195,0.08);
}

/* ================= BUTTON ================= */

button{
    width:100%;
    padding:17px;
    border:none;
    border-radius:18px;
    background:linear-gradient(135deg,#14f1c6,#00c896);
    color:#021018;
    font-size:17px;
    font-weight:700;
    cursor:pointer;
    transition:0.35s;
    margin-top:8px;
}

button:hover{
    transform:translateY(-2px);
    box-shadow:0 12px 25px rgba(0,255,195,0.25);
}

/* ================= ALERT ================= */

.msg{
    background:#00ffc322;
    border:1px solid #00ffc366;
    color:#14f1c6;
    padding:16px;
    border-radius:18px;
    margin-bottom:20px;
    font-weight:600;
}

/* ================= TABLE ================= */

.table-top{
    display:flex;
    justify-content:space-between;
    align-items:center;
    margin-bottom:20px;
    gap:15px;
}

.search{
    width:280px;
    position:relative;
}

.search input{
    padding-left:45px;
}

.search i{
    position:absolute;
    left:16px;
    top:18px;
    color:#64748b;
}

.table-container{
    overflow:auto;
    border-radius:20px;
}

table{
    width:100%;
    border-collapse:collapse;
    overflow:hidden;
}

th{
    background:linear-gradient(90deg,#14f1c6,#00d5b0);
    color:#021018;
    padding:18px;
    font-size:14px;
    text-transform:uppercase;
    letter-spacing:1px;
}

th:first-child{
    border-top-left-radius:16px;
}

th:last-child{
    border-top-right-radius:16px;
}

td{
    padding:18px;
    border-bottom:1px solid rgba(255,255,255,0.05);
    text-align:center;
    color:#e2e8f0;
}

tr{
    transition:0.3s;
}

tr:hover{
    background:rgba(255,255,255,0.03);
}

/* ================= BADGES ================= */

.badge{
    padding:9px 16px;
    border-radius:999px;
    font-size:12px;
    font-weight:700;
    display:inline-block;
    min-width:85px;
}

.baja{
    background:#22c55e22;
    color:#4ade80;
}

.media{
    background:#eab30822;
    color:#facc15;
}

.alta{
    background:#f9731622;
    color:#fb923c;
}

.critica{
    background:#ef444422;
    color:#f87171;
}

/* ================= TYPE BADGE ================= */

.tipo{
    padding:8px 14px;
    border-radius:999px;
    font-size:12px;
    font-weight:bold;
}

.correctivo{
    background:#2563eb22;
    color:#60a5fa;
}

.preventivo{
    background:#9333ea22;
    color:#c084fc;
}

/* ================= PDF ================= */

.pdf-btn{
    width:42px;
    height:42px;
    border-radius:12px;
    display:flex;
    align-items:center;
    justify-content:center;
    margin:auto;
    background:#00ffc311;
    color:#14f1c6;
    text-decoration:none;
    transition:0.3s;
    font-size:18px;
}

.pdf-btn:hover{
    background:#14f1c6;
    color:#021018;
    transform:scale(1.1);
}

/* ================= SCROLL ================= */

::-webkit-scrollbar{
    width:8px;
    height:8px;
}

::-webkit-scrollbar-thumb{
    background:#14f1c6;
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
        gap:20px;
    }

    .search{
        width:100%;
    }
}

</style>

</head>

<body>

<!-- ================= SIDEBAR ================= -->

<div class="sidebar">

    <div class="logo">
        <i class="fa-solid fa-bolt"></i>
        REPARAMOVIL
    </div>

    <div class="menu">

        <div class="menu-title">
            MENÚ PRINCIPAL
        </div>

        <a href="dashboard.php">
            <i class="fa-solid fa-house"></i>
            Dashboard
        </a>

        <a href="equipos.php">
            <i class="fa-solid fa-computer"></i>
            Equipos
        </a>

        <a href="reportes.php" class="active">
            <i class="fa-solid fa-clipboard-list"></i>
            Reportes
        </a>

        <?php if($_SESSION['rol']=='admin'){ ?>

        <a href="usuarios.php">
            <i class="fa-solid fa-users"></i>
            Usuarios
        </a>

        <?php } ?>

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

        <div class="topbar-left">
            <h1>📋 Gestión de Reportes</h1>
            <p>Administra incidencias y mantenimientos del sistema</p>
        </div>

        <div class="user-box">

            <div class="user-icon">
                <?php echo strtoupper(substr($_SESSION['usuario'],0,1)); ?>
            </div>

            <div>
                <strong><?php echo $_SESSION['usuario']; ?></strong>
                <p style="font-size:13px;color:#94a3b8;">
                    <?php echo $_SESSION['rol']; ?>
                </p>
            </div>

        </div>

    </div>

    <!-- KPIS -->

    <div class="kpis">

        <div class="kpi">

            <div class="kpi-top">
                <div>
                    <small>Total Reportes</small>
                    <h2><?php echo $totalReportes; ?></h2>
                </div>

                <div class="kpi-icon icon-blue">
                    <i class="fa-solid fa-file-lines"></i>
                </div>
            </div>

            <p>Todos los reportes registrados</p>

        </div>

        <div class="kpi">

            <div class="kpi-top">
                <div>
                    <small>Críticos</small>
                    <h2><?php echo $criticos; ?></h2>
                </div>

                <div class="kpi-icon icon-red">
                    <i class="fa-solid fa-triangle-exclamation"></i>
                </div>
            </div>

            <p>Reportes de alta prioridad</p>

        </div>

        <div class="kpi">

            <div class="kpi-top">
                <div>
                    <small>Preventivos</small>
                    <h2><?php echo $preventivos; ?></h2>
                </div>

                <div class="kpi-icon icon-green">
                    <i class="fa-solid fa-shield"></i>
                </div>
            </div>

            <p>Mantenimientos preventivos</p>

        </div>

        <div class="kpi">

            <div class="kpi-top">
                <div>
                    <small>Correctivos</small>
                    <h2><?php echo $correctivos; ?></h2>
                </div>

                <div class="kpi-icon icon-orange">
                    <i class="fa-solid fa-screwdriver-wrench"></i>
                </div>
            </div>

            <p>Reparaciones correctivas</p>

        </div>

    </div>

    <!-- GRID -->

    <div class="grid">

        <!-- FORM -->

        <div class="card">

            <div class="card-title">
                <i class="fa-solid fa-square-plus"></i>
                <h3>Nuevo Reporte</h3>
            </div>

            <?php if($mensaje){ ?>

                <div class="msg">
                    <?php echo $mensaje; ?>
                </div>

            <?php } ?>

            <form method="POST">

                <div class="input-group">

                    <label>Seleccionar equipo</label>

                    <select name="equipo" required>

                        <option value="">
                            Seleccione un equipo
                        </option>

                        <?php

                        $equipos = $conexion->query("
                        SELECT id,nombre
                        FROM equipos
                        ");

                        while($e = $equipos->fetch_assoc()){

                            echo "
                            <option value='{$e['id']}'>
                                {$e['nombre']}
                            </option>
                            ";
                        }

                        ?>

                    </select>

                </div>

                <div class="input-group">

                    <label>Asignar técnico</label>

                    <select name="tecnico" required>

                        <option value="">
                            Seleccione un técnico
                        </option>

                        <?php

                        $tecs = $conexion->query("
                        SELECT id,nombre
                        FROM usuarios
                        WHERE rol='tecnico'
                        ");

                        while($t = $tecs->fetch_assoc()){

                            echo "
                            <option value='{$t['id']}'>
                                {$t['nombre']}
                            </option>
                            ";
                        }

                        ?>

                    </select>

                </div>

                <div class="input-group">

                    <label>Tipo de reporte</label>

                    <select name="tipo">

                        <option value="correctivo">
                            Correctivo
                        </option>

                        <option value="preventivo">
                            Preventivo
                        </option>

                    </select>

                </div>

                <div class="input-group">

                    <label>Prioridad</label>

                    <select name="prioridad">

                        <option value="baja">
                            Baja
                        </option>

                        <option value="media">
                            Media
                        </option>

                        <option value="alta">
                            Alta
                        </option>

                        <option value="critica">
                            Crítica
                        </option>

                    </select>

                </div>

                <div class="input-group">

                    <label>Descripción del problema</label>

                    <textarea
                    name="descripcion"
                    placeholder="Describe la falla o problema del equipo..."
                    required></textarea>

                </div>

                <button name="crear">

                    <i class="fa-solid fa-plus"></i>
                    Crear Reporte

                </button>

            </form>

        </div>

        <!-- TABLA -->

        <div class="card">

            <div class="table-top">

                <div class="card-title" style="margin-bottom:0;">
                    <i class="fa-solid fa-clock-rotate-left"></i>
                    <h3>Historial de Reportes</h3>
                </div>

                <div class="search">

                    <i class="fa-solid fa-magnifying-glass"></i>

                    <input type="text"
                    placeholder="Buscar reporte...">

                </div>

            </div>

            <div class="table-container">

            <table>

                <tr>

                    <th>ID</th>
                    <th>Equipo</th>
                    <th>Técnico</th>
                    <th>Tipo</th>
                    <th>Prioridad</th>
                    <th>Fecha</th>
                    <th>PDF</th>

                </tr>

                <?php

                $sql = "
                SELECT reportes.*,
                equipos.nombre AS equipo,
                usuarios.nombre AS tecnico

                FROM reportes

                LEFT JOIN equipos
                ON reportes.equipo_id = equipos.id

                LEFT JOIN usuarios
                ON reportes.tecnico_id = usuarios.id

                ORDER BY reportes.id DESC
                ";

                $res = $conexion->query($sql);

                while($row = $res->fetch_assoc()){

                    echo "

                    <tr>

                        <td>#{$row['id']}</td>

                        <td>{$row['equipo']}</td>

                        <td>{$row['tecnico']}</td>

                        <td>
                            <span class='tipo {$row['tipo']}'>
                                {$row['tipo']}
                            </span>
                        </td>

                        <td>
                            <span class='badge {$row['prioridad']}'>
                                {$row['prioridad']}
                            </span>
                        </td>

                        <td>{$row['fecha']}</td>

                        <td>

                            <a class='pdf-btn'
                            href='exportar_pdf.php?id={$row['id']}'
                            target='_blank'>

                            <i class='fa-solid fa-file-pdf'></i>

                            </a>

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