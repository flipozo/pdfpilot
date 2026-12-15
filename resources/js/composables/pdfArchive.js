import { Zip, ZipPassThrough } from 'fflate';
import { check } from './pdfFiles.js';

export function archive(name) {
    const parts = [];
    let size = 0;
    const zip = new Zip((error, data) => {
        if (error) throw error;
        size += data.length;
        check(size <= 256 * 1048576, 'Output too large. Choose fewer pages.');
        parts.push(new Blob([data]));
    });
    return {
        add(filename, bytes) {
            const entry = new ZipPassThrough(filename);
            zip.add(entry);
            entry.push(bytes, true);
        },
        end() {
            zip.end();
            return {blob:new Blob(parts, {type:'application/zip'}), name:name + '.zip'};
        },
    };
}
