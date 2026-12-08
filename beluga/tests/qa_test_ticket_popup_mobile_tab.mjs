export default async function run(page, ui) {
  // Set mobile viewport (iPhone 14 / modern Android: 390 x 844)
  await page.setViewportSize({ width: 390, height: 844 });

  // 1. Login as founder
  await page.goto('http://127.0.0.1/test/beluga/public/?auth=1');
  await page.waitForTimeout(600);
  await page.fill('#modalEmail', 'founder@beluga.com');
  await page.fill('#modalPasswordInput', 'Founder@2026');
  await page.click('#modalLoginBtn');
  await page.waitForTimeout(1500);

  // 2. Open dashboard issues
  await page.goto('http://127.0.0.1/test/beluga/public/dashboard?section=issues');
  await page.waitForSelector('#dashboardContentFrame', { timeout: 10000 });
  await page.waitForTimeout(1500);

  // Get iframe
  const frameElement = await page.$('#dashboardContentFrame');
  const frame = await frameElement.contentFrame();

  // Wait for ticket cards inside iframe
  await frame.waitForSelector('.user-ticket-card', { timeout: 10000 });

  // Click first ticket card (TK-20261208-A101)
  await frame.click('.user-ticket-card:first-child');
  await frame.waitForSelector('.popup.modal-ticket-detail', { timeout: 5000 });
  await page.waitForTimeout(800);

  // Click Details tab
  await frame.click('#mobileTabBtnDetails');
  await page.waitForTimeout(500);

  // Capture screenshot of Details tab on mobile
  await page.screenshot({ path: 'beluga/tests/ticket_popup_mobile_details_tab.png' });

  return { ok: true };
}
