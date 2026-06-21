<?php
session_start();
if (!isset($_SESSION['usuario'])) {
    header("Location: login.php");
    exit();
}
require 'conexion.php';

$rol_actual = $_SESSION['id_rol'] ?? 3;

// =========================================================
// 1. LÓGICA DE ACCIONES Y RETROALIMENTACIÓN
// =========================================================
if (isset($_GET['desincorporar']) && $rol_actual <= 2) {
    $id_baja = $_GET['desincorporar'];
    
    // Solo actualizamos si no estaba desincorporado ya
    $stmt_baja = $db->prepare("UPDATE activos SET estado = 'Desincorporado' WHERE id = ?");
    if ($stmt_baja->execute([$id_baja])) {
        $_SESSION['mensaje_sistema'] = "Equipo desincorporado correctamente. Ha sido movido al registro histórico.";
        $_SESSION['tipo_mensaje'] = "success";
    } else {
        $_SESSION['mensaje_sistema'] = "Error al intentar desincorporar el equipo.";
        $_SESSION['tipo_mensaje'] = "danger";
    }
    
    header("Location: inventario.php?tab=desincorporados");
    exit();
}

$mensaje_alerta = $_SESSION['mensaje_sistema'] ?? null;
$tipo_alerta = $_SESSION['tipo_mensaje'] ?? 'info';
unset($_SESSION['mensaje_sistema'], $_SESSION['tipo_mensaje']);

// =========================================================
// 2. LÓGICA DE BÚSQUEDA Y FILTRADO POR PESTAÑAS
// =========================================================
$busqueda = trim($_GET['q'] ?? '');
$tab = $_GET['tab'] ?? 'activos';

$sql = "SELECT * FROM activos WHERE 1=1";
$params = [];

// Filtro de Pestañas
if ($tab === 'desincorporados') {
    $sql .= " AND estado = 'Desincorporado'";
} else {
    $sql .= " AND estado != 'Desincorporado'";
}

// Filtro de Búsqueda
if (!empty($busqueda)) {
    $sql .= " AND (nombre LIKE ? OR serial LIKE ? OR categoria LIKE ?)";
    array_push($params, "%$busqueda%", "%$busqueda%", "%$busqueda%");
}

// Ordenamos por categoría para mantener tu diseño, y luego por fecha descendente
$sql .= " ORDER BY categoria ASC, fecha_registro DESC";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$activos = $stmt->fetchAll(PDO::FETCH_ASSOC);

// =========================================================
// 3. VISTA Y PRESENTACIÓN (HTML)
// =========================================================
include 'header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4 pb-2 border-bottom">
    <div>
        <h2 class="text-dark fw-bold mb-0"><i class="fa-solid fa-boxes-stacked text-primary me-2"></i> Gestión de Almacén</h2>
        <p class="text-muted small mt-1 mb-0">Control general de hardware, equipos y trazabilidad.</p>
    </div>
    <a href="registrar_activo.php" class="btn btn-primary px-4 py-2 shadow-sm fw-semibold transition-hover">
        <i class="fa-solid fa-plus me-2"></i> Nuevo Registro
    </a>
</div>

<?php if ($mensaje_alerta): ?>
    <div class="alert alert-<?php echo $tipo_alerta; ?> alert-dismissible fade show shadow-sm border-0" role="alert">
        <i class="fa-solid <?php echo $tipo_alerta === 'success' ? 'fa-circle-check' : 'fa-triangle-exclamation'; ?> me-2"></i>
        <strong>Notificación:</strong> <?php echo htmlspecialchars($mensaje_alerta); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<ul class="nav nav-pills mb-4 gap-2">
    <li class="nav-item">
        <a class="nav-link px-4 rounded-pill <?php echo ($tab == 'activos') ? 'active bg-primary shadow-sm' : 'bg-light text-dark border'; ?>" 
           href="inventario.php?tab=activos<?php echo !empty($busqueda) ? '&q='.urlencode($busqueda) : ''; ?>">
           <i class="fa-solid fa-boxes-stacked me-2"></i> Inventario Activo
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link px-4 rounded-pill <?php echo ($tab == 'desincorporados') ? 'active bg-danger shadow-sm' : 'bg-light text-dark border'; ?>" 
           href="inventario.php?tab=desincorporados<?php echo !empty($busqueda) ? '&q='.urlencode($busqueda) : ''; ?>">
           <i class="fa-solid fa-trash-can me-2"></i> Desincorporados (Histórico)
        </a>
    </li>
</ul>

<div class="card custom-card p-3 mb-4 bg-light border-0 shadow-sm rounded-4">
    <form method="GET" action="inventario.php" class="m-0">
        <input type="hidden" name="tab" value="<?php echo htmlspecialchars($tab); ?>">
        <div class="row g-2 align-items-center">
            <div class="col-md-9">
                <div class="input-group">
                    <span class="input-group-text bg-white border-end-0 text-muted"><i class="fa-solid fa-magnifying-glass"></i></span>
                    <input type="text" name="q" class="form-control border-start-0 ps-0" placeholder="Buscar por serial, equipo o categoría en esta sección..." value="<?php echo htmlspecialchars($busqueda); ?>">
                </div>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button class="btn btn-dark w-100 fw-semibold" type="submit">Filtrar</button>
                <?php if (!empty($busqueda)): ?>
                    <a href="inventario.php?tab=<?php echo htmlspecialchars($tab); ?>" class="btn btn-outline-secondary" title="Limpiar búsqueda"><i class="fa-solid fa-eraser"></i></a>
                <?php endif; ?>
            </div>
        </div>
    </form>
</div>

<?php if (empty($activos)): ?>
    <div class="text-center py-5 bg-white rounded-3 shadow-sm border text-muted">
        <i class="fa-solid <?php echo ($tab == 'desincorporados') ? 'fa-folder-open' : 'fa-box-open'; ?> fa-3x mb-3 text-light"></i>
        <h5 class="fw-bold text-secondary">No hay equipos en esta sección</h5>
        <p class="small">No se encontraron resultados para los criterios o la pestaña actual.</p>
    </div>
<?php else: ?>
    <?php 
    $categoria_actual = ""; 
    foreach ($activos as $a): 
        if ($categoria_actual != $a['categoria']): 
            if ($categoria_actual != "") echo "</tbody></table></div></div>"; 
            $categoria_actual = $a['categoria']; 
    ?>
        <div class="card shadow-sm border-0 mb-4 overflow-hidden rounded-3">
            <div class="card-header bg-dark text-white fw-bold py-3 d-flex justify-content-between align-items-center">
                <span><i class="fa-solid fa-layer-group text-info me-2"></i> <?php echo htmlspecialchars($categoria_actual ?: 'Sin Categoría'); ?></span>
                <span class="badge bg-light text-dark rounded-pill shadow-sm"><i class="fa-solid fa-hashtag me-1"></i> Categoría</span>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light text-secondary small text-uppercase">
                        <tr>
                            <th class="ps-4" style="width: 15%;">Serial</th>
                            <th style="width: 30%;">Descripción del Equipo</th>
                            <th style="width: 20%;">Registro (Fecha)</th>
                            <th style="width: 15%;">Estado Operativo</th>
                            <?php if ($rol_actual <= 2): ?><th class="text-center pe-4" style="width: 20%;">Acciones</th><?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
    <?php endif; ?>

        <tr>
            <td class="ps-4 text-muted font-monospace small"><i class="fa-solid fa-barcode me-2 text-light"></i><?php echo htmlspecialchars($a['serial']); ?></td>
            
            <td>
                <a href="hoja_vida.php?id=<?php echo $a['id']; ?>" class="text-decoration-none fw-bold text-dark enlace-equipo" title="Ver hoja de vida e historial de este equipo">
                    <i class="fa-solid fa-circle-info text-primary me-1 small"></i> <?php echo htmlspecialchars($a['nombre']); ?>
                </a>
            </td>

            <td>
                <div class="small text-secondary">
                    <i class="fa-regular fa-clock me-1"></i> 
                    <?php 
                        $fecha = !empty($a['fecha_registro']) ? strtotime($a['fecha_registro']) : false;
                        echo $fecha ? date('d/m/Y h:i A', $fecha) : '<span class="text-muted fst-italic">Sin fecha</span>';
                    ?>
                </div>
            </td>
            <td>
                <?php 
                    $clase_estado = 'bg-secondary';
                    $icono_estado = 'fa-circle-question';
                    
                    if ($a['estado'] == 'En Almacén') { $clase_estado = 'bg-success'; $icono_estado = 'fa-check'; }
                    elseif ($a['estado'] == 'Asignado') { $clase_estado = 'bg-primary'; $icono_estado = 'fa-user-check'; }
                    elseif ($a['estado'] == 'En Reparación') { $clase_estado = 'bg-warning text-dark'; $icono_estado = 'fa-screwdriver-wrench'; }
                    elseif ($a['estado'] == 'Desincorporado') { $clase_estado = 'bg-danger'; $icono_estado = 'fa-ban'; }
                ?>
                <span class="badge <?php echo $clase_estado; ?> px-2 py-1 shadow-sm">
                    <i class="fa-solid <?php echo $icono_estado; ?> me-1"></i> <?php echo htmlspecialchars($a['estado']); ?>
                </span>
            </td>
            <?php if ($rol_actual <= 2): ?>
                <td class="text-center pe-4">
                    <div class="btn-group shadow-sm" role="group">
                        
                        <?php if ($a['estado'] == 'En Almacén'): ?>
                            <a href="asignar_activo.php?id=<?php echo $a['id']; ?>" class="btn btn-light btn-sm text-success border" title="Asignar a Departamento">
                                <i class="fa-solid fa-arrow-right-from-bracket"></i>
                            </a>
                        <?php endif; ?>

                        <?php if ($a['estado'] == 'Asignado' || $a['estado'] == 'En Reparación'): ?>
                            <a href="retornar_activo.php?id=<?php echo $a['id']; ?>" class="btn btn-light btn-sm text-warning border" title="Registrar Retorno al Almacén">
                                <i class="fa-solid fa-arrow-rotate-left"></i>
                            </a>
                        <?php endif; ?>

                        <?php if ($a['estado'] != 'Desincorporado'): ?>
                            <a href="editar_activo.php?id=<?php echo $a['id']; ?>" class="btn btn-light btn-sm text-primary border" title="Editar Equipo">
                                <i class="fa-solid fa-pen-to-square"></i>
                            </a>
                            <a href="inventario.php?desincorporar=<?php echo $a['id']; ?>" class="btn btn-light btn-sm text-danger border" title="Desincorporar" onclick="return confirm('ATENCIÓN: ¿Está seguro de cambiar el estado de este equipo a Desincorporado?')">
                                <i class="fa-solid fa-trash-can"></i>
                            </a>
                        <?php else: ?>
                            <button class="btn btn-light btn-sm text-muted border cursor-not-allowed opacity-50" disabled title="Edición bloqueada por auditoría">
                                <i class="fa-solid fa-lock"></i>
                            </button>
                            <button class="btn btn-light btn-sm text-muted border cursor-not-allowed opacity-50" disabled title="El equipo ya está desincorporado">
                                <i class="fa-solid fa-ban"></i>
                            </button>
                        <?php endif; ?>

                    </div>
                </td>
            <?php endif; ?>
        </tr>
    <?php endforeach; ?>
                    </tbody>
                </table>
            </div> </div> <?php endif; ?>

<style>
    .transition-hover { transition: all 0.2s ease-in-out; }
    .transition-hover:hover { transform: translateY(-2px); }
    .table-hover tbody tr:hover { background-color: #f8fafc; }
    .font-monospace { font-family: 'SFMono-Regular', Menlo, Monaco, Consolas, "Liberation Mono", "Courier New", monospace !important; }
    .cursor-not-allowed { cursor: not-allowed !important; }
    .opacity-50 { opacity: 0.5 !important; }
    /* Estilo añadido para el efecto hover del nuevo enlace */
    .enlace-equipo:hover { color: #0d6efd !important; }
</style>

</div> </body>
</html>