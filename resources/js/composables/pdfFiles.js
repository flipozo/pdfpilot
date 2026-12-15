export class FileError extends Error {}

export function check(ok, message) {
    if (!ok) throw new FileError(message);
}

export function ranges(value, count) {
    const spec = String(value ?? '').replace(/\s/g, '');
    check(spec && spec.length <= 10000, 'Enter page numbers or ranges, for example 1,3-5.');
    let total = 0;
    return spec.split(',').map(part => {
        check(/^\d+(-\d+)?$/.test(part), 'Use comma-separated page numbers or ranges.');
        const [a, b = a] = part.split('-').map(Number);
        check(a >= 1 && a <= count && b >= 1 && b <= count, 'Choose pages between 1 and ' + count + '.');
        const length = Math.abs(b-a) + 1;
        total += length;
        check(total <= 10000, 'Process up to 10,000 pages at a time.');
        return Array.from({length}, (_, i) => a - 1 + i * Math.sign(b-a));
    });
}

export async function detectFile(file) {
    const bytes = new Uint8Array(await file.slice(0, 1024).arrayBuffer());
    const header = String.fromCharCode(...bytes);
    if (/^\s*%PDF-\d\.\d/.test(header)) return 'application/pdf';
    if (header.startsWith('\xff\xd8\xff')) return 'image/jpeg';
    if (header.startsWith('\x89PNG\r\n\x1a\n')) {
        check(bytes.length >= 33 && header.slice(12,16) === 'IHDR', 'Invalid PNG header.');
        const view = new DataView(bytes.buffer);
        const pixels = view.getUint32(16) * view.getUint32(20);
        check(pixels > 0 && pixels <= 16000000, 'Choose a PNG of up to 16 megapixels.');
        return 'image/png';
    }
    if (header.startsWith('RIFF') && header.slice(8,12) === 'WEBP') return 'image/webp';
    throw new FileError('Unsupported file. Check the file format and try again.');
}

export async function validateFiles(files, types, maxMb) {
    let total = 0;
    for (const file of files) {
        total += file.size;
        check(file.size && file.size <= maxMb * 1048576, 'Choose non-empty files within your plan’s size limit.');
        check(total <= 160 * 1048576, 'Process smaller batches (up to 160 MB combined).');
        check(types.includes(await detectFile(file)), 'Choose files of the requested format.');
    }
}

export function friendlyError(error) {
    if (error instanceof FileError) return error.message;
    if (/password|encrypted|decrypt/i.test(error.name + error.message)) return 'Check your password or unlock this PDF first.';
    if (/WinAnsi/.test(error.message)) return 'This font cannot display those characters. Try Latin text or add the label in Edit PDF.';
    return 'Could not process this file. Check for damage, unsupported features or insufficient device memory.';
}

export function canvasBlob(canvas, type = 'image/png') {
    return new Promise((resolve, reject) => canvas.toBlob(blob => {
        if (blob?.type === type) resolve(blob);
        else reject(new FileError('Image export failed. Try a smaller page or lower DPI.'));
    }, type, 0.95));
}

export async function authorizeExport(slug) {
    const token = document.cookie.split('; ').find(item => item.startsWith('XSRF-TOKEN='));
    const response = await fetch('/tools/' + slug + '/local-export', {
        method: 'POST',
        headers: { Accept: 'application/json', 'X-XSRF-TOKEN': decodeURIComponent(token?.slice(11) ?? '') },
    });
    if (response.status !== 204) {
        const data = await response.json().catch(() => ({}));
        const error = new FileError(data.message || 'Could not verify your plan. Refresh and try again.');
        error.reason = data.reason;
        throw error;
    }
}
