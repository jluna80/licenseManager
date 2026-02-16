<?php
// includes/Manager.php
require_once 'config.php';

class Manager {
    private $db;
    
    public function __construct() {
        $this->db = getDB();
    }
    
    // ==================== CLIENTES ====================
    
    /**
     * Obtener todos los clientes
     */
    public function getAllClients($active_only = true) {
        $query = "SELECT * FROM clients";
        if ($active_only) {
            $query .= " WHERE is_active = 1";
        }
        $query .= " ORDER BY name ASC";
        
        $result = $this->db->query($query);
        $clients = [];
        while ($row = $result->fetch_assoc()) {
            $clients[] = $row;
        }
        return $clients;
    }
    
    /**
     * Obtener un cliente por ID
     */
    public function getClientById($id) {
        $stmt = $this->db->prepare("SELECT id, name, email, company, phone, address, is_active, created_at FROM clients WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        
        $results = getStmtAsArrays($stmt);
        return !empty($results) ? $results[0] : null;
    }
    
    /**
     * Crear un nuevo cliente
     */
    public function createClient($name, $email, $company, $phone = '', $address = '') {
        // Validaciones
        if (empty($name) || strlen($name) < 3) {
            return ['success' => false, 'error' => 'El nombre debe tener al menos 3 caracteres'];
        }
        
        if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'error' => 'Email inválido'];
        }
        
        // Verificar si el email ya existe
        if (!empty($email)) {
            $stmt = $this->db->prepare("SELECT id FROM clients WHERE email = ?");
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $stmt->store_result();
            if ($stmt->num_rows > 0) {
                $stmt->close();
                return ['success' => false, 'error' => 'Email ya registrado'];
            }
            $stmt->close();
        }
        
        $stmt = $this->db->prepare("INSERT INTO clients (name, email, company, phone, address) VALUES (?, ?, ?, ?, ?)");
        if (!$stmt) {
            error_log("Error en prepare createClient: " . $this->db->error);
            return ['success' => false, 'error' => 'Error del sistema'];
        }
        
        $stmt->bind_param("sssss", $name, $email, $company, $phone, $address);
        
        if ($stmt->execute()) {
            $client_id = $this->db->insert_id;
            $stmt->close();
            return ['success' => true, 'id' => $client_id, 'message' => 'Cliente creado exitosamente'];
        } else {
            error_log("Error al crear cliente: " . $this->db->error);
            $stmt->close();
            return ['success' => false, 'error' => 'Error al crear cliente'];
        }
    }
    
    /**
     * Actualizar un cliente
     */
    public function updateClient($id, $name, $email, $company, $phone = '', $address = '') {
        // Validaciones
        if (empty($name) || strlen($name) < 3) {
            return ['success' => false, 'error' => 'El nombre debe tener al menos 3 caracteres'];
        }
        
        if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'error' => 'Email inválido'];
        }
        
        // Verificar si el email ya existe en otro cliente
        if (!empty($email)) {
            $stmt = $this->db->prepare("SELECT id FROM clients WHERE email = ? AND id != ?");
            $stmt->bind_param("si", $email, $id);
            $stmt->execute();
            $stmt->store_result();
            if ($stmt->num_rows > 0) {
                $stmt->close();
                return ['success' => false, 'error' => 'Email ya registrado en otro cliente'];
            }
            $stmt->close();
        }
        
        $stmt = $this->db->prepare("UPDATE clients SET name = ?, email = ?, company = ?, phone = ?, address = ? WHERE id = ?");
        if (!$stmt) {
            error_log("Error en prepare updateClient: " . $this->db->error);
            return ['success' => false, 'error' => 'Error del sistema'];
        }
        
        $stmt->bind_param("sssssi", $name, $email, $company, $phone, $address, $id);
        
        if ($stmt->execute()) {
            $stmt->close();
            return ['success' => true, 'message' => 'Cliente actualizado exitosamente'];
        } else {
            error_log("Error al actualizar cliente: " . $this->db->error);
            $stmt->close();
            return ['success' => false, 'error' => 'Error al actualizar cliente'];
        }
    }
    
    /**
     * Desactivar/Activar un cliente
     */
    public function toggleClient($id, $is_active) {
        $stmt = $this->db->prepare("UPDATE clients SET is_active = ? WHERE id = ?");
        if (!$stmt) {
            return ['success' => false, 'error' => 'Error del sistema'];
        }
        
        $stmt->bind_param("ii", $is_active, $id);
        
        if ($stmt->execute()) {
            $stmt->close();
            $action = $is_active ? 'activado' : 'desactivado';
            return ['success' => true, 'message' => 'Cliente ' . $action . ' exitosamente'];
        } else {
            $stmt->close();
            return ['success' => false, 'error' => 'Error al actualizar cliente'];
        }
    }
    
    // ==================== PRODUCTOS ====================
    
    /**
     * Obtener todos los productos
     */
    public function getAllProducts($active_only = true) {
        $query = "SELECT * FROM products";
        if ($active_only) {
            $query .= " WHERE is_active = 1";
        }
        $query .= " ORDER BY name ASC";
        
        $result = $this->db->query($query);
        $products = [];
        while ($row = $result->fetch_assoc()) {
            $products[] = $row;
        }
        return $products;
    }
    
    /**
     * Obtener un producto por ID
     */
    public function getProductById($id) {
        $stmt = $this->db->prepare("SELECT id, name, description, price, is_active, created_at FROM products WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        
        $results = getStmtAsArrays($stmt);
        return !empty($results) ? $results[0] : null;
    }
    
    /**
     * Crear un nuevo producto
     */
    public function createProduct($name, $description = '', $price = 0) {
        // Validaciones
        if (empty($name) || strlen($name) < 3) {
            return ['success' => false, 'error' => 'El nombre debe tener al menos 3 caracteres'];
        }
        
        $price = floatval($price);
        if ($price < 0) {
            return ['success' => false, 'error' => 'El precio no puede ser negativo'];
        }
        
        $stmt = $this->db->prepare("INSERT INTO products (name, description, price) VALUES (?, ?, ?)");
        if (!$stmt) {
            error_log("Error en prepare createProduct: " . $this->db->error);
            return ['success' => false, 'error' => 'Error del sistema'];
        }
        
        $stmt->bind_param("ssd", $name, $description, $price);
        
        if ($stmt->execute()) {
            $product_id = $this->db->insert_id;
            $stmt->close();
            return ['success' => true, 'id' => $product_id, 'message' => 'Producto creado exitosamente'];
        } else {
            error_log("Error al crear producto: " . $this->db->error);
            $stmt->close();
            return ['success' => false, 'error' => 'Error al crear producto'];
        }
    }
    
    /**
     * Actualizar un producto
     */
    public function updateProduct($id, $name, $description = '', $price = 0) {
        // Validaciones
        if (empty($name) || strlen($name) < 3) {
            return ['success' => false, 'error' => 'El nombre debe tener al menos 3 caracteres'];
        }
        
        $price = floatval($price);
        if ($price < 0) {
            return ['success' => false, 'error' => 'El precio no puede ser negativo'];
        }
        
        $stmt = $this->db->prepare("UPDATE products SET name = ?, description = ?, price = ? WHERE id = ?");
        if (!$stmt) {
            error_log("Error en prepare updateProduct: " . $this->db->error);
            return ['success' => false, 'error' => 'Error del sistema'];
        }
        
        $stmt->bind_param("ssdi", $name, $description, $price, $id);
        
        if ($stmt->execute()) {
            $stmt->close();
            return ['success' => true, 'message' => 'Producto actualizado exitosamente'];
        } else {
            error_log("Error al actualizar producto: " . $this->db->error);
            $stmt->close();
            return ['success' => false, 'error' => 'Error al actualizar producto'];
        }
    }
    
    /**
     * Desactivar/Activar un producto
     */
    public function toggleProduct($id, $is_active) {
        $stmt = $this->db->prepare("UPDATE products SET is_active = ? WHERE id = ?");
        if (!$stmt) {
            return ['success' => false, 'error' => 'Error del sistema'];
        }
        
        $stmt->bind_param("ii", $is_active, $id);
        
        if ($stmt->execute()) {
            $stmt->close();
            $action = $is_active ? 'activado' : 'desactivado';
            return ['success' => true, 'message' => 'Producto ' . $action . ' exitosamente'];
        } else {
            $stmt->close();
            return ['success' => false, 'error' => 'Error al actualizar producto'];
        }
    }
    
    // ==================== LICENCIAS ====================
    
    /**
     * Obtener una licencia por ID con detalles completos
     */
    public function getLicenseById($id) {
        $stmt = $this->db->prepare("
            SELECT l.id, l.license_key, l.client_id, l.product_id, l.machine_id, l.machine_id_type,
                   l.issued_date, l.expiration_date, l.last_heartbeat, l.max_offline_days, l.auto_renew,
                   l.is_active, l.is_revoked, l.license_metadata, l.created_at, l.updated_at,
                   c.name as client_name, c.email as client_email, c.company as client_company,
                   p.name as product_name, p.description as product_description, p.price as product_price
            FROM licenses l
            JOIN clients c ON l.client_id = c.id
            JOIN products p ON l.product_id = p.id
            WHERE l.id = ?
        ");
        
        if (!$stmt) {
            return null;
        }
        
        $stmt->bind_param("i", $id);
        $stmt->execute();
        
        $results = getStmtAsArrays($stmt);
        return !empty($results) ? $results[0] : null;
    }
    
    /**
     * Revocar una licencia
     */
    public function revokeLicense($id) {
        $stmt = $this->db->prepare("UPDATE licenses SET is_revoked = 1 WHERE id = ?");
        if (!$stmt) {
            error_log("Error en prepare revokeLicense: " . $this->db->error);
            return ['success' => false, 'error' => 'Error del sistema'];
        }
        
        $stmt->bind_param("i", $id);
        
        if ($stmt->execute()) {
            $stmt->close();
            return ['success' => true, 'message' => 'Licencia revocada exitosamente'];
        } else {
            error_log("Error al revocar licencia: " . $this->db->error);
            $stmt->close();
            return ['success' => false, 'error' => 'Error al revocar licencia'];
        }
    }
    
    /**
     * Obtener estadísticas de heartbeat para una licencia
     */
    public function getLicenseHeartbeats($license_id, $limit = 10) {
        $stmt = $this->db->prepare("
            SELECT id, license_id, machine_id, ip_address, response_time, created_at
            FROM heartbeat_logs
            WHERE license_id = ?
            ORDER BY created_at DESC
            LIMIT ?
        ");
        
        if (!$stmt) {
            return [];
        }
        
        $stmt->bind_param("ii", $license_id, $limit);
        $stmt->execute();
        
        return getStmtAsArrays($stmt);
    }
    
    /**
     * Activar una licencia revocada
     */
    public function activateLicense($id) {
        $stmt = $this->db->prepare("UPDATE licenses SET is_revoked = 0 WHERE id = ?");
        if (!$stmt) {
            error_log("Error en prepare activateLicense: " . $this->db->error);
            return ['success' => false, 'error' => 'Error del sistema'];
        }
        
        $stmt->bind_param("i", $id);
        
        if ($stmt->execute()) {
            $stmt->close();
            return ['success' => true, 'message' => 'Licencia activada exitosamente'];
        } else {
            error_log("Error al activar licencia: " . $this->db->error);
            $stmt->close();
            return ['success' => false, 'error' => 'Error al activar licencia'];
        }
    }
    
    /**
     * Actualizar detalles de una licencia
     */
    public function updateLicense($id, $days, $custom_url = '', $features = [], $auto_renew = null) {
        // Calcular nueva fecha de expiración
        $expiration_date = date('Y-m-d', strtotime("+$days days"));
        
        // Preparar metadatos
        $license = $this->getLicenseById($id);
        if (!$license) {
            return ['success' => false, 'error' => 'Licencia no encontrada'];
        }
        
        $metadata = json_decode($license['license_metadata'] ?? '{}', true);
        
        if (!empty($custom_url)) {
            $metadata['license_server'] = $custom_url;
        }
        
        if (!empty($features)) {
            $metadata['features'] = $features;
        }
        
        $metadata_json = json_encode($metadata);
        
        // Si auto_renew es null, mantener el valor actual
        if ($auto_renew === null) {
            $auto_renew = (bool)$license['auto_renew'];
        }
        
        $stmt = $this->db->prepare("
            UPDATE licenses 
            SET expiration_date = ?, license_metadata = ?, auto_renew = ? 
            WHERE id = ?
        ");
        
        if (!$stmt) {
            error_log("Error en prepare updateLicense: " . $this->db->error);
            return ['success' => false, 'error' => 'Error del sistema'];
        }
        
        $auto_renew_int = $auto_renew ? 1 : 0;
        $stmt->bind_param("ssii", $expiration_date, $metadata_json, $auto_renew_int, $id);
        
        if ($stmt->execute()) {
            $stmt->close();
            return ['success' => true, 'message' => 'Licencia actualizada exitosamente'];
        } else {
            error_log("Error al actualizar licencia: " . $this->db->error);
            $stmt->close();
            return ['success' => false, 'error' => 'Error al actualizar licencia'];
        }
    }
    
    /**
     * Actualizar auto_renew de una licencia
     */
    public function setAutoRenew($id, $auto_renew) {
        $auto_renew_int = $auto_renew ? 1 : 0;
        $stmt = $this->db->prepare("UPDATE licenses SET auto_renew = ? WHERE id = ?");
        if (!$stmt) {
            return ['success' => false, 'error' => 'Error del sistema'];
        }
        
        $stmt->bind_param("ii", $auto_renew_int, $id);
        
        if ($stmt->execute()) {
            $stmt->close();
            $status = $auto_renew ? 'activado' : 'desactivado';
            return ['success' => true, 'message' => 'Auto-renovación ' . $status];
        } else {
            $stmt->close();
            return ['success' => false, 'error' => 'Error al actualizar auto-renovación'];
        }
    }
}
?>


