<?php
session_start();
if (!isset($_SESSION['usuario'])) {
    header("Location: login.php");
    exit();
}
require 'conexion.php';

// 1. Validar que recibimos un ID
if (!isset($_GET['id'])) {
    header("Location: inventario.php");
    exit();
}
$id = $_GET['id'];

// 2. RECUPERAR DATOS PRIMERO (El orden define la seguridad)
$stmt_select = $db->prepare("SELECT * FROM activos WHERE id = ?");
$stmt_select->execute([$id]);
$activo = $stmt_select->fetch(PDO::FETCH_ASSOC);

if (!$activo) {
    $_SESSION['mensaje_sistema'] = "Error: El registro solicitado no existe en la base de datos.";
    $_SESSION['tipo_mensaje'] = "danger";
    header("Location: inventario.php");
    exit();
}

// 3. EL MURO LÓGICO (Protección de auditoría)
if ($activo['estado'] == 'Desincorporado') {
    $_SESSION['mensaje_sistema'] = "Violación de acceso: No puedes editar un equipo desincorporado. Es un registro histórico inmutable.";
    $_SESSION['tipo_mensaje'] = "danger";
    header("Location: inventario.php?tab=desincorporados");
    exit();
}

// 4. Lógica de Guardado (Protegida)
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $serial = trim($_POST['serial']);
    $nombre = trim($_POST['nombre']);
    $categoria = trim($_POST['categoria']);
    $estado = $_POST['estado'];
    $descripcion = trim($_POST['descripcion'] ?? ''); // Recuperamos la simetría de datos

    $sql_update = "UPDATE activos SET serial = ?, nombre = ?, categoria = ?, estado = ?, descripcion = ? WHERE id = ?";
    $stmt = $db->prepare($sql_update);
    
    if ($stmt->execute([$serial, $nombre, $categoria, $estado, $descripcion, $id])) {
        $_SESSION['mensaje_sistema'] = "Activo actualizado correctamente.";
        $_SESSION['tipo_mensaje'] = "success";
        header("Location: inventario.php");
        exit();
    }
}

include 'header.php';
?>

<style>
    .card-edit { border: none; border-radius: 16px; overflow: hidden; box-shadow: 0 10px 25px rgba(0,0,0,0.05); }
    .card-header-edit { background: #f8fafc; border-bottom: 1px solid #e2e8f0; padding: 1.5rem; }
    .form-floating > .form-control:focus { border-color: #38bdf8; box-shadow: 0 0 0 0.25rem rgba(56, 189, 248, 0.25); }
    .btn-save { padding: 0.8rem 2rem; border-radius: 8px; transition: all 0.3s ease; }
    .btn-save:hover { transform: translateY(-2px); }
</style>

<div class="container-fluid px-0">
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="inventario.php" class="text-decoration-none text-muted">Inventario</a></li>
            <li class="breadcrumb-item active fw-bold text-primary">Editar: <?php echo htmlspecialchars($activo['nombre']); ?></li>
        </ol>
    </nav>

    <div class="row justify-content-center">
        <div class="col-lg-8 col-xl-6">
            <div class="card card-edit border-0">
                <div class="card-header-edit">
                    <h4 class="mb-1 fw-bold text-dark"><i class="fa-solid fa-pen-to-square text-primary me-2"></i> Actualizar Activo</h4>
                    <p class="text-muted small mb-0">Editando información del activo con ID #<?php echo $activo['id']; ?></p>
                </div>
                
                <div class="card-body p-4">
                    <form method="POST" class="needs-validation" novalidate>
                        <div class="form-floating mb-3">
                            <input type="text" name="serial" class="form-control" id="serial" placeholder="Serial" 
                                   value="<?php echo htmlspecialchars($activo['serial']); ?>" required>
                            <label for="serial">Número de Serial</label>
                        </div>

                        <div class="form-floating mb-3">
                            <input type="text" name="nombre" class="form-control" id="nombre" placeholder="Nombre" 
                                   value="<?php echo htmlspecialchars($activo['nombre']); ?>" required>
                            <label for="nombre">Nombre del Equipo</label>
                        </div>

                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="form-floating mb-3">
                                    <select name="categoria" class="form-select" id="categoria">
                                        <option value="Computación" <?php echo ($activo['categoria'] == 'Computación') ? 'selected' : ''; ?>>Computación</option>
                                        <option value="Redes" <?php echo ($activo['categoria'] == 'Redes') ? 'selected' : ''; ?>>Redes</option>
                                        <option value="Componentes" <?php echo ($activo['categoria'] == 'Componentes') ? 'selected' : ''; ?>>Componentes</option>
                                        <option value="Periféricos" <?php echo ($activo['categoria'] == 'Periféricos') ? 'selected' : ''; ?>>Periféricos</option>
                                    </select>
                                    <label for="categoria">Categoría</label>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-floating mb-3">
                                    <select name="estado" class="form-select" id="estado">
                                        <option value="En Almacén" <?php echo ($activo['estado'] == 'En Almacén') ? 'selected' : ''; ?>>En Almacén</option>
                                        <option value="Asignado" <?php echo ($activo['estado'] == 'Asignado') ? 'selected' : ''; ?>>Asignado</option>
                                        <option value="En Reparación" <?php echo ($activo['estado'] == 'En Reparación') ? 'selected' : ''; ?>>En Reparación</option>
                                    </select>
                                    <label for="estado">Estado Operativo</label>
                                </div>
                            </div>
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-semibold text-muted small ms-1">Especificaciones (Descripción)</label>
                            <textarea name="descripcion" class="form-control" rows="3"><?php echo htmlspecialchars($activo['descripcion'] ?? ''); ?></textarea>
                        </div>

                        <div class="mt-4 pt-3 border-top d-flex justify-content-end gap-2">
                            <a href="inventario.php" class="btn btn-light px-4 text-muted fw-semibold">Cancelar</a>
                            <button type="submit" class="btn btn-primary btn-save fw-bold shadow-sm">
                                <i class="fa-solid fa-floppy-disk me-2"></i> Guardar Cambios
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>