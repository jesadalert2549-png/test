export default async function run(page, ui) {
  // Set viewport to mobile standard (iPhone 14 Pro: 390x844)
  await page.setViewportSize({ width: 390, height: 844 });

  const consoleLogs = [];
  page.on('console', msg => consoleLogs.push(`[${msg.type()}] ${msg.text()}`));
  page.on('pageerror', err => consoleLogs.push(`[PAGE_ERROR] ${err.message}`));

  // 1. Navigate to home page
  await page.goto('http://127.0.0.1:8088/beluga/public/', { waitUntil: 'domcontentloaded' });
  await page.waitForTimeout(1500);

  // Check initial state of the Floating Glass Dock
  const dockState = await page.evaluate(() => {
    const dock = document.getElementById('belugaMobileDock');
    const fab = document.getElementById('belugaQuickReportBtn');
    return {
      dockExists: !!dock,
      dockVisible: dock ? window.getComputedStyle(dock).display !== 'none' : false,
      fabVisible: fab ? window.getComputedStyle(fab).display !== 'none' : false,
    };
  });

  // Take screenshot 1: Mobile Home Page with Floating Glass Dock
  await page.screenshot({ path: 'beluga/tests/mobile_dock_state_1_home.png' });

  // 2. Click the center Action Hub button
  const hubBtn = page.locator('#btnMobileActionHub');
  await hubBtn.click();
  await page.waitForTimeout(600);

  const hubSheetState = await page.evaluate(() => {
    const sheet = document.getElementById('belugaActionSheetBackdrop');
    return {
      isOpen: sheet ? sheet.classList.contains('is-open') : false,
      cardsCount: document.querySelectorAll('.action-card').length,
    };
  });

  // Take screenshot 2: Action Sheet Opened
  await page.screenshot({ path: 'beluga/tests/mobile_dock_state_2_action_hub.png' });

  // 3. Click Action Card 2: แจ้งปัญหา & คืนเงิน
  const helpCard = page.locator('.action-card-help');
  await helpCard.click();
  await page.waitForTimeout(800);

  const modalState = await page.evaluate(() => {
    const modal = document.getElementById('belugaQuickReportModal');
    const dock = document.getElementById('belugaMobileDock');
    return {
      modalExists: !!modal,
      modalDisplay: modal ? modal.style.display : null,
      modalVisible: modal ? window.getComputedStyle(modal).display !== 'none' : false,
      dockHiddenDuringModal: dock ? dock.style.display === 'none' : false
    };
  });

  // Take screenshot 3: Quick Report Modal (Zero-Bot Helpdesk) open on mobile
  await page.screenshot({ path: 'beluga/tests/mobile_dock_state_3_quick_report_modal.png' });

  // 4. Switch to tab 2 in Quick Report Modal
  const tab2Btn = page.locator('#tabBtnContact');
  if (await tab2Btn.isVisible()) {
    await tab2Btn.click();
    await page.waitForTimeout(400);
    await page.screenshot({ path: 'beluga/tests/mobile_dock_state_4_tab2_contact.png' });
  }

  // 5. Close the Quick Report Modal
  await page.evaluate(() => {
    if (window.BelugaQuickReport) {
      window.BelugaQuickReport.close();
    }
  });
  await page.waitForTimeout(600);

  // 6. Test Search Sheet button in Dock
  const searchBtn = page.locator('#dockSearchBtn');
  if (await searchBtn.isVisible()) {
    await searchBtn.click();
    await page.waitForTimeout(500);
    await page.screenshot({ path: 'beluga/tests/mobile_dock_state_5_search_sheet.png' });
  }

  return {
    dockState,
    hubSheetState,
    modalState,
    consoleErrors: consoleLogs.filter(l => l.includes('[error]') || l.includes('PAGE_ERROR'))
  };
}
