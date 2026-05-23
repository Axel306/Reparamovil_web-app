<?php
require('fpdf/fpdf.php');
include("conexion.php");

$id = intval($_GET['id'] ?? 0);
if(!$id){ die("ID inválido"); }

// ================= DATA =================
$sql = "SELECT r.*, e.nombre AS equipo, u.nombre AS tecnico
        FROM reportes r
        LEFT JOIN equipos e ON r.equipo_id = e.id
        LEFT JOIN usuarios u ON r.tecnico_id = u.id
        WHERE r.id = $id";

$res = $conexion->query($sql);
$data = $res->fetch_assoc();

if(!$data){ die("Reporte no encontrado"); }

// ================= CONFIG =================
$folio = "REP-" . str_pad($data['id'], 5, "0", STR_PAD_LEFT);

function colorPrioridad($p){
    switch($p){
        case 'critica': return [192,0,0];
        case 'alta': return [255,102,0];
        case 'media': return [255,192,0];
        default: return [0,153,0];
    }
}

// ================= PDF =================
$pdf = new FPDF();
$pdf->AddPage();

// ====== FONDO ======
$pdf->SetFillColor(248,250,252);
$pdf->Rect(0,0,210,297,'F');

// ====== HEADER CORPORATIVO ======
$pdf->SetFillColor(15,23,42);
$pdf->Rect(0,0,210,30,'F');

$pdf->SetTextColor(255,255,255);
$pdf->SetFont('Arial','B',16);
$pdf->SetXY(12,10);
$pdf->Cell(100,10,"REPARAMOVIL",0,0);

$pdf->SetFont('Arial','',9);
$pdf->SetXY(12,17);
$pdf->Cell(100,10,"Sistema Corporativo de Mantenimiento",0,0);

// FOLIO BOX
$pdf->SetFillColor(0,255,195);
$pdf->SetTextColor(0,0,0);
$pdf->SetXY(140,10);
$pdf->Cell(55,10,"FOLIO: $folio",0,0,'C',true);

// ====== TITULO ======
$pdf->Ln(20);
$pdf->SetTextColor(0,0,0);
$pdf->SetFont('Arial','B',15);
$pdf->Cell(0,10,"REPORTE TECNICO",0,1,'C');

// ====== BLOQUE INFO ======
$pdf->SetFillColor(255,255,255);
$pdf->SetDrawColor(220,220,220);
$pdf->Rect(10,55,190,55,'FD');

$pdf->SetXY(15,60);

function campo2($pdf,$l,$v){
    $pdf->SetFont('Arial','B',10);
    $pdf->Cell(45,7,$l,0,0);
    $pdf->SetFont('Arial','',10);
    $pdf->Cell(50,7,utf8_decode($v),0,0);
}

campo2($pdf,"Equipo:",$data['equipo']);
campo2($pdf,"Tecnico:",$data['tecnico']);
$pdf->Ln(8);

campo2($pdf,"Tipo:",$data['tipo']);
campo2($pdf,"Fecha:",$data['fecha']);
$pdf->Ln(8);

// PRIORIDAD
list($r,$g,$b)=colorPrioridad($data['prioridad']);

$pdf->SetFont('Arial','B',10);
$pdf->Cell(45,7,"Prioridad:",0,0);

$pdf->SetFillColor($r,$g,$b);
$pdf->SetTextColor(255,255,255);
$pdf->Cell(40,7,strtoupper($data['prioridad']),0,1,'C',true);

// ====== DESCRIPCION ======
$pdf->Ln(5);
$pdf->SetTextColor(0,0,0);

$pdf->SetFillColor(255,255,255);
$pdf->Rect(10,115,190,45,'FD');

$pdf->SetXY(15,118);
$pdf->SetFont('Arial','B',11);
$pdf->Cell(0,8,"Descripcion del problema",0,1);

$pdf->SetFont('Arial','',10);
$pdf->MultiCell(180,6,utf8_decode($data['descripcion']));

// ====== DIAGNOSTICO ======
$pdf->SetFillColor(235,245,255);
$pdf->Rect(10,165,190,35,'F');

$pdf->SetXY(15,168);
$pdf->SetFont('Arial','B',11);
$pdf->Cell(0,8,"Diagnostico tecnico",0,1);

$pdf->SetFont('Arial','',10);
$pdf->MultiCell(180,6,
utf8_decode(
"- Tipo de incidente: ".$data['tipo']."\n".
"- Nivel de prioridad: ".$data['prioridad']."\n".
"- Equipo afectado: ".$data['equipo']."\n".
"- Tecnico asignado: ".$data['tecnico']
)
);

// ====== RECOMENDACIONES ======
$pdf->SetFillColor(235,255,240);
$pdf->Rect(10,205,190,35,'F');

$pdf->SetXY(15,208);
$pdf->SetFont('Arial','B',11);
$pdf->Cell(0,8,"Recomendaciones",0,1);

$pdf->SetFont('Arial','',10);
$pdf->MultiCell(180,6,
"- Atender de inmediato si es critica\n".
"- Programar mantenimiento preventivo\n".
"- Documentar evidencia\n".
"- Seguimiento en sistema"
);

// ====== FIRMA ======
$pdf->SetY(250);

$pdf->SetDrawColor(120,120,120);
$pdf->Line(60,255,140,255);

$pdf->Ln(8);
$pdf->SetFont('Arial','',10);
$pdf->Cell(0,5,utf8_decode($data['tecnico']),0,1,'C');

$pdf->SetFont('Arial','I',9);
$pdf->Cell(0,5,"Tecnico Responsable",0,1,'C');

// ====== FOOTER ======
$pdf->SetY(-15);
$pdf->SetFont('Arial','I',8);
$pdf->SetTextColor(120,120,120);
$pdf->Cell(0,10,"REPARAMOVIL | Sistema Corporativo | ".date("Y"),0,0,'C');

$pdf->Output();
?>