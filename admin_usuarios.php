<?php
session_start();
require 'conexion.php';

// Seguridad: Solo admin
if (!isset($_SESSION['usuario']) || $_SESSION['usuario'] !== '00000000') {
    die("Acceso denegado.");
}

// 1. Lógica para cambiar estado (Activar/Desactivar)
if (isset($_GET['toggle'])) {
    $stmt = $db->prepare("UPDATE usuarios SET activo = NOT activo WHERE cedula = ?");
    $stmt->execute([$_GET['toggle']]);
    header("Location: admin_usuarios.php");
    exit();
}

// 2. Lógica para crear usuario
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $stmt = $db->prepare("INSERT INTO usuarios (cedula, nombre, password_hash, activo) VALUES (?, ?, ?, 1)");
    $stmt->execute([$_POST['cedula'], $_POST['nombre'], password_hash($_POST['clave'], PASSWORD_DEFAULT)]);
    header("Location: admin_usuarios.php");
    exit();
}

// 3. Obtener lista de usuarios
$usuarios = $db->query("SELECT * FROM usuarios")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Gestión de Usuarios</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container mt-5">
    <a href="index.php" class="btn btn-secondary mb-3">← Volver al Inicio</a>
    
    <div class="row">
        <div class="col-md-4">
            <div class="card shadow p-4">
                <h4>Crear Usuario</h4>
                <form method="POST">
                    <input type="text" name="cedula" placeholder="Cédula" class="form-control mb-2" required>
                    <input type="text" name="nombre" placeholder="Nombre" class="form-control mb-2" required>
                    <input type="password" name="clave" placeholder="Clave" class="form-control mb-2" required>
                    <button type="submit" class="btn btn-primary w-100">Registrar</button>
                </form>
            </div>
        </div>

        <div class="col-md-8">
            <div class="card shadow p-4">
                <h4>Usuarios Registrados</h4>
                <table class="table">
                    <thead><tr><th>Cédula</th><th>Nombre</th><th>Estado</th><th>Acción</th></tr></thead>
                    <tbody>
                        <?php foreach ($usuarios as $u): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($u['cedula']); ?></td>
                            <td><?php echo htmlspecialchars($u['nombre']); ?></td>
                            <td><?php echo $u['activo'] ? '<span class="text-success">Activo</span>' : '<span class="text-danger">Inactivo</span>'; ?></td>
                            <td>
                                <a href="?toggle=<?php echo $u['cedula']; ?>" class="btn btn-sm <?php echo $u['activo'] ? 'btn-warning' : 'btn-success'; ?>">
                                    <?php echo $u['activo'] ? 'Desactivar' : 'Activar'; ?>
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
</body>
</html>
