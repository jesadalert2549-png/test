import { chromium } from 'file:///C:/Users/jesad/.vscode/extensions/danielsanmedium.dscodegpt-3.24.87/standalone/node_modules/patchright/index.mjs';

async function main() {
  const browser = await chromium.launch({
    executablePath: 'C:/Users/jesad/AppData/Local/ms-playwright/chromium-1248/chrome-win64/chrome.exe',
    headless: true
  });
  const page = await browser.newPage({ viewport: { width: 1280, height: 900 } });
  
  page.on('console', msg => console.log('PAGE LOG:', msg.text()));
  page.on('pageerror', err => console.log('PAGE ERR:', err));

  await page.goto('http://localhost/test/beluga/public/', { waitUntil: 'networkidle' });

  // Scroll so trending is visible
  await page.evaluate(() => {
    const el = document.querySelector('.kingdom-trending');
    if (el) el.scrollIntoView();
  });

  const allSwipers = await page.evaluate(() => {
    const els = document.querySelectorAll('[data-thumb-swiper="true"]');
    return Array.from(els).map((el, i) => ({
      i,
      title: el.closest('.apple-listing-card')?.querySelector('.apple-card-title')?.textContent?.trim().slice(0, 20),
      parentSection: el.closest('section')?.className?.slice(0, 30),
      hasTimer: !!el._appleAutoTimer,
      curIdx: el.getAttribute('data-current-idx')
    }));
  });

  console.log('Found swipers:', allSwipers.length);
  console.log(allSwipers);

  console.log('Waiting 10s to see auto slides...');
  await page.waitForTimeout(10000);

  const after10s = await page.evaluate(() => {
    const els = document.querySelectorAll('[data-thumb-swiper="true"]');
    return Array.from(els).map((el, i) => ({
      i,
      title: el.closest('.apple-listing-card')?.querySelector('.apple-card-title')?.textContent?.trim().slice(0, 20),
      curIdx: el.getAttribute('data-current-idx')
    }));
  });

  console.log('After 10s:', after10s);

  await browser.close();
}

main().catch(console.error);
