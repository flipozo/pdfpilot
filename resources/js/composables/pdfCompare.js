import { canvasBlob, check } from './pdfFiles.js';
import { openPdf, extractText } from './pdfRender.js';

async function pixels(page, canvas) {
    const base = page.getViewport({scale:1});
    const scale = Math.min(1,1200/Math.max(base.width,base.height));
    const viewport = page.getViewport({scale});
    canvas.width = Math.ceil(viewport.width);
    canvas.height = Math.ceil(viewport.height);
    await page.render({canvas,viewport}).promise;
    return canvas.getContext('2d').getImageData(0,0,canvas.width,canvas.height);
}

async function comparePage(pages, visual, canvas) {
    if (!pages[0] || !pages[1]) return {summary:'Missing from document '+(pages[0]?2:1)};
    if (!visual) {
        const [a,b] = await Promise.all(pages.map(page=>extractText(page,true)));
        if (!a.trim() && !b.trim()) return {summary:'No extractable text on either page. Use Visual mode.'};
        if (a===b) return {summary:'Extracted text matches.'};
        let index=0;
        while (index<a.length && a[index]===b[index]) index++;
        const snippet = value => value.slice(Math.max(0,index-30),index+350).replace(/\s+/g,' ');
        return {summary:'First text difference at character '+(index+1),snippets:[snippet(a),snippet(b)]};
    }
    const a = await pixels(pages[0],canvas);
    const b = await pixels(pages[1],canvas);
    if (a.width!==b.width || a.height!==b.height || pages[0].getViewport({scale:1}).width!==pages[1].getViewport({scale:1}).width ||
        pages[0].getViewport({scale:1}).height!==pages[1].getViewport({scale:1}).height) return {summary:'Page dimensions differ.'};
    let differences=0;
    for (let i=0;i<a.data.length;i+=4) {
        if (a.data[i]===b.data[i] && a.data[i+1]===b.data[i+1] && a.data[i+2]===b.data[i+2]) continue;
        differences++;
        b.data.set([230,20,30],i);
    }
    const summary = differences+' pixels differ at '+a.width+' x '+a.height+' px.';
    if (!differences) return {summary};
    canvas.getContext('2d').putImageData(b,0,0);
    return {summary:summary+' Differences in red.',image:await canvasBlob(canvas)};
}

export async function compare(files,visual,signal,progress) {
    const tasks = [];
    const canvas = document.createElement('canvas');
    const cancel = () => tasks.forEach(task=>task.destroy());
    signal.addEventListener('abort',cancel,{once:true});
    try {
        const docs=[];
        for (const file of files) {
            const data = await file.arrayBuffer();
            signal.throwIfAborted();
            const task=openPdf(data);
            tasks.push(task);
            docs.push(await task.promise);
        }
        const count=Math.max(...docs.map(doc=>doc.numPages));
        const rows=[];
        let size=0;
        for (let n=1;n<=count;n++) {
            signal.throwIfAborted();
            const pages=await Promise.all(docs.map(doc=>n<=doc.numPages ? doc.getPage(n) : null));
            const row=await comparePage(pages,visual,canvas);
            size+=row.image?.size || 0;
            check(size<64000000,'Comparison report too large. Compare shorter sections.');
            rows.push(row);
            pages.forEach(page=>page?.cleanup());
            progress(n,count);
        }
        return rows;
    } finally {
        canvas.width=canvas.height=0;
        signal.removeEventListener('abort',cancel);
        if (!signal.aborted) await Promise.all(tasks.map(task=>task.destroy()));
    }
}
