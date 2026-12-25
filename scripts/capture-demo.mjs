// Screenshots of the sample portfolio for the website (docs/DEMO_DATA.md).
// Needs the demo host running on the demo database (launch configuration "core-demo", or see the docs), then:
//   node scripts/capture-demo.mjs [--base=http://127.0.0.1:8006] [--out=../site/src/assets/app-screenshots] [--locales=en,de] [--themes=light,dark] [--shots=overview,overview-cards] [--channel=chrome]
// The script signs in as the sample owner and switches the owner's saved language directly in the demo database.
import { mkdir } from 'node:fs/promises';
import { resolve, dirname } from 'node:path';
import { fileURLToPath } from 'node:url';
import { DatabaseSync } from 'node:sqlite';
import { chromium } from 'playwright';

const root = resolve(dirname(fileURLToPath(import.meta.url)), '..');
const options = Object.fromEntries(process.argv.slice(2).map(arg => arg.replace(/^--/, '').split('=')));
const base = (options.base ?? 'http://127.0.0.1:8006').replace(/\/$/, '');
const out = resolve(root, options.out ?? '../site/src/assets/app-screenshots');
const database = resolve(root, options.database ?? 'standalone/database/demo.sqlite');
const locales = (options.locales ?? 'en,bg,cs,de,es,fr,it,nl,pl,sk,sl,sr').split(',');
const themes = (options.themes ?? 'light,dark').split(',');
const only = options.shots ? options.shots.split(',') : null;
const email = 'demo@metribay.example';
const password = 'sample-portfolio-only';

// [file name, project name or null for the overview, path after the project URL, full page, buttons to press first, section to cut out at full width]
// Pressing Cards saves the layout on the sample owner, so the cards shots switch back to the table afterwards.
const cards = '[wire\\:click="setLayout(\'cards\')"]';
const table = '[wire\\:click="setLayout(\'table\')"]';
const customise = '[wire\\:click="customise(true)"]';
const shots = [
    ['overview', null, '', false, []],
    ['overview-cards', null, '', true, [cards]],
    ['overview-customise', null, '', false, [cards, customise]],
    ['project-tallybird', 'Tallybird', '?days=90', true, []],
    ['project-customise-tallybird', 'Tallybird', '?days=30&view=metrics', false, [customise]],
    ['project-switchback', 'Switchback Journal', '?days=90', true, []],
    ['project-alder-and-finch', 'Alder & Finch', '?days=90', true, []],
    ['revenue-tallybird', 'Tallybird', '?days=90', true, [], '#group-revenue'],
    ['events-tallybird', 'Tallybird', '/events', false, []],
].filter(([name]) => !only || only.includes(name));

const db = new DatabaseSync(database);
const setLocale = db.prepare('update users set locale = ? where email = ?');
// --channel=chrome uses the installed Google Chrome instead of Playwright's own browser.
const browser = await chromium.launch(options.channel ? { channel: options.channel } : {});
try {
    for (const theme of themes) {
        const context = await browser.newContext({ viewport: { width: 1440, height: 900 }, deviceScaleFactor: 2, colorScheme: theme, reducedMotion: 'reduce' });
        const page = await context.newPage();
        await page.goto(`${base}/login`);
        await page.getByLabel(/email/i).fill(email);
        await page.locator('input[type=password]').fill(password);
        await Promise.all([page.waitForURL(url => !url.pathname.startsWith('/login')), page.locator('form button[type=submit]').first().click()]);
        const overview = page.url().replace(/[?#].*$/, '');
        const projects = Object.fromEntries(await page.locator('a[href*="/projects/"]').evaluateAll(links => links
            .map(link => [link.textContent.trim().split('\n')[0].trim(), link.href.replace(/\?.*$/, '')])
            .filter(([, href]) => /\/projects\/\d+$/.test(href))));
        for (const locale of locales) {
            setLocale.run(locale, email);
            await mkdir(`${out}/${locale}`, { recursive: true });
            for (const [name, project, path, fullPage, presses, section] of shots) {
                const url = project ? Object.entries(projects).find(([text]) => text.startsWith(project))?.[1] : overview;
                if (!url) throw new Error(`Project link not found: ${project}`);
                await page.goto(url + path, { waitUntil: 'networkidle' });
                await page.evaluate(() => document.fonts.ready);
                for (const selector of presses) {
                    await page.locator(selector).first().click();
                    await page.waitForLoadState('networkidle');
                }
                await page.mouse.move(0, 0); // No hover highlight.
                await page.waitForTimeout(400); // Charts draw after their data arrives.
                const file = `${out}/${locale}/${name}-${theme}.png`;
                const box = section ? await page.locator(section).boundingBox() : null;
                if (section && !box) throw new Error(`Section not found: ${section}`);
                const clip = box ? { x: 0, y: Math.max(0, box.y - 24), width: 1440, height: box.height + 48 } : undefined;
                await page.screenshot({ path: file, fullPage, clip });
                console.log(file);
                if (presses.includes(cards)) {
                    await page.goto(overview, { waitUntil: 'networkidle' });
                    await page.locator(table).first().click();
                    await page.waitForLoadState('networkidle');
                }
            }
        }
        await context.close();
    }
} finally {
    setLocale.run('en', email);
    await browser.close();
}
