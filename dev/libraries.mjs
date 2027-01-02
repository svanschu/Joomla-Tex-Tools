#!/usr/bin/env node
/**
 * Copies MathJax and KaTeX from node_modules to src/media and writes their versions, CDN URLs and checksums into the
 * plugin files. The versions are pinned only in package.json.
 *
 * Usage:
 *   npm ci --ignore-scripts && node dev/libraries.mjs           update the repo
 *   npm ci --ignore-scripts && node dev/libraries.mjs --check   change nothing, exit 1 if the repo differs
 */
import {createHash} from 'node:crypto';
import {cpSync, existsSync, mkdtempSync, readdirSync, readFileSync, rmSync, writeFileSync} from 'node:fs';
import {tmpdir} from 'node:os';
import {dirname, join, relative} from 'node:path';
import {fileURLToPath} from 'node:url';

const repo = join(dirname(fileURLToPath(import.meta.url)), '..');
const modules = join(repo, 'node_modules');
const media = join(repo, 'src/media');
const check = process.argv.includes('--check');

/**
 * Only what tex-mml-chtml.js can load. Left out: the other bundles and the SVG output, whose fonts alone are 10 MB
 * (the plugins hide the SVG entry in the MathJax menu for the local copy).
 * [target, source in node_modules]
 */
const libraries = {
    mathjax: [
        ...['LICENSE', 'tex-mml-chtml.js', 'a11y', 'input', 'output/chtml.js', 'sre', 'ui']
            .map(path => [path, `mathjax/${path}`]),
        ...['newcm-font', 'bbm-font-extension', 'bboldx-font-extension', 'dsfont-font-extension', 'mhchem-font-extension']
            .flatMap(font => ['chtml', 'chtml.js']
                .map(path => [`fonts/mathjax-${font}/${path}`, `@mathjax/mathjax-${font}/${path}`])),
    ],
    katex: [
        ['katex.LICENSE.txt', 'katex/LICENSE'],
        ...['katex.js', 'katex.min.js', 'katex.css', 'katex.min.css', 'fonts'].map(path => [path, `katex/dist/${path}`]),
    ],
};

const wanted = JSON.parse(readFileSync(join(repo, 'package.json'), 'utf8')).devDependencies;
const version = name => {
    const file = join(modules, name, 'package.json');
    const installed = existsSync(file) ? JSON.parse(readFileSync(file, 'utf8')).version : 'nothing';
    if (installed !== wanted[name]) {
        console.error(`${name}: package.json wants ${wanted[name]}, installed is ${installed}. Run: npm ci --ignore-scripts`);
        process.exit(2);
    }
    return installed;
};
Object.keys(wanted).forEach(version);

const mathjax = version('mathjax');
const katex = version('katex');
const sri = path => 'sha384-' + createHash('sha384').update(readFileSync(join(modules, path))).digest('base64');
const differences = [];

// 1. library files
const files = dir => !existsSync(dir) ? [] : readdirSync(dir, {recursive: true, withFileTypes: true})
    .filter(entry => !entry.isDirectory())
    .map(entry => relative(dir, join(entry.parentPath, entry.name)));

for (const [name, paths] of Object.entries(libraries)) {
    const target = join(media, name);
    const fresh = mkdtempSync(join(tmpdir(), `tex-tools-${name}-`));
    try {
        paths.forEach(([to, from]) => cpSync(join(modules, from), join(fresh, to), {recursive: true}));
        const same = file => existsSync(join(target, file)) && existsSync(join(fresh, file))
            && readFileSync(join(target, file)).equals(readFileSync(join(fresh, file)));
        const changed = [...new Set([...files(target), ...files(fresh)])].filter(file => !same(file));
        differences.push(...changed.map(file => `src/media/${name}/${file}`));
        if (!check && changed.length) {
            rmSync(target, {recursive: true, force: true});
            cpSync(fresh, target, {recursive: true});
        }
    } finally {
        rmSync(fresh, {recursive: true, force: true});
    }
}

// 2. versions, URLs and checksums in the plugin files
const update = (path, change) => {
    const file = join(repo, path);
    const before = readFileSync(file, 'utf8');
    const after = change(before);
    if (after !== before) {
        differences.push(path);
        check || writeFileSync(file, after);
    }
};
const replace = (text, pattern, replacement) => {
    if (!pattern.test(text)) {
        throw new Error(`${pattern} not found, adjust dev/libraries.mjs`);
    }
    return text.replace(pattern, replacement);
};

for (const plugin of ['plg_jatex', 'plg_kunenatex']) {
    const cdn = {
        mathjax: [mathjax, `mathjax@${mathjax}/tex-mml-chtml.js`, 'mathjax/tex-mml-chtml.js'],
        'katex.js': [katex, `katex@${katex}/dist/katex.min.js`, 'katex/dist/katex.min.js'],
        'katex.css': [katex, `katex@${katex}/dist/katex.min.css`, 'katex/dist/katex.min.css'],
    };
    update(`src/media/${plugin}/joomla.asset.json`, text => {
        const json = JSON.parse(text);
        const asset = name => json.assets.find(entry => entry.name === `${plugin}.${name}`)
            ?? (() => { throw new Error(`asset ${plugin}.${name} not found in joomla.asset.json`); })();
        for (const [name, [number, url, file]] of Object.entries(cdn)) {
            asset(name).version = number;
            const remote = asset(`${name}.cdn`);
            remote.uri = `https://cdn.jsdelivr.net/npm/${url}`;
            remote.version = number;
            remote.attributes = {...remote.attributes, crossorigin: 'anonymous', integrity: sri(file)};
        }
        return JSON.stringify(json, null, 2) + '\n';
    });
}
for (const plugin of ['jatex', 'kunenatex']) {
    update(`src/plugins/${plugin}/${plugin}.xml`, text => [['mathjaxinfo', mathjax], ['katexinfo', katex]].reduce(
        (xml, [field, number]) => replace(xml, new RegExp(`(name="${field}"[^>]*description=")[^"]*`), `$1${number}`), text));
}

// 3. the settings for the local copy are the same in both plugins, JaTeX has the original
update('src/media/plg_kunenatex/js/mathjax-local.js', () =>
    readFileSync(join(media, 'plg_jatex/js/mathjax-local.js'), 'utf8'));

console.log(`MathJax ${mathjax}, KaTeX ${katex}`);
if (differences.length) {
    console.log(`${check ? 'Differs from package.json' : 'Updated'}: ${differences.length} files`);
    console.log(differences.slice(0, 20).map(file => `  ${file}`).join('\n') + (differences.length > 20 ? '\n  …' : ''));
} else {
    console.log('Up to date');
}
process.exit(check && differences.length ? 1 : 0);
