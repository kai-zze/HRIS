import fs from 'fs';
import path from 'path';
import { fileURLToPath } from 'url';

const __filename = fileURLToPath(import.meta.url);
const __dirname = path.dirname(__filename);
const rootDir = path.resolve(__dirname, '..');
const outputFile = path.join(rootDir, 'codebase.txt');

const EXCLUDE_DIRS = new Set([
    'vendor',
    'node_modules',
    '.git',
    '.gemini',
    '.impeccable',
    '.kilo',
    'storage',
    'public/build',
    'public/images',
    'public/vendor',
]);

const EXCLUDE_FILES = new Set([
    'composer.lock',
    'package-lock.json',
    '.phpunit.result.cache',
    'codebase.txt',
    'wipe_data.php',
    'restore_companies.php',
    '.env',
]);

const ALLOWED_EXTENSIONS = new Set([
    '.php',
    '.js',
    '.css',
    '.json',
    '.md',
    '.xml',
    '.yaml',
    '.yml',
    '.sql',
]);

export function bundleCodebase() {
    const startTime = Date.now();
    const allFiles = [];

    function scan(dir) {
        const entries = fs.readdirSync(dir, { withFileTypes: true });
        for (const entry of entries) {
            const fullPath = path.join(dir, entry.name);
            const relPath = path.relative(rootDir, fullPath).replace(/\\/g, '/');

            if (entry.isDirectory()) {
                if (!EXCLUDE_DIRS.has(relPath) && !Array.from(EXCLUDE_DIRS).some(d => relPath.startsWith(d + '/'))) {
                    scan(fullPath);
                }
            } else if (entry.isFile()) {
                if (EXCLUDE_FILES.has(entry.name)) continue;
                if (entry.name === '.env.example') {
                    allFiles.push({ relPath, fullPath });
                    continue;
                }
                const ext = path.extname(entry.name).toLowerCase();
                if (ALLOWED_EXTENSIONS.has(ext) || entry.name.endsWith('.blade.php')) {
                    allFiles.push({ relPath, fullPath });
                }
            }
        }
    }

    scan(rootDir);
    allFiles.sort((a, b) => a.relPath.localeCompare(b.relPath));

    const outStream = fs.createWriteStream(outputFile, { encoding: 'utf8' });
    outStream.write('================================================================================\n');
    outStream.write('KM100 HRIS - FULL APPLICATION CODEBASE\n');
    outStream.write(`Generated: ${new Date().toISOString().replace('T', ' ').substring(0, 19)}\n`);
    outStream.write('Stack: Laravel 13 + PHP 8.3/8.5 + Filament 5 + Tailwind CSS v4\n');
    outStream.write('================================================================================\n\n');

    outStream.write(`TABLE OF CONTENTS (${allFiles.length} files)\n`);
    outStream.write('--------------------------------------------------------------------------------\n');
    for (const file of allFiles) {
        outStream.write(` - ${file.relPath}\n`);
    }
    outStream.write('================================================================================\n\n');

    for (const file of allFiles) {
        outStream.write('--------------------------------------------------------------------------------\n');
        outStream.write(`FILE: ${file.relPath}\n`);
        outStream.write('--------------------------------------------------------------------------------\n');
        try {
            const content = fs.readFileSync(file.fullPath, 'utf8');
            outStream.write(content);
            outStream.write('\n\n');
        } catch {
            outStream.write('[Error reading file]\n\n');
        }
    }

    outStream.end();
    return new Promise((resolve) => {
        outStream.on('finish', () => {
            const duration = Date.now() - startTime;
            const sizeMb = (fs.statSync(outputFile).size / (1024 * 1024)).toFixed(2);
            console.log(`[codebase.txt] Updated ${allFiles.length} files (${sizeMb} MB) in ${duration}ms`);
            resolve({ count: allFiles.length, sizeMb, duration });
        });
    });
}

// If executed directly:
if (process.argv[1] === fileURLToPath(import.meta.url)) {
    bundleCodebase();
}
