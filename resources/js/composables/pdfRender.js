import { GlobalWorkerOptions, getDocument } from 'pdfjs-dist/legacy/build/pdf.mjs';
import worker from 'pdfjs-dist/legacy/build/pdf.worker.min.mjs?url';
import { canvasBlob, check, ranges } from './pdfFiles.js';
import { archive } from './pdfArchive.js';

GlobalWorkerOptions.workerSrc = worker;
const root = new URL(import.meta.env.DEV ? '/node_modules/pdfjs-dist/' :
    import.meta.env.BASE_URL + 'pdfjs/', document.baseURI).href;

export function openPdf(data) {
    return getDocument({
        data, isEvalSupported:false, enableXfa:false, stopAtErrors:true,
        cMapUrl:root+'cmaps/', cMapPacked:true, wasmUrl:root+'wasm/',
        standardFontDataUrl:root+'standard_fonts/', iccUrl:root+'iccs/',
    });
}

export async function extractText(page, layout) {
    const {items} = await page.getTextContent();
    let result = '', last;
    for (const item of items) {
        if (!('str' in item)) continue;
        if (last && !result.endsWith('\n')) {
            const gap = item.transform[4] - last.transform[4] - last.width;
            if (layout && Math.abs(item.transform[5]-last.transform[5]) > item.height*0.6) result += '\n';
            else if (gap > 1) result += ' '.repeat(layout ? Math.min(100,Math.max(1,Math.round(gap/5))) : 1);
        }
        result += item.str + (item.hasEOL ? '\n' : '');
        last = item;
    }
    return result;
}

export async function convert({slug,files,options},signal,progress) {
    const data = await files[0].arrayBuffer();
    signal.throwIfAborted();
    const task = openPdf(data);
    const canvas = document.createElement('canvas');
    let render;
    const cancel = () => { render?.cancel(); task.destroy(); };
    signal.addEventListener('abort',cancel,{once:true});
    try {
        const doc = await task.promise;
        const indices = ranges(options.pages || '1-'+doc.numPages,doc.numPages).flat();
        const text = [];
        const ext = slug.slice(7);
        const zip = archive('pages');
        for (const [i,index] of indices.entries()) {
            signal.throwIfAborted();
            const page = await doc.getPage(index+1);
            try {
                if (slug === 'pdf-to-text' || slug === 'pdf-to-markdown') text.push(await extractText(page, options.keep_layout));
                else {
                    const viewport = page.getViewport({scale:Number(options.dpi)/72});
                    canvas.width = Math.ceil(viewport.width);
                    canvas.height = Math.ceil(viewport.height);
                    check(canvas.width*canvas.height <= 16000000 && Math.max(canvas.width,canvas.height)<=16384,
                        'This page is too large at the chosen DPI. Select a lower DPI.');
                    render = page.render({canvas,viewport,background:ext==='png'?'rgba(0,0,0,0)':'white'});
                    await render.promise;
                    const blob = await canvasBlob(canvas, ext==='png'?'image/png':'image/jpeg');
                    const name = 'page-'+(index+1)+'.'+ext;
                    if (indices.length===1) return {blob,name};
                    zip.add((i+1)+'-'+name,new Uint8Array(await blob.arrayBuffer()));
                }
                progress(i+1,indices.length);
            } finally {
                page.cleanup();
                canvas.width = canvas.height = 0;
            }
        }
        if (!text.length) return zip.end();
        check(text.some(page=>page.trim()), 'No extractable text found. Scanned pages may require OCR.');
        if (slug === 'pdf-to-markdown') {
            const pages = text.map((value,i)=>'## Page '+(i+1)+'\n\n'+value.replaceAll('&','&amp;').replaceAll('<','&lt;'));
            return {blob:new Blob([pages.join('\n\n---\n\n')],{type:'text/markdown'}),name:'document.md'};
        }
        return {blob:new Blob([text.join('\n\f\n')],{type:'text/plain;charset=utf-8'}),name:'document.txt'};
    } finally {
        signal.removeEventListener('abort',cancel);
        if (!signal.aborted) await task.destroy();
    }
}
