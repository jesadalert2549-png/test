import { chromium } from 'file:///C:/Users/jesad/.vscode/extensions/danielsanmedium.dscodegpt-3.24.87/standalone/node_modules/patchright/index.mjs';

async function runTest() {
  const browser = await chromium.launch({
    executablePath: 'C:/Users/jesad/AppData/Local/ms-playwright/chromium-1248/chrome-win64/chrome.exe',
    headless: true
  });

  const context = await browser.newContext({
    viewport: { width: 420, height: 880 },
    deviceScaleFactor: 2
  });

  const page = await context.newPage();

  const consoleLogs = [];
  const errors = [];
  page.on('console', msg => {
    if (msg.type() === 'error') errors.push(msg.text());
    else consoleLogs.push(msg.text());
  });
  page.on('pageerror', err => errors.push(err.message));

  console.log('Navigating to http://localhost/test/beluga/public/ ...');
  await page.goto('http://localhost/test/beluga/public/', { waitUntil: 'networkidle', timeout: 30000 });
  await page.waitForTimeout(1000);

  // 1. Check initial header state
  const initialNavHidden = await page.evaluate(() => {
    const nav = document.querySelector('.apple-nav-wrapper');
    return nav ? nav.classList.contains('nav-hidden') : null;
  });
  console.log('1. Initial Nav hidden state (should be false):', initialNavHidden);

  // Take screenshot of top
  await page.screenshot({ path: 'test_top_mobile.png', clip: { x: 0, y: 0, width: 420, height: 600 } });

  // 2. Scroll down to test Auto-Hide
  await page.evaluate(() => window.scrollBy({ top: 350, behavior: 'instant' }));
  await page.waitForTimeout(600);

  const scrolledDownNavHidden = await page.evaluate(() => {
    const nav = document.querySelector('.apple-nav-wrapper');
    return nav ? nav.classList.contains('nav-hidden') : null;
  });
  console.log('2. After scroll down, Nav hidden state (should be true):', scrolledDownNavHidden);

  // Take screenshot while scrolling down (header hidden)
  await page.screenshot({ path: 'test_scrolled_mobile.png', clip: { x: 0, y: 0, width: 420, height: 600 } });

  // 3. Scroll up to test Auto-Show
  await page.evaluate(() => window.scrollBy({ top: -80, behavior: 'instant' }));
  await page.waitForTimeout(600);

  const scrolledUpNavHidden = await page.evaluate(() => {
    const nav = document.querySelector('.apple-nav-wrapper');
    return nav ? nav.classList.contains('nav-hidden') : null;
  });
  console.log('3. After scroll up, Nav hidden state (should be false):', scrolledUpNavHidden);

  // 4. Test Category Bento Cards (auto-cycler or video)
  const categoryBentoInfo = await page.evaluate(() => {
    const cards = document.querySelectorAll('.kingdom-card');
    const cyclers = document.querySelectorAll('.kingdom-card-cycler');
    const videos = document.querySelectorAll('.kingdom-card-media video');
    return {
      totalCards: cards.length,
      cyclerCount: cyclers.length,
      videoCount: videos.length
    };
  });
  console.log('4. Category Bento Cards info:', categoryBentoInfo);

  // 5. Test Listing Cards Auto-Slide
  const listingCardsInfo = await page.evaluate(() => {
    const swipers = document.querySelectorAll('[data-thumb-swiper="true"]');
    const initialIndices = Array.from(swipers).slice(0, 4).map(s => s.getAttribute('data-current-idx'));
    return {
      swipersCount: swipers.length,
      initialIndices: initialIndices
    };
  });
  console.log('5. Listing Cards Swipers initial:', listingCardsInfo);

  // Wait 4.5 seconds to observe auto-slide of listing cards
  console.log('Waiting 4.5 seconds for auto-slide...');
  await page.waitForTimeout(4600);

  const listingCardsAfter = await page.evaluate(() => {
    const swipers = document.querySelectorAll('[data-thumb-swiper="true"]');
    return Array.from(swipers).slice(0, 4).map(s => s.getAttribute('data-current-idx'));
  });
  console.log('Listing Cards indices after 4.5s auto-slide:', listingCardsAfter);

  // Check admin media page
  console.log('Checking /admin/media (unauth redirects or loads)...');
  await page.goto('http://localhost/test/beluga/public/admin/media', { waitUntil: 'domcontentloaded' });
  const adminPageTitle = await page.title();
  console.log('Admin media page title/url:', adminPageTitle, page.url());

  console.log('Page errors:', errors);

  await browser.close();
  console.log('Test completed successfully!');
}

runTest().catch(console.error);
