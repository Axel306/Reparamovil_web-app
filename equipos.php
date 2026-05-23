<?php
session_start();
include("conexion.php");

if(!isset($_SESSION['usuario'])){
    header("Location: index.php");
    exit();
}



$mensaje = "";

if(isset($_GET['ok'])) $mensaje = "✅ Equipo registrado correctamente";
if(isset($_GET['del'])) $mensaje = "🗑️ Equipo eliminado correctamente";



if(isset($_POST['registrar'])){

    $nombre = $_POST['nombre'];
    $serie = $_POST['serie'];
    $ubicacion = $_POST['ubicacion'];
    $responsable = $_POST['responsable'];

    $stmt = $conexion->prepare("
    INSERT INTO equipos(nombre, numero_serie, ubicacion, responsable, estado)
    VALUES(?,?,?,?, 'operativo')
    ");

    $stmt->bind_param("sssi",$nombre,$serie,$ubicacion,$responsable);

    if($stmt->execute()){
        header("Location: equipos.php?ok=1");
        exit();
    }
}



if(isset($_GET['eliminar'])){

    $id = intval($_GET['eliminar']);

    $stmt = $conexion->prepare("DELETE FROM equipos WHERE id=?");
    $stmt->bind_param("i",$id);
    $stmt->execute();

    header("Location: equipos.php?del=1");
    exit();
}



$totalEquipos = $conexion->query("SELECT COUNT(*) total FROM equipos")->fetch_assoc()['total'];

$operativos = $conexion->query("SELECT COUNT(*) total FROM equipos WHERE estado='operativo'")->fetch_assoc()['total'];

$mantenimiento = $conexion->query("SELECT COUNT(*) total FROM equipos WHERE estado='mantenimiento'")->fetch_assoc()['total'];

$falla = $conexion->query("SELECT COUNT(*) total FROM equipos WHERE estado='falla'")->fetch_assoc()['total'];

$tecnicos = $conexion->query("SELECT COUNT(*) total FROM usuarios WHERE rol='tecnico'")->fetch_assoc()['total'];

//  GRAFICAS 

$graf = $conexion->query("
SELECT estado, COUNT(*) total
FROM equipos
GROUP BY estado
");

$labels = [];
$data = [];

while($g = $graf->fetch_assoc()){

    $labels[] = $g['estado'];
    $data[] = $g['total'];
}

?>

<!DOCTYPE html>
<html lang="es">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Gestión de Equipos</title>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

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
    background:#0f172a;
    color:white;
}

/*  NAVBAR */

.navbar{
    width:100%;
    height:75px;
    background:#020617;
    display:flex;
    align-items:center;
    justify-content:space-between;
    padding:0 30px;
    border-bottom:1px solid #1e293b;
    position:sticky;
    top:0;
    z-index:100;
}

.logo{
    display:flex;
    align-items:center;
    gap:12px;
    font-size:28px;
    font-weight:bold;
    color:#00ffc3;
}

.menu{
    display:flex;
    gap:20px;
}

.menu a{
    text-decoration:none;
    color:#cbd5e1;
    padding:10px 18px;
    border-radius:12px;
    transition:0.3s;
    font-weight:600;
}

.menu a:hover{
    background:#00ffc3;
    color:black;
}

/* ================= MAIN ================= */

.main{
    padding:30px;
}

/* ================= KPIS ================= */

.kpis{
    display:grid;
    grid-template-columns:repeat(auto-fit,minmax(220px,1fr));
    gap:20px;
    margin-bottom:30px;
}

.kpi{
    background:linear-gradient(145deg,#111827,#1e293b);
    border-radius:20px;
    padding:25px;
    border:1px solid #1e293b;
    transition:0.3s;
    box-shadow:0 0 20px rgba(0,255,195,0.05);
}

.kpi:hover{
    transform:translateY(-5px);
}

.kpi i{
    font-size:28px;
    color:#00ffc3;
}

.kpi p{
    margin-top:10px;
    color:#94a3b8;
}

.kpi h2{
    margin-top:10px;
    font-size:38px;
    color:#fff;
}

/* ================= GRID ================= */

.grid{
    display:grid;
    grid-template-columns:350px 1fr;
    gap:25px;
}

.card{
    background:linear-gradient(145deg,#111827,#0f172a);
    border-radius:20px;
    padding:25px;
    border:1px solid #1e293b;
    box-shadow:0 0 25px rgba(0,0,0,0.3);
}

/* ================= TITULOS ================= */

.card h3{
    font-size:26px;
    margin-bottom:25px;
}

/* ================= FORM ================= */

input,
select{
    width:100%;
    padding:15px;
    margin-bottom:15px;
    border-radius:14px;
    border:1px solid #1e293b;
    background:#020617;
    color:white;
    outline:none;
    font-size:15px;
}

input:focus,
select:focus{
    border:1px solid #00ffc3;
    box-shadow:0 0 10px rgba(0,255,195,0.3);
}

button{
    width:100%;
    padding:16px;
    border:none;
    border-radius:14px;
    background:linear-gradient(135deg,#00ffc3,#00c896);
    color:black;
    font-size:17px;
    font-weight:bold;
    cursor:pointer;
    transition:0.3s;
}

button:hover{
    transform:scale(1.03);
}

/* ================= ALERTA ================= */

.msg{
    background:#00ffc322;
    border:1px solid #00ffc3;
    padding:15px;
    border-radius:14px;
    margin-bottom:20px;
    color:#00ffc3;
}

/* ================= TABLA ================= */

.table-container{
    overflow:auto;
    border-radius:15px;
}

table{
    width:100%;
    border-collapse:collapse;
    min-width:900px;
}

th{
    background:linear-gradient(135deg,#00ffc3,#00d9ff);
    color:black;
    padding:16px;
    font-size:15px;
}

td{
    padding:18px;
    text-align:center;
    border-bottom:1px solid #1e293b;
}

tr{
    transition:0.3s;
}

tr:hover{
    background:rgba(255,255,255,0.03);
}

/* ================= BADGES ================= */

.badge{
    padding:8px 15px;
    border-radius:30px;
    font-size:12px;
    font-weight:bold;
}

.operativo{
    background:#22c55e33;
    color:#22c55e;
}

.mantenimiento{
    background:#f59e0b33;
    color:#f59e0b;
}

.falla{
    background:#ef444433;
    color:#ef4444;
}

/* ================= DELETE ================= */

.delete{
    color:#ef4444;
    font-size:20px;
    transition:0.3s;
}

.delete:hover{
    color:#ff0000;
}

/* ================= GRAFICAS ================= */

.charts-grid{
    display:grid;
    grid-template-columns:1fr 1fr;
    gap:25px;
    margin-top:35px;
}

.chart-card{
    background:linear-gradient(145deg,#0f172a,#111827);
    border-radius:20px;
    padding:25px;
    border:1px solid #1e293b;
}

.chart-title{
    font-size:22px;
    font-weight:bold;
    margin-bottom:20px;
    display:flex;
    align-items:center;
    gap:12px;
}

.chart-title i{
    color:#00ffc3;
}

.chart-box{
    position:relative;
    width:100%;
    height:320px;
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
    background:#0f172a;
}

/* ================= RESPONSIVE ================= */

@media(max-width:1000px){

    .grid{
        grid-template-columns:1fr;
    }

    .charts-grid{
        grid-template-columns:1fr;
    }

    .menu{
        display:none;
    }
}

</style>

</head>

<body>

<!-- ================= NAVBAR ================= -->

<div class="navbar">

    <div class="logo">
        <i class="fa-solid fa-microchip"></i>
        Gestión Equipos
    </div>

    <div class="menu">

        <a href="dashboard.php">
            <i class="fa-solid fa-house"></i>
            Inicio
        </a>

        <a href="#">
            <i class="fa-solid fa-computer"></i>
            Equipos
        </a>

        <a href="logout.php">
            <i class="fa-solid fa-right-from-bracket"></i>
            Salir
        </a>

    </div>

</div>

<!-- ================= MAIN ================= -->

<div class="main">

<!-- KPIS -->

<div class="kpis">

    <div class="kpi">
        <i class="fa-solid fa-computer"></i>
        <p>Total Equipos</p>
        <h2><?php echo $totalEquipos; ?></h2>
    </div>

    <div class="kpi">
        <i class="fa-solid fa-circle-check"></i>
        <p>Operativos</p>
        <h2><?php echo $operativos; ?></h2>
    </div>

    <div class="kpi">
        <i class="fa-solid fa-screwdriver-wrench"></i>
        <p>Mantenimiento</p>
        <h2><?php echo $mantenimiento; ?></h2>
    </div>

    <div class="kpi">
        <i class="fa-solid fa-triangle-exclamation"></i>
        <p>En Falla</p>
        <h2><?php echo $falla; ?></h2>
    </div>

    <div class="kpi">
        <i class="fa-solid fa-users"></i>
        <p>Técnicos</p>
        <h2><?php echo $tecnicos; ?></h2>
    </div>

</div>

<!-- GRID -->

<div class="grid">

    <!-- FORM -->

    <div class="card">

        <h3>Registrar Equipo</h3>

        <?php if($mensaje){ ?>

            <div class="msg">
                <?php echo $mensaje; ?>
            </div>

        <?php } ?>

        <form method="POST">

            <input type="text"
            name="nombre"
            placeholder="Nombre del equipo"
            required>

            <input type="text"
            name="serie"
            placeholder="Número de serie"
            required>

            <input type="text"
            name="ubicacion"
            placeholder="Ubicación"
            required>

            <select name="responsable" required>

                <option value="">Asignar técnico</option>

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

            <button name="registrar">
                <i class="fa-solid fa-floppy-disk"></i>
                Guardar Equipo
            </button>

        </form>

    </div>

    <!-- INVENTARIO -->

    <div class="card">

        <h3>Inventario de Equipos</h3>

        <div class="table-container">

            <table>

                <tr>
                    <th>ID</th>
                    <th>Equipo</th>
                    <th>Serie</th>
                    <th>Ubicación</th>
                    <th>Estado</th>
                    <th>Técnico</th>
                    <th>Eliminar</th>
                </tr>

                <?php

                $sql = "
                SELECT equipos.*, usuarios.nombre as tecnico
                FROM equipos
                LEFT JOIN usuarios
                ON equipos.responsable = usuarios.id
                ";

                $res = $conexion->query($sql);

                while($row = $res->fetch_assoc()){

                    echo "
                    <tr>

                        <td>{$row['id']}</td>

                        <td>{$row['nombre']}</td>

                        <td>{$row['numero_serie']}</td>

                        <td>{$row['ubicacion']}</td>

                        <td>
                            <span class='badge {$row['estado']}'>
                                {$row['estado']}
                            </span>
                        </td>

                        <td>{$row['tecnico']}</td>

                        <td>
                            <a class='delete'
                            href='?eliminar={$row['id']}'
                            onclick=\"return confirm('¿Eliminar equipo?')\">

                            <i class='fa-solid fa-trash'></i>

                            </a>
                        </td>

                    </tr>
                    ";
                }

                ?>

            </table>

        </div>

        <!-- ================= GRAFICAS ================= -->

        <div class="charts-grid">

            <!-- DONA -->

            <div class="chart-card">

                <div class="chart-title">
                    <i class="fa-solid fa-chart-pie"></i>
                    Estado de Equipos
                </div>

                <div class="chart-box">
                    <canvas id="grafica"></canvas>
                </div>

            </div>

            <!-- BARRAS -->

            <div class="chart-card">

                <div class="chart-title">
                    <i class="fa-solid fa-chart-column"></i>
                    Resumen General
                </div>

                <div class="chart-box">
                    <canvas id="grafica2"></canvas>
                </div>

            </div>

        </div>

    </div>

</div>

</div>

<!-- ================= SCRIPTS ================= -->

<script>

const labels = <?php echo json_encode($labels); ?>;
const data = <?php echo json_encode($data); ?>;

// ================= DONA =================

new Chart(document.getElementById('grafica'), {

    type:'doughnut',

    data:{
        labels:labels,

        datasets:[{

            data:data,

            backgroundColor:[
                '#22c55e',
                '#f59e0b',
                '#ef4444'
            ],

            borderWidth:0,
            hoverOffset:15
        }]
    },

    options:{

        maintainAspectRatio:false,

        plugins:{

            legend:{
                position:'top',

                labels:{
                    color:'white'
                }
            }
        },

        cutout:'65%'
    }

});

// ================= BARRAS =================

new Chart(document.getElementById('grafica2'), {

    type:'bar',

    data:{

        labels:[
            'Operativos',
            'Mantenimiento',
            'Falla'
        ],

        datasets:[{

            label:'Equipos',

            data:[
                <?php echo $operativos; ?>,
                <?php echo $mantenimiento; ?>,
                <?php echo $falla; ?>
            ],

            borderRadius:12,

            backgroundColor:[
                '#22c55e',
                '#f59e0b',
                '#ef4444'
            ]
        }]
    },

    options:{

        maintainAspectRatio:false,

        plugins:{
            legend:{
                labels:{
                    color:'white'
                }
            }
        },

        scales:{

            y:{
                ticks:{
                    color:'white'
                },

                grid:{
                    color:'rgba(255,255,255,0.05)'
                }
            },

            x:{
                ticks:{
                    color:'white'
                },

                grid:{
                    display:false
                }
            }

        }
    }

});

</script>

</body>
</html>