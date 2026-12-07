export default async function run(page, ui) {
  const trigger = page.locator('[data-dropdown-trigger]');
  const menu = page.locator('[data-dropdown-menu]');
  await trigger.click();
  await page.waitForTimeout(250);
  const menuBeforeLogin = await page.locator('[data-dropdown].is-open').count();
  const login = page.getByRole('button', { name: 'เข้าสู่ระบบ', exact: true }).last();
  const loginCount = await login.count();
  if (loginCount) await login.click();
  await page.waitForTimeout(350);
  return {
    menuBeforeLogin,
    loginCount,
    menuAfterLogin: await page.locator('[data-dropdown].is-open').count(),
    modalVisible: await page.locator('#authModalOverlay').isVisible().catch(() => false),
    modalZ: await page.locator('#authModalOverlay').evaluate(el => getComputedStyle(el).zIndex).catch(() => null),
    navZ: await page.locator('.apple-nav-wrapper').evaluate(el => getComputedStyle(el).zIndex).catch(() => null),
    modalRect: await page.locator('#authModalDialog').evaluate(el => { const r = el.getBoundingClientRect(); return { x: r.x, y: r.y, width: r.width, height: r.height }; }).catch(() => null)
  };
}
