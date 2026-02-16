-- includes/database.sql
-- CREATE DATABASE IF NOT EXISTS license_server;
-- USE license_server;

-- Tabla de administradores
CREATE TABLE admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    email VARCHAR(100),
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    last_login TIMESTAMP NULL
);

-- Tabla de clientes
CREATE TABLE clients (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100),
    company VARCHAR(100),
    phone VARCHAR(20),
    address TEXT,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_email (email)
);

-- Tabla de productos
CREATE TABLE products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    price DECIMAL(10,2),
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabla principal de licencias
CREATE TABLE licenses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    license_key VARCHAR(64) UNIQUE NOT NULL,
    client_id INT NOT NULL,
    product_id INT NOT NULL,
    
    -- Identificador (dominio o hardware)
    machine_id VARCHAR(255) NOT NULL,
    machine_id_type ENUM('domain', 'hardware') DEFAULT 'domain',
    
    -- Fechas
    issued_date DATE NOT NULL,
    expiration_date DATE NOT NULL,
    last_heartbeat DATETIME NULL,
    
    -- Configuración
    max_offline_days INT DEFAULT 90,
    auto_renew BOOLEAN DEFAULT TRUE,
    is_active BOOLEAN DEFAULT TRUE,
    is_revoked BOOLEAN DEFAULT FALSE,
    
    -- Metadatos (URL personalizada, features, etc)
    license_metadata JSON,
    
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (client_id) REFERENCES clients(id),
    FOREIGN KEY (product_id) REFERENCES products(id),
    
    INDEX idx_machine (machine_id),
    INDEX idx_expiration (expiration_date),
    INDEX idx_license_key (license_key),
    INDEX idx_status (is_active, is_revoked)
);

-- Tabla de heartbeat logs
CREATE TABLE heartbeat_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    license_id INT NOT NULL,
    machine_id VARCHAR(255) NOT NULL,
    ip_address VARCHAR(45),
    user_agent TEXT,
    response_time INT, -- milisegundos
    request_data JSON, -- JSON completo del request recibido
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (license_id) REFERENCES licenses(id),
    INDEX idx_license (license_id),
    INDEX idx_created (created_at)
);

-- Tabla para rate limiting
CREATE TABLE rate_limits (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ip_address VARCHAR(45) NOT NULL,
    action VARCHAR(50) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    INDEX idx_ip_action (ip_address, action),
    INDEX idx_created (created_at)
);

-- Tabla de eventos de auditoría
CREATE TABLE audit_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    admin_id INT,
    action VARCHAR(100) NOT NULL,
    details JSON,
    ip_address VARCHAR(45),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (admin_id) REFERENCES admins(id),
    INDEX idx_admin (admin_id),
    INDEX idx_created (created_at)
);

-- Insertar admin por defecto (usuario: admin, contraseña: Admin123!)
-- La contraseña se cambiará en el primer acceso
INSERT INTO admins (username, password_hash, email) VALUES 
('admin', '$2y$10$tbPj3wDsFTgGerhtewxGl.bjLbQ19kCdCjcjAkOdGTj8bGPHE7sY6', 'admin@localhost');

-- Insertar datos de ejemplo
INSERT INTO clients (name, email, company) VALUES 
('Cliente Demo', 'cliente@demo.com', 'Demo Corp S.L.'),
('Empresa Test', 'test@empresa.com', 'Test Inc.');

INSERT INTO products (name, description, price) VALUES 
('Software Pro', 'Versión profesional con todas las características', 299.99),
('Software Basic', 'Versión básica', 99.99);

-- Crear usuario para cambiar contraseña (ejecutar después de instalar)
-- UPDATE admins SET password_hash = ? WHERE id = 1;