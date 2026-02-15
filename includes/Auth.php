<?php
// includes/Auth.php
require_once 'config.php';

class Auth {
    private $db;
    
    public function __construct() {
        $this->db = getDB();
    }
    
    public function login($username, $password, $csrf_token) {
        // Verificar CSRF
        if (!verifyCSRFToken($csrf_token)) {
            error_log("Login: Error CSRF token - username: $username");
            return ['success' => false, 'error' => 'Error de seguridad'];
        }
        
        // Rate limiting
        if (!checkRateLimit($_SERVER['REMOTE_ADDR'], 'login')) {
            error_log("Login: Rate limit excedido para IP: " . $_SERVER['REMOTE_ADDR']);
            return ['success' => false, 'error' => 'Demasiados intentos. Espere 1 hora.'];
        }
        
        // Usar consulta preparada
        error_log("Login intento: usuario=$username");
        try {
            $stmt = $this->db->prepare("SELECT id, username, password_hash FROM admins WHERE username = ? AND is_active = 1");
            if (!$stmt) {
                error_log("Login: Error en prepare - " . $this->db->error);
                return ['success' => false, 'error' => 'Error del sistema'];
            }
            $stmt->bind_param("s", $username);
            $stmt->execute();
            $stmt->store_result();  // Traer resultados al cliente
            $stmt->bind_result($id, $usr, $hash);
            
            if (!$stmt->fetch()) {
                $stmt->close();
                error_log("Intento de login fallido - usuario no encontrado: $username");
                return ['success' => false, 'error' => 'Credenciales inválidas'];
            }
            $stmt->close();  // Cerrar la sentencia
        } catch (Exception $e) {
            error_log("Login: Excepción - " . $e->getMessage());
            return ['success' => false, 'error' => 'Error del sistema'];
        }
        
        $admin = ['id' => $id, 'username' => $usr, 'password_hash' => $hash];
        
        // Verificar password con password_verify
        if (password_verify($password, $admin['password_hash'])) {
            // Regenerar ID de sesión por seguridad
            session_regenerate_id(true);
            
            $_SESSION['admin_logged_in'] = true;
            $_SESSION['admin_id'] = $admin['id'];
            $_SESSION['admin_username'] = $admin['username'];
            $_SESSION['login_time'] = time();
            
            return ['success' => true];
        } else {
            error_log("Intento de login fallido - password incorrecto para: $username");
            return ['success' => false, 'error' => 'Credenciales inválidas'];
        }
    }
    
    public function checkSession() {
        if (empty($_SESSION['admin_logged_in'])) {
            return false;
        }
        
        // Verificar timeout de sesión
        if (time() - $_SESSION['login_time'] > SESSION_TIMEOUT) {
            $this->logout();
            return false;
        }
        
        return true;
    }
    
    public function logout() {
        $_SESSION = array();
        session_destroy();
    }
    
    public function changePassword($admin_id, $current_password, $new_password, $csrf_token) {
        if (!verifyCSRFToken($csrf_token)) {
            return ['success' => false, 'error' => 'Error de seguridad'];
        }
        
        // Obtener hash actual
        $stmt = $this->db->prepare("SELECT password_hash FROM admins WHERE id = ?");
        $stmt->bind_param("i", $admin_id);
        $stmt->execute();
        $stmt->store_result();  // Traer resultados al cliente
        $stmt->bind_result($hash);
        if (!$stmt->fetch()) {
            $stmt->close();
            return ['success' => false, 'error' => 'Usuario no encontrado'];
        }
        $stmt->close();  // Cerrar la sentencia
        $admin = ['password_hash' => $hash];
        
        if (!password_verify($current_password, $admin['password_hash'])) {
            return ['success' => false, 'error' => 'Contraseña actual incorrecta'];
        }
        
        // Validar fortaleza de nueva contraseña
        if (strlen($new_password) < 8) {
            return ['success' => false, 'error' => 'La contraseña debe tener al menos 8 caracteres'];
        }
        
        if (!preg_match('/[A-Z]/', $new_password) || !preg_match('/[a-z]/', $new_password) || !preg_match('/[0-9]/', $new_password)) {
            return ['success' => false, 'error' => 'La contraseña debe contener mayúsculas, minúsculas y números'];
        }
        
        // Hashear nueva contraseña
        $new_hash = password_hash($new_password, PASSWORD_DEFAULT);
        
        $stmt = $this->db->prepare("UPDATE admins SET password_hash = ? WHERE id = ?");
        $stmt->bind_param("si", $new_hash, $admin_id);
        
        if ($stmt->execute()) {
            $stmt->close();
            return ['success' => true];
        } else {
            $stmt->close();
            return ['success' => false, 'error' => 'Error al actualizar contraseña'];
        }
    }
    
    public function createAdmin($username, $password, $email) {
        // Solo usar para crear el primer admin
        $password_hash = password_hash($password, PASSWORD_DEFAULT);
        
        $stmt = $this->db->prepare("INSERT INTO admins (username, password_hash, email, is_active) VALUES (?, ?, ?, 1)");
        $stmt->bind_param("sss", $username, $password_hash, $email);
        $result = $stmt->execute();
        $stmt->close();
        return $result;
    }
}
?>