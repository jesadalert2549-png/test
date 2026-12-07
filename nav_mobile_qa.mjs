import { chromium } from 'file:///C:/Users/jesad/.vscode/extensions/danielsanmedium.dscodegpt-3.24.87/standalone/node_modules/patchright/index.mjs';
const browser = await chromium.launch({ executablePath: 'C:/Users/jesad/AppData/Local/ms-playwright/chromium-1248/chrome-win64/chrome.exe' });
const context = await browser.newContext({ viewport: { width: 420, height: 900 }, deviceScaleFactor: 2 });
const page = await context.newPage();
await page.goto('http://localhost/test/beluga/public/?auth=1', { waitUntil: 'networkidle', timeout: 30000 });
await page.waitForTimeout(1200);
await page.screenshot({ path: 'beluga/tests/social_after.png', clip: { x: 0, y: 0, width: 420, height: 520 } });
await browser.close();

