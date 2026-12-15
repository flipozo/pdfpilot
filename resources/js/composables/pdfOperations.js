import { editableText, replaceText } from './pdfText.js';
import { PDFInvalidObject, PDFName, PDFCheckBox, PDFTextField, PDFDropdown, PDFRadioGroup, PDFOptionList, PDFDocument, StandardFonts, degrees, PageSizes, rgb } from '@cantoo/pdf-lib';
import { archive } from './pdfArchive.js';
import { check, detectFile, ranges } from './pdfFiles.js';

const saveOptions = { updateFieldAppearances: false };
const loadOptions = { updateMetadata: false, throwOnInvalidObject: true, preserveXFA: true };
const pdfResult = (bytes, name) => ({ blob: new Blob([bytes], {type:'application/pdf'}), name: name + '.pdf' });

async function copyPages(target, source, indices) {
    check(!source.getForm().hasXFA() && !source.getForm().getFields().length, 'This document contains form fields. Flatten a copy before rearranging pages.');
    const pages = await target.copyPages(source, indices);
    for (const page of pages) target.addPage(page);
}

async function subset(source, indices) {
    check(indices.length, 'Keep at least one page.');
    const out = await PDFDocument.create({ updateMetadata:false });
    await copyPages(out, source, indices);
    for (const field of ['Title','Subject','Author','Creator','Producer','CreationDate','ModificationDate']) {
        const value = source['get'+field]();
        if (value != null) out['set'+field](value);
    }
    if (source.getKeywords()) out.setKeywords([source.getKeywords()]);
    return out.save(saveOptions);
}

async function imagePage(doc, file, options) {
    const type = await detectFile(file);
    const bytes = await file.arrayBuffer();
    const image = type === 'image/jpeg' ? await doc.embedJpg(bytes) : await doc.embedPng(bytes);
    const size = [...(options.page_size === 'letter' ? PageSizes.Letter : PageSizes.A4)];
    if (options.orientation === 'landscape') size.reverse();
    const [width,height] = size;
    const fit = image.scaleToFit(width, height);
    doc.addPage(size).drawImage(image, { ...fit, x:(width-fit.width)/2, y:(height-fit.height)/2 });
}

function addLabel(page, font, options, index, count, watermark) {
    const number = Number(options.start_number) + index;
    const label = watermark ? options.text : options.format === 'Page 1' ? 'Page '+number :
        options.format === '1 of N' ? number+' of '+count : String(number);
    const box = page.getCropBox();
    const rotation = (page.getRotation().angle % 360 + 360) % 360;
    const [width,height] = rotation % 180 ? [box.height, box.width] : [box.width, box.height];
    const angle = watermark ? Number(options.rotation) : 0;
    const opacity = watermark ? Number(options.opacity) : 1;
    check(label.trim() && opacity >= 0.1 && opacity <= 1, 'Enter a label and an opacity between 0.1 and 1.');
    const cos = Math.cos(angle*Math.PI/180), sin = Math.sin(angle*Math.PI/180);
    const em = font.widthOfTextAtSize(label,1);
    const spanX = Math.abs(cos)*em + Math.abs(sin);
    const spanY = Math.abs(sin)*em + Math.abs(cos);
    const size = Math.min(watermark ? 48 : 12,(width-32)/spanX,(height-32)/spanY);
    check(size >= 4, 'Label too long for this page.');
    const dx = 16 + size*spanX/2, dy = 16 + size*spanY/2;
    const position = options.position;
    const cx = position.endsWith('left') ? dx : position.endsWith('right') ? width-dx : width/2;
    const cy = position.startsWith('top') ? height-dy : position.startsWith('bottom') ? dy : height/2;
    const u = cx - size*(cos*em/2 - sin*0.35), v = cy - size*(sin*em/2 + cos*0.35);
    const [x,y] = {0:[u,v],90:[box.width-v,u],180:[box.width-u,box.height-v],270:[v,box.height-u]}[rotation];
    page.drawText(label,{ x:box.x+x,y:box.y+y, font,size,opacity,rotate:degrees(rotation+angle),color:rgb(0.15,0.15,0.15) });
}

export async function operate({slug,files,options:o,layers,rows,edits = []}, progress = () => {}) {
    if (slug === 'compare-pdf') {
        const report = await PDFDocument.create();
        for (const [i,row] of rows.entries()) {
            const page=report.addPage(PageSizes.A4);
            page.drawText('Page '+(i+1)+' - '+row.summary,{x:30,y:795,size:12});
            if (row.image) {
                const image=await report.embedPng(await row.image.arrayBuffer());
                const fit=image.scaleToFit(535,730);
                page.drawImage(image,{x:30,y:760-fit.height,...fit});
            }
            if (row.snippets) {
                for (const [index,text] of row.snippets.entries()) {
                    const y=740-320*index;
                    page.drawText('Document '+(index+1),{x:30,y,size:13});
                    try {
                        page.drawText(text.match(/.{1,60}/gu)?.join('\n') || '(end of text)',{x:30,y:y-28,size:10});
                    } catch {
                        page.drawText('Preview unavailable for this script. See original document.',{x:30,y:y-28,size:10});
                    }
                }
            }
        }
        return pdfResult(await report.save(saveOptions),'comparison');
    }
    if (['merge-pdf','jpg-to-pdf','png-to-pdf','scan-to-pdf'].includes(slug)) {
        const out = await PDFDocument.create();
        for (const [index,file] of files.entries()) {
            if (slug === 'merge-pdf') {
                const source = await PDFDocument.load(await file.arrayBuffer(),loadOptions);
                await copyPages(out, source, source.getPageIndices());
            } else await imagePage(out,file,o);
            progress(index+1,files.length);
        }
        return pdfResult(await out.save(saveOptions),slug);
    }

    if (slug === 'sign-pdf' && await detectFile(files[0]) !== 'application/pdf') files = [files[1],files[0]];
    const bytes = await files[0].arrayBuffer();
    // Encrypted object streams cannot be decoded during the parser's initial pass.
    const unlockOptions = {...loadOptions, throwOnInvalidObject:false, warnOnInvalidObjects:false};
    if (slug === 'unlock-pdf') {
        let encrypted = false;
        try { await PDFDocument.load(bytes,unlockOptions); }
        catch (error) {
            if (!/encrypted/i.test(error.message)) throw error;
            encrypted = true;
        }
        check(encrypted, 'This document is already unlocked.');
    }
    const doc = await PDFDocument.load(bytes,slug === 'unlock-pdf' ? {...unlockOptions,password:o.password} : loadOptions);
    const count = doc.getPageCount();
    check(count > 0, 'No PDF pages found.');
    switch (slug) {
        case 'split-pdf': {
            const n = Number(o.every_n);
            check(o.mode === 'ranges' || (Number.isInteger(n) && n > 0), 'Enter a positive number of pages.');
            const groups = o.mode === 'ranges' ? ranges(o.ranges,count) : [];
            if (o.mode !== 'ranges') {
                const all = doc.getPageIndices();
                for (let i=0; i<count; i+=n) groups.push(all.slice(i,i+n));
            }
            if (groups.length === 1) return pdfResult(await subset(doc,groups[0]),'split-1');
            const zip = archive('split');
            for (const [i,indices] of groups.entries()) {
                zip.add('split-'+(i+1)+'.pdf',await subset(doc,indices));
                progress(i+1,groups.length);
            }
            return zip.end();
        }
        case 'remove-pages':
        case 'extract-pages':
        case 'organize-pdf': {
            const indices = ranges(o.page_order ?? o.pages,count).flat();
            const excluded = new Set(indices);
            const keep = slug === 'remove-pages' ? doc.getPageIndices().filter(i=>!excluded.has(i)) : indices;
            return pdfResult(await subset(doc,keep),slug);
        }
        case 'rotate-pdf':
            for (const i of new Set(o.pages ? ranges(o.pages,count).flat() : doc.getPageIndices())) {
                const page = doc.getPage(i);
                page.setRotation(degrees((page.getRotation().angle + Number(o.angle)) % 360));
            }
            break;
        case 'crop-pdf':
            for (const page of doc.getPages()) {
                const {x,y,width,height} = page.getCropBox();
                const [l,r,b,t] = [o.left,o.right,o.bottom,o.top].map(Number);
                check(Math.min(l,r,b,t)>=0 && width>l+r && height>t+b, 'Margins must leave a visible area on each page.');
                page.setCropBox(x+l,y+b,width-l-r,height-t-b);
            }
            break;
        case 'add-page-numbers':
        case 'add-watermark': {
            const font = await doc.embedFont(StandardFonts.Helvetica);
            doc.getPages().forEach((page,i)=>addLabel(page,font,o,i,count,slug==='add-watermark'));
            break;
        }
        case 'sign-pdf': {
            const type = await detectFile(files[1]);
            check(type.startsWith('image/'), 'Choose one PDF and one signature image.');
            const image = type === 'image/jpeg' ? await doc.embedJpg(await files[1].arrayBuffer()) :
                await doc.embedPng(await files[1].arrayBuffer());
            check(Number.isInteger(+o.page) && o.page >= 1 && o.page <= count, 'Choose a valid page.');
            const page = doc.getPage(o.page-1);
            const box = page.getCropBox();
            const width = Number(o.width), height = width*image.height/image.width;
            check(width>0 && o.x>=0 && o.y>=0 && +o.x+width<=box.width && +o.y+height<=box.height, 'The signature must fit inside the page.');
            page.drawImage(image,{x:box.x+Number(o.x),y:box.y+box.height-o.y-height,width,height});
            break;
        }
        case 'fill-pdf-forms': {
            let values;
            try { values = JSON.parse(o.fields); } catch {}
            check(values && typeof values==='object' && !Array.isArray(values) && Object.keys(values).length,'Enter a JSON object containing field names and values.');
            const form = doc.getForm();
            check(!form.hasXFA(),'Only standard AcroForm fields are supported.');
            for (const [key,value] of Object.entries(values)) {
                const field = form.getFieldMaybe(key);
                check(field && !field.isReadOnly(),'Unknown or read-only field: '+key);
                if (field instanceof PDFTextField) field.setText(String(value));
                else if (field instanceof PDFCheckBox && typeof value === 'boolean') value ? field.check() : field.uncheck();
                else if (field instanceof PDFRadioGroup || field instanceof PDFDropdown || field instanceof PDFOptionList) {
                    check(field.getOptions().includes(value),'Invalid selection for '+key);
                    field.select(value);
                } else check(false,'Unsupported value for '+key+'. Use true or false for checkboxes.');
            }
            form.updateFieldAppearances();
            break;
        }
        case 'edit-pdf-metadata':
            check(Object.values(o).some(value=>value.trim()), 'Enter at least one metadata field.');
            if (o.title) doc.setTitle(o.title);
            if (o.author) doc.setAuthor(o.author);
            if (o.subject) doc.setSubject(o.subject);
            if (o.keywords) doc.setKeywords([o.keywords]);
            break;
        case 'protect-pdf':
            check(o.password && new TextEncoder().encode(o.password).length <= 127, 'Use a password of 1 to 127 UTF-8 bytes.');
            doc.encrypt({userPassword:o.password});
            // Conventional cross-reference tables avoid ambiguous encrypted object streams.
            return pdfResult(await doc.save({...saveOptions,useObjectStreams:false,rewrite:true}),'protected');
        case 'unlock-pdf': {
            // Cantoo 2.11 may retain the original unencrypted XRef stream as
            // an invalid object, including its obsolete Encrypt trailer entry.
            for (const [ref,obj] of doc.context.enumerateIndirectObjects()) {
                if (obj instanceof PDFInvalidObject) {
                    check(obj.sizeInBytes() <= 4194304, 'Unsupported encrypted PDF structure.');
                    const raw = new Uint8Array(obj.sizeInBytes());
                    obj.copyBytesInto(raw,0);
                    const header = new TextDecoder().decode(raw.subarray(0,2048)).split('stream')[0];
                    check(/^\s*<<[^]*?\/Type\s*\/XRef\b/.test(header), 'Cannot safely decode this encrypted document.');
                    doc.context.delete(ref);
                } else if (obj.dict?.get?.(PDFName.of('Type')) === PDFName.of('XRef')) {
                    doc.context.delete(ref);
                }
            }
            const output = await doc.save({...saveOptions,rewrite:true});
            const reopened = await PDFDocument.load(output,loadOptions);
            check(reopened.getPageCount() === count,'Could not verify the unlocked PDF.');
            return pdfResult(output,'unlocked');
        }
        case 'compress-pdf': {
            const result = await doc.save({...saveOptions,rewrite:true,useObjectStreams:true});
            check(result.length < bytes.byteLength, 'No smaller lossless output was possible. Your original file is unchanged.');
            return pdfResult(result,'compressed');
        }
        case 'append-pages': {
            if (files.length === 1) {
                const {width,height} = doc.getPage(count-1).getSize();
                doc.addPage([width,height]);
            } else {
                for (const file of files.slice(1)) {
                    const source = await PDFDocument.load(await file.arrayBuffer(),loadOptions);
                    await copyPages(doc,source,source.getPageIndices());
                }
            }
            return pdfResult(await doc.save({...saveOptions,rewrite:true}),'extended');
        }
        case 'inspect-text':
            return {runs:editableText(doc,o.page)};
        case 'edit-pdf':
            if (edits.length) replaceText(doc,edits);
            for (const [i,layer] of layers.entries()) {
                const image = await doc.embedPng(await layer.blob.arrayBuffer());
                doc.getPage(layer.index).drawImage(image,{...layer.box,rotate:degrees(layer.rotation)});
                progress(i+1,layers.length);
            }
            break;
        default: throw Error('Unsupported operation');
    }
    return pdfResult(await doc.save(edits.length ? {...saveOptions,rewrite:true} : saveOptions),slug);
}
