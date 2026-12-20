/** Lancer : node tests/qr_test.js — empreinte d'un code vérifié avec un décodeur indépendant (jsQR). */
const assert = require('node:assert');
const { createHash } = require('node:crypto');
const QrSvg = require('../assets/js/qr-svg.js');

const sha1 = (text) => createHash('sha1').update(QrSvg.matrix(text).map((row) => row.map(Number).join('')).join('\n')).digest('hex');
assert.equal(sha1('Rendezvouya ICE'), '55eaa9f65f07f7568c780832f7d2152ba90f2b93');
assert.equal(QrSvg.matrix('x'.repeat(2331)).length, 177); // capacité maximale : version 40
assert.throws(() => QrSvg.matrix('x'.repeat(2332)), RangeError);
console.log('OK    QR code');
