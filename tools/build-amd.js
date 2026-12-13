/**
 * Minimal ESM-to-AMD builder for the plugin's amd/src modules.
 *
 * Usage (from the plugin root):
 *   node tools/build-amd.js editorchrome melodyeditor ...
 *
 * This is a fallback for environments without a Moodle root/Grunt toolchain.
 * Run `grunt amd` from a Moodle root when it is available. Minification is a
 * separate step (for example `terser`), matching Moodle's build output.
 */
/* global process */
const fs = require('fs');
const path = require('path');

const component = 'qtype_musictheory';

const build = (name) => {
    const srcPath = path.join(process.cwd(), 'amd', 'src', name + '.js');
    const outPath = path.join(process.cwd(), 'amd', 'build', name + '.js');
    const src = fs.readFileSync(srcPath, 'utf8');
    const lines = src.split('\n');
    const body = [];
    const named = [];
    const defaults = [];

    for (const line of lines) {
        let match = line.match(/^import\s+([A-Za-z_$][\w$]*)\s+from\s+'([^']+)';\s*$/);
        if (match) {
            const localmodule = match[2].startsWith('./');
            defaults.push({
                local: match[1],
                mod: localmodule ? match[2].substring(2) : match[2],
                localmodule: localmodule,
            });
            body.push('');
            continue;
        }
        match = line.match(/^import\s+\{([^}]*)\}\s+from\s+'([^']+)';\s*$/);
        if (match) {
            const localmodule = match[2].startsWith('./');
            named.push({
                names: match[1].split(',').map((item) => {
                    const parts = item.trim().split(/\s+as\s+/);
                    return parts.length === 2 ? parts[0] + ': ' + parts[1] : parts[0];
                }).filter(Boolean),
                mod: localmodule ? match[2].substring(2) : match[2],
                localmodule: localmodule,
            });
            body.push('');
            continue;
        }
        body.push(line);
    }

    const deps = [];
    const params = [];
    const destructuring = [];
    for (const item of named) {
        deps.push(item.localmodule ? component + '/' + item.mod : item.mod);
        params.push(item.mod);
        destructuring.push('const {' + item.names.join(', ') + '} = ' + item.mod + ';');
    }
    for (const item of defaults) {
        deps.push(item.localmodule ? component + '/' + item.mod : item.mod);
        params.push(item.local);
    }

    let text = body.join('\n');
    text = text.replace(/^(\s*)export default /gm, '$1return ');
    text = text.replace(/^(\s*)export const /gm, '$1const ');

    const out = 'define([' + deps.map((dep) => "'" + dep + "'").join(', ') + '], function(' +
            params.join(', ') + ') {\n' + "'use strict';\n" +
            (destructuring.length ? destructuring.join('\n') + '\n' : '') +
            text + '\n});\n';

    fs.writeFileSync(outPath, out);
    process.stdout.write('built ' + name + '\n');
};

const modules = process.argv.slice(2);
if (!modules.length) {
    process.stderr.write('usage: node tools/build-amd.js <module> [module...]\n');
    process.exit(1);
}
modules.forEach(build);
