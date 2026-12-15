import { readdirSync, readFileSync } from 'node:fs';
import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';
import tailwindcss from '@tailwindcss/vite';
import vue from '@vitejs/plugin-vue';

export default defineConfig({
    plugins: [
        {
            name: 'local-pdf-assets',
            apply: 'build',
            buildStart() {
                const root = 'node_modules/pdfjs-dist/';
                for (const folder of ['cmaps', 'standard_fonts', 'wasm', 'iccs']) {
                    for (const file of readdirSync(root + folder)) {
                        this.emitFile({type:'asset', fileName:'pdfjs/' + folder + '/' + file,
                            source:readFileSync(root + folder + '/' + file)});
                    }
                }
                for (const pkg of ['pdfjs-dist', '@cantoo/pdf-lib', 'fflate', 'culori', 'node-html-better-parser', 'tslib']) {
                    const path = 'node_modules/' + pkg;
                    const license = readdirSync(path).find(name => /^licen[cs]e(\.|$)/i.test(name));
                    if (license) this.emitFile({type:'asset',fileName:'pdfjs/licenses/' + pkg.replace('/', '-') + '.txt',
                        source:readFileSync(path + '/' + license)});
                }
            },
        },
        laravel({
            input: [
                'resources/css/app.css',
                'resources/js/app.js',
                'resources/css/admin.css',
                'resources/js/admin.js',
            ],
            refresh: true,
            fonts: [
                bunny('Instrument Sans', {
                    weights: [400, 500, 600],
                }),
            ],
        }),
        vue(),
        tailwindcss(),
    ],
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
