<?php
session_start();
if (!isset($_SESSION['usuario'])) {
    header("Location: login.php");
    exit();
}
require 'conexion.php';
date_default_timezone_set('America/Caracas');

if (!isset($_GET['id'])) {
    header("Location: inventario.php");
    exit();
}
$id_activo = $_GET['id'];

// 1. Control de existencia y estado preliminar
$stmt = $db->prepare("SELECT * FROM activos WHERE id = ?");
$stmt->execute([$id_activo]);
$activo = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$activo) {
    die("El activo no existe en el sistema.");
}

// Restricción lógica: No tiene sentido retornar algo que ya está en el almacén o desincorporado
if ($activo['estado'] == 'En Almacén' || $activo['estado'] == 'Desincorporado') {
    $_SESSION['mensaje_sistema'] = "Operación inválida: El equipo no se encuentra fuera del almacén.";
    $_SESSION['tipo_mensaje'] = "danger";
    header("Location: inventario.php");
    exit();
}

$error = "";

// 2. Ejecución de la Reincorporación
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $condicion = $_POST['condicion_retorno'] ?? 'Operativo';
    $observaciones = trim($_POST['observaciones'] ?? '');
    $usuario = $_SESSION['usuario'];
    $fecha = date('Y-m-d H:i:s');
    
    // Determinamos el nuevo estado según las condiciones físicas reportadas
    $nuevo_estado = ($condicion == 'Dañado') ? 'En Reparación' : 'En Almacén';

    try {
        $db->beginTransaction();

        // A. Actualizamos el estado del activo en la tabla maestra
        $stmt_update = $db->prepare("UPDATE activos SET estado = ? WHERE id = ?");
        $stmt_update->execute([$nuevo_estado, $id_activo]);

        // B. Insertamos el movimiento inverso en el historial
        $tipo_movimiento = ($nuevo_estado == 'En Reparación') ? 'Envío a Reparación' : 'Retorno al Almacén';
        
        $stmt_log = $db->prepare("INSERT INTO historial_movimientos (id_activo, tipo_movimiento, departamento_destino, fecha_movimiento, usuario_operador, observaciones) VALUES (?, ?, 'Almacén Central', ?, ?, ?)");
        $stmt_log->execute([$id_activo, $tipo_movimiento, $fecha, $usuario, "Condición: $condicion. " . $observaciones]);

        $db->commit();

        $_SESSION['mensaje_sistema'] = "El equipo ha sido reincorporado al Almacén con estado: $nuevo_estado.";
        $_SESSION['tipo_mensaje'] = "success";
        header("Location: inventario.php");
        exit();

    } catch (Exception $e) {
        $db->rollBack();
        $error = "Falla en la reversión de inventario: " . $e->getMessage();
    }
}

include 'header.php';
?>

<div class="row justify-content-center mt-4">
    <div class="col-md-6">
        <div class="card shadow-sm border-0 rounded-3 overflow-hidden">
            <div class="card-header bg-warning text-dark py-3">
                <h5 class="mb-0 fw-bold"><i class="fa-solid fa-arrow-rotate-left me-2"></i> Recepción y Reincorporación de Activo</h5>
            </div>
            <div class="card-body p-4">
                <?php if (!empty($error)): ?>
                    <div class="alert alert-danger small"><?php echo $error; ?></div>
                <?php endif; ?>

                <div class="alert alert-warning alert-light border mb-4">
                    <span class="text-muted small d-block">Equipo regresando:</span>
                    <strong class="text-dark fs-5"><?php echo htmlspecialchars($activo['nombre']); ?></strong>
                    <span class="text-muted small d-block mt-1">Serial: <code><?php echo htmlspecialchars($activo['serial']); ?></code></span>
                    <span class="text-muted small d-block">Procedencia de baja temporal: <span class="badge bg-secondary"><?php echo htmlspecialchars($activo['estado']); ?></span></span>
                </div>

                <form method="POST">
                    <div class="mb-3">
                        <label class="form-label fw-semibold text-secondary">¿En qué condiciones físicas regresa el hardware?</label>
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="radio" name="condicion_retorno" id="cond1" value="Operativo" checked>
                            <label class="form-check-input-label text-dark" for="cond1">
                                <strong>Operativo:</strong> Reingresa al Almacén Central listo para ser reasignado.
                            </label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="condicion_retorno" id="cond2" value="Dañado">
                            <label class="form-check-input-label text-dark" for="cond2">
                                <strong>Dañado / Inoperativo:</strong> Pasa automáticamente a "En Reparación" para soporte técnico.
                            </label>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label fw-semibold text-secondary">Observaciones de Recepción</label>
                        <textarea name="observaciones" class="form-control" rows="3" placeholder="Ej. Presenta fallas en la fuente de poder / Devuelto por cese de funciones de la oficina." required></textarea>
                    </div>

                    <div class="d-flex justify-content-end gap-2">
                        <a href="inventario.php" class="btn btn-light px-4 border text-muted">Cancelar</a>
                        <button type="submit" class="btn btn-warning px-4 fw-bold text-dark">Procesar Reingreso</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
</body>
</html>
