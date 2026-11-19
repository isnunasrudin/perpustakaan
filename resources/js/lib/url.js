/**
 * Buang nilai kosong dari parameter filter agar URL tetap rapi.
 *
 * @param {Record<string, unknown>} params
 * @returns {Record<string, unknown>}
 */
export function cleanParams(params) {
    return Object.fromEntries(
        Object.entries(params).filter(([, value]) => value !== null && value !== undefined && String(value).trim() !== ''),
    );
}
