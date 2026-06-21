<?php
session_start();
if (!isset($_SESSION['usuario'])) {
    header("Location: login.php");
    exit();
}
require 'conexion.php';

// 1. Blindaje de Zona Horaria (Inmutable)
date_default_timezone_set('America/Caracas');

$error = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $serial = trim($_POST['serial'] ?? '');
    $nombre = trim($_POST['nombre'] ?? '');
    $categoria = trim($_POST['categoria'] ?? '');
    $estado = $_POST['estado'] ?? 'En Almacén';
    $descripcion = trim($_POST['descripcion'] ?? '');

    if (!empty($serial) && !empty($nombre) && !empty($categoria)) {
        try {
            // 2. Capturamos el tiempo exacto desde PHP, no desde la base de datos
            $fecha_actual = date('Y-m-d H:i:s');

            // 3. Pasamos la variable $fecha_actual como un parámetro blindado (?)
            $stmt = $db->prepare("INSERT INTO activos (serial, nombre, categoria, estado, descripcion, fecha_registro) VALUES (?, ?, ?, ?, ?, ?)");
            
            // Ejecutamos pasando los 6 parámetros
            $stmt->execute([$serial, $nombre, $categoria, $estado, $descripcion, $fecha_actual]);
            
            header("Location: registrar_activo.php?guardado=1");
            exit();
            
        } catch (PDOException $e) {
            if ($e->getCode() == 23000) {
                $error = "Error de Integridad: El serial '$serial' ya está asignado a otro equipo en el sistema.";
            } else {
                $error = "Falla estructural en la base de datos: " . $e->getMessage();
            }
        }
    } else {
        $error = "Control de campos: Por favor, completa Serial, Nombre y Categoría. Son obligatorios.";
    }
}

include 'header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-8">
        
        <?php if (isset($_GET['guardado'])): ?>
            <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert">
                <i class="fa-solid fa-circle-check me-2"></i> Activo registrado con éxito.
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger shadow-sm">
                <i class="fa-solid fa-triangle-exclamation me-2"></i> <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <div class="card custom-card p-5">
            <h3 class="fw-bold text-secondary mb-4"><i class="fa-solid fa-barcode text-success me-2"></i> Registro de Activos</h3>
            
            <form method="POST" action="registrar_activo.php">
                <div class="mb-3">
                    <label class="form-label fw-semibold text-muted">Serial del Equipo</label>
                    <input type="text" name="serial" class="form-control form-control-lg" required autofocus>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold text-muted">Nombre</label>
                    <input type="text" name="nombre" class="form-control" required>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-semibold text-muted">Categoría</label>
                        <select name="categoria" class="form-select" required>
                            <option value="">Seleccione...</option>
                            <option value="Computación">Computación</option>
                            <option value="Redes">Redes</option>
                            <option value="Componentes">Componentes</option>
                            <option value="Periféricos">Periféricos</option>
                        </select>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-semibold text-muted">Estado</label>
                        <select name="estado" class="form-select">
                            <option value="En Almacén">En Almacén</option>
                            <option value="Asignado">Asignado</option>
                        </select>
                    </div>
                </div>

                <div class="mb-4">
                    <label class="form-label fw-semibold text-muted">Especificaciones (Descripción)</label>
                    <textarea name="descripcion" class="form-control" rows="2"></textarea>
                </div>

                <div class="d-flex justify-content-end gap-2">
                    <a href="inventario.php" class="btn btn-outline-secondary px-4">Ver Inventario</a>
                    <button type="submit" class="btn btn-success px-5 fw-bold">Guardar</button>
                </div>
            </form>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>