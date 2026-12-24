/**
 * Test du calcul CNAM. Lancer : node tests/cnam_test.js
 */
const assert = require('assert');
const { compute } = require('../assets/js/cnam-simulator.js');

const grid = {
    consultation: 70,
    doctors: {
        generaliste: { fee: 50, max_base: 55, public_fee: 7, public_ticket: 2 },
        professeur: { fee: 80, max_base: 80, public_fee: 14, public_ticket: 4.5 },
    },
    acts: { ecg: { label: 'ECG', rate: 80 }, bilan: { label: 'Bilan', rate: 75 } },
    medications: { essentiel: { rate: 85 }, confort: { rate: 0 } },
};
const base = { doctor: 'generaliste', pathway: 'famille', fee: 50, acts: [], medClass: 'essentiel', medPrice: 0 };
const run = (changes) => {
    const { lines, ...totals } = compute(grid, { ...base, ...changes });
    // Règle générale : part CNAM + reste = coût, sur chaque ligne et au total
    [...lines, totals].forEach((line) => assert.ok(Math.abs(line.cnam + line.rest - line.cost) < 1e-9));
    return totals;
};

assert.deepStrictEqual(run({}), { cost: 50, cnam: 35, rest: 15, percent: 70, advance: 15 });
assert.deepStrictEqual(run({ pathway: 'libre' }), { cost: 50, cnam: 35, rest: 15, percent: 70, advance: 50 });
assert.deepStrictEqual(run({ pathway: 'apci' }), { cost: 50, cnam: 50, rest: 0, percent: 100, advance: 0 });

// Actes et médicaments : 35 + 32 + 45 + 17 = 129 sur 170
assert.deepStrictEqual(
    run({ acts: [{ key: 'ecg', price: 40 }, { key: 'bilan', price: 60 }], medPrice: 20 }),
    { cost: 170, cnam: 129, rest: 41, percent: 76, advance: 41 },
);

// Dépassement d'honoraires : 120 TND remboursés sur une base de 80, même en APCI
assert.strictEqual(run({ doctor: 'professeur', fee: 120 }).cnam, 56);
assert.strictEqual(run({ doctor: 'professeur', fee: 120, pathway: 'apci' }).rest, 40);

// Filière publique : ticket fixe, le tarif privé et les actes sont ignorés
assert.deepStrictEqual(
    run({ doctor: 'professeur', pathway: 'publique', fee: 120, acts: [{ key: 'ecg', price: 40 }], medPrice: 20 }),
    { cost: 14, cnam: 9.5, rest: 4.5, percent: 68, advance: 4.5 },
);

// Médicament de confort jamais remboursé, montants nuls, arrondi au millime
assert.strictEqual(run({ fee: 0, medClass: 'confort', medPrice: 10, pathway: 'apci' }).cnam, 0);
assert.deepStrictEqual(run({ fee: 0 }), { cost: 0, cnam: 0, rest: 0, percent: 0, advance: 0 });
assert.strictEqual(run({ fee: 0, medPrice: 3.333 }).cnam, 2.833);

console.log('OK    calcul CNAM');
