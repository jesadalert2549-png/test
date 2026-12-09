import { chromium } from 'file:///C:/Users/jesad/.vscode/extensions/danielsanmedium.dscodegpt-3.24.87/standalone/node_modules/patchright/index.mjs';
const browser = await chromium.launch({ executablePath: 'C:/Users/jesad/AppData/Local/ms-playwright/chromium-1248/chrome-win64/chrome.exe' });
const page = await browser.newPage();
await page.goto('http://localhost/test/beluga/public/');
const positions = await page.evaluate(() => {
  return Array.from(document.querySelectorAll('.apple-listing-card')).slice(0, 5).map(c => {
    const rect = c.getBoundingClientRect();
    return { top: rect.top, height: rect.height, swiper: !!c.querySelector('[data-thumb-swiper]') };
  });
});
console.log('Cards positions:', positions);
await browser.close();
