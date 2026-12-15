import {test} from 'node:test';
import assert from 'node:assert/strict';
import { PDFDocument, degrees } from '@cantoo/pdf-lib';
import { unzipSync } from 'fflate';
import { operate } from '../resources/js/composables/pdfOperations.js';
import { ranges, validateFiles } from '../resources/js/composables/pdfFiles.js';

const pdf = await PDFDocument.create();
pdf.setTitle('Sample');
for (const width of [300,400,500]) pdf.addPage([width,600]).drawText('Page '+width,{x:24,y:120});
pdf.getPage(1).setRotation(degrees(90));
const file = new Blob([await pdf.save({useObjectStreams:false})]);
const png = new Blob([Buffer.from('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=', 'base64')]);
const run = async (slug, options={}, files=[file]) => (await operate({slug,options,files})).blob;
const read = async blob => PDFDocument.load(await blob.arrayBuffer());
const widths = async blob => (await read(blob)).getPages().map(page=>page.getWidth());

test('page operations preserve dimensions, order, rotation and title',async()=>{
    assert.deepEqual(await widths(await run('merge-pdf',{},[file,file])),[300,400,500,300,400,500]);
    assert.deepEqual(await widths(await run('organize-pdf',{page_order:'3-1'})),[500,400,300]);
    assert.deepEqual(await widths(await run('remove-pages',{pages:'2'})),[300,500]);
    assert.deepEqual(await widths(await run('extract-pages',{pages:'1,3'})),[300,500]);
    const rotated = await read(await run('rotate-pdf',{angle:90,pages:'2'}));
    assert.equal(rotated.getPage(1).getRotation().angle,180);
    assert.equal(rotated.getTitle(),'Sample');
    const zip = unzipSync(new Uint8Array(await (await run('split-pdf',{every_n:2})).arrayBuffer()));
    assert.deepEqual(await widths(new Blob([zip['split-2.pdf']])),[500]);
    assert.throws(()=>ranges('1-999999999',3));
    await assert.rejects(run('remove-pages',{pages:'1-3'}));
});
test('password round trip rejects wrong passwords',async()=>{
    const options={password:'Sample-123'};
    const protectedFile = await run('protect-pdf',options);
    await assert.rejects(read(protectedFile));
    await assert.rejects(run('unlock-pdf',{password:'bad'},[protectedFile]));
    assert.deepEqual(await widths(await run('unlock-pdf',options,[protectedFile])),[300,400,500]);
    const streamDoc = await read(file);
    streamDoc.encrypt({userPassword:options.password});
    const streams = new Blob([await streamDoc.save({useObjectStreams:true})]);
    assert.deepEqual(await widths(await run('unlock-pdf',options,[streams])),[300,400,500]);
    await assert.rejects(run('unlock-pdf',options));
});
test('lossless compression, page labels, metadata and images',async()=>{
    const compressed = await run('compress-pdf');
    assert.ok(compressed.size<file.size);
    assert.deepEqual(await widths(compressed),[300,400,500]);
    assert.equal((await read(await run('edit-pdf-metadata',{title:'New'}))).getTitle(),'New');
    assert.equal((await read(await run('crop-pdf',{left:10,right:10,top:10,bottom:10}))).getPage(0).getCropBox().width,280);
    assert.equal((await read(await run('add-watermark',{text:'Sample',position:'center',opacity:0.25,rotation:45}))).getPageCount(),3);
    assert.equal((await read(await run('add-page-numbers',{position:'bottom-left',start_number:1}))).getPageCount(),3);
    assert.equal((await read(await run('png-to-pdf',{orientation:'landscape'},[png]))).getPageCount(),1);
    assert.equal((await read(await run('sign-pdf',{page:1,x:20,y:20,width:60},[png,file]))).getPageCount(),3);
});
test('fills AcroForm text and rejects invalid input',async()=>{
    const doc = await PDFDocument.create();
    const name = doc.getForm().createTextField('name');
    name.addToPage(doc.addPage());
    const filled = await read(await run('fill-pdf-forms',{fields:'{"name":"Ada"}'},[new Blob([await doc.save()])]));
    assert.equal(filled.getForm().getTextField('name').getText(),'Ada');
    await assert.rejects(validateFiles([new Blob(['bad'])],['application/pdf'],10));
    await assert.rejects(run('rotate-pdf',{angle:90},[new Blob(['%PDF-1.7 bad'])]));
});

test('PDF.js independently renders edited and protected output and extracts labels',async()=>{
    const {createCanvas,DOMMatrix,ImageData,Path2D}=await import('@napi-rs/canvas');
    Object.assign(globalThis,{DOMMatrix,ImageData,Path2D});
    const {getDocument}=await import('pdfjs-dist/legacy/build/pdf.mjs');
    const standardFontDataUrl=process.cwd().replaceAll('\\','/')+'/node_modules/pdfjs-dist/standard_fonts/';
    const inspect=async(blob,password)=>{
        const task=getDocument({data:await blob.arrayBuffer(),password,standardFontDataUrl});
        try {
            const doc=await task.promise;
            const page=await doc.getPage(2);
            const canvas=createCanvas(600,400);
            await page.render({canvas,viewport:page.getViewport({scale:1})}).promise;
            const label=(await page.getTextContent()).items.map(item=>item.str).join(' ');
            assert.match(label,/Page 400/);
            return {canvas,label};
        } finally {await task.destroy();}
    };
    const password='sample-only';
    const secured=await run('protect-pdf',{password});
    await assert.rejects(inspect(secured));
    await inspect(secured,password);
    await inspect(await run('unlock-pdf',{password},[secured]));
    const numbered=await inspect(await run('add-page-numbers',{start_number:1,format:'Page 1',position:'bottom-right'}));
    assert.match(numbered.label,/Page 2/);
    const layer=createCanvas(600,400);
    layer.getContext('2d').fillRect(10,20,40,40);
    const {blob}=await operate({slug:'edit-pdf',files:[file],layers:[{index:1,rotation:90,
        box:{x:400,y:0,width:600,height:400},blob:new Blob([layer.toBuffer('image/png')])}]});
    const {canvas}=await inspect(blob);
    assert.ok(canvas.getContext('2d').getImageData(20,30,1,1).data[0]<40);
    const jpg=new Blob([canvas.toBuffer('image/jpeg')]);
    assert.equal((await read(await run('jpg-to-pdf',{page_size:'letter'},[jpg]))).getPageCount(),1);
});

test('Edit text rewrites only the selected occurrence and preserves the original font', async () => {
    const source = await PDFDocument.create();
    const page = source.addPage();
    page.drawText('Duplicate', { x: 40, y: 700 });
    page.drawText('Duplicate', { x: 40, y: 600 });
    const original = new Blob([await source.save()]);
    const inspect = async input => (await operate({
        slug: 'inspect-text', files: [input], options: { page: 1 },
    })).runs;
    const runs = await inspect(original);
    assert.equal(runs.length, 2);
    const edit = { ...runs[1], value: 'New (text) & more' };
    const modify = value => operate({
        slug: 'edit-pdf', files: [original], edits: [value], layers: [],
    });
    const { blob } = await modify(edit);
    const updated = await inspect(blob);
    assert.deepEqual(updated.map(run => run.original), ['Duplicate', edit.value]);
    assert.equal(updated[1].font, runs[1].font);
    assert.equal(updated[1].y, 600);
    assert.equal((await inspect(original))[1].original, 'Duplicate');
    await assert.rejects(modify({ ...edit, original: 'Mismatched' }));
    await assert.rejects(modify({ ...edit, value: '漢字' }));
    assert.equal((await read(await run('append-pages', {}, [blob]))).getPageCount(), 2);
    assert.equal((await read(await run('append-pages', {}, [blob, file]))).getPageCount(), 4);
});
