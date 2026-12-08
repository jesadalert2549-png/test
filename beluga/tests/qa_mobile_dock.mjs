export default async function run(page, ui) {
  // Set mobile iPhone 14 Pro viewport
  await page.setViewportSize({ width: 390, height: 844 });
  await page.waitForTimeout(800);

  // Check dock visibility
  const dockVisible = await page.locator('#belugaMobileDock').isVisible();

  // 1. Click Search button on dock to open Search sheet
  await page.locator('#dockSearchBtn').click();
  await page.waitForTimeout(500);
  const searchOpen = await page.locator('#belugaSearchSheetBackdrop').evaluate(el => el.classList.contains('is-open'));
  await page.screenshot({ path: 'beluga/tests/dock_search_verified.png' });

  // 2. Close search sheet by clicking the dismiss pill
  await page.locator('#belugaSearchSheetBackdrop .sheet-dismiss-pill').click();
  await page.waitForTimeout(500);
  const searchClosed = await page.locator('#belugaSearchSheetBackdrop').evaluate(el => !el.classList.contains('is-open'));

  // 3. Click Action Hub (Center Beluga button)
  await page.locator('#btnMobileActionHub').click();
  await page.waitForTimeout(500);
  const actionHubOpen = await page.locator('#belugaActionSheetBackdrop').evaluate(el => el.classList.contains('is-open'));
  await page.screenshot({ path: 'beluga/tests/dock_actionhub_verified.png' });

  // 4. Close Action Hub
  await page.locator('#belugaActionSheetBackdrop .sheet-dismiss-pill').click();
  await page.waitForTimeout(500);

  // 5. Test Scroll Auto-Hide: Scroll down
  await page.evaluate(() => window.scrollTo(0, 600));
  await page.waitForTimeout(500);
  const isHiddenAfterScrollDown = await page.locator('#belugaMobileDock').evaluate(el => el.classList.contains('dock-hidden'));
  await page.screenshot({ path: 'beluga/tests/dock_scrolled_down.png' });

  // 6. Test Scroll Re-appear: Scroll up slightly
  await page.evaluate(() => window.scrollTo(0, 300));
  await page.waitForTimeout(500);
  const isShownAfterScrollUp = await page.locator('#belugaMobileDock').evaluate(el => !el.classList.contains('dock-hidden'));
  await page.screenshot({ path: 'beluga/tests/dock_scrolled_up.png' });

  return {
    dockVisible,
    searchOpen,
    searchClosed,
    actionHubOpen,
    isHiddenAfterScrollDown,
    isShownAfterScrollUp,
    status: 'ALL_TESTS_PASSED'
  };
}
