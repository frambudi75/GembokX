/**
 * GembokX — Frontend JavaScript Unit Tests (Node.js)
 * Tests PasswordGenerator (generator.js) and VaultCrypto (crypto.js)
 */

import assert from 'node:assert/strict';
import fs from 'node:fs';
import path from 'node:path';
import vm from 'node:vm';
import { webcrypto } from 'node:crypto';
import { fileURLToPath } from 'node:url';

const __dirname = path.dirname(fileURLToPath(import.meta.url));
const jsDir = path.resolve(__dirname, '../public/assets/js');

// Build minimal browser-like sandbox with Node WebCrypto
const sandbox = {
    console,
    TextEncoder,
    TextDecoder,
    Uint8Array,
    Uint32Array,
    ArrayBuffer,
    crypto: webcrypto,
    btoa: (str) => Buffer.from(str, 'binary').toString('base64'),
    atob: (b64) => Buffer.from(b64, 'base64').toString('binary'),
};
sandbox.window = sandbox;

vm.createContext(sandbox);
vm.runInContext(fs.readFileSync(path.join(jsDir, 'generator.js'), 'utf8'), sandbox, { filename: 'generator.js' });
vm.runInContext(fs.readFileSync(path.join(jsDir, 'crypto.js'), 'utf8'), sandbox, { filename: 'crypto.js' });

// Extract const bindings from VM
const PasswordGenerator = vm.runInContext('PasswordGenerator', sandbox);
const VaultCrypto = vm.runInContext('VaultCrypto', sandbox);

let passed = 0;
let failed = 0;

async function runTest(name, fn) {
    try {
        await fn();
        passed++;
        console.log(`  [PASS] ${name}`);
    } catch (err) {
        failed++;
        console.error(`  [FAIL] ${name} -> ${err.message}`);
    }
}

console.log('===========================================');
console.log('GembokX JavaScript Unit Test Suite');
console.log('===========================================\n');

console.log('[PasswordGenerator]');

await runTest('generatePassword respects length and avoidAmbiguous option', () => {
    const pwd = PasswordGenerator.generatePassword({ length: 24, avoidAmbiguous: true });
    assert.equal(pwd.length, 24);
    assert.equal(/[il1Lo0O]/.test(pwd), false, 'Should not contain ambiguous chars');
});

await runTest('generatePassword respects lowercase-only option', () => {
    const pwd = PasswordGenerator.generatePassword({
        length: 16,
        useUppercase: false,
        useLowercase: true,
        useNumbers: false,
        useSymbols: false,
        avoidAmbiguous: false
    });
    assert.equal(pwd.length, 16);
    assert.match(pwd, /^[a-z]+$/);
});

await runTest('generatePassphrase produces expected word count and separator', () => {
    const phrase = PasswordGenerator.generatePassphrase(5, '_');
    const parts = phrase.split('_');
    assert.equal(parts.length, 5);
    assert.ok(parts.every((w) => w.length >= 3));
});

await runTest('evaluateStrength classifies empty, weak, and strong passwords', () => {
    assert.equal(PasswordGenerator.evaluateStrength('').score, 0);
    assert.equal(PasswordGenerator.evaluateStrength('12345').score, 1);
    assert.equal(PasswordGenerator.evaluateStrength('Tr0ub4dor&3!XyZ9#qW').score, 4);
});

console.log('\n[VaultCrypto]');

await runTest('generateSalt produces 64-char hex string for 32 bytes', () => {
    const salt = VaultCrypto.generateSalt(32);
    assert.equal(salt.length, 64);
    assert.match(salt, /^[0-9a-f]{64}$/);
});

await runTest('generateRecoveryCode matches PV-XXXX-XXXX-XXXX-XXXX format', () => {
    const code = VaultCrypto.generateRecoveryCode();
    assert.match(code, /^PV-[A-Z0-9]{4}-[A-Z0-9]{4}-[A-Z0-9]{4}-[A-Z0-9]{4}$/);
});

await runTest('PBKDF2 MasterKey + AuthKey + VaultKey wrap/unwrap + AES-256-GCM item roundtrip', async () => {
    const salt = VaultCrypto.generateSalt(32);
    // Use lower iteration count in unit test for speed while testing exact code path
    const masterKey = await VaultCrypto.deriveMasterKey('MySuperSecretMasterP@ss!', salt, 1000, 'pbkdf2');
    const authKey = await VaultCrypto.deriveAuthKey(masterKey);
    assert.match(authKey, /^[0-9a-f]{64}$/);

    const vaultKey = await VaultCrypto.generateVaultKey();
    const wrapped = await VaultCrypto.encryptVaultKey(vaultKey, masterKey);
    assert.ok(wrapped.encryptedKey.length > 0);
    assert.ok(wrapped.iv.length > 0);

    const unwrapped = await VaultCrypto.decryptVaultKey(wrapped.encryptedKey, wrapped.iv, masterKey);

    const payload = { name: 'GitHub', username: 'habib', password: 's3cr3t!Password', url: 'https://github.com' };
    const encrypted = await VaultCrypto.encryptData(payload, unwrapped);
    assert.equal(encrypted.authTag, 'gcm-embedded');

    const decrypted = await VaultCrypto.decryptData(encrypted.ciphertext, encrypted.iv, unwrapped);
    assert.deepEqual(JSON.parse(JSON.stringify(decrypted)), payload);
});

await runTest('decryptData returns null when using wrong VaultKey', async () => {
    const key1 = await VaultCrypto.generateVaultKey();
    const key2 = await VaultCrypto.generateVaultKey();
    const encrypted = await VaultCrypto.encryptData({ secret: 'top-secret' }, key1);
    const result = await VaultCrypto.decryptData(encrypted.ciphertext, encrypted.iv, key2);
    assert.equal(result, null);
});

await runTest('bufferToBase64 handles large buffers without stack overflow', () => {
    const large = new Uint8Array(200000);
    for (let i = 0; i < large.length; i++) large[i] = i % 256;
    const b64 = VaultCrypto.bufferToBase64(large.buffer);
    const roundtrip = new Uint8Array(VaultCrypto.base64ToBuffer(b64));
    assert.equal(roundtrip.length, large.length);
    assert.equal(roundtrip[0], 0);
    assert.equal(roundtrip[199999], 199999 % 256);
});

console.log('\n-------------------------------------------');
console.log(`Total: ${passed + failed} | Passed: ${passed} | Failed: ${failed}`);
process.exit(failed > 0 ? 1 : 0);
