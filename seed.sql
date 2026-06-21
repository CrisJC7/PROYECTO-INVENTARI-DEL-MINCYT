-- Cargar Roles base
INSERT INTO roles (nombre_rol) VALUES ('Admin'), ('Operador'), ('Auditor');

-- Cargar Departamentos iniciales
INSERT INTO departamentos (nombre_depto) VALUES ('Soporte Técnico'), ('Recursos Humanos'), ('Administración'), ('Almacén');

-- Cargar Categorías base
INSERT INTO categorias (nombre_cat) VALUES ('Computación'), ('Periféricos'), ('Redes'), ('Oficina');

-- Crear usuario administrador inicial (La contraseña es 'admin123')
-- Nota: En producción, nunca guardes claves así, esto es solo para el arranque inicial.
INSERT INTO usuarios (cedula, nombre, password_hash, id_rol) 
VALUES ('00000000', 'Administrador Global', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 1);
