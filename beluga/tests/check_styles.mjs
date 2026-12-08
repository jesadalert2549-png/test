import { chromium } from 'file:///C:/Users/jesad/.codegpt/skills/browser-automation/node_modules/playwright/index.mjs';

async function check() {
  const browser = await chromium.launch({ headless: true });
  const page = await browser.newPage();
  await page.goto('http://localhost/test/beluga/public/', { waitUntil: 'domcontentloaded' });
  const info = await page.evaluate(() => {
    const modal = document.getElementById('belugaQuickReportModal');
    if (!modal) return 'modal not found';
    const h3 = modal.querySelector('h3');
    const p = modal.querySelector('p');
    return {
      h3Color: h3 ? window.getComputedStyle(h3).color : null,
      pColor: p ? window.getComputedStyle(p).color : null,
      h3Html: h3 ? h3.outerHTML : null
    };
  });
  console.log(JSON.stringify(info, null, 2));
  await browser.close();
}

check();
