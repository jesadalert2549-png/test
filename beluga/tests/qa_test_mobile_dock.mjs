export default async function run(page, ui) {
  // Mobile viewport (iPhone 14 / modern Android: 390 x 844)
  await page.setViewportSize({ width: 390, height: 844 });

  // 1. Visit homepage
  await page.goto('http://127.0.0.1/test/beluga/public/');
  await page.waitForTimeout(1000);

  // Check if Mobile Dock exists
  await page.waitForSelector('#belugaMobileDock', { timeout: 5000 });
  const dockVisible = await page.$eval('#belugaMobileDock', el => {
    const style = window.getComputedStyle(el);
    const rect = el.getBoundingClientRect();
    return {
      display: style.display,
      visibility: style.visibility,
      width: rect.width,
      height: rect.height,
      bottom: rect.bottom
    };
  });

  // Capture Screenshot 1: Homepage with Floating Glass Dock
  await page.screenshot({ path: 'beluga/tests/mobile_dock_homepage.png' });

  // 2. Click the center Action Hub button (⚡)
  await page.click('.dock-center-btn');
  await page.waitForSelector('#belugaActionSheetBackdrop.is-open', { timeout: 3000 });
  await page.waitForTimeout(600);

  // Capture Screenshot 2: Quick-Jump Action Sheet Open
  await page.screenshot({ path: 'beluga/tests/mobile_dock_action_sheet.png' });

  // Close Action Hub
  await page.click('.sheet-close-btn');
  await page.waitForTimeout(400);

  // 3. Click the Search & Category button (🔍)
  await page.click('#belugaMobileDock button[aria-label="ค้นหาและหมวดหมู่"]');
  await page.waitForSelector('#belugaSearchSheetBackdrop.is-open', { timeout: 3000 });
  await page.waitForTimeout(600);

  // Capture Screenshot 3: Instant Search Sheet Open
  await page.screenshot({ path: 'beluga/tests/mobile_dock_search_sheet.png' });

  // Close Search Sheet
  await page.click('#belugaSearchSheetBackdrop .sheet-dismiss-pill');
  await page.waitForTimeout(400);

  return {
    dockVisible
  };
}
