const BULAN = [
    'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
    'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
];

export function rupiah(value) {
    const number = Number(value ?? 0);

    return 'Rp' + number.toLocaleString('id-ID', { maximumFractionDigits: 0 });
}

export function tanggal(value, style = 'long') {
    if (! value) {
        return '—';
    }

    const date = new Date(value);

    if (Number.isNaN(date.getTime())) {
        return '—';
    }

    const day = date.getDate();
    const month = BULAN[date.getMonth()];
    const year = date.getFullYear();

    if (style === 'short') {
        return `${day} ${month.slice(0, 3)} ${year}`;
    }

    return `${day} ${month} ${year}`;
}

export function tanggalWaktu(value) {
    if (! value) {
        return '—';
    }

    const date = new Date(value);
    const jam = String(date.getHours()).padStart(2, '0');
    const menit = String(date.getMinutes()).padStart(2, '0');

    return `${tanggal(value, 'short')} ${jam}:${menit}`;
}

export function angka(value) {
    return Number(value ?? 0).toLocaleString('id-ID');
}
