/**
 * Pratinjau nomor panggil di sisi klien.
 *
 * Aturan harus identik dengan App\Services\CallNumberGenerator:
 *   {klasifikasi} {3 huruf pengarang} {huruf awal judul}
 *   contoh: 005.133 BUD p
 */

const STOP_WORDS = new Set([
    'the', 'a', 'an', 'and', 'of', 'for', 'to', 'in', 'on',
    'dan', 'yang', 'sebuah', 'para', 'di', 'ke', 'dari', 'untuk', 'dengan', 'pada',
]);

function classification(value) {
    const code = String(value ?? '')
        .trim()
        .toUpperCase()
        .replace(/[^A-Z0-9.]/g, '');

    return code !== '' ? code.slice(0, 20) : '000';
}

function words(value) {
    const normalized = String(value ?? '')
        .toLowerCase()
        .trim()
        .replace(/[^a-z0-9]+/g, ' ');

    const all = normalized.split(/\s+/).filter(Boolean);
    const meaningful = all.filter((word) => ! STOP_WORDS.has(word));

    return meaningful.length > 0 ? meaningful : all;
}

function authorCode(authorWords, titleWords) {
    const source = authorWords.length > 0 ? authorWords : titleWords;

    if (source.length === 0) {
        return 'XXX';
    }

    return source[0].slice(0, 3).toUpperCase();
}

function titleCode(titleWords, authorWords) {
    if (titleWords.length === 0) {
        return '';
    }

    if (authorWords.length > 0) {
        return titleWords[0].slice(0, 1).toLowerCase();
    }

    const word = titleWords[1] ?? titleWords[0];

    return word.slice(0, 1).toLowerCase();
}

export function callNumber(classificationValue, author, title) {
    const authorWords = words(author);
    const titleWords = words(title);

    return [
        classification(classificationValue),
        authorCode(authorWords, titleWords),
        titleCode(titleWords, authorWords),
    ]
        .filter((part) => part !== '')
        .join(' ');
}
