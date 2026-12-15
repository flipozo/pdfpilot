import { FileError, canvasBlob, detectFile, check } from './pdfFiles.js';

async function convertWebp(file) {
    if (await detectFile(file) !== 'image/webp') return file;
    const bitmap = await createImageBitmap(file);
    const canvas = document.createElement('canvas');
    try {
        check(bitmap.width*bitmap.height <= 16000000, 'Choose a smaller scan.');
        canvas.width = bitmap.width;
        canvas.height = bitmap.height;
        canvas.getContext('2d').drawImage(bitmap,0,0);
        return await canvasBlob(canvas);
    } finally {
        bitmap.close();
        canvas.width = canvas.height = 0;
    }
}

export async function runPdf(job, signal, progress) {
    if (['pdf-to-jpg','pdf-to-png','pdf-to-text','pdf-to-markdown'].includes(job.slug)) {
        const { convert } = await import('./pdfRender.js');
        signal.throwIfAborted();
        return convert(job,signal,progress);
    }
    if (job.slug === 'compare-pdf') {
        const { compare } = await import('./pdfCompare.js');
        signal.throwIfAborted();
        job.rows = await compare(job.files,job.options.mode==='visual',signal,progress);
    }
    if (job.slug === 'scan-to-pdf') {
        for (const [i,file] of job.files.entries()) {
            signal.throwIfAborted();
            job.files[i] = await convertWebp(file);
        }
    }
    signal.throwIfAborted();
    const worker = new Worker(new URL('./pdfWorker.js',import.meta.url), {type:'module'});
    try {
        return await new Promise((resolve,reject) => {
            signal.addEventListener('abort',()=>reject(signal.reason), {once:true});
            worker.onerror = () => reject(new FileError('PDF worker failed. Reload the page or try a smaller document.'));
            worker.onmessage = ({data}) => {
                if (data.error) reject(new FileError(data.error));
                else if (data.result) resolve(data.result);
                else progress(data.done,data.total);
            };
            worker.postMessage(job);
        });
    } finally {
        worker.terminate();
    }
}
