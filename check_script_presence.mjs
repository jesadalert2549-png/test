import puppeteer from 'puppeteer';

(async () => {
  const browser = await puppeteer.launch({ headless: 'new' });
  const page = await browser.newPage();
  page.on('console', msg => console.log('PAGE LOG:', msg.type(), msg.text()));
  page.on('pageerror', err => console.log('PAGE ERROR:', err.message));

  await page.goto('http://localhost/test/beluga/public/', { waitUntil: 'networkidle0' });

  const res = await page.evaluate(() => {
    const scripts = Array.from(document.querySelectorAll('script'));
    const matched = scripts.filter(s => s.textContent.includes('initAppleCardThumbSwipers'));
    return {
      totalScripts: scripts.length,
      matchedScripts: matched.length,
      hasInit: typeof window.initAppleCardThumbSwipers,
      sample: matched[0] ? matched[0].textContent.substring(0, 150) : null
    };
  });

  console.log('Result:', res);
  await browser.close();
})();
