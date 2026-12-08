const puppeteer = require('puppeteer');
const path = require('path');

(async () => {
  const browser = await puppeteer.launch({ headless: true, args: ['--no-sandbox'] });
  const page = await browser.newPage();
  await page.setViewport({ width: 390, height: 844, isMobile: true, hasTouch: true });
  await page.goto('http://localhost/test/beluga/views/index.php', { waitUntil: 'networkidle0' });
  const outPath = path.join(__dirname, 'mobile_dock_clean.png');
  await page.screenshot({ path: outPath });
  await browser.close();
  console.log('Saved to', outPath);
})();
