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
