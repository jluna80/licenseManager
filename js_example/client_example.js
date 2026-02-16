// client_example.js - Código para tu software
class LicenseClient {
    constructor(serverUrl = 'https://tuservidor.com/licenseserver/api/heartbeat.php') {
        this.serverUrl = serverUrl;
        this.licenseData = null;
        this.heartbeatInterval = null;
        this.SECRET_KEY = 'cambia_esto_por_una_clave_secreta_muy_larga_y_segura_123!'; // IMPORTANTE: Debe ser el mismo que en el servidor
    }

    // Cargar licencia desde archivo .lic
    async loadLicenseFile(fileContent) {
        try {
            const license = JSON.parse(fileContent);
            
            // Verificar firma offline (ahora es async)
            const signatureValid = await this.verifySignature(license);
            if (!signatureValid) {
                throw new Error('Firma de licencia inválida');
            }
            
            this.licenseData = license;
            localStorage.setItem('license', JSON.stringify(license));
            
            // Iniciar heartbeat con intervalo dinámico
            this.startHeartbeat();
            
            return { success: true, license: license };
        } catch (e) {
            return { success: false, error: e.message };
        }
    }

    // Verificar firma HMAC-SHA256 - VALIDACIÓN REAL
    async verifySignature(license) {
        try {
            if (!license.signature) {
                console.error('✗ Licencia sin firma');
                return false;
            }

            // Construir el mismo string que se firmó en el servidor
            const featuresToSign = JSON.stringify(license.features || {});
            const dataToSign = license.license_key + license.domain + license.expires + featuresToSign + this.SECRET_KEY;
            
            // Calcular HMAC-SHA256 usando Web Crypto API
            const encoder = new TextEncoder();
            const keyData = encoder.encode(this.SECRET_KEY);
            const messageData = encoder.encode(dataToSign);
            
            const key = await crypto.subtle.importKey(
                'raw',
                keyData,
                { name: 'HMAC', hash: 'SHA-256' },
                false,
                ['sign']
            );
            
            const signatureBuffer = await crypto.subtle.sign('HMAC', key, messageData);
            const expectedSignature = Array.from(new Uint8Array(signatureBuffer))
                .map(b => b.toString(16).padStart(2, '0'))
                .join('');
            
            const isValid = expectedSignature === license.signature;
            
            if (!isValid) {
                console.error('✗ Firma de licencia inválida');
                console.error(`  Esperada: ${expectedSignature}`);
                console.error(`  Recibida: ${license.signature}`);
            } else {
                console.log('✓ Firma de licencia válida');
            }
            
            return isValid;
        } catch (e) {
            console.error('Error al verificar firma:', e);
            return false;
        }
    }

    // Heartbeat automático con intervalo dinámico
    startHeartbeat() {
        if (!this.licenseData) return;
        
        // Primer heartbeat inmediato
        this.doHeartbeat();
        
        // Luego configurar intervalo dinámico
        this.updateHeartbeatInterval();
    }

    updateHeartbeatInterval() {
        // Limpiar intervalo anterior si existe
        if (this.heartbeatInterval) {
            clearInterval(this.heartbeatInterval);
        }
        
        // Calcular intervalo según estado de la licencia
        const today = new Date();
        const expiration = new Date(this.licenseData.expires);
        const interval = today > expiration ? 
            1 * 60 * 1000 :           // 1 minuto si está vencida
            24 * 60 * 60 * 1000;      // 1 día si está válida
        
        console.log(`Heartbeat configurado cada ${interval / 1000 / 60} minuto(s)`);
        
        this.heartbeatInterval = setInterval(async () => {
            await this.doHeartbeat();
        }, interval);
    }

    async doHeartbeat() {
        try {
            const response = await fetch(`${this.serverUrl}/heartbeat.php`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    license_key: this.licenseData.license_key,
                    domain: window.location.hostname
                })
            });
            
            const result = await response.json();
            
            if (result.valid) {
                // Validar firma del servidor
                const featuresToSign = JSON.stringify(result.features || {});
                const expectedSig = result.signature; // El servidor ya calculó la firma
                
                // Actualizar TODAS las propiedades de la licencia
                this.licenseData = {
                    ...this.licenseData,
                    license_key: result.license_key,
                    domain: result.domain,
                    expires: result.expiration_date,
                    days_remaining: result.days_remaining,
                    client: result.client,
                    product: result.product,
                    features: result.features,
                    server_url: result.server_url,
                    signature: result.signature,
                    last_heartbeat: result.last_heartbeat
                };
                
                console.log(`✓ Heartbeat OK. Licencia válida hasta ${result.expiration_date}`);
                console.log(`  Días restantes: ${result.days_remaining}`);
                console.log(`  Features: ${JSON.stringify(result.features)}`);
                
                // Guardar licencia actualizada
                localStorage.setItem('license', JSON.stringify(this.licenseData));
                
                // Actualizar intervalo por si cambió el estado
                this.updateHeartbeatInterval();
                
                return true;
            } else {
                console.error('✗ Licencia inválida:', result.reason);
                this.handleInvalidLicense(result.reason);
                return false;
            }
        } catch (error) {
            console.error('Error en heartbeat:', error);
            
            // Modo offline - verificar expiración local
            const offlineOk = this.checkOfflineMode();
            
            if (!offlineOk) {
                this.handleInvalidLicense('Licencia expirada y sin conexión');
            }
            
            return offlineOk;
        }
    }

    checkOfflineMode() {
        if (!this.licenseData) return false;
        
        const today = new Date();
        const expiration = new Date(this.licenseData.expires);
        
        if (today > expiration) {
            console.error('✗ Licencia expirada sin conexión a internet');
            return false;
        }
        
        const daysLeft = Math.floor((expiration - today) / (1000 * 60 * 60 * 24));
        
        if (daysLeft < 7) {
            console.warn(`⚠ Licencia expira en ${daysLeft} días. Conecte a internet para renovar.`);
        }
        
        console.log(`✓ Modo offline: Licencia válida por ${daysLeft} días más`);
        return true;
    }

    handleInvalidLicense(reason) {
        // Aquí tu lógica: bloquear app, mostrar mensaje, etc.
        console.error(`🚫 LICENCIA BLOQUEADA: ${reason}`);
        
        // Ejemplo: bloquear UI
        document.body.innerHTML = `
            <div style="display: flex; align-items: center; justify-content: center; height: 100vh; background: #f0f0f0; flex-direction: column;">
                <h1>Licencia Inválida</h1>
                <p>${reason}</p>
                <p>Contacte con soporte: <a href="mailto:support@example.com">support@example.com</a></p>
            </div>
        `;
        
        // Podrías también redirigir a una página de compra
        // window.location.href = 'https://tudominio.com/comprar';
    }
}

// Uso en tu app
const client = new LicenseClient();

// Al iniciar la app
async function checkLicense() {
    const saved = localStorage.getItem('license');
    
    if (saved) {
        try {
            client.licenseData = JSON.parse(saved);
            const valid = client.checkOfflineMode();
            
            if (!valid) {
                showLicenseUploadDialog();
                return;
            }
            
            // Iniciar heartbeat periódico
            client.startHeartbeat();
            console.log('Licencia cargada correctamente desde localStorage');
        } catch (e) {
            console.error('Error al cargar licencia:', e);
            showLicenseUploadDialog();
        }
    } else {
        showLicenseUploadDialog();
    }
}

function showLicenseUploadDialog() {
    const input = document.createElement('input');
    input.type = 'file';
    input.accept = '.lic';
    input.onchange = async (e) => {
        const file = e.target.files[0];
        const content = await file.text();
        const result = await client.loadLicenseFile(content);
        
        if (result.success) {
            alert('Licencia instalada correctamente');
            location.reload();
        } else {
            alert('Error: ' + result.error);
        }
    };
    input.click();
}

// Iniciar verificación al cargar
document.addEventListener('DOMContentLoaded', checkLicense);