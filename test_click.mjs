export default async function run(page) {
  await page.setViewportSize({ width: 1440, height: 900 });
  await page.waitForSelector('[data-dropdown-trigger]');
  
  // 1. Screenshot normal / closed state
  await page.screenshot({ path: 'qa_nav_closed.png' });
  
  // 2. Click trigger to open dropdown
  await page.click('[data-dropdown-trigger]');
  await page.waitForTimeout(300);
  
  // 3. Screenshot open dropdown state
  await page.screenshot({ path: 'qa_nav_open.png' });
  
  // Check positions
  const ribbonBox = await page.locator('.apple-category-ribbon').boundingBox();
  const menuBox = await page.locator('[data-dropdown-menu]').boundingBox();
  const searchBox = await page.locator('.apple-search-pill').boundingBox();
  
  return {
    ribbonBox,
    menuBox,
    searchBox
  };
}
