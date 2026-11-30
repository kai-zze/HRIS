import fs from 'fs';
import path from 'path';
import { fileURLToPath } from 'url';
import { bundleCodebase } from './bundle-codebase.js';

const __filename = fileURLToPath(import.meta.url);
const __dirname = path.dirname(__filename);
const rootDir = path.resolve(__dirname, '..');

let debounceTimer = null;
let isUpdating = false;

const IGNORE_PATTERNS = [
    'node_modules',
    'vendor',
    '.git',
    'storage',
    'public/build',
    'codebase.txt',
    '.phpunit.result.cache',
];

console.log('[codebase:watch] Watching for codebase changes...');

// Initial bundle on start
await bundleCodebase();

fs.watch(rootDir, { recursive: true }, (eventType, filename) => {
    if (!filename) return;
    const normalized = filename.replace(/\\/g, '/');

    for (const pattern of IGNORE_PATTERNS) {
        if (normalized.startsWith(pattern) || normalized.includes('/' + pattern) || normalized === pattern) {
            return;
        }
    }

    if (debounceTimer) {
        clearTimeout(debounceTimer);
    }

    debounceTimer = setTimeout(async () => {
        if (isUpdating) return;
        isUpdating = true;
        try {
            console.log(`[codebase:watch] Change detected in: ${normalized}`);
            await bundleCodebase();
        } catch (err) {
            console.error('[codebase:watch] Error updating codebase.txt:', err);
        } finally {
            isUpdating = false;
        }
    }, 600);
});
