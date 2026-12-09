import { chromium } from 'file:///C:/Users/jesad/.vscode/extensions/danielsanmedium.dscodegpt-3.24.87/standalone/node_modules/patchright/index.mjs';

async function run() {
  const browser = await chromium.launch({ executablePath: 'C:/Users/jesad/AppData/Local/ms-playwright/chromium-1248/chrome-win64/chrome.exe' });
  const page = await browser.newPage({ viewport: { width: 1280, height: 900 } });
  await page.goto('http://localhost/test/beluga/public/', { waitUntil: 'networkidle' });

  // Screenshot category cards
  const catSection = await page.$('.kingdom-bento');
  if (catSection) {
    await catSection.screenshot({ path: 'test_bento_desktop.png' });
  }

  // Screenshot listing cards
  const listingSection = await page.$('.kingdom-trending');
  if (listingSection) {
    await listingSection.screenshot({ path: 'test_trending_desktop.png' });
  }

  await browser.close();
}
run();
