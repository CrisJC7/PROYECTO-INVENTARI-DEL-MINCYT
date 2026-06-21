<?php
session_start();
if (!isset($_SESSION['usuario']) || $_SESSION['id_rol'] != 1) {
    header("Location: index.php");
    exit();
}
require 'conexion.php';

// LÓGICA DE BORRADO (Si viene un ID por la URL, eliminamos)
if (isset($_GET['eliminar'])) {
    $id_del = (int)$_GET['eliminar'];
    $stmt = $db->prepare("DELETE FROM usuarios WHERE id_usuario = ?");
    $stmt->execute([$id_del]);
    header("Location: gestion_usuarios.php"); // Recargamos para limpiar la URL
    exit();
}

// PROCESAR FORMULARIO DE CREACIÓN
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['crear_usuario'])) {
    $cedula = trim($_POST['cedula']);
    $nombre = trim($_POST['nombre']); // Nuevo campo
    $clave = $_POST['clave'];
    $id_rol = (int)$_POST['id_rol'];

    $clave_hash = password_hash($clave, PASSWORD_DEFAULT);

    try {
        // Incluimos 'nombre' en el INSERT
        $stmt = $db->prepare("INSERT INTO usuarios (cedula, nombre, password_hash, id_rol, activo) VALUES (?, ?, ?, ?, 1)");
        $stmt->execute([$cedula, $nombre, $clave_hash, $id_rol]);
        $mensaje = "Usuario creado con éxito.";
    } catch (PDOException $e) {
        $error = "Error al crear: " . $e->getMessage();
    }
}

$usuarios = $db->query("SELECT * FROM usuarios")->fetchAll(PDO::FETCH_ASSOC);
include 'header.php';
?>

<div class="container py-4">
    <div class="row">
        <div class="col-md-4">
            <div class="card p-4">
                <h4><i class="fa-solid fa-user-plus"></i> Nuevo Usuario</h4>
                <form method="POST">
                    <div class="mb-3">
                        <label>Nombre Completo</label>
                        <input type="text" name="nombre" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label>Cédula</label>
                        <input type="text" name="cedula" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label>Contraseña</label>
                        <input type="password" name="clave" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label>Rol</label>
                        <select name="id_rol" class="form-select">
                            <option value="1">Admin</option>
                            <option value="2">Encargado</option>
                            <option value="3">Operador</option>
                        </select>
                    </div>
                    <button type="submit" name="crear_usuario" class="btn btn-primary w-100">Registrar</button>
                </form>
            </div>
        </div>

        <div class="col-md-8">
            <table class="table">
                <thead>
                    <tr><th>Nombre</th><th>Cédula</th><th>Acciones</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($usuarios as $u): ?>
                    <tr>
                        <td><?= htmlspecialchars($u['nombre']) ?></td>
                        <td><?= htmlspecialchars($u['cedula']) ?></td>
                        <td>
                            <a href="gestion_usuarios.php?eliminar=<?= $u['id_usuario'] ?>" 
                               class="btn btn-danger btn-sm" 
                               onclick="return confirm('¿Seguro que deseas eliminar este usuario?')">
                               <i class="fa-solid fa-trash"></i>
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>