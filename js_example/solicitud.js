require('dotenv').config();
const https = require('https');
const url = require('url');
const crypto = require('crypto');
const { CompactEncrypt, compactDecrypt } = require('jose');

const serverUrl = process.env.serverUrl;

// Ejemplo con crypto de Node.js para generar un HMAC-SHA256 (similar a lo que hace el servidor PHP)
const secret = process.env.JWE_SECRET_KEY; // Cambia esto por tu clave secreta (debe ser la misma que en el servidor) puede ser un sha256 de tu clave original para asegurar que tenga la longitud correcta
// El resultado es un Buffer (equivalente a raw binary en PHP)
const jweSecret = crypto.createHash('sha256').update(secret).digest();

// Datos a enviar al servidor ejemplo de json
const data = {
    "license_key": "9360C79F-F574DD0F-0946C38E",
	"license_key2": "9360C79F-F574DD0F-0946C3ss8E",
	"license_key3": "9360C79F-F574DD0F-0946C3ss8E",
	"license": "9360C79F-F574DD0F-0946C3ss8E",
    "domain": process.env.domain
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
return new Promise((resolve, reject) => {
    req.on('response', (res) => {
        let responseData = '';
        res.on('data', (chunk) => {
            responseData += chunk;
        });
        res.on('end', () => {
            resolve({ status: res.statusCode, data: responseData });
        });
    });
    req.on('error', (error) => {
        reject(error);
    });
});
}

async function readJWE(jweString) {
    try { 
        const { plaintext } = await compactDecrypt(jweString, jweSecret);
        const decryptedData = JSON.parse(new TextDecoder().decode(plaintext));
        console.log('Datos desencriptados:\n', decryptedData);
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
    postDataToServer(tokenJWE, true).then((data) => {
        readJWE(data.data);
    });
});

// ejemplo de un post sin encriptar
// postDataToServer(data, false);

// testJWE();
// const jweExample = "eyJhbGciOiJkaXIiLCJlbmMiOiJBMjU2R0NNIn0..aZuk-oWmlBb3kL-p.vgJY_AQKS1NvH0lKaVKSyQIUC3HKlsVefe3CfUmHoA42wEGRwJ3TRZ7ZrNrJ0JZvVe0H2zM0tmzQyGI6wKdI4CQ6q8zokUC07VEw4wQA1B4J8cHkf9k6QoUNAC2diy874v7IBz7uUD_TUMjYpEce5-GWS-fkJ-5nUjqBM4dYpz8b5HkJ5JfI4o_b5sIh4LDZsF7CXvvgw8xmYIeJ4KsMjc2R5TgwjBYCnOTVEp0PnrKpaxL2QN3k6yaDsnYdv-bzuckvwa-9Oh-d-fuFRXQV8_4UGXYuZqTiXCaURurxCZikWbLk5L5kPRmWNeQSUFlEdnhf7Qd4yS2adk06YBU1TCJ489BucD4kAFn8bQQz0BN4zcu1MHa7AvKhe213uByf5kIeojLFtnz2WnhK1SJhUkpCg4Vub1VGdIKNzik6GX4XqSnlpSqnUPUkkAaYv-d5X7q0oIb9Y2em-Jzfwh8R0beu6G0WCpXf_z86ilyEv8WU19Ublo16wqybbdTVoqqTymVyp8iYQUpjwhJ3jHFFjdgOVf3fDjHM18LRyf8F4EspGUgIhXbMD2jDGzKJbPr0Lso4GfjkNQGYtsWRO_q9vpeISVeKXFjwheccYH4kQi8_SfodxCXh0VCcMU3w8_rhZz5YpE3Nlkut0-znVA5Ly_BtbBHuuKQ3Z6WoRcBwtxc3nVWavsQmdavK1MB85MDXaJNpSIyRfVrm07L6-EmPuCJ2QOVBiimUcMlZbNQt4OBsUOoOuIAvCzJbmnHxv1BxzlYh9ZI0Up1X-XXfNJEsSUP2lE8BPk9TAuS1TlIPVQZ7birPlybOW68NMLj93ZpjiwtuTJCjhWL5SiwJhPINR23k3HhZhY_91smKOfULJ9TetHQ-zxUplb96jNz7lhK6Kyjxo8E6yb4VA25TSlDq5NwEV5Kxu1TDqEQzY-uMluqEXQ9qJn4nRXIEjB9ocvhzPLj5_7moTdQXq7CRVPIK18srz7I317mjVr0ryb1UC5s1AHw2Mwo5zk6MbjQGsJyDsVRGAkO3wAaFFMdmrYtWJERTyAIP7funTNPYLTkgKj-XnW5oxXwGogqoXgBndfFcu8vp9wCmVE2NiFS2WCAdt3gqTwUmj0yPinUfTxCpSb5uGUvgj0mSnLuB_xAyOuGbtnQXCKAJV5ogMFhjFngsASWX49xbFCHc9peVVupe4Q33lHJhtYXOKsavIMs.ktWvLSFqHqHbyfUW3aRifw";
// readJWE(jweExample);