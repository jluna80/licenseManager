const https = require('https');
const url = require('url');
const { CompactEncrypt, compactDecrypt } = require('jose');

const serverUrl = 'https://infoo.cl/licenseManager/api/heartbeat.php';
const domain = 'sams.enlanube.io';

// Clave para JWE (debe ser de 256 bits = 32 bytes)
const jweSecret = Buffer.from('12345678901234567890123456789012');

// // Ejemplo con crypto de Node.js para generar un HMAC-SHA256 (similar a lo que hace el servidor PHP)
// const crypto = require('crypto');
// const secret = 'mi_secreto'; // Cambia esto por tu clave secreta (debe ser la misma que en el servidor) puede ser un sha256 de tu clave original para asegurar que tenga la longitud correcta
// // El resultado es un Buffer (equivalente a raw binary en PHP)
// const jweSecret = crypto.createHash('sha256').update(secret).digest();

// Datos a enviar al servidor ejemplo de json
const data = {
    "license_key": "9360C79F-F574DD0F-0946C38E",
	"license_key2": "9360C79F-F574DD0F-0946C3ss8E",
	"license_key3": "9360C79F-F574DD0F-0946C3ss8E",
	"license": "9360C79F-F574DD0F-0946C3ss8E",
    "domain": domain
}

// Hacer POST al servidor
async function postDataToServer(payload, isJWE = true) { 
const parsedUrl = new url.URL(serverUrl);
const postData = isJWE ? payload : JSON.stringify(payload);

const options = {
    hostname: parsedUrl.hostname,
    path: parsedUrl.pathname,
    method: 'POST',
    headers: {
        'Content-Type': 'application/json',
        'Content-Length': Buffer.byteLength(postData)
    }
};

const req = https.request(options, (res) => {
    let responseData = '';
    
    res.on('data', (chunk) => {
        responseData += chunk;
    });
    
    res.on('end', () => {
        console.log('Status:', res.statusCode);
        console.log('Response:', responseData);
    });
});

req.on('error', (error) => {
    console.error('Error:', error);
});

req.write(postData);
req.end();
}

async function readJWE(jweString) {
    try { 
        const { plaintext } = await compactDecrypt(jweString, jweSecret);
        const decryptedData = JSON.parse(new TextDecoder().decode(plaintext));
        console.log('Datos desencriptados:', decryptedData);
    } catch (error) {
        console.error('Error al leer JWE:', error.message);
    }
}   

// funcion para crear un JWE
async function createJWE(jsonData) {
    try {
        const jwe = await new CompactEncrypt(
            Buffer.from(JSON.stringify(jsonData))
        )
            .setProtectedHeader({ alg: 'dir', enc: 'A256GCM' })
            .encrypt(jweSecret);
        return jwe.toString();
    } catch (error) {
        console.error('Error al crear JWE:', error);
    }
}

// Test: Crear un JWE válido y luego desencriptarlo
async function testJWE() {
    try {
            
        const jweToken = await createJWE(data);
        console.log('\n=== Test JWE ===');
        console.log('Token creado:', jweToken);
        
        // Desencriptar el token creado
        await readJWE(jweToken);
    } catch (error) {
        console.error('Error en test:', error);
    }
}

// ejemplo de un post encriptado con JWE
createJWE(data).then((tokenJWE) => {
    console.error('tokenJWE:', tokenJWE);
    postDataToServer(tokenJWE, true);
});
// ejemplo de un post sin encriptar
// postDataToServer(data, false);
// testJWE();
// readJWE("eyJhbGciOiJkaXIiLCJlbmMiOiJBMjU2R0NNIn0..pfceRVh3c_vvg2Nb.aGDhFs_IWHoWd81N8DsCy3fI3mtzFinoyybiLBOj-SqXIaAZaD3VhkX_v382sf7w2JPqfdw-Q6bLF56s1sG4GgtJ9LNn5XT28OshfxlaiqirwntSw-I43ZustFmZ4wvs9-Pg1eJXhAwuqYYHkbM9y2U4ZnB0DqSoePbl30F_Par8hoMQgVdjIVjJ5QHALlHKX8zdgTgTWJsYghl3tkXKjpcbrLdFzEPWUXFy5bXW0O20F6T5My8JNLsNWrR1VmDpA6jDoJDetAKGjXozZ-No7xNN7iwC9YV5EA6hPGbjucwtnxmlcGP8oUo6J-pDMp2Cpt0uGwf31msrYKLKxo0EhxyqHzhlaGQqujwydRPvKyBWC7KcbvhgRK5ACtFmLB47PIkmoHlCNY2vs7rySsE1J9lmWjx94cSq-GmtC2BH-6S2vFxLzMY5-hCQ9pIb1chV_RRHnyMyq-tFICeJsEVC30xDp1MNufEzemyL2EAJD-AkWi09R9sX2kh1mH2E0NpFlmD1K9DhjLcJpRu34CdrFbYjtcP4DTOQ8jrBN1ImwK5GzRw9HQ-hNs1oywUKNnCvNHC2yTgaZ8iGtOo7aNl5EgzudabSkXI9q9gV24XJeaYQcyVf0c2nf3hwqSyNluijvhyjmbPjXRDAShqxBK1IPViTyear1GWZDWCMVGMmycCG69tSE9HAphwt8TpAfqVrhNXe9gS_bqvkDuHYBEcbh9Q5jTtC04KBr78zXb_t08DjRs_aZGBzQhgFr9u_DCs_r19m12wADYxfIShTcAeY8TZu4gACMiwTeYYUngndzyB51fhPzGZpMal7fpMMxLYqdVlbfdVABz6oyvP5O7F2i12O6qV0JkrOk_9Qyfmpmm5kIMX3WxCWE8cBwPZPSTqBjH7-JXGn98j3D5mA7C_aOr1HQQpIe2GiS5eRm8k3Eg_tMRnsL6vosuLWHa73BiFiOle45KZOuGaij_ULkhq3CXAAsFb80TVoyr4hMlf1-1SZF0vZANt-Ey31H3p2pWau7mR6N48YhnPWtK3eO54uzBbgolqXY901Ayfe5y7YIHka0uOrCtHq9fU7CrJ4dq-IvWFHedf1p3QVTjL14GYgBEZFufqw54dMeQDAG2hyGQiJjMLxX5Kv6sNKBS7GQP3qGq-cGqjPHYg2iVyU8R7cLoYVLoHPAAmntQ5OjRkBO6ZZ0X90nKJm1sP1Nec.HVLUGD3s-eN43KZdd9euhQ");