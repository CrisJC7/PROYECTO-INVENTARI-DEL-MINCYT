<?php
/**
 * SGIT 2.0 - Generador Documental (Acta de Entrega / Asignación)
 * Descripción: Genera un documento con formato legal e institucional optimizado para guardarse como PDF o imprimirse.
 */
session_start();
if (!isset($_SESSION['usuario'])) {
    header("Location: login.php");
    exit();
}
require 'conexion.php';

$id = $_GET['id'] ?? 0;

// Buscar el activo específico
$stmt = $db->prepare("SELECT * FROM activos WHERE id = ?");
$stmt->execute([$id]);
$activo = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$activo) {
    die("Error: El activo tecnológico solicitado no existe en los registros.");
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Acta_Asignacion_<?php echo $activo['serial']; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            font-family: 'Times New Roman', Times, serif;
            background-color: #ffffff;
            color: #000000;
            font-size: 12pt;
        }
        .header-acta {
            border-bottom: 3px double #000;
            padding-bottom: 10px;
            margin-bottom: 30px;
        }
        .titulo-acta {
            font-size: 16pt;
            font-weight: bold;
            text-align: center;
            text-transform: uppercase;
            margin-top: 20px;
            margin-bottom: 30px;
            letter-spacing: 1px;
        }
        .cuerpo-texto {
            text-align: justify;
            line-height: 1.6;
            margin-bottom: 40px;
        }
        .tabla-especificaciones {
            margin-bottom: 50px;
        }
        .tabla-especificaciones th, .tabla-especificaciones td {
            border: 1px solid #000 !important;
            padding: 8px !important;
        }
        .seccion-firmas {
            margin-top: 80px;
        }
        .linea-firma {
            border-top: 1px solid #000;
            width: 80%;
            margin: 0 auto;
            margin-top: 50px;
            text-align: center;
            font-size: 10pt;
        }
        
        /* === REGLAS CRÍTICAS PARA GENERACIÓN DE PDF / IMPRESIÓN === */
        @media print {
            .no-print {
                display: none !important;
            }
            body {
                margin: 2cm;
            }
            /* Previene que las firmas queden cortadas en páginas distintas */
            .seccion-firmas {
                page-break-inside: avoid;
            }
        }
    </style>
</head>
<body>

<div class="container my-3 no-print text-center bg-light p-3 rounded-3 border">
    <p class="mb-2 small text-muted">Vista previa del documento institucional. Presione el botón para imprimir o guardar directamente en formato PDF.</p>
    <button onclick="window.print();" class="btn btn-primary fw-bold me-2">
        <i class="fa-solid fa-print"></i> Ejecutar Impresión / Guardar PDF
    </button>
    <button onclick="window.close();" class="btn btn-secondary">Cerrar Ventana</button>
</div>

<div class="container" style="max-width: 800px;">
    
    <div class="header-acta text-center">
        <h6 class="mb-0 fw-bold">MINISTERIO DEL PODER POPULAR PARA LA CIENCIA Y TECNOLOGÍA (MINCYT)</h6>
        <small class="text-muted">Dirección General de Tecnologías de la Información y Comunicación</small><br>
        <small class="text-muted">Caracas, Distrito Capital - República Bolivariana de Venezuela</small>
    </div>

    <div class="titulo-acta">
        Acta de Asignación y Entrega de Activo Tecnológico<br>
        <small class="font-monospace text-muted" style="font-size: 10pt;">REF-SGIT-<?php echo str_replace(' ', '-', $activo['serial']); ?></small>
    </div>

    <div class="cuerpo-texto">
        <p>En la ciudad de Caracas, a los <?php echo date('d'); ?> días del mes de <?php 
            $meses = ["January"=>"Enero","February"=>"Febrero","March"=>"Marzo","April"=>"Abril","May"=>"Mayo","June"=>"Junio","July"=>"Julio","August"=>"Agosto","September"=>"Septiembre","October"=>"Octubre","November"=>"Noviembre","December"=>"Diciembre"];
            echo $meses[date('F')]; 
        ?> del año <?php echo date('Y'); ?>, se procede a realizar la entrega formal del bien informático asignado por la Dirección de Tecnología, bajo el estatus legal e inventariado de <strong><?php echo htmlspecialchars($activo['estado']); ?></strong>. El funcionario receptor asume la responsabilidad civil y administrativa de la custodia, resguardo y uso correcto del equipo descrito a continuación:</p>
    </div>

    <table class="table table-bordered table-striped tabla-especificaciones">
        <thead class="table-light">
            <tr>
                <th width="30%">Especificación</th>
                <th width="70%">Detalle Registrado en Sistema</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <strong><td>Serial / Código único:</td></strong>
                <td class="font-monospace fw-bold"><?php echo htmlspecialchars($activo['serial']); ?></td>
            </tr>
            <tr>
                <strong><td>Descripción del Activo:</td></strong>
                <td><?php echo htmlspecialchars($activo['nombre']); ?></td>
            </tr>
            <tr>
                <strong><td>Categoría / Clasificación:</td></strong>
                <td><?php echo htmlspecialchars($activo['categoria']); ?></td>
            </tr>
            <tr>
                <strong><td>Fecha de Alta en Sistema:</td></strong>
                <td><?php echo htmlspecialchars($activo['fecha_registro']); ?></td>
            </tr>
            <tr>
                <strong><td>Observaciones Técnicas:</td></strong>
                <td><?php echo htmlspecialchars($activo['descripcion'] ? $activo['descripcion'] : 'Sin observaciones adicionales al momento de la entrega.'); ?></td>
            </tr>
        </tbody>
    </table>

    <div class="cuerpo-texto">
        <p class="small text-muted" style="font-style: italic;">Se deja constancia de que el equipo se entrega en condiciones operativas acordes a su estatus. El usuario se compromete a no realizar modificaciones de hardware ni de software crítico sin la debida autorización de la Dirección General de Tecnología del MINCYT.</p>
    </div>

    <div class="row seccion-firmas">
        <div class="col-6">
            <div class="linea-firma">
                <strong>ENTREGADO POR:</strong><br>
                Soporte Técnico / Almacén<br>
                Dpto. de Inventario Tecnológico
            </div>
        </div>
        <div class="col-6">
            <div class="linea-firma">
                <strong>RECIBIDO POR (CONFORME):</strong><br>
                Funcionario Responsable<br>
                C.I: _______________________
            </div>
        </div>
    </div>

</div>

</body>
</html>
