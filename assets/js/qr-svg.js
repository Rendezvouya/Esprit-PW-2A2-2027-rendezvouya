/**
 * Rendezvouya — Générateur de QR code en SVG pur (norme ISO/IEC 18004)
 * Aucun service externe : les données de santé ne quittent jamais le navigateur.
 *
 * Étapes : 1. texte -> octets UTF-8 -> bits   2. correction d'erreurs Reed-Solomon
 *          3. placement dans la grille        4. choix du meilleur masque
 * Usage : QrSvg.matrix('texte') -> tableau de booléens (true = module noir)
 *         QrSvg.path('texte')   -> { size, d } pour <svg viewBox="0 0 size size"><path d="...">
 */
const QrSvg = (() => {
    // Niveau de correction M (15 %), index = version (1 à 40)
    const EC_PER_BLOCK = [0, 10, 16, 26, 18, 24, 16, 18, 22, 22, 26, 30, 22, 22, 24, 24, 28, 28, 26, 26, 26, 26, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28];
    const BLOCK_COUNT = [0, 1, 1, 1, 2, 2, 4, 4, 4, 5, 5, 5, 8, 9, 9, 10, 10, 11, 13, 14, 16, 17, 17, 18, 20, 21, 23, 25, 26, 28, 29, 31, 33, 35, 37, 38, 40, 43, 45, 47, 49];
    const QUIET_ZONE = 4; // marge blanche obligatoire autour du code
    const FORMAT_M = 0;

    const bit = (value, index) => ((value >>> index) & 1) !== 0;

    // Nombre de modules disponibles pour les données (hors repères, formats et versions)
    const rawModules = (version) => {
        let count = (16 * version + 128) * version + 64;
        if (version >= 2) {
            const align = Math.floor(version / 7) + 2;
            count -= (25 * align - 10) * align - 55;
            if (version >= 7) count -= 36;
        }
        return count;
    };
    const dataCodewords = (version) => Math.floor(rawModules(version) / 8) - EC_PER_BLOCK[version] * BLOCK_COUNT[version];

    // --- Corps de Galois GF(256), polynôme 0x11D ---
    const multiply = (x, y) => {
        let z = 0;
        for (let i = 7; i >= 0; i--) {
            z = (z << 1) ^ ((z >>> 7) * 0x11d);
            z ^= ((y >>> i) & 1) * x;
        }
        return z;
    };
    const generator = (degree) => {
        const result = new Array(degree).fill(0);
        result[degree - 1] = 1;
        let root = 1;
        for (let i = 0; i < degree; i++) {
            for (let j = 0; j < degree; j++) {
                result[j] = multiply(result[j], root);
                if (j + 1 < degree) result[j] ^= result[j + 1];
            }
            root = multiply(root, 2);
        }
        return result;
    };
    const remainder = (data, divisor) => {
        const result = new Array(divisor.length).fill(0);
        data.forEach((byte) => {
            const factor = byte ^ result.shift();
            result.push(0);
            divisor.forEach((coefficient, i) => { result[i] ^= multiply(coefficient, factor); });
        });
        return result;
    };

    // 1. Texte -> mots de données (mode octet)
    const encodeData = (text) => {
        const bytes = Array.from(new TextEncoder().encode(text));
        let version = 1;
        const lengthBits = () => (version < 10 ? 8 : 16);
        while (version <= 40 && 4 + lengthBits() + bytes.length * 8 > dataCodewords(version) * 8) version += 1;
        if (version > 40) throw new RangeError('Texte trop long pour un QR code');

        const bits = [];
        const push = (value, length) => { for (let i = length - 1; i >= 0; i--) bits.push((value >>> i) & 1); };
        push(4, 4); // mode octet
        push(bytes.length, lengthBits());
        bytes.forEach((byte) => push(byte, 8));

        const capacity = dataCodewords(version) * 8;
        push(0, Math.min(4, capacity - bits.length));
        push(0, (8 - (bits.length % 8)) % 8);
        for (let pad = 0xec; bits.length < capacity; pad ^= 0xec ^ 0x11) push(pad, 8);

        const words = [];
        for (let i = 0; i < bits.length; i += 8) words.push(parseInt(bits.slice(i, i + 8).join(''), 2));
        return { version, words };
    };

    // 2. Découpage en blocs + correction d'erreurs, puis entrelacement
    const addErrorCorrection = (words, version) => {
        const blocks = BLOCK_COUNT[version];
        const ecLength = EC_PER_BLOCK[version];
        const total = Math.floor(rawModules(version) / 8);
        const shortBlocks = blocks - (total % blocks);
        const shortLength = Math.floor(total / blocks) - ecLength;
        const divisor = generator(ecLength);

        const dataBlocks = [];
        for (let i = 0, start = 0; i < blocks; i++) {
            const length = shortLength + (i < shortBlocks ? 0 : 1);
            dataBlocks.push(words.slice(start, start + length));
            start += length;
        }
        const ecBlocks = dataBlocks.map((block) => remainder(block, divisor));

        const result = [];
        for (let i = 0; i <= shortLength; i++) dataBlocks.forEach((block) => { if (i < block.length) result.push(block[i]); });
        for (let i = 0; i < ecLength; i++) ecBlocks.forEach((block) => result.push(block[i]));
        return result;
    };

    const alignmentPositions = (version) => {
        if (version === 1) return [];
        const count = Math.floor(version / 7) + 2;
        const step = version === 32 ? 26 : Math.ceil((version * 4 + 4) / (count * 2 - 2)) * 2;
        const positions = [6];
        for (let pos = version * 4 + 10; positions.length < count; pos -= step) positions.splice(1, 0, pos);
        return positions;
    };

    const MASKS = [
        (x, y) => (x + y) % 2 === 0,
        (x, y) => y % 2 === 0,
        (x) => x % 3 === 0,
        (x, y) => (x + y) % 3 === 0,
        (x, y) => (Math.floor(x / 3) + Math.floor(y / 2)) % 2 === 0,
        (x, y) => ((x * y) % 2) + ((x * y) % 3) === 0,
        (x, y) => (((x * y) % 2) + ((x * y) % 3)) % 2 === 0,
        (x, y) => (((x + y) % 2) + ((x * y) % 3)) % 2 === 0,
    ];

    // Pénalités de la norme : un code trop régulier se lit mal
    const penalty = (grid) => {
        const size = grid.length;
        let score = 0;
        let dark = 0;
        const lines = [...grid, ...grid.map((_, x) => grid.map((row) => row[x]))];
        lines.forEach((line) => {
            for (let i = 0, run = 1; i < size; i++, run++) {
                if (i + 1 === size || line[i + 1] !== line[i]) {
                    if (run >= 5) score += run - 2;
                    run = 0;
                }
            }
            const text = line.map(Number).join('');
            for (let i = 0; i + 11 <= size; i++) {
                const part = text.slice(i, i + 11);
                if (part === '10111010000' || part === '00001011101') score += 40;
            }
        });
        for (let y = 0; y < size; y++) {
            for (let x = 0; x < size; x++) {
                if (grid[y][x]) dark += 1;
                if (x + 1 < size && y + 1 < size && grid[y][x] === grid[y][x + 1] && grid[y][x] === grid[y + 1][x] && grid[y][x] === grid[y + 1][x + 1]) score += 3;
            }
        }
        return score + Math.floor(Math.abs((dark * 100) / (size * size) - 50) / 5) * 10;
    };

    const matrix = (text) => {
        const { version, words } = encodeData(text);
        const codewords = addErrorCorrection(words, version);
        const size = version * 4 + 17;
        const grid = Array.from({ length: size }, () => new Array(size).fill(false));
        const reserved = Array.from({ length: size }, () => new Array(size).fill(false));
        const set = (x, y, isDark) => { grid[y][x] = isDark; reserved[y][x] = true; };

        // 3a. Repères fixes : pointillés, trois grands carrés, petits carrés d'alignement
        for (let i = 0; i < size; i++) { set(6, i, i % 2 === 0); set(i, 6, i % 2 === 0); }
        [[3, 3], [size - 4, 3], [3, size - 4]].forEach(([cx, cy]) => {
            for (let dy = -4; dy <= 4; dy++) {
                for (let dx = -4; dx <= 4; dx++) {
                    const distance = Math.max(Math.abs(dx), Math.abs(dy));
                    const x = cx + dx;
                    const y = cy + dy;
                    if (x >= 0 && x < size && y >= 0 && y < size) set(x, y, distance !== 2 && distance !== 4);
                }
            }
        });
        const positions = alignmentPositions(version);
        const last = positions.length - 1;
        positions.forEach((cx, i) => positions.forEach((cy, j) => {
            if ((i === 0 && j === 0) || (i === 0 && j === last) || (i === last && j === 0)) return;
            for (let dy = -2; dy <= 2; dy++) {
                for (let dx = -2; dx <= 2; dx++) set(cx + dx, cy + dy, Math.max(Math.abs(dx), Math.abs(dy)) !== 1);
            }
        }));

        // 3b. Informations de format (niveau + masque), écrites deux fois
        const drawFormat = (mask) => {
            const data = (FORMAT_M << 3) | mask;
            let rem = data;
            for (let i = 0; i < 10; i++) rem = (rem << 1) ^ ((rem >>> 9) * 0x537);
            const bits = ((data << 10) | rem) ^ 0x5412;
            for (let i = 0; i <= 5; i++) set(8, i, bit(bits, i));
            set(8, 7, bit(bits, 6));
            set(8, 8, bit(bits, 7));
            set(7, 8, bit(bits, 8));
            for (let i = 9; i < 15; i++) set(14 - i, 8, bit(bits, i));
            for (let i = 0; i < 8; i++) set(size - 1 - i, 8, bit(bits, i));
            for (let i = 8; i < 15; i++) set(8, size - 15 + i, bit(bits, i));
            set(8, size - 8, true);
        };
        drawFormat(0);

        if (version >= 7) {
            let rem = version;
            for (let i = 0; i < 12; i++) rem = (rem << 1) ^ ((rem >>> 11) * 0x1f25);
            const bits = (version << 12) | rem;
            for (let i = 0; i < 18; i++) {
                const a = size - 11 + (i % 3);
                const b = Math.floor(i / 3);
                set(a, b, bit(bits, i));
                set(b, a, bit(bits, i));
            }
        }

        // 3c. Données : colonnes de deux modules, en zigzag depuis le bas à droite
        let index = 0;
        for (let right = size - 1; right >= 1; right -= 2) {
            if (right === 6) right = 5;
            for (let step = 0; step < size; step++) {
                const upward = ((right + 1) & 2) === 0;
                const y = upward ? size - 1 - step : step;
                [right, right - 1].forEach((x) => {
                    if (!reserved[y][x] && index < codewords.length * 8) {
                        grid[y][x] = bit(codewords[index >>> 3], 7 - (index & 7));
                        index += 1;
                    }
                });
            }
        }

        // 4. On garde le masque qui a la pénalité la plus faible
        const applyMask = (mask) => {
            for (let y = 0; y < size; y++) {
                for (let x = 0; x < size; x++) if (!reserved[y][x] && MASKS[mask](x, y)) grid[y][x] = !grid[y][x];
            }
        };
        let best = 0;
        let bestScore = Infinity;
        for (let mask = 0; mask < 8; mask++) {
            applyMask(mask);
            drawFormat(mask);
            const score = penalty(grid);
            if (score < bestScore) { best = mask; bestScore = score; }
            applyMask(mask); // appliquer deux fois = annuler
        }
        applyMask(best);
        drawFormat(best);
        return grid;
    };

    const path = (text) => {
        const grid = matrix(text);
        let d = '';
        grid.forEach((row, y) => row.forEach((isDark, x) => {
            if (isDark) d += `M${x + QUIET_ZONE},${y + QUIET_ZONE}h1v1h-1z`;
        }));
        return { size: grid.length + QUIET_ZONE * 2, d };
    };

    return { matrix, path };
})();

// Permet le test avec Node (tests/qr_test.js)
if (typeof module !== 'undefined') module.exports = QrSvg;
