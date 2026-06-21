<?php
/**
 * SGIT 2.0 - Dashboard Principal (Rollback Seguro)
 * Versión: Estabilización + Integración de Documental PDF
 * Descripción: Panel conectado a las tablas originales con optimización de consultas y emisión de actas.
 */
session_start();
if (!isset($_SESSION['usuario'])) {
    header("Location: login.php");
    exit();
}
require 'conexion.php';
date_default_timezone_set('America/Caracas');

// =======================================================
// 1. MOTOR ESTADÍSTICO OPTIMIZADO (Sobre tabla original)
// =======================================================
$sql_stats = "SELECT 
                COUNT(*) as total_equipos,
                SUM(CASE WHEN estado = 'En Almacén' THEN 1 ELSE 0 END) as total_almacen,
                SUM(CASE WHEN estado = 'Asignado' THEN 1 ELSE 0 END) as total_asignados,
                SUM(CASE WHEN estado = 'En Reparación' THEN 1 ELSE 0 END) as total_reparacion,
                SUM(CASE WHEN estado = 'Desincorporado' THEN 1 ELSE 0 END) as total_bajas
              FROM activos";
$stmt_stats = $db->query($sql_stats);
$stats = $stmt_stats->fetch(PDO::FETCH_ASSOC);

$total = $stats['total_equipos'] ?: 0;
$almacen = $stats['total_almacen'] ?: 0;
$asignados = $stats['total_asignados'] ?: 0;
$reparacion = $stats['total_reparacion'] ?: 0;
$bajas = $stats['total_bajas'] ?: 0;

// =======================================================
// 2. CONCENTRACIÓN DE HARDWARE POR DEPARTAMENTO
// =======================================================
$sql_departamentos = "SELECT h.departamento_destino, COUNT(h.id_activo) as total_equipos_departamento
                      FROM historial_movimientos h
                      INNER JOIN activos a ON h.id_activo = a.id
                      WHERE a.estado = 'Asignado' AND h.tipo_movimiento = 'Asignación'
                      GROUP BY h.departamento_destino
                      ORDER BY total_equipos_departamento DESC
                      LIMIT 5";
$stmt_dept = $db->query($sql_departamentos);
$dept_stats = $stmt_dept->fetchAll(PDO::FETCH_ASSOC);

// =======================================================
// 3. EXTRACCIÓN DE ACTIVIDAD RECIENTE (Mapeo de ID incluido para Actas)
// =======================================================
$sql_recientes = "SELECT h.tipo_movimiento, h.departamento_destino, h.fecha_movimiento, a.nombre AS activo_nombre, a.id AS activo_id 
                  FROM historial_movimientos h 
                  INNER JOIN activos a ON h.id_activo = a.id 
                  ORDER BY h.fecha_movimiento DESC 
                  LIMIT 5";
$stmt_recientes = $db->query($sql_recientes);
$recientes = $stmt_recientes->fetchAll(PDO::FETCH_ASSOC);

// =======================================================
// 4. LÓGICA DE SALUDO DINÁMICO
// =======================================================
$hora = (int)date('H');
if ($hora >= 5 && $hora < 12) {
    $saludo = "Buenos días";
    $icono_saludo = "fa-sun";
} elseif ($hora >= 12 && $hora < 19) {
    $saludo = "Buenas tardes";
    $icono_saludo = "fa-cloud-sun";
} else {
    $saludo = "Buenas noches";
    $icono_saludo = "fa-moon";
}

$nombre_usuario = $_SESSION['nombre_completo'] ?? $_SESSION['usuario'];
$primer_nombre = explode(' ', $nombre_usuario)[0];

include 'header.php';
?>

<style>
    .kpi-card { border: none; border-radius: 20px; transition: transform 0.3s ease, box-shadow 0.3s ease; position: relative; overflow: hidden; }
    .kpi-card:hover { transform: translateY(-8px); box-shadow: 0 20px 25px -5px rgba(0,0,0,0.15); }
    
    .bg-gradient-blue   { background: linear-gradient(135deg, #3b82f6, #1d4ed8); }
    .bg-gradient-green  { background: linear-gradient(135deg, #10b981, #059669); }
    .bg-gradient-amber  { background: linear-gradient(135deg, #f59e0b, #d97706); }
    .bg-gradient-red    { background: linear-gradient(135deg, #ef4444, #b91c1c); }
    .bg-gradient-purple { background: linear-gradient(135deg, #8b5cf6, #6d28d9); }

    .card-icon { font-size: 3rem; opacity: 0.15; position: absolute; right: 20px; top: 20px; }
    .table-container { background: white; border-radius: 20px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); }
</style>

<div class="container-fluid px-0">
    
    <div class="d-flex justify-content-between align-items-end mb-5">
        <div>
            <h1 class="display-5 fw-bold text-dark mb-1">
                <i class="fa-solid <?php echo $icono_saludo; ?> text-warning me-3"></i>
                <?php echo $saludo; ?>, <span class="text-primary"><?php echo htmlspecialchars($primer_nombre); ?></span>
            </h1>
            <p class="text-muted fs-5">Panel de administración. Estado actual del inventario:</p>
        </div>
        <div class="text-end d-none d-md-block">
            <span class="badge bg-light text-secondary border px-3 py-2 rounded-pill font-monospace fs-6">
                <i class="fa-solid fa-clock text-primary me-2"></i> <?php echo date('d/m/Y - h:i A'); ?>
            </span>
        </div>
    </div>

    <div class="row g-4 mb-5">
        <div class="col-md">
            <div class="card kpi-card bg-gradient-blue text-white p-4 h-100">
                <i class="fa-solid fa-microchip card-icon"></i>
                <h6 class="text-white-50 text-uppercase fw-bold small">Total Activos</h6>
                <h2 class="display-5 fw-bold mb-0"><?php echo $total; ?></h2>
            </div>
        </div>
        <div class="col-md">
            <div class="card kpi-card bg-gradient-green text-white p-4 h-100">
                <i class="fa-solid fa-boxes-stacked card-icon"></i>
                <h6 class="text-white-50 text-uppercase fw-bold small">En Almacén</h6>
                <h2 class="display-5 fw-bold mb-0"><?php echo $almacen; ?></h2>
            </div>
        </div>
        <div class="col-md">
            <div class="card kpi-card bg-gradient-purple text-white p-4 h-100">
                <i class="fa-solid fa-building-user card-icon"></i>
                <h6 class="text-white-50 text-uppercase fw-bold small">Asignados</h6>
                <h2 class="display-5 fw-bold mb-0"><?php echo $asignados; ?></h2>
            </div>
        </div>
        <div class="col-md">
            <div class="card kpi-card bg-gradient-amber text-white p-4 h-100">
                <i class="fa-solid fa-screwdriver-wrench card-icon"></i>
                <h6 class="text-white-50 text-uppercase fw-bold small">En Reparación</h6>
                <h2 class="display-5 fw-bold mb-0"><?php echo $reparacion; ?></h2>
            </div>
        </div>
        <div class="col-md">
            <div class="card kpi-card bg-gradient-red text-white p-4 h-100">
                <i class="fa-solid fa-trash-can card-icon"></i>
                <h6 class="text-white-50 text-uppercase fw-bold small">Desincorporados</h6>
                <h2 class="display-5 fw-bold mb-0"><?php echo $bajas; ?></h2>
            </div>
        </div>
    </div>

    <div class="row g-4 mb-5">
        <div class="col-lg-5">
            <div class="table-container p-4 h-100">
                <h5 class="fw-bold mb-4"><i class="fa-solid fa-chart-pie me-2 text-primary"></i> Distribución por Departamento</h5>
                <?php if (empty($dept_stats)): ?>
                    <p class="text-muted text-center py-4">No hay equipos asignados actualmente a ningún departamento.</p>
                <?php else: ?>
                    <ul class="list-group list-group-flush">
                        <?php foreach ($dept_stats as $dept): ?>
                            <li class="list-group-item d-flex justify-content-between align-items-center px-0 py-3 border-bottom">
                                <div>
                                    <i class="fa-solid fa-building text-secondary me-2"></i>
                                    <span class="fw-semibold text-dark"><?php echo htmlspecialchars($dept['departamento_destino']); ?></span>
                                </div>
                                <span class="badge bg-primary rounded-pill fs-6"><?php echo $dept['total_equipos_departamento']; ?> Equipos</span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="table-container p-4 h-100">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h5 class="fw-bold mb-0"><i class="fa-solid fa-bolt me-2 text-warning"></i> Actividad Reciente</h5>
                </div>
                
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead class="text-muted text-uppercase small">
                            <tr>
                                <th>Equipo</th>
                                <th>Movimiento</th>
                                <th>Fecha/Hora</th>
                                <th class="text-center">Documento</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($recientes)): ?>
                                <tr><td colspan="4" class="text-center py-3 text-muted">No hay movimientos recientes.</td></tr>
                            <?php else: ?>
                                <?php foreach ($recientes as $item): ?>
                                <tr>
                                    <td class="fw-bold text-dark fs-7"><?php echo htmlspecialchars($item['activo_nombre']); ?></td>
                                    <td>
                                        <?php 
                                            $b_color = 'bg-secondary';
                                            if($item['tipo_movimiento'] == 'Asignación') $b_color = 'bg-success';
                                            if($item['tipo_movimiento'] == 'Retorno al Almacén') $b_color = 'bg-primary';
                                            if($item['tipo_movimiento'] == 'Envío a Reparación') $b_color = 'bg-warning text-dark';
                                        ?>
                                        <span class="badge rounded-pill <?php echo $b_color; ?>">
                                            <?php echo htmlspecialchars($item['tipo_movimiento']); ?>
                                        </span>
                                    </td>
                                    <td class="text-muted small font-monospace">
                                        <?php echo date('d/m/Y h:i A', strtotime($item['fecha_movimiento'])); ?>
                                    </td>
                                    <td class="text-center">
                                        <a href="imprimir_acta.php?id=<?php echo $item['activo_id']; ?>" target="_blank" class="btn btn-sm btn-outline-dark rounded-2" title="Generar Acta Legal">
                                            <i class="fa-solid fa-file-pdf text-danger me-1"></i> Acta
                                        </a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>