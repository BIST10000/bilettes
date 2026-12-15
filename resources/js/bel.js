// QR version 4-L: 80 data bytes and a single 20-byte Reed–Solomon block.
function encode(text) {
    const bytes = new TextEncoder().encode(text);
    if (bytes.length > 78) return null;
    const data = [0x40 | (bytes.length >> 4)];
    let tail = bytes.length << 4;
    for (const byte of bytes) {
        data.push((tail & 255) | (byte >> 4));
        tail = byte << 4;
    }
    data.push(tail & 255);
    for (let i = 0; data.length < 80; i++) data.push(i % 2 ? 0x11 : 0xec);

    function multiply(a, b) {
        let result = 0;
        while (b) {
            if (b & 1) result ^= a;
            a = (a << 1) ^ ((a & 128) ? 0x11d : 0);
            b >>= 1;
        }
        return result;
    }

    let generator = [1];
    let root = 1;
    for (let i = 0; i < 20; i++) {
        const next = [...generator, 0];
        generator.forEach((value, j) => { next[j + 1] ^= multiply(value, root); });
        generator = next;
        root = multiply(root, 2);
    }
    const block = data.concat(Array(20).fill(0));
    for (let i = 0; i < data.length; i++) {
        const lead = block[i];
        generator.forEach((value, j) => { block[i + j] ^= multiply(value, lead); });
    }
    return data.concat(block.slice(80));
}

export function qrMatrix(text) {
    const bytes = encode(text);
    if (!bytes) return null;
    const size = 33;
    const rows = Array.from({length: size}, () => Array(size).fill(null));
    for (let i = 0; i < size; i++) rows[6][i] = rows[i][6] = i % 2 === 0;
    for (const [x, y] of [[3, 3], [29, 3], [3, 29], [26, 26]]) {
        const radius = x === 26 ? 2 : 4;
        for (let dy = -radius; dy <= radius; dy++) {
            for (let dx = -radius; dx <= radius; dx++) {
                if (rows[y + dy]?.[x + dx] === undefined) continue;
                const d = Math.max(Math.abs(dx), Math.abs(dy));
                rows[y + dy][x + dx] = radius === 2 ? d !== 1 : d !== 2 && d !== 4;
            }
        }
    }

    // Format bits for level L, mask 0, repeated on both axes.
    for (let i = 0; i < 15; i++) {
        const bit = (0x77c4 >> i) & 1;
        if (i < 8) {
            rows[i < 6 ? i : i + 1][8] = bit;
            rows[8][32 - i] = bit;
        } else {
            rows[8][i === 8 ? 7 : 14 - i] = bit;
            rows[18 + i][8] = bit;
        }
    }
    rows[25][8] = 1;
    let index = 0;
    let up = true;
    for (let right = 32; right > 0; right -= 2) {
        if (right === 6) right--;
        for (let i = 0; i < size; i++) {
            const y = up ? 32 - i : i;
            for (const x of [right, right - 1]) {
                if (rows[y][x] !== null) continue;
                const bit = (bytes[index >> 3] >> (7 - index % 8)) & 1;
                rows[y][x] = bit ^ ((x + y) % 2 === 0);
                index++;
            }
        }
        up = !up;
    }
    return rows;
}

export function renderPayment(panel) {
    const qr = panel.querySelector('[data-qr]');
    const matrix = qrMatrix(qr.dataset.qr);
    const hint = panel.querySelector('[data-hint]');
    if (matrix) {
        const canvas = document.createElement('canvas');
        canvas.width = canvas.height = 246;
        const ctx = canvas.getContext('2d');
        ctx.fillStyle = '#17151c';
        matrix.forEach((row, y) => row.forEach((dark, x) => {
            if (dark) ctx.fillRect((x + 4) * 6, (y + 4) * 6, 6, 6);
        }));
        qr.append(canvas);
        if (['localhost', '127.0.0.1', '[::1]'].includes(location.hostname)) {
            hint.textContent = 'Подтвердите оплату на этом устройстве быстрее.';
        }
    } else {
        panel.querySelector('h2').textContent = 'Оплата через BEL';
        hint.textContent = 'Подтвердите оплату на этом устройстве.';
    }

    const timer = panel.querySelector('[data-time]');
    const deadline = Date.now() + Number(timer.dataset.time) * 1000;
    const button = panel.querySelector('button');
    const tick = () => {
        const left = Math.ceil((deadline - Date.now()) / 1000);
        if (left <= 0) {
            timer.textContent = 'Резерв истёк';
            button.disabled = true;
            qr.hidden = hint.hidden = true;
            return;
        }
        timer.textContent = 'Осталось ' + Math.floor(left / 60) + ':' + String(left % 60).padStart(2, '0');
        setTimeout(tick, 1000);
    };
    tick();
}
