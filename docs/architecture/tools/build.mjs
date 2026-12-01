#!/usr/bin/env node
/**
 * SpringKleaners architecture docs build.
 *
 *   node docs/architecture/tools/build.mjs              diagrams + HTML artifact + PDF
 *   node docs/architecture/tools/build.mjs --diagrams   only re-render diagrams/source/*.mmd to diagrams/rendered/*.svg
 *   node docs/architecture/tools/build.mjs --no-pdf     skip the PDF
 *   node docs/architecture/tools/build.mjs --shots DIR  also save QA screenshots into DIR
 *
 * Uses the Playwright Chromium already installed for the e2e tests (no new dependency). Mermaid and marked are
 * loaded from jsDelivr into a blank page at build time only; the generated HTML has no runtime dependency on them.
 * The Markdown files are the source of truth: chapters ("## 07 — …") are collected from every file and ordered by number.
 */
import { chromium } from '@playwright/test';
import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const ROOT = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');
const SRC = path.join(ROOT, 'diagrams', 'source');
const OUT = path.join(ROOT, 'diagrams', 'rendered');
const ART = path.join(ROOT, 'artifact');
const MERMAID = 'https://cdn.jsdelivr.net/npm/mermaid@11.4.1/dist/mermaid.min.js';
const MARKED = 'https://cdn.jsdelivr.net/npm/marked@15.0.6/marked.min.js';

const args = process.argv.slice(2);
const onlyDiagrams = args.includes('--diagrams');
const noPdf = args.includes('--no-pdf');
const shotsDir = args.includes('--shots') ? args[args.indexOf('--shots') + 1] : null;

const CHAPTER_FILES = [
    'SYSTEM_ARCHITECTURE.md',
    'BUSINESS_WORKFLOWS.md',
    'DATA_ARCHITECTURE.md',
    'API_ARCHITECTURE.md',
    'SECURITY_ARCHITECTURE.md',
    'INFRASTRUCTURE.md',
    'ENGINEERING_ROADMAP.md',
    'adr/README.md',
    'features/ONLINE_PAYMENTS.md',
];

const MERMAID_CONFIG = {
    startOnLoad: false,
    theme: 'base',
    securityLevel: 'loose',
    fontFamily: 'Inter, "Segoe UI", Arial, sans-serif',
    themeVariables: {
        fontFamily: 'Inter, "Segoe UI", Arial, sans-serif',
        fontSize: '14px',
        primaryColor: '#eef2f8',
        primaryTextColor: '#081d3a',
        primaryBorderColor: '#081d3a',
        secondaryColor: '#f6f7f9',
        tertiaryColor: '#ffffff',
        lineColor: '#56627a',
        textColor: '#1f2937',
        clusterBkg: '#f7f8fa',
        clusterBorder: '#c3ccd8',
        edgeLabelBackground: '#ffffff',
        titleColor: '#081d3a',
        actorBkg: '#081d3a',
        actorBorder: '#081d3a',
        actorTextColor: '#ffffff',
        actorLineColor: '#9aa5b5',
        signalColor: '#26324a',
        signalTextColor: '#111827',
        labelBoxBkgColor: '#081d3a',
        labelBoxBorderColor: '#081d3a',
        labelTextColor: '#ffffff',
        loopTextColor: '#081d3a',
        noteBkgColor: '#fffbd1',
        noteBorderColor: '#c9b800',
        noteTextColor: '#1f2937',
        activationBkgColor: '#f6e304',
        activationBorderColor: '#081d3a',
        sequenceNumberColor: '#081d3a',
        altSectionBkgColor: '#f7f8fa',
    },
    flowchart: { htmlLabels: true, curve: 'basis', padding: 12, nodeSpacing: 36, rankSpacing: 52, useMaxWidth: true },
    sequence: { mirrorActors: false, actorMargin: 48, boxMargin: 8, messageFontSize: 13, noteFontSize: 12, wrap: true, width: 170, useMaxWidth: true },
    state: { useMaxWidth: true },
    er: { useMaxWidth: true, fontSize: 13, entityPadding: 12 },
};

function readDiagrams() {
    return fs.readdirSync(SRC).filter(f => f.endsWith('.mmd')).sort().map(file => {
        const code = fs.readFileSync(path.join(SRC, file), 'utf8');
        const head = code.match(/^%%\s*(D-\d+)\s*·\s*(.+)$/m);
        return { file, id: head ? head[1] : file.slice(0, 4), title: head ? head[2].trim() : file, code, slug: file.replace(/\.mmd$/, '') };
    });
}

async function renderDiagrams(page) {
    await page.setContent('<!doctype html><html><head><link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap"></head><body></body></html>');
    await page.addScriptTag({ url: MERMAID });
    // Mermaid measures label text when it lays out; Inter must be loaded first or every box is sized for the fallback font.
    await page.evaluate(async () => {
        await Promise.all(['400', '500', '600', '700'].map(w => document.fonts.load(`${w} 14px Inter`)));
        await document.fonts.ready;
    });
    await page.evaluate(cfg => window.mermaid.initialize(cfg), MERMAID_CONFIG);
    const out = {};
    for (const d of readDiagrams()) {
        const svg = await page.evaluate(async ({ id, code }) => {
            const { svg } = await window.mermaid.render(id, code);
            return svg;
        }, { id: 'svg-' + d.id, code: d.code }).catch(e => { throw new Error(`${d.file}: ${e.message}`); });
        const titled = svg.replace(/<svg([^>]*)>/, (m, a) => `<svg${a} role="img" aria-labelledby="svg-${d.id}-t"><title id="svg-${d.id}-t">${d.id} · ${d.title.replace(/&/g, '&amp;').replace(/</g, '&lt;')}</title>`);
        fs.writeFileSync(path.join(OUT, d.slug + '.svg'), '<?xml version="1.0" encoding="UTF-8"?>\n' + titled);
        out[d.slug] = { ...d, svg: titled };
        console.log('  rendered', d.slug);
    }
    return out;
}

function splitChapters() {
    const chapters = [];
    for (const rel of CHAPTER_FILES) {
        const md = fs.readFileSync(path.join(ROOT, rel), 'utf8');
        const parts = md.split(/^## (\d{2}) — (.+)$/m);
        for (let i = 1; i < parts.length; i += 3) {
            chapters.push({ num: parts[i], title: parts[i + 1].trim(), md: parts[i + 2], file: rel });
        }
    }
    return chapters.sort((a, b) => a.num.localeCompare(b.num));
}

function readAdrs() {
    const dir = path.join(ROOT, 'adr');
    return fs.readdirSync(dir).filter(f => /^ADR-\d+.*\.md$/.test(f)).sort().map(f => {
        const md = fs.readFileSync(path.join(dir, f), 'utf8');
        const [first, ...rest] = md.split('\n');
        return { file: f, title: first.replace(/^#\s*/, ''), md: rest.join('\n').replace(/^## /gm, '#### ') };
    });
}

const STATUS = {
    IMPLEMENTED: ['impl', 'Implemented'],
    PARTIAL: ['part', 'Partial'],
    PLANNED: ['plan', 'Planned'],
    RECOMMENDED: ['rec', 'Recommended'],
    UNVERIFIED: ['unv', 'Unverified'],
    'RISK-H': ['rh', 'High risk'],
    'RISK-M': ['rm', 'Medium risk'],
    'RISK-L': ['rl', 'Low risk'],
    INFERRED: ['inf', 'Inferred'],
    DOCUMENTED: ['doc', 'Documented'],
    ACCEPTED: ['impl', 'Accepted'],
    PROPOSED: ['rec', 'Proposed'],
    SUPERSEDED: ['unv', 'Superseded'],
};

function postProcess(html, diagrams, used) {
    html = html.replace(/<p>\s*<img src="[^"]*rendered\/([^"]+)\.svg" alt="([^"]*)"\s*\/?>\s*<\/p>/g, (m, slug, alt) => {
        const d = diagrams[slug];
        if (!d) return `<p class="warn">Missing diagram ${slug}</p>`;
        used.push(d.id);
        return `<figure class="fig" id="fig-${d.id}"><div class="plate">${d.svg}</div><figcaption><span class="fid">${d.id}</span><span class="ft">${d.title}</span><button type="button" class="zoom" data-fig="${d.id}" aria-label="Enlarge ${d.id}">Enlarge</button></figcaption><p class="fsrc">Editable source: <code>diagrams/source/${d.file}</code></p></figure>`;
    });
    html = html.replace(/\[(IMPLEMENTED|PARTIAL|PLANNED|RECOMMENDED|UNVERIFIED|RISK-H|RISK-M|RISK-L|INFERRED|DOCUMENTED|ACCEPTED|PROPOSED|SUPERSEDED)\]/g, (m, k) => `<span class="st st-${STATUS[k][0]}">${STATUS[k][1]}</span>`);
    html = html.replace(/\[L([1-5])\]/g, (m, n) => `<span class="lvl" data-l="${n}" title="Level ${n} of 5">${'<i></i>'.repeat(5)}<b>${n}</b></span>`);
    html = html.replace(/<table>/g, '<div class="scroll"><table>').replace(/<\/table>/g, '</table></div>');
    return html;
}

async function buildDocument(page, diagrams) {
    await page.setContent('<!doctype html><html><body></body></html>');
    await page.addScriptTag({ url: MARKED });
    const parse = md => page.evaluate(src => window.marked.parse(src, { gfm: true }), md);
    const used = [];
    const chapters = splitChapters();
    const adrs = readAdrs();
    let body = '';
    const toc = [];
    for (const ch of chapters) {
        const id = 'ch-' + ch.num;
        let html = postProcess(await parse(ch.md), diagrams, used);
        let sub = 0;
        html = html.replace(/<h3>(.*?)<\/h3>/g, (m, t) => `<h3 id="${id}-${++sub}">${t}</h3>`);
        if (ch.num === '16') {
            for (const a of adrs) {
                const inner = postProcess(await parse(a.md), diagrams, used);
                html += `<details class="adr" id="${a.file.slice(0, 7).toLowerCase()}"><summary>${a.title}</summary><div class="adr-body">${inner}<p class="fsrc">Source: <code>adr/${a.file}</code></p></div></details>`;
            }
        }
        toc.push({ id, num: ch.num, title: ch.title });
        body += `<section class="chapter" id="${id}" data-num="${ch.num}"><header class="ch-head"><span class="ch-num">${ch.num}</span><h2>${ch.title}</h2><span class="ch-src">Source: <code>docs/architecture/${ch.file}</code></span></header>${html}</section>\n`;
    }
    const shell = fs.readFileSync(path.join(ROOT, 'tools', 'shell.html'), 'utf8');
    const css = fs.readFileSync(path.join(ART, 'styles.css'), 'utf8');
    const tocHtml = toc.map(t => `<li><a href="#${t.id}"><span>${t.num}</span>${t.title}</a></li>`).join('');
    // Function replacers: the content contains "$" sequences (PHP variables) that a string replacement would expand.
    const out = shell
        .replace('/*STYLES*/', () => css)
        .replace('<!--TOC-->', () => tocHtml)
        .replace('<!--BODY-->', () => body)
        .replace(/\{\{FIGCOUNT\}\}/g, String(new Set(used).size))
        .replace(/\{\{BUILT\}\}/g, new Date().toISOString().slice(0, 10));
    fs.writeFileSync(path.join(ART, 'index.html'), out);
    const missing = Object.values(diagrams).filter(d => !used.includes(d.id)).map(d => d.id);
    console.log(`  artifact/index.html written · ${chapters.length} chapters · ${adrs.length} ADRs · ${new Set(used).size} figures` + (missing.length ? ` · NOT referenced: ${missing.join(', ')}` : ''));
}

async function exportPdf(browser) {
    const page = await browser.newPage();
    await page.goto('file://' + path.join(ART, 'index.html').replace(/\\/g, '/'), { waitUntil: 'networkidle' });
    await page.evaluate(() => { document.querySelectorAll('details').forEach(d => (d.open = true)); document.documentElement.dataset.theme = 'light'; });
    await page.emulateMedia({ media: 'print' });
    await page.pdf({
        path: path.join(ART, 'SpringKleaners-Architecture-Blueprint.pdf'),
        format: 'A4',
        printBackground: true,
        margin: { top: '16mm', bottom: '18mm', left: '14mm', right: '14mm' },
        displayHeaderFooter: true,
        headerTemplate: '<div></div>',
        footerTemplate: '<div style="width:100%;font:8px Inter,Arial,sans-serif;color:#6b7280;padding:0 14mm;display:flex;justify-content:space-between"><span>SpringKleaners · System Architecture &amp; Engineering Blueprint · SK-ARCH-001 v1.0 · Internal</span><span><span class="pageNumber"></span> / <span class="totalPages"></span></span></div>',
    });
    await page.close();
    console.log('  artifact/SpringKleaners-Architecture-Blueprint.pdf written');
}

async function screenshots(browser, dir) {
    fs.mkdirSync(dir, { recursive: true });
    const url = 'file://' + path.join(ART, 'index.html').replace(/\\/g, '/');
    for (const [name, w, h, theme] of [['desktop', 1440, 900, 'light'], ['desktop-dark', 1440, 900, 'dark'], ['tablet', 720, 1000, 'light'], ['phone', 390, 844, 'light']]) {
        const page = await browser.newPage({ viewport: { width: w, height: h } });
        await page.goto(url, { waitUntil: 'networkidle' });
        await page.evaluate(t => (document.documentElement.dataset.theme = t), theme);
        await page.screenshot({ path: path.join(dir, `${name}.png`) });
        const overflow = await page.evaluate(() => document.documentElement.scrollWidth - window.innerWidth);
        console.log(`  shot ${name} · horizontal overflow ${overflow}px`);
        await page.close();
    }
}

for (const dir of [OUT, ART]) fs.mkdirSync(dir, { recursive: true });
const browser = await chromium.launch();
const page = await browser.newPage({ viewport: { width: 1600, height: 1200 } });
console.log('Rendering diagrams…');
const diagrams = await renderDiagrams(page);
if (!onlyDiagrams) {
    console.log('Building document…');
    await buildDocument(page, diagrams);
    if (!noPdf) await exportPdf(browser);
    if (shotsDir) await screenshots(browser, shotsDir);
}
await browser.close();
