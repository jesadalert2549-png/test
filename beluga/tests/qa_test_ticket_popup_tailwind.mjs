export default async function run(page, ui) {
  // 1. Login as founder
  await page.goto('http://127.0.0.1/test/beluga/public/?auth=1');
  await page.waitForTimeout(600);
  await page.fill('#modalEmail', 'founder@beluga.com');
  await page.fill('#modalPasswordInput', 'Founder@2026');
  await page.click('#modalLoginBtn');
  await page.waitForTimeout(1500);

  // 2. Open dashboard issues directly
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
  await frame.waitForTimeout(1000);

  // Check popup dimensions
  const popupDims = await frame.$eval('.popup.modal-ticket-detail', el => {
    const rect = el.getBoundingClientRect();
    return {
      width: rect.width,
      height: rect.height,
      classes: el.className
    };
  });

  // Capture screenshot of the modal inside iframe
  await page.screenshot({ path: 'beluga/tests/ticket_popup_tailwind_verified.png' });

  return {
    popupDims
  };
}
