export default async function run(page, ui) {
  // Mobile iPhone 14 Pro viewport
  await page.setViewportSize({ width: 390, height: 844 });

  const consoleLogs = [];
  page.on('console', msg => consoleLogs.push(msg.text()));
  page.on('pageerror', err => consoleLogs.push('PAGE_ERROR: ' + err.message));

  await page.goto('http://localhost/test/beluga/public/');
  await page.waitForTimeout(1000);

  const checkReport = await page.evaluate(() => {
    return {
      hasBelugaQuickReport: typeof window.BelugaQuickReport !== 'undefined',
      hasModalEl: !!document.getElementById('belugaQuickReportModal'),
      modalDisplay: document.getElementById('belugaQuickReportModal') ? document.getElementById('belugaQuickReportModal').style.display : null
    };
  });

  // Now trigger Action Hub
  const actionHubBtn = page.locator('#btnMobileActionHub');
  await actionHubBtn.click();
  await page.waitForTimeout(400);

  // Take screenshot of Action Hub sheet open
  await page.screenshot({ path: 'beluga/tests/mobile_action_hub_opened.png' });

  // Click Card 2: แจ้งปัญหา & ขอคืนเงิน
  const helpCard = page.locator('.action-card-help');
  if (await helpCard.isVisible()) {
    await helpCard.click();
    await page.waitForTimeout(600);
    await page.screenshot({ path: 'beluga/tests/quick_report_after_dock_click.png' });
  }

  const modalAfterClick = await page.evaluate(() => {
    const m = document.getElementById('belugaQuickReportModal');
    return {
      exists: !!m,
      display: m ? m.style.display : null,
      visible: m ? window.getComputedStyle(m).display !== 'none' : false
    };
  });

  return {
    consoleLogs,
    checkReport,
    modalAfterClick
  };
}
