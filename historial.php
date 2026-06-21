<?php
session_start();
if (!isset($_SESSION['usuario'])) {
    header("Location: login.php");
    exit();
}
require 'conexion.php';

// Consulta optimizada con JOIN para evitar consultas repetitivas dentro del bucle
$query = "SELECT h.*, a.nombre AS activo_nombre, a.serial AS activo_serial 
          FROM historial_movimientos h 
          INNER JOIN activos a ON h.id_activo = a.id 
          ORDER BY h.fecha_movimiento DESC 
          LIMIT 100"; // Blindaje analítico de rendimiento

$stmt = $db->query($query);
$movimientos = $stmt->fetchAll(PDO::FETCH_ASSOC);

include 'header.php';
?>

<div class="container-fluid px-4 mt-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="mt-2 h2 fw-bold text-dark">Auditoría Global de Movimientos</h1>
            <p class="text-muted">Historial cronológico inmutable de entradas, salidas y reparaciones de hardware.</p>
        </div>
        <a href="inventario.php" class="btn btn-outline-primary btn-sm fw-bold">
            <i class="fa-solid fa-boxes-stacked me-2"></i> Volver al Inventario
        </a>
    </div>

    <div class="card shadow-sm border-0 rounded-3 overflow-hidden">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-dark text-uppercase fs-7 text-nowrap">
                        <tr>
                            <th class="ps-4">Fecha / Hora</th>
                            <th>Equipo / Serial</th>
                            <th>Operación</th>
                            <th>Destino / Origen</th>
                            <th>Operador</th>
                            <th class="pe-4">Observaciones del Movimiento</th>
                        </tr>
                    </thead>
                    <tbody class="fs-6">
                        <?php if (empty($movimientos)): ?>
                            <tr>
                                <td colspan="6" class="text-center py-5 text-muted">
                                    <i class="fa-solid fa-timeline d-block fs-1 mb-3 opacity-50"></i>
                                    No se han registrado movimientos de hardware en el sistema todavía.
                               td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($movimientos as $m): 
                                // Definición de alertas visuales según el tipo de movimiento
                                $badge_class = 'bg-light text-dark border';
                                if ($m['tipo_movimiento'] == 'Asignación') $badge_class = 'bg-success-subtle text-success border border-success-subtle';
                                if ($m['tipo_movimiento'] == 'Retorno al Almacén') $badge_class = 'bg-primary-subtle text-primary border border-primary-subtle';
                                if ($m['tipo_movimiento'] == 'Envío a Reparación') $badge_class = 'bg-warning-subtle text-warning-emphasis border border-warning-subtle';
                            ?>
                                <tr>
                                    <td class="ps-4 text-nowrap text-secondary font-monospace">
                                        <?php echo date('d/m/Y h:i A', strtotime($m['fecha_movimiento'])); ?>
                                    </td>
                                    <td>
                                        <span class="fw-bold text-dark d-block"><?php echo htmlspecialchars($m['activo_nombre']); ?></span>
                                        <small class="text-muted font-monospace">S/N: <?php echo htmlspecialchars($m['activo_serial']); ?></small>
                                    </td>
                                    <td>
                                        <span class="badge <?php echo $badge_class; ?> px-2 py-1 fs-7">
                                            <?php echo htmlspecialchars($m['tipo_movimiento']); ?>
                                        </span>
                                    </td>
                                    <td class="fw-semibold text-dark">
                                        <i class="fa-solid fa-building-user me-1 text-muted fs-7"></i>
                                        <?php echo htmlspecialchars($m['departamento_destino']); ?>
                                    </td>
                                    <td class="text-muted small">
                                        <i class="fa-solid fa-user-gear me-1"></i><?php echo htmlspecialchars($m['usuario_operador']); ?>
                                    </td>
                                    <td class="pe-4 text-secondary small">
                                        <?php echo htmlspecialchars($m['observaciones'] ?: 'Sin observaciones adicionales.'); ?>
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
</body>
</html>
