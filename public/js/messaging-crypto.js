
const encoder = new TextEncoder();
const decoder = new TextDecoder();

function toBase64(buffer) {
    const bytes = new Uint8Array(buffer);
    let binary = '';

    for (let i = 0; i < bytes.length; i++) {
        binary += String.fromCharCode(bytes[i]);
    }

    return btoa(binary);
}

function fromBase64(value) {
    const binary = atob(value);
    const bytes = new Uint8Array(binary.length);

    for (let i = 0; i < binary.length; i++) {
        bytes[i] = binary.charCodeAt(i);
    }

    return bytes;
}

// Open browser storage for account-specific encryption keys.
function openKeyDatabase() {
    return new Promise((resolve, reject) => {
        const request = indexedDB.open('ShondhanEncryption', 1);

        request.onupgradeneeded = function (event) {
            const db = event.target.result;

            if (!db.objectStoreNames.contains('userKeys')) {
                db.createObjectStore('userKeys', {
                    keyPath: 'userId'
                });
            }
        };

        request.onsuccess = function () {
            resolve(request.result);
        };

        request.onerror = function () {
            reject(request.error);
        };
    });
}

// Retrieve an account's keys from IndexedDB.
async function getSavedUserKeys(userId) {
    const db = await openKeyDatabase();

    return new Promise((resolve, reject) => {
        const transaction = db.transaction('userKeys', 'readonly');
        const store = transaction.objectStore('userKeys');
        const request = store.get(String(userId));

        request.onsuccess = function () {
            resolve(request.result || null);
        };

        request.onerror = function () {
            reject(request.error);
        };

        transaction.oncomplete = function () {
            db.close();
        };
    });
}

// Save an account's keys separately in IndexedDB.
async function saveUserKeys(userId, keys) {
    const db = await openKeyDatabase();

    return new Promise((resolve, reject) => {
        const transaction = db.transaction('userKeys', 'readwrite');
        const store = transaction.objectStore('userKeys');

        store.put({
            userId: String(userId),
            publicKey: keys.publicKey,
            privateKey: keys.privateKey
        });

        transaction.oncomplete = function () {
            db.close();
            resolve();
        };

        transaction.onerror = function () {
            db.close();
            reject(transaction.error);
        };
    });
}

// Generate keys automatically or reuse the existing account's keys.
export async function getOrCreateUserKeys(userId) {
    if (!userId) {
        throw new Error('User ID is required.');
    }

    const savedKeys = await getSavedUserKeys(userId);

    if (savedKeys) {
        return {
            publicKey: savedKeys.publicKey,
            privateKey: savedKeys.privateKey,
            isNew: false
        };
    }

    const keys = await generateUserKeys();

    await saveUserKeys(userId, keys);

    return {
        publicKey: keys.publicKey,
        privateKey: keys.privateKey,
        isNew: true
    };
}

// Generate a random AES key for a conversation.
export async function generateConversationKey() {
    return crypto.subtle.generateKey(
        {
            name: 'AES-GCM',
            length: 256
        },
        true,
        ['encrypt', 'decrypt']
    );
}

// Generate the user's RSA public/private key pair.
export async function generateUserKeys() {
    return crypto.subtle.generateKey(
        {
            name: 'RSA-OAEP',
            modulusLength: 2048,
            publicExponent: new Uint8Array([1, 0, 1]),
            hash: 'SHA-256'
        },
        true,
        ['encrypt', 'decrypt']
    );
}

// Export the public key so it can be saved on the server.
export async function exportPublicKey(publicKey) {
    const publicKeyData = await crypto.subtle.exportKey(
        'spki',
        publicKey
    );

    return toBase64(publicKeyData);
}

// Encrypt a conversation key for a participant.
export async function encryptConversationKey(conversationKey, publicKeyString) {
    const publicKey = await crypto.subtle.importKey(
        'spki',
        fromBase64(publicKeyString),
        {
            name: 'RSA-OAEP',
            hash: 'SHA-256'
        },
        false,
        ['encrypt']
    );

    const rawKey = await crypto.subtle.exportKey(
        'raw',
        conversationKey
    );

    const encryptedKey = await crypto.subtle.encrypt(
        {
            name: 'RSA-OAEP'
        },
        publicKey,
        rawKey
    );

    return toBase64(encryptedKey);
}

// Decrypt the conversation key using the participant's private key.
export async function decryptConversationKey(encryptedKey, privateKey) {
    const rawKey = await crypto.subtle.decrypt(
        {
            name: 'RSA-OAEP'
        },
        privateKey,
        fromBase64(encryptedKey)
    );

    return crypto.subtle.importKey(
        'raw',
        rawKey,
        {
            name: 'AES-GCM'
        },
        true,
        ['encrypt', 'decrypt']
    );
}

// Encrypt a message before sending it to Laravel.
export async function encryptMessage(message, conversationKey) {
    const iv = crypto.getRandomValues(new Uint8Array(12));

    const ciphertext = await crypto.subtle.encrypt(
        {
            name: 'AES-GCM',
            iv: iv
        },
        conversationKey,
        encoder.encode(message)
    );

    return {
        ciphertext: toBase64(ciphertext),
        iv: toBase64(iv)
    };
}

// Decrypt a message received from Laravel.
export async function decryptMessage(ciphertext, iv, conversationKey) {
    const decryptedData = await crypto.subtle.decrypt(
        {
            name: 'AES-GCM',
            iv: fromBase64(iv)
        },
        conversationKey,
        fromBase64(ciphertext)
    );

    return decoder.decode(decryptedData);
}
