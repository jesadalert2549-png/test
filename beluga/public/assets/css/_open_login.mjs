export default async function run(page, ui) {
  // หาเฉพาะปุ่มเข้าสู่ระบบ (exact text) ในหน้า (ไม่ใช่ใน modal)
  const btn = page.getByRole('button', { name: 'เข้าสู่ระบบ', exact: true }).first();
  await btn.click({ timeout: 10000 }).catch(async () => {
    // fallback: หาจาก data attribute ของ nav
    await page.locator('.apple-nav-wrapper button:has-text("เข้าสู่ระบบ")').first().click({ timeout: 10000 });
  });
  await page.waitForTimeout(700);
  await page.screenshot({ path: 'C:\\xampp\\htdocs\\test\\beluga\\public\\login_modal_apple.png', fullPage: false });
  const info = await page.evaluate(() => {
    const m = document.querySelector('#authModalOverlay');
    const d = document.querySelector('#authModalDialog');
    if (!m || !d) return { found: false };
    const mr = m.getBoundingClientRect();
    const dr = d.getBoundingClientRect();
    return {
      found: true,
      modalVisible: m.classList.contains('is-open') || getComputedStyle(m).display !== 'none',
      modalZ: getComputedStyle(m).zIndex,
      modalBg: getComputedStyle(m).backgroundColor,
      dialogZ: getComputedStyle(d).zIndex,
      dialogBg: getComputedStyle(d).backgroundColor,
      dialogBorderRadius: getComputedStyle(d).borderRadius,
      dialogBoxShadow: getComputedStyle(d).boxShadow,
      dialogTransform: getComputedStyle(d).transform,
      dialogWidth: dr.width,
      dialogHeight: dr.height,
      overlayRect: { x: mr.x, y: mr.y, width: mr.width, height: mr.height },
      dialogRect: { x: dr.x, y: dr.y, width: dr.width, height: dr.height }
    };
  });
  return info;
}
