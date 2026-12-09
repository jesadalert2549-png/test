import { chromium } from 'file:///C:/Users/jesad/.vscode/extensions/danielsanmedium.dscodegpt-3.24.87/standalone/node_modules/patchright/index.mjs';

async function check() {
  const browser = await chromium.launch({
    executablePath: 'C:/Users/jesad/AppData/Local/ms-playwright/chromium-1248/chrome-win64/chrome.exe',
    headless: true
  });
  const page = await browser.newPage({ viewport: { width: 1440, height: 900 } });
  await page.goto('http://localhost/test/beluga/public/', { waitUntil: 'networkidle' });

  const rects = await page.evaluate(() => {
    const cards = Array.from(document.querySelectorAll('.apple-card-media'));
    return cards.slice(0, 4).map(c => {
      const r = c.getBoundingClientRect();
      return {
        top: r.top,
        bottom: r.bottom,
        inViewport: (r.top < window.innerHeight && r.bottom > 0)
      };
    });
  });

  console.log('Window height: 900. Card rects at scroll=0:');
  console.log(JSON.stringify(rects, null, 2));

  await browser.close();
}

check().catch(console.error);
