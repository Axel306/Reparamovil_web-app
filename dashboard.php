<?php
session_start();
include("conexion.php");

if(!isset($_SESSION['usuario'])){
    header("Location: index.php");
    exit();
}

// ================= KPIs =================

$totalEquipos = $conexion->query("SELECT COUNT(*) total FROM equipos")->fetch_assoc()['total'] ?? 0;

$totalReportes = $conexion->query("SELECT COUNT(*) total FROM reportes")->fetch_assoc()['total'] ?? 0;

$criticos = $conexion->query("SELECT COUNT(*) total FROM reportes WHERE prioridad='critica'")->fetch_assoc()['total'] ?? 0;

$usuarios = $conexion->query("SELECT COUNT(*) total FROM usuarios")->fetch_assoc()['total'] ?? 0;

// ================= REPORTES POR MES =================

$meses = [];
$totales = [];

$mesQuery = $conexion->query("
SELECT MONTH(fecha) mes, COUNT(*) total
FROM reportes
GROUP BY mes
ORDER BY mes
");

if($mesQuery){

    while($m = $mesQuery->fetch_assoc()){

        $meses[] = "Mes " . $m['mes'];
        $totales[] = $m['total'];
    }
}

// ================= PRIORIDAD =================

$baja = $conexion->query("
SELECT COUNT(*) FROM reportes
WHERE prioridad='baja'
")->fetch_row()[0] ?? 0;

$media = $conexion->query("
SELECT COUNT(*) FROM reportes
WHERE prioridad='media'
")->fetch_row()[0] ?? 0;

$alta = $conexion->query("
SELECT COUNT(*) FROM reportes
WHERE prioridad='alta'
")->fetch_row()[0] ?? 0;

$critica = $conexion->query("
SELECT COUNT(*) FROM reportes
WHERE prioridad='critica'
")->fetch_row()[0] ?? 0;

// ================= TECNICOS =================

$labelsTec = [];
$dataTec = [];

$resTec = $conexion->query("
SELECT usuarios.nombre, COUNT(reportes.id) total
FROM reportes
JOIN usuarios ON reportes.tecnico_id = usuarios.id
GROUP BY tecnico_id
ORDER BY total DESC
LIMIT 5
");

if($resTec){

    while($row = $resTec->fetch_assoc()){

        $labelsTec[] = $row['nombre'];
        $dataTec[] = $row['total'];
    }
}

// ================= ESTADOS =================

$reparados = $conexion->query("
SELECT COUNT(*) FROM reportes
WHERE estado='reparado'
")->fetch_row()[0] ?? 0;

$proceso = $conexion->query("
SELECT COUNT(*) FROM reportes
WHERE estado='en reparacion'
")->fetch_row()[0] ?? 0;

$falla = $conexion->query("
SELECT COUNT(*) FROM reportes
WHERE estado='falla'
")->fetch_row()[0] ?? 0;

?>

<!DOCTYPE html>
<html lang="es">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Dashboard REPARAMOVIL</title>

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
    background:#020617;
    color:white;
    display:flex;
}

/* ================= SIDEBAR ================= */

.sidebar{
    width:260px;
    height:100vh;
    background:linear-gradient(180deg,#020617,#0f172a);
    position:fixed;
    padding:25px;
    border-right:1px solid #1e293b;
}

.logo{
    font-size:26px;
    font-weight:bold;
    color:#00ffc3;
    margin-bottom:40px;
}

.menu-title{
    color:#64748b;
    margin-bottom:15px;
    font-size:13px;
    letter-spacing:1px;
}

.menu a{
    display:flex;
    align-items:center;
    gap:12px;
    text-decoration:none;
    color:#cbd5e1;
    padding:14px;
    border-radius:14px;
    margin-bottom:12px;
    transition:0.3s;
    font-weight:600;
}

.menu a:hover{
    background:#00ffc322;
    color:#00ffc3;
    transform:translateX(5px);
}

/* ================= MAIN ================= */

.main{
    margin-left:260px;
    width:100%;
    padding:30px;
}

.topbar{
    display:flex;
    justify-content:space-between;
    align-items:center;
    margin-bottom:30px;
}

.topbar h1{
    font-size:34px;
}

.topbar span{
    color:#94a3b8;
}

/* ================= ALERTA ================= */

.alert{
    background:linear-gradient(90deg,#7f1d1d,#dc2626);
    padding:18px;
    border-radius:16px;
    margin-bottom:25px;
    font-weight:bold;
    box-shadow:0 0 20px rgba(220,38,38,0.2);
}

/* ================= KPIS ================= */

.grid{
    display:grid;
    grid-template-columns:repeat(auto-fit,minmax(230px,1fr));
    gap:20px;
    margin-bottom:30px;
}

.card{
    background:linear-gradient(145deg,#0f172a,#111827);
    border:1px solid #1e293b;
    border-radius:20px;
    padding:25px;
    transition:0.3s;
    box-shadow:0 0 20px rgba(0,255,195,0.05);
}

.card:hover{
    transform:translateY(-5px);
}

.card-top{
    display:flex;
    justify-content:space-between;
    align-items:center;
}

.card i{
    font-size:28px;
    color:#00ffc3;
}

.card h2{
    margin-top:15px;
    font-size:38px;
}

.card p{
    color:#94a3b8;
    margin-top:10px;
}

/* ================= CHARTS ================= */

.charts{
    display:grid;
    grid-template-columns:repeat(auto-fit,minmax(400px,1fr));
    gap:25px;
}

.chart{
    background:linear-gradient(145deg,#0f172a,#111827);
    border-radius:20px;
    padding:25px;
    border:1px solid #1e293b;
    box-shadow:0 0 20px rgba(0,0,0,0.2);
}

.chart h3{
    margin-bottom:20px;
    font-size:22px;
}

.chart-box{
    position:relative;
    height:320px;
}

/* ================= SCROLL ================= */

::-webkit-scrollbar{
    width:8px;
}

::-webkit-scrollbar-thumb{
    background:#00ffc3;
    border-radius:20px;
}

::-webkit-scrollbar-track{
    background:#020617;
}

/* ================= RESPONSIVE ================= */

@media(max-width:1000px){

    .sidebar{
        display:none;
    }

    .main{
        margin-left:0;
    }

    .charts{
        grid-template-columns:1fr;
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
            <i class="fa-solid fa-house"></i>
            Inicio
        </a>

        <a href="equipos.php">
            <i class="fa-solid fa-computer"></i>
            Equipos
        </a>

        <a href="reportes.php">
            <i class="fa-solid fa-clipboard-list"></i>
            Reportes
        </a>

        <a href="usuarios.php">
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

    <div class="topbar">

        <div>
            <h1>📊 Reparamovil </h1>
            <span>Panel de monitoreo general del sistema</span>
        </div>

    </div>

    <?php if($criticos > 0){ ?>

    <div class="alert">
        🚨 Existen <?php echo $criticos; ?> reportes críticos pendientes
    </div>

    <?php } ?>

    <!-- ================= KPIS ================= -->

    <div class="grid">

        <div class="card">

            <div class="card-top">
                <h3>Equipos</h3>
                <i class="fa-solid fa-computer"></i>
            </div>

            <h2><?= $totalEquipos ?></h2>

            <p>Total de equipos registrados</p>

        </div>

        <div class="card">

            <div class="card-top">
                <h3>Reportes</h3>
                <i class="fa-solid fa-file-lines"></i>
            </div>

            <h2><?= $totalReportes ?></h2>

            <p>Incidentes registrados</p>

        </div>

        <div class="card">

            <div class="card-top">
                <h3>Críticos</h3>
                <i class="fa-solid fa-triangle-exclamation"></i>
            </div>

            <h2><?= $criticos ?></h2>

            <p>Reportes prioritarios</p>

        </div>

        <div class="card">

            <div class="card-top">
                <h3>Usuarios</h3>
                <i class="fa-solid fa-users"></i>
            </div>

            <h2><?= $usuarios ?></h2>

            <p>Usuarios activos</p>

        </div>

    </div>

    <!-- ================= CHARTS ================= -->

    <div class="charts">

        <!-- REPORTES -->

        <div class="chart">

            <h3>📈 Reportes por Mes</h3>

            <div class="chart-box">
                <canvas id="mes"></canvas>
            </div>

        </div>

        <!-- PRIORIDAD -->

        <div class="chart">

            <h3>📊 Prioridad de Reportes</h3>

            <div class="chart-box">
                <canvas id="prio"></canvas>
            </div>

        </div>

        <!-- TECNICOS -->

        <div class="chart">

            <h3>👨‍🔧 Técnicos con más Reportes</h3>

            <div class="chart-box">
                <canvas id="tec"></canvas>
            </div>

        </div>

        <!-- ESTADOS -->

        <div class="chart">

            <h3>🛠️ Estado de Reparaciones</h3>

            <div class="chart-box">
                <canvas id="estado"></canvas>
            </div>

        </div>

    </div>

</div>

<!-- ================= SCRIPTS ================= -->

<script>

// ================= REPORTES POR MES =================

new Chart(document.getElementById('mes'), {

    type:'line',

    data:{

        labels: <?= json_encode($meses) ?>,

        datasets:[{

            label:'Reportes',

            data: <?= json_encode($totales) ?>,

            borderColor:'#00ffc3',

            backgroundColor:'rgba(0,255,195,0.1)',

            tension:0.4,

            fill:true,

            borderWidth:3
        }]
    },

    options:{

        responsive:true,
        maintainAspectRatio:false,

        plugins:{
            legend:{
                labels:{
                    color:'white'
                }
            }
        },

        scales:{

            x:{
                ticks:{ color:'white' },
                grid:{ display:false }
            },

            y:{
                ticks:{ color:'white' },
                grid:{ color:'rgba(255,255,255,0.05)' }
            }
        }
    }

});

// ================= PRIORIDAD =================

new Chart(document.getElementById('prio'), {

    type:'doughnut',

    data:{

        labels:['Baja','Media','Alta','Crítica'],

        datasets:[{

            data:[
                <?= $baja ?>,
                <?= $media ?>,
                <?= $alta ?>,
                <?= $critica ?>
            ],

            backgroundColor:[
                '#22c55e',
                '#facc15',
                '#f97316',
                '#ef4444'
            ],

            borderWidth:0
        }]
    },

    options:{

        responsive:true,
        maintainAspectRatio:false,

        plugins:{
            legend:{
                labels:{
                    color:'white'
                }
            }
        },

        cutout:'65%'
    }

});

// ================= TECNICOS =================

new Chart(document.getElementById('tec'), {

    type:'bar',

    data:{

        labels: <?= json_encode($labelsTec) ?>,

        datasets:[{

            label:'Reportes',

            data: <?= json_encode($dataTec) ?>,

            backgroundColor:'#00ffc3',
            borderRadius:12
        }]
    },

    options:{

        responsive:true,
        maintainAspectRatio:false,

        plugins:{
            legend:{
                labels:{
                    color:'white'
                }
            }
        },

        scales:{

            x:{
                ticks:{ color:'white' },
                grid:{ display:false }
            },

            y:{
                ticks:{ color:'white' },
                grid:{ color:'rgba(255,255,255,0.05)' }
            }
        }
    }

});

// ================= ESTADOS =================

new Chart(document.getElementById('estado'), {

    type:'pie',

    data:{

        labels:['Reparados','En proceso','Falla'],

        datasets:[{

            data:[
                <?= $reparados ?>,
                <?= $proceso ?>,
                <?= $falla ?>
            ],

            backgroundColor:[
                '#22c55e',
                '#f59e0b',
                '#ef4444'
            ],

            borderWidth:0
        }]
    },

    options:{

        responsive:true,
        maintainAspectRatio:false,

        plugins:{
            legend:{
                labels:{
                    color:'white'
                }
            }
        }
    }

});

</script>

</body>
</html>