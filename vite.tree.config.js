import { defineConfig } from 'vite';
import { resolve } from 'path';

// The sidebar tree (client/src/js/tree.js, Wunderbaum) as a bundle of its own (its CSS:
// yarn build:tree-css, Wunderbaum's plus client/src/css/tree.css):
// only pages with a tree load it (Includes/FrontdeskSidebarTree).
export default defineConfig({
    build: {
        outDir: 'client/dist',
        emptyOutDir: false,
        rollupOptions: {
            input: {
                tree: resolve(__dirname, 'client/src/js/tree.js'),
            },
            output: {
                format: 'iife',
                entryFileNames: 'frontdesk-tree.js',
                assetFileNames: 'frontdesk-tree.css',
                inlineDynamicImports: true,
            },
        },
    },
});
