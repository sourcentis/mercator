// vite.config.js
import {defineConfig} from 'vite';
import path from 'path';
import laravel from 'laravel-vite-plugin';
import fs from 'fs';

const version = fs.readFileSync('version.txt', 'utf-8').trim();

export default defineConfig({
    define: {
        'process.env.APP_VERSION': JSON.stringify(version),
    },

    server: {
        host: 'localhost',
        port: 5173,
    },

    plugins: [
        // CKEditor 28 looks up the global object with `Function("return this")()`,
        // which the CSP blocks (no 'unsafe-eval'). The error is caught, but every
        // page load logs a violation (#2827). Padded to the same length so the
        // source map stays exact.
        {
            name: 'ckeditor-no-eval',
            transform(code, id) {
                if (!id.includes('@ckeditor/ckeditor5-build-classic/')) {
                    return null;
                }
                const patched = code.replace(
                    /(?:new )?\bFunction\("return this"\)\(\)/g,
                    (match) => 'globalThis'.padEnd(match.length)
                );
                if (patched === code) {
                    this.warn('pattern not found in CKEditor: this plugin may no longer be needed');
                    return null;
                }
                return {code: patched, map: null};
            },
        },
        laravel({
            input: [
                // Core
                'resources/js/app.js',
                'resources/css/app.css',
                // Charts
                'resources/charts/chart-home.js',
                'resources/charts/chart-maturity.js',
                'resources/charts/chart-relation.js',
                'resources/charts/chart-patching.js',
                'resources/charts/chart-matrix.js',
                // Mapping
                'resources/css/mapping.css',
                // D3 / Viz
                'resources/js/graphviz.js',
                'resources/js/vis-network.js',
                // Maps
                'resources/graphs/map.show.ts',
                'resources/graphs/map.edit.ts',
                // BPMN (ex-package autonome)
                'resources/BPMN/bpmn.ts',
                'resources/BPMN/bpmn-show.ts',
                // Parser
                'resources/js/sql-parser.js',
                // Cairn
                'resources/js/cairn.js',
                'resources/js/cairn-index.js',
                'resources/js/cairn-show.js',
            ],
            refresh: true,
        }),
        // Copies the BPMN icon font to build/fonts/ (referenced by the bpmn
        // Blade views as /build/fonts/bpmn.ttf). Replaces vite-plugin-static-copy,
        // whose chokidar 3 dependency pulls in a vulnerable `braces`.
        {
            name: 'copy-bpmn-font',
            apply: 'build',
            generateBundle() {
                this.emitFile({
                    type: 'asset',
                    fileName: 'fonts/bpmn.ttf',
                    source: fs.readFileSync('resources/fonts/bpmn.ttf'),
                });
            },
        },
    ],

    resolve: {
        // @maxgraph/core: without this, Vite bundles it twice — once from
        // Mercator's own node_modules, once from the locally-linked
        // @sourcentis/bpmn-editor package's own node_modules (it lists
        // @maxgraph/core as a peerDependency, but also as a devDependency
        // for its own standalone build/tests, and npm's `file:` link
        // preserves the symlink so Node resolution finds that copy too).
        // Two separate MaxGraph module instances in one bundle risks real
        // bugs (shared static state, registries, instanceof checks not
        // agreeing across the two copies) — dedupe forces a single instance.
        dedupe: ['chart.js', '@maxgraph/core'],
        alias: {
            '@': '/resources/js',
            '@sourcentis/chartjs-gauge': path.resolve(
                import.meta.dirname,
                'vendor/sourcentis/chartjs-gauge/js/index.js'
            ),
        },
    },

    build: {
        sourcemap: true,
        target: 'esnext',
        chunkSizeWarningLimit: 5000,
    },
});
