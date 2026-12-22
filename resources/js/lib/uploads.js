export const MAX_IMAGE_DIMENSION = 1600;

function normalizedFilename(filename, extensionOverride = null) {
    const basename = filename.split(/[\\/]/).pop() ?? '';
    const extension = basename.match(/\.([a-z0-9]{1,10})$/i);
    const stem = (extension ? basename.slice(0, -extension[0].length) : basename)
        .normalize('NFKD')
        .replace(/\p{M}/gu, '')
        .toLowerCase()
        .replace(/[^a-z0-9]+/g, '-')
        .replace(/^-+|-+$/g, '')
        .slice(0, 100)
        .replace(/-+$/g, '') || 'file';
    const suffix = extensionOverride ?? extension?.[1].toLowerCase();

    return suffix ? `${stem}.${suffix}` : stem;
}

export function normalizeUpload(file) {
    return new File([file], normalizedFilename(file.name), {
        type: file.type,
        lastModified: file.lastModified,
    });
}

export async function optimizeImage(file) {
    const source = URL.createObjectURL(file);

    try {
        const image = new Image();
        image.src = source;
        await image.decode();

        const scale = Math.min(1, MAX_IMAGE_DIMENSION / Math.max(image.naturalWidth, image.naturalHeight));
        const canvas = document.createElement('canvas');
        canvas.width = Math.max(1, Math.round(image.naturalWidth * scale));
        canvas.height = Math.max(1, Math.round(image.naturalHeight * scale));

        const context = canvas.getContext('2d');
        if (!context) {
            throw new Error('Gambar gagal diproses.');
        }

        context.drawImage(image, 0, 0, canvas.width, canvas.height);

        const blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/webp', 0.82));
        if (!blob || blob.type !== 'image/webp') {
            throw new Error('Browser gagal membuat gambar WebP.');
        }

        return new File([blob], normalizedFilename(file.name, 'webp'), { type: 'image/webp' });
    } finally {
        URL.revokeObjectURL(source);
    }
}
