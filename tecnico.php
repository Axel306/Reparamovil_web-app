<?php
session_start();
include("conexion.php");

if(!isset($_SESSION['usuario']) || $_SESSION['rol'] != 'tecnico'){
    header("Location: dashboard.php");
    exit();
}

$idTecnico = $_SESSION['id'];
$mensaje = "";

/* =========================================
   ASIGNAR REPORTE
========================================= */

if(isset($_GET['asignarme'])){

    $idReporte = intval($_GET['asignarme']);

    $stmt = $conexion->prepare("
    UPDATE reportes
    SET tecnico_id = ?
    WHERE id = ?
    ");

    $stmt->bind_param("ii",$idTecnico,$idReporte);
    $stmt->execute();

    header("Location: tecnico.php?ok=1");
    exit();
}

/* =========================================
   CAMBIAR ESTADO
========================================= */

if(isset($_POST['guardar_estado'])){

    $idReporte = intval($_POST['id_reporte']);
    $estado = $_POST['estado'];

    $stmt = $conexion->prepare("
    UPDATE reportes
    SET estado = ?
    WHERE id = ?
    ");

    $stmt->bind_param("si",$estado,$idReporte);
    $stmt->execute();

    header("Location: tecnico.php?estadook=1");
    exit();
}

/* =========================================
   MENSAJES
========================================= */

if(isset($_GET['ok'])){
    $mensaje = "✅ Reporte asignado correctamente";
}

if(isset($_GET['estadook'])){
    $mensaje = "✅ Estado actualizado";
}

/* =========================================
   FILTROS
========================================= */

$filtro = isset($_GET['filtro']) ? $_GET['filtro'] : "";
$vista = isset($_GET['vista']) ? $_GET['vista'] : "todos";

/* =========================================
   KPIS
========================================= */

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

$misReportes = $conexion->query("
SELECT COUNT(*) total
FROM reportes
WHERE tecnico_id = $idTecnico
")->fetch_assoc()['total'];

/* =========================================
   QUERY REPORTES
========================================= */

$where = [];

if($vista == "mios"){
    $where[] = "r.tecnico_id = $idTecnico";
}

if($filtro != ""){
    $filtroSeguro = $conexion->real_escape_string($filtro);
    $where[] = "r.estado = '$filtroSeguro'";
}

$whereSQL = "";

if(count($where) > 0){
    $whereSQL = "WHERE " . implode(" AND ", $where);
}

$sql = "
SELECT
r.*,
e.nombre AS equipo,
u.nombre AS tecnico

FROM reportes r

LEFT JOIN equipos e
ON r.equipo_id = e.id

LEFT JOIN usuarios u
ON r.tecnico_id = u.id

$whereSQL

ORDER BY r.id DESC
";

$reportes = $conexion->query($sql);
?>

<!DOCTYPE html>
<html lang="es">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Panel Técnico</title>

<link rel="stylesheet"
href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"/>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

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
}

/* NAVBAR */

.navbar{
    width:100%;
    background:#020617;
    border-bottom:1px solid #1e293b;
    padding:20px 35px;
    display:flex;
    justify-content:space-between;
    align-items:center;
    position:sticky;
    top:0;
    z-index:100;
}

.logo{
    font-size:30px;
    font-weight:bold;
    color:#00ffc3;
}

.nav-right{
    display:flex;
    align-items:center;
    gap:15px;
}

.user{
    background:#111827;
    padding:12px 18px;
    border-radius:14px;
    border:1px solid #1e293b;
}

.logout{
    background:#ef4444;
    color:white;
    text-decoration:none;
    padding:12px 18px;
    border-radius:12px;
    font-weight:bold;
    transition:.3s;
}

.logout:hover{
    background:#dc2626;
}

/* MAIN */

.main{
    padding:30px;
}

/* MENSAJE */

.msg{
    background:#00ffc322;
    border:1px solid #00ffc3;
    color:#00ffc3;
    padding:14px;
    border-radius:14px;
    margin-bottom:25px;
    font-weight:bold;
}

/* KPIS */

.kpis{
    display:grid;
    grid-template-columns:repeat(auto-fit,minmax(240px,1fr));
    gap:20px;
    margin-bottom:30px;
}

.kpi{
    background:linear-gradient(145deg,#0f172a,#111827);
    border-radius:22px;
    padding:28px;
    border:1px solid #1e293b;
    transition:.3s;
}

.kpi:hover{
    transform:translateY(-5px);
}

.kpi-top{
    display:flex;
    justify-content:space-between;
    align-items:center;
}

.kpi i{
    font-size:30px;
    color:#00ffc3;
}

.kpi h2{
    margin-top:15px;
    font-size:50px;
    color:#00ffc3;
}

.kpi p{
    margin-top:5px;
    color:#94a3b8;
}

/* GRID */

.grid{
    display:grid;
    grid-template-columns:320px 1fr;
    gap:25px;
    margin-bottom:30px;
}

/* CARD */

.card{
    background:linear-gradient(145deg,#0f172a,#111827);
    border-radius:24px;
    padding:25px;
    border:1px solid #1e293b;
}

/* GRAFICA */

.chartBox{
    width:100%;
    max-width:260px;
    margin:auto;
}

/* FILTROS */

.filters{
    display:flex;
    flex-wrap:wrap;
    gap:12px;
}

.filters a{
    padding:12px 18px;
    border-radius:14px;
    background:#111827;
    color:white;
    text-decoration:none;
    border:1px solid #1e293b;
    transition:.3s;
    font-weight:600;
}

.filters a:hover{
    background:#00ffc322;
    color:#00ffc3;
}

/* TABLA */

.table-card{
    background:linear-gradient(145deg,#0f172a,#111827);
    border-radius:24px;
    padding:25px;
    border:1px solid #1e293b;
}

.table-title{
    margin-bottom:25px;
    font-size:30px;
}

.table-container{
    overflow:auto;
}

table{
    width:100%;
    border-collapse:collapse;
    min-width:1200px;
}

th{
    background:#00ffc3;
    color:black;
    padding:18px;
    font-size:14px;
}

td{
    padding:18px;
    border-bottom:1px solid #1e293b;
    text-align:center;
}

tr:hover{
    background:#172033;
}

/* BADGES */

.badge{
    padding:8px 16px;
    border-radius:30px;
    font-size:12px;
    font-weight:bold;
}

.baja{
    background:#22c55e22;
    color:#22c55e;
}

.media{
    background:#eab30822;
    color:#eab308;
}

.alta{
    background:#f9731622;
    color:#f97316;
}

.critica{
    background:#ef444422;
    color:#ef4444;
}

/* ESTADOS */

.estado{
    padding:8px 16px;
    border-radius:30px;
    font-size:12px;
    font-weight:bold;
}

.pendiente{
    background:#38bdf822;
    color:#38bdf8;
}

.enproceso{
    background:#f59e0b22;
    color:#f59e0b;
}

.terminado{
    background:#22c55e22;
    color:#22c55e;
}

/* BOTONES */

.btn{
    padding:10px 14px;
    border:none;
    border-radius:12px;
    font-weight:bold;
    cursor:pointer;
    transition:.3s;
}

.btn-assign{
    background:#00ffc3;
    color:black;
    text-decoration:none;
}

.btn-assign:hover{
    transform:scale(1.05);
}

.btn-save{
    background:#6366f1;
    color:white;
}

.btn-save:hover{
    background:#4f46e5;
}

/* SELECT */

select{
    background:#020617;
    color:white;
    border:1px solid #1e293b;
    padding:10px;
    border-radius:12px;
    outline:none;
}

/* VER */

.view-link{
    color:#00ffc3;
    text-decoration:none;
    font-weight:bold;
}

/* RESPONSIVE */

@media(max-width:1000px){

    .navbar{
        flex-direction:column;
        gap:15px;
    }

    .main{
        padding:20px;
    }

    .grid{
        grid-template-columns:1fr;
    }
}

</style>

</head>

<body>

<!-- NAVBAR -->

<div class="navbar">

    <div class="logo">
        ⚡ Panel Técnico
    </div>

    <div class="nav-right">

        <div class="user">
            👨‍🔧 <?php echo $_SESSION['usuario']; ?>
        </div>

        <a href="logout.php" class="logout">
            Salir
        </a>

    </div>

</div>

<!-- MAIN -->

<div class="main">

    <?php if($mensaje){ ?>

        <div class="msg">
            <?php echo $mensaje; ?>
        </div>

    <?php } ?>

    <!-- KPIS -->

    <div class="kpis">

        <div class="kpi">

            <div class="kpi-top">
                <h3>Pendientes</h3>
                <i class="fa-solid fa-clock"></i>
            </div>

            <h2><?php echo $pendientes; ?></h2>

            <p>Reportes pendientes</p>

        </div>

        <div class="kpi">

            <div class="kpi-top">
                <h3>En proceso</h3>
                <i class="fa-solid fa-screwdriver-wrench"></i>
            </div>

            <h2><?php echo $proceso; ?></h2>

            <p>Reparaciones activas</p>

        </div>

        <div class="kpi">

            <div class="kpi-top">
                <h3>Terminados</h3>
                <i class="fa-solid fa-circle-check"></i>
            </div>

            <h2><?php echo $terminados; ?></h2>

            <p>Trabajos finalizados</p>

        </div>

        <div class="kpi">

            <div class="kpi-top">
                <h3>Mis reportes</h3>
                <i class="fa-solid fa-user"></i>
            </div>

            <h2><?php echo $misReportes; ?></h2>

            <p>Asignados a mí</p>

        </div>

    </div>

    <!-- GRID -->

    <div class="grid">

        <!-- GRAFICA -->

        <div class="card">

            <h2 style="margin-bottom:20px;">
                📊 Estadísticas
            </h2>

            <div class="chartBox">
                <canvas id="grafica"></canvas>
            </div>

        </div>

        <!-- FILTROS -->

        <div class="card">

            <h2 style="margin-bottom:20px;">
                🔎 Filtros rápidos
            </h2>

            <div class="filters">

                <a href="tecnico.php">
                    Todos
                </a>

                <a href="tecnico.php?vista=mios">
                    Mis reportes
                </a>

                <a href="tecnico.php?filtro=pendiente">
                    Pendientes
                </a>

                <a href="tecnico.php?filtro=en proceso">
                    En proceso
                </a>

                <a href="tecnico.php?filtro=terminado">
                    Terminados
                </a>

                <a href="tecnico.php?vista=mios&filtro=pendiente">
                    Mis pendientes
                </a>

            </div>

        </div>

    </div>

    <!-- TABLA -->

    <div class="table-card">

        <h2 class="table-title">
            📋 Gestión de Reportes
        </h2>

        <div class="table-container">

            <table>

                <tr>

                    <th>ID</th>
                    <th>Equipo</th>
                    <th>Tipo</th>
                    <th>Prioridad</th>
                    <th>Estado</th>
                    <th>Técnico</th>
                    <th>Fecha</th>
                    <th>Acciones</th>

                </tr>

                <?php while($r = $reportes->fetch_assoc()){ ?>

                <tr>

                    <td>#<?php echo $r['id']; ?></td>

                    <td><?php echo $r['equipo']; ?></td>

                    <td><?php echo $r['tipo']; ?></td>

                    <td>
                        <span class="badge <?php echo $r['prioridad']; ?>">
                            <?php echo $r['prioridad']; ?>
                        </span>
                    </td>

                    <td>

                        <?php
                        $claseEstado = "pendiente";

                        if($r['estado'] == 'en proceso'){
                            $claseEstado = "enproceso";
                        }

                        if($r['estado'] == 'terminado'){
                            $claseEstado = "terminado";
                        }
                        ?>

                        <span class="estado <?php echo $claseEstado; ?>">
                            <?php echo $r['estado']; ?>
                        </span>

                    </td>

                    <td>

                        <?php
                        if($r['tecnico']){
                            echo "👨‍🔧 ".$r['tecnico'];
                        }else{
                            echo "<span style='color:#f87171;'>Sin asignar</span>";
                        }
                        ?>

                    </td>

                    <td><?php echo $r['fecha']; ?></td>

                    <td>

                        <div style="display:flex;gap:10px;justify-content:center;flex-wrap:wrap;">

                            <a class="btn btn-assign"
                            href="?asignarme=<?php echo $r['id']; ?>">

                                Asignarme

                            </a>

                            <form method="POST" style="display:flex;gap:8px;">

                                <input
                                type="hidden"
                                name="id_reporte"
                                value="<?php echo $r['id']; ?>">

                                <select name="estado">

                                    <option value="pendiente"
                                    <?php if($r['estado']=='pendiente') echo 'selected'; ?>>
                                        Pendiente
                                    </option>

                                    <option value="en proceso"
                                    <?php if($r['estado']=='en proceso') echo 'selected'; ?>>
                                        En proceso
                                    </option>

                                    <option value="terminado"
                                    <?php if($r['estado']=='terminado') echo 'selected'; ?>>
                                        Terminado
                                    </option>

                                </select>

                                <button
                                class="btn btn-save"
                                name="guardar_estado">

                                    Guardar

                                </button>

                            </form>

                            <a class="view-link"
                            href="detalle_reporte.php?id=<?php echo $r['id']; ?>">

                                Ver

                            </a>

                        </div>

                    </td>

                </tr>

                <?php } ?>

            </table>

        </div>

    </div>

</div>

<script>

new Chart(document.getElementById('grafica'), {

    type:'doughnut',

    data:{
        labels:[
            'Pendientes',
            'En proceso',
            'Terminados'
        ],

        datasets:[{
            data:[
                <?php echo $pendientes; ?>,
                <?php echo $proceso; ?>,
                <?php echo $terminados; ?>
            ],
            borderWidth:2
        }]
    }
});

</script>

</body>
</html>