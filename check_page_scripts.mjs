import { chromium } from 'file:///C:/Users/jesad/.vscode/extensions/danielsanmedium.dscodegpt-3.24.87/standalone/node_modules/patchright/index.mjs';

async function main() {
  const browser = await chromium.launch({
    executablePath: 'C:/Users/jesad/AppData/Local/ms-playwright/chromium-1248/chrome-win64/chrome.exe',
    headless: true
  });
  const page = await browser.newPage({ viewport: { width: 1280, height: 900 } });

  await page.goto('http://localhost/test/beluga/public/', { waitUntil: 'networkidle' });

  const scripts = await page.evaluate(() => {
    const all = Array.from(document.querySelectorAll('script'));
    return all.map(s => ({
      src: s.src,
      hasInit: s.textContent.includes('initAppleCardThumbSwipers'),
      hasSlide: s.textContent.includes('slideAppleCard'),
      snippet: s.textContent.slice(0, 100)
    })).filter(s => s.hasInit || s.hasSlide || s.src);
  });

  console.log('Scripts:', JSON.stringify(scripts, null, 2));

  await browser.close();
}

main().catch(console.error);
