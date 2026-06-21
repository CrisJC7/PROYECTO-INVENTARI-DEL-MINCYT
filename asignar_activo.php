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

// 1. Validar estado actual del activo antes de operar
$stmt = $db->prepare("SELECT * FROM activos WHERE id = ?");
$stmt->execute([$id_activo]);
$activo = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$activo) {
    die("El activo no existe.");
}

// Bloqueo analítico: Un equipo desincorporado o ya asignado tiene restricciones
if ($activo['estado'] == 'Desincorporado') {
    $_SESSION['mensaje_sistema'] = "Error: No se puede asignar un equipo desincorporado.";
    $_SESSION['tipo_mensaje'] = "danger";
    header("Location: inventario.php");
    exit();
}

$error = "";

// 2. Procesar la Asignación
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $departamento = trim($_POST['departamento'] ?? '');
    $observaciones = trim($_POST['observaciones'] ?? '');
    $usuario = $_SESSION['usuario'];
    $fecha = date('Y-m-d H:i:s');

    if (!empty($departamento)) {
        try {
            // Iniciamos una transacción para asegurar que ambos cambios ocurran o ninguno
            $db->beginTransaction();

            // A. Actualizar la tabla principal de activos
            $stmt_update = $db->prepare("UPDATE activos SET estado = 'Asignado' WHERE id = ?");
            $stmt_update->execute([$id_activo]);

            // B. Insertar el rastro auditable en el historial
            $stmt_log = $db->prepare("INSERT INTO historial_movimientos (id_activo, tipo_movimiento, departamento_destino, fecha_movimiento, usuario_operador, observaciones) VALUES (?, 'Asignación', ?, ?, ?, ?)");
            $stmt_log->execute([$id_activo, $departamento, $fecha, $usuario, $observaciones]);

            $db->commit();

            $_SESSION['mensaje_sistema'] = "Equipo asignado exitosamente al departamento de $departamento.";
            $_SESSION['tipo_mensaje'] = "success";
            header("Location: inventario.php");
            exit();

        } catch (Exception $e) {
            $db->rollBack();
            $error = "Error crítico en la transacción: " . $e->getMessage();
        }
    } else {
        $error = "Debe especificar el departamento de destino.";
    }
}

include 'header.php';
?>

<div class="row justify-content-center mt-4">
    <div class="col-md-6">
        <div class="card shadow-sm border-0 rounded-3 overflow-hidden">
            <div class="card-header bg-primary text-white py-3">
                <h5 class="mb-0 fw-bold"><i class="fa-solid fa-file-sharing me-2"></i> Orden de Asignación de Hardware</h5>
            </div>
            <div class="card-body p-4">
                <?php if (!empty($error)): ?>
                    <div class="alert alert-danger small"><i class="fa-solid fa-triangle-exclamation me-2"></i> <?php echo $error; ?></div>
                <?php endif; ?>

                <div class="alert alert-light border mb-4">
                    <span class="text-muted small d-block">Equipo seleccionado:</span>
                    <strong class="text-dark fs-5"><?php echo htmlspecialchars($activo['nombre']); ?></strong>
                    <span class="text-muted small d-block mt-1">Serial: <code class="text-primary"><?php echo htmlspecialchars($activo['serial']); ?></code></span>
                    <span class="text-muted small d-block">Estado actual: <span class="badge bg-success"><?php echo htmlspecialchars($activo['estado']); ?></span></span>
                </div>

                <form method="POST">
                    <div class="mb-3">
                        <label class="form-label fw-semibold text-secondary">Departamento Destinatario</label>
                        <select name="departamento" class="form-select form-select-lg" required>
                            <option value="">Seleccione el destino...</option>
                            <option value="Administración">Administración</option>
                            <option value="Recursos Humanos">Recursos Humanos</option>
                            <option value="Soporte Técnico / Sistemas">Soporte Técnico / Sistemas</option>
                            <option value="Infraestructura">Infraestructura</option>
                            <option value="Atención al Ciudadano">Atención al Ciudadano</option>
                            <option value="Despacho">Despacho</option>
                        </select>
                    </div>

                    <div class="mb-4">
                        <label class="form-label fw-semibold text-secondary">Notas / Motivo de la Salida (Opcional)</label>
                        <textarea name="observaciones" class="form-control" rows="3" placeholder="Ej. Entregado bajo memo interno N°... para renovación de estación de trabajo."></textarea>
                    </div>

                    <div class="d-flex justify-content-end gap-2">
                        <a href="inventario.php" class="btn btn-light px-4 border text-muted">Cancelar</a>
                        <button type="submit" class="btn btn-primary px-4 fw-bold">Confirmar Salida</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
</body>
</html>
