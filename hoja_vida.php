<?php
session_start();
if (!isset($_SESSION['usuario'])) {
    header("Location: login.php");
    exit();
}
require 'conexion.php';
date_default_timezone_set('America/Caracas');

// 1. Validación de Entrada (Blindaje contra inyecciones nulas)
$id_activo = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id_activo) {
    $_SESSION['mensaje_sistema'] = "Error: Identificador de equipo inválido o no proporcionado.";
    $_SESSION['tipo_mensaje'] = "danger";
    header("Location: inventario.php");
    exit();
}

// 2. Extracción de Identidad del Equipo
$stmt_equipo = $db->prepare("SELECT * FROM activos WHERE id = ?");
$stmt_equipo->execute([$id_activo]);
$equipo = $stmt_equipo->fetch(PDO::FETCH_ASSOC);

if (!$equipo) {
    $_SESSION['mensaje_sistema'] = "Error: El equipo solicitado no existe en la base de datos.";
    $_SESSION['tipo_mensaje'] = "danger";
    header("Location: inventario.php");
    exit();
}

// 3. Extracción del Vector Histórico (El reto que te planteé)
// Seleccionamos todo del historial DONDE el id_activo coincida, ordenado del más reciente al más antiguo.
$stmt_historial = $db->prepare("SELECT * FROM historial_movimientos WHERE id_activo = ? ORDER BY fecha_movimiento DESC");
$stmt_historial->execute([$id_activo]);
$historial = $stmt_historial->fetchAll(PDO::FETCH_ASSOC);

include 'header.php';
?>

<div class="container-fluid px-4 mt-4 mb-5">
    
    <div class="d-flex justify-content-between align-items-center mb-4 pb-2 border-bottom">
        <div>
            <h2 class="text-dark fw-bold mb-0"><i class="fa-solid fa-address-card text-primary me-2"></i> Hoja de Vida del Activo</h2>
            <p class="text-muted small mt-1 mb-0">Detalles técnicos y trazabilidad de movimientos del hardware.</p>
        </div>
        <a href="inventario.php" class="btn btn-outline-secondary px-4 shadow-sm fw-semibold">
            <i class="fa-solid fa-arrow-left me-2"></i> Volver al Inventario
        </a>
    </div>

    <div class="row g-4">
        <div class="col-lg-4">
            <div class="card shadow-sm border-0 rounded-4 mb-4">
                <div class="card-header bg-dark text-white py-3">
                    <h5 class="mb-0 fw-bold"><i class="fa-solid fa-microchip me-2"></i> Especificaciones</h5>
                </div>
                <div class="card-body p-4">
                    <div class="text-center mb-4">
                        <i class="fa-solid fa-display fa-4x text-secondary mb-3 opacity-50"></i>
                        <h4 class="fw-bold text-dark mb-1"><?php echo htmlspecialchars($equipo['nombre']); ?></h4>
                        <span class="badge bg-light text-dark border font-monospace fs-6 shadow-sm">S/N: <?php echo htmlspecialchars($equipo['serial']); ?></span>
                    </div>

                    <ul class="list-group list-group-flush text-secondary">
                        <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                            <span><i class="fa-solid fa-layer-group me-2"></i> Categoría</span>
                            <span class="fw-semibold text-dark"><?php echo htmlspecialchars($equipo['categoria']); ?></span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                            <span><i class="fa-solid fa-calendar-day me-2"></i> Ingreso al Sistema</span>
                            <span class="fw-semibold text-dark">
                                <?php 
                                    $fecha_reg = strtotime($equipo['fecha_registro']);
                                    echo $fecha_reg ? date('d/m/Y', $fecha_reg) : 'N/D'; 
                                ?>
                            </span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                            <span><i class="fa-solid fa-heart-pulse me-2"></i> Estado Actual</span>
                            <?php 
                                $bg_estado = 'bg-secondary';
                                if($equipo['estado'] == 'En Almacén') $bg_estado = 'bg-success';
                                if($equipo['estado'] == 'Asignado') $bg_estado = 'bg-primary';
                                if($equipo['estado'] == 'En Reparación') $bg_estado = 'bg-warning text-dark';
                                if($equipo['estado'] == 'Desincorporado') $bg_estado = 'bg-danger';
                            ?>
                            <span class="badge <?php echo $bg_estado; ?> px-2 py-1"><?php echo htmlspecialchars($equipo['estado']); ?></span>
                        </li>
                    </ul>
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="card shadow-sm border-0 rounded-4">
                <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                    <h5 class="mb-0 fw-bold text-dark"><i class="fa-solid fa-timeline text-primary me-2"></i> Historial de Movimientos</h5>
                    <span class="badge bg-primary rounded-pill"><?php echo count($historial); ?> Registros</span>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light text-secondary small text-uppercase">
                                <tr>
                                    <th class="ps-4">Fecha y Hora</th>
                                    <th>Operación</th>
                                    <th>Destino / Ubicación</th>
                                    <th>Operador</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($historial)): ?>
                                    <tr>
                                        <td colspan="4" class="text-center py-5 text-muted">
                                            <i class="fa-solid fa-box-archive d-block fs-1 mb-3 opacity-50"></i>
                                            Este equipo no registra movimientos operativos fuera de su ingreso inicial.
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($historial as $mov): 
                                        $badge_class = 'bg-light text-dark border';
                                        if ($mov['tipo_movimiento'] == 'Asignación') $badge_class = 'bg-success-subtle text-success border border-success-subtle';
                                        if ($mov['tipo_movimiento'] == 'Retorno al Almacén') $badge_class = 'bg-primary-subtle text-primary border border-primary-subtle';
                                        if ($mov['tipo_movimiento'] == 'Envío a Reparación') $badge_class = 'bg-warning-subtle text-warning-emphasis border border-warning-subtle';
                                    ?>
                                        <tr>
                                            <td class="ps-4 text-nowrap font-monospace text-secondary small">
                                                <?php echo date('d/m/Y', strtotime($mov['fecha_movimiento'])); ?> <br>
                                                <span class="text-muted" style="font-size: 0.8em;"><?php echo date('h:i A', strtotime($mov['fecha_movimiento'])); ?></span>
                                            </td>
                                            <td>
                                                <span class="badge <?php echo $badge_class; ?> px-2 py-1 shadow-sm">
                                                    <?php echo htmlspecialchars($mov['tipo_movimiento']); ?>
                                                </span>
                                            </td>
                                            <td class="fw-semibold text-dark fs-7">
                                                <i class="fa-solid fa-location-dot text-muted me-1 small"></i> <?php echo htmlspecialchars($mov['departamento_destino']); ?>
                                            </td>
                                            <td>
                                                <span class="text-muted small d-block"><i class="fa-solid fa-user-pen me-1"></i> <?php echo htmlspecialchars($mov['usuario_operador']); ?></span>
                                                <?php if (!empty($mov['observaciones'])): ?>
                                                    <span class="text-secondary" style="font-size: 0.75rem;" title="<?php echo htmlspecialchars($mov['observaciones']); ?>">
                                                        <i class="fa-solid fa-comment-dots"></i> Nota adjunta
                                                    </span>
                                                <?php endif; ?>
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
</div>
</body>
</html>
