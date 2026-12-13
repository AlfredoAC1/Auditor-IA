import fs from 'node:fs';
import path from 'node:path';
import { chromium } from '@playwright/test';

const rootDir = process.cwd();
const scenesPath = path.join(rootDir, 'scripts', 'demo-recorder', 'scenes.json');
const rawDir = path.join(rootDir, 'storage', 'app', 'recordings');
const baseUrl = (process.env.RECORDING_BASE_URL || process.env.APP_URL || 'http://127.0.0.1:8000').replace(/\/$/, '');

const scenes = JSON.parse(fs.readFileSync(scenesPath, 'utf8'));
fs.mkdirSync(rawDir, { recursive: true });

async function moveAndClick(page, selector, pauseBefore = 350, pauseAfter = 450) {
    const locator = page.locator(selector).first();
    await locator.waitFor({ state: 'visible', timeout: 8000 });
    const box = await locator.boundingBox();
    if (!box) {
        throw new Error(`Could not resolve bounding box for ${selector}`);
    }
    const x = box.x + box.width * 0.5;
    const y = box.y + box.height * 0.5;
    await page.mouse.move(x, y, { steps: 26 });
    await page.waitForTimeout(pauseBefore);
    await page.mouse.down();
    await page.waitForTimeout(90);
    await page.mouse.up();
    await page.waitForTimeout(pauseAfter);
}

const choreographies = {
    '01-carga': async (page) => {
        await page.waitForTimeout(700);
        await moveAndClick(page, '[data-scene-trigger="upload"]', 450, 4600);
        await page.mouse.move(980, 585, { steps: 22 });
        await page.waitForTimeout(1600);
    },
    '02-riesgos': async (page) => {
        await page.waitForTimeout(700);
        await moveAndClick(page, '[data-scene-clause="clausula-3"]', 450, 2100);
        await moveAndClick(page, '[data-scene-clause="clausula-4"]', 450, 2100);
        await moveAndClick(page, '[data-scene-clause="clausula-5"]', 450, 1400);
    },
    '03-acciones': async (page) => {
        await page.waitForTimeout(700);
        await moveAndClick(page, '[data-scene-action="02"]', 450, 1800);
        await moveAndClick(page, '[data-scene-accept="02"]', 400, 1700);
        await moveAndClick(page, '[data-scene-action="03"]', 450, 1500);
    },
    '04-contexto': async (page) => {
        await page.waitForTimeout(1100);
        await page.mouse.move(520, 480, { steps: 20 });
        await page.waitForTimeout(1800);
        await moveAndClick(page, '[data-scene-tab="prevalencia"]', 450, 2700);
        await moveAndClick(page, '[data-scene-tab="discrepancias"]', 450, 1100);
    },
};

const browser = await chromium.launch({ headless: true });

try {
    for (const scene of scenes) {
        const url = `${baseUrl}${scene.path}`;
        const tempVideoDir = path.join(rawDir, `_tmp_${scene.key}`);
        fs.rmSync(tempVideoDir, { recursive: true, force: true });
        fs.mkdirSync(tempVideoDir, { recursive: true });

        const context = await browser.newContext({
            viewport: { width: 1440, height: 900 },
            deviceScaleFactor: 2,
            recordVideo: {
                dir: tempVideoDir,
                size: { width: 1440, height: 900 },
            },
        });

        const page = await context.newPage();
        const response = await page.goto(url, { waitUntil: 'networkidle' });

        if (!response || response.status() >= 400) {
            const status = response ? response.status() : 'no response';
            await context.close();
            throw new Error(
                `Failed to load ${url} (HTTP ${status}). Ensure the server is running with APP_ENV=local and DEMO_RECORDING_ENABLED=true.`
            );
        }

        await page.evaluate(() => document.fonts.ready);
        await page.mouse.move(720, 450, { steps: 1 });

        const runChoreography = choreographies[scene.key];
        if (!runChoreography) {
            throw new Error(`Missing choreography for scene ${scene.key}`);
        }
        await runChoreography(page);

        const video = page.video();
        await context.close();

        const recordedPath = await video.path();
        const targetPath = path.join(rawDir, `${scene.key}.webm`);
        fs.copyFileSync(recordedPath, targetPath);
        fs.rmSync(tempVideoDir, { recursive: true, force: true });

        console.log(`Recorded ${scene.key} -> ${path.relative(rootDir, targetPath)}`);
    }
} finally {
    await browser.close();
}
