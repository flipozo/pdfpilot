import {
    decodePDFRawStream, PDFArray, PDFHexString, PDFName, PDFRawStream, PDFRef,
    PDFString, StandardFonts,
} from '@cantoo/pdf-lib';
import { check } from './pdfFiles.js';

// Keep byte offsets stable even when a stream contains binary or non-ASCII data.
function binaryString(bytes) {
    let result = '';
    for (let i = 0; i < bytes.length; i += 8192) {
        result += String.fromCharCode(...bytes.subarray(i, i + 8192));
    }
    return result;
}

const winAnsi = new TextDecoder('windows-1252');
const codes = new Map();
for (let byte = 32; byte < 256; byte++) {
    const char = winAnsi.decode(Uint8Array.of(byte));
    if (!/[\x7f-\x9f\ufffd]/.test(char)) codes.set(char, byte);
}

function encode(value) {
    check(typeof value === 'string' && value.length <= 1000, 'Choose a shorter replacement.');
    const bytes = Array.from(value, char => {
        check(codes.has(char), 'This font cannot display one of the new characters. Use Western Latin text.');
        return codes.get(char);
    });
    return '<' + bytes.map(n => n.toString(16).padStart(2,'0')).join('') + '>';
}

// Consume whole strings and comments. A text-looking sequence inside a literal
// string or an inline image must never be treated as a drawing instruction.
function tokens(source) {
    const token = /%[^\r\n]*|<<|>>|<[^>]*>|[()[\]{}<>]|\/?[^\s()[\]{}<>/%]+|\//g;
    const list = [];
    let match;
    while ((match = token.exec(source))) {
        const start = match.index;
        let value = match[0];
        if (value.startsWith('%')) continue;
        if (value === 'BI' || list.length > 200000) return [];
        if (value === '(') {
            let depth = 1, i = start + 1;
            while (depth && i < source.length) {
                const char = source[i++];
                if (char === '\\') i++;
                else if (char === '(') depth++;
                else if (char === ')') depth--;
            }
            if (depth) return [];
            token.lastIndex = i;
            value = source.slice(start,i);
        }
        list.push({ value, start });
    }
    return list;
}

function readRun(block, fonts) {
    const values = block.map(t => t.value);
    const show = values.indexOf('Tj');
    const tf = values.indexOf('Tf');
    if (tf < 2 || show < 1 || tf >= show || values.lastIndexOf('Tf') !== tf) return;
    if (values.some(op => ['TJ',"'",'"','Tr'].includes(op)) || values.lastIndexOf('Tj') !== show) return;
    const font = fonts?.lookup(PDFName.of(values[tf-2].slice(1)));
    const name = font?.get(PDFName.of('BaseFont'))?.decodeText();
    if (!Object.values(StandardFonts).includes(name) || font.get(PDFName.of('Subtype')) !== PDFName.of('Type1') ||
        font.get(PDFName.of('Encoding')) !== PDFName.of('WinAnsiEncoding') || font.has(PDFName.of('ToUnicode'))) return;
    const moves = values.slice(0,show).filter(v => ['Td','TD','Tm','T*'].includes(v));
    if (moves.length !== 1 || moves[0] === 'T*') return;
    const move = values.indexOf(moves[0]);
    if (moves[0] === 'Tm' && values.slice(move-6,move-2).map(Number).join() !== '1,0,0,1') return;
    const [x,y] = values.slice(move-2,move).map(Number);
    const size = Number(values[tf-1]);
    if (![x,y,size].every(Number.isFinite) || size <= 0) return;
    const {value,start} = block[show-1];
    let bytes;
    if (value.startsWith('(')) bytes = PDFString.of(value.slice(1,-1)).asBytes();
    else if (/^<[\da-f\s]+>$/i.test(value)) bytes = PDFHexString.of(value.slice(1,-1).replace(/\s/g,'')).asBytes();
    else return;
    const original = winAnsi.decode(bytes);
    if (!original.trim() || original.length > 1000 || /[\x00-\x1f\x7f-\x9f\ufffd]/.test(original)) return;
    return { start, end:start+value.length, x, y, size, original, font:name };
}

function streams(doc,pageNumber) {
    const page = doc.getPage(pageNumber-1);
    const contents = page.node.Contents();
    const refs = contents instanceof PDFArray ? contents.asArray() : [page.node.get(PDFName.of('Contents'))];
    return refs.filter(ref => ref instanceof PDFRef);
}

function inspect(doc,pageNumber) {
    const fonts = doc.getPage(pageNumber-1).node.Resources()?.lookup(PDFName.of('Font'));
    const refs = streams(doc,pageNumber);
    const shared = new Set();
    const targets = new Set(refs);
    for (let n = 1; n <= doc.getPageCount(); n++) {
        if (n === pageNumber) continue;
        for (const ref of streams(doc,n)) if (targets.has(ref)) shared.add(ref);
    }
    const result = [];
    for (const ref of targets) {
        const stream = doc.context.lookup(ref);
        if (shared.has(ref) || !(stream instanceof PDFRawStream) || refs.indexOf(ref) !== refs.lastIndexOf(ref)) continue;
        const bytes = decodePDFRawStream(stream).decode();
        if (bytes.length > 8 * 1048576) continue;
        const list = tokens(binaryString(bytes));
        const runs = [];
        let begin = -1;
        for (const [index,token] of list.entries()) {
            if (token.value === 'BT') begin = index+1;
            if (token.value === 'ET' && begin >= 0) {
                const run = readRun(list.slice(begin,index),fonts);
                if (run) runs.push({...run, page:pageNumber, id:pageNumber+'-'+ref.objectNumber+'-'+run.start});
                begin = -1;
            }
        }
        if (runs.length) result.push({ref,bytes,runs});
    }
    return result;
}

export function editableText(doc,pageNumber) {
    return inspect(doc,pageNumber).flatMap(stream => stream.runs);
}

export function replaceText(doc,edits) {
    const pending = new Map(edits.map(edit => [edit.id,edit]));
    for (const number of new Set(edits.map(edit=>edit.page))) {
        for (const {ref,bytes,runs} of inspect(doc,number)) {
            let cursor = 0;
            const parts = [];
            for (const run of runs) {
                const edit = pending.get(run.id);
                if (!edit) continue;
                check(edit.original === run.original, 'This text no longer matches the original page.');
                parts.push(bytes.subarray(cursor,run.start),new TextEncoder().encode(encode(edit.value)));
                cursor = run.end;
                pending.delete(run.id);
            }
            if (!cursor) continue;
            parts.push(bytes.subarray(cursor));
            const output = new Uint8Array(parts.reduce((sum,part)=>sum+part.length,0));
            let offset = 0;
            for (const part of parts) {
                output.set(part,offset);
                offset += part.length;
            }
            doc.context.assign(ref,doc.context.flateStream(output));
        }
    }
    check(!pending.size, 'Some edits could not be matched. Reopen the file and try again.');
}
