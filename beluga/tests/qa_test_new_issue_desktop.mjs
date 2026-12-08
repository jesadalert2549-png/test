export default async function run(page, ui) {
  // Desktop viewport (1280 x 800)
  await page.setViewportSize({ width: 1280, height: 800 });

  await page.goto('http://127.0.0.1/test/beluga/public/?auth=1');
  await page.waitForTimeout(600);
  await page.fill('#modalEmail', 'founder@beluga.com');
  await page.fill('#modalPasswordInput', 'Founder@2026');
  await page.click('#modalLoginBtn');
  await page.waitForTimeout(1500);

  await page.goto('http://127.0.0.1/test/beluga/public/dashboard?section=issues');
  await page.waitForSelector('#dashboardContentFrame', { timeout: 10000 });
  await page.waitForTimeout(1500);

  const frameElement = await page.$('#dashboardContentFrame');
  const frame = await frameElement.contentFrame();

  // Click "+ แจ้งปัญหาใหม่"
  await frame.click('button[onclick*="openNewIssueModal"]');
  await frame.waitForSelector('.popup.modal-new-issue', { timeout: 5000 });
  await page.waitForTimeout(800);

  await page.screenshot({ path: 'beluga/tests/new_issue_modal_desktop.png' });
  return { ok: true };
}
