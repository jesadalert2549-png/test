import { chromium } from 'file:///C:/Users/jesad/.vscode/extensions/danielsanmedium.dscodegpt-3.24.87/standalone/node_modules/patchright/index.mjs';

async function main() {
  const browser = await chromium.launch({
    executablePath: 'C:/Users/jesad/AppData/Local/ms-playwright/chromium-1248/chrome-win64/chrome.exe',
    headless: true
  });
  const page = await browser.newPage({ viewport: { width: 1280, height: 900 } });

  await page.goto('http://localhost/test/beluga/public/', { waitUntil: 'networkidle' });

  const fnString = await page.evaluate(() => {
    return window.initAppleCardThumbSwipers ? window.initAppleCardThumbSwipers.toString() : 'NOT_DEFINED';
  });

  console.log('initAppleCardThumbSwipers function:');
  console.log(fnString);

  await browser.close();
}

main().catch(console.error);
