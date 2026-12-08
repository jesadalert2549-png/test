export default async function run(page, ui) {
  // 1. Open home page
  await page.goto('http://127.0.0.1/test/beluga/public/');
  await page.waitForTimeout(1000);

  // 2. Open modal via FAB button
  await page.waitForSelector('#btnQuickReportFab', { timeout: 10000 });
  await page.click('#btnQuickReportFab');
  await page.waitForTimeout(600);

  // 3. Verify modal opened
  const modalVisible = await page.$eval('#belugaQuickReportModal', el => window.getComputedStyle(el).display !== 'none');

  // Test selecting category card 'order' then 'money'
  await page.click('#catCard_order');
  await page.waitForTimeout(300);
  const orderSelected = await page.$eval('#catCard_order', el => el.classList.contains('is-selected'));

  await page.click('#catCard_money');
  await page.waitForTimeout(300);
  const moneySelected = await page.$eval('#catCard_money', el => el.classList.contains('is-selected'));

  // Click suggestion pill '+ สลิปไม่ผ่าน'
  await page.click('button:has-text("+ สลิปไม่ผ่าน")');
  const subjectVal = await page.$eval('#qrSubject', el => el.value);

  // Capture screenshot of Tab 1 (Soft Glass Express Ticket)
  await page.screenshot({ path: 'beluga/tests/quick_report_softglass_tab1.png' });

  // 4. Switch to Tab 2 (Direct Contact)
  await page.click('#tabBtnContact');
  await page.waitForTimeout(500);

  // Capture screenshot of Tab 2 (Direct Contact & FAQ)
  await page.screenshot({ path: 'beluga/tests/quick_report_softglass_tab2.png' });

  return {
    modalVisible,
    orderSelected,
    moneySelected,
    subjectVal
  };
}
