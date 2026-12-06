export default async function run(page, ui) {
  // Test 1: Auth Modal 'X' button
  await page.click('a.btn-apple-primary'); // Click 'เข้าสู่ระบบ'
  await page.waitForTimeout(300);

  let isOpen = await page.evaluate(() => {
    const o = document.getElementById('authModalOverlay');
    return o && o.style.display !== 'none';
  });

  // Click the 'X' button on Auth Modal
  await page.click('#authModalDialog .popup-close-btn');
  await page.waitForTimeout(50); // only 50ms!

  let isClosedImmediate = await page.evaluate(() => {
    const o = document.getElementById('authModalOverlay');
    return o && (o.style.display === 'none' || !o.classList.contains('show'));
  });

  // Test 2: window.BelugaPopup.open() and 'X' button
  const hasPopup = await page.evaluate(() => typeof window.BelugaPopup !== 'undefined');
  if (hasPopup) {
    await page.evaluate(() => {
      window.BelugaPopup.open({
        title: 'ทดสอบ Popup',
        content: '<p>เนื้อหาทดสอบ</p>'
      });
    });
  }
  await page.waitForTimeout(100);

  const popupOpen = await page.evaluate(() => {
    const p = document.querySelector('.popup-overlay.show:not(#authModalOverlay)');
    return !!p;
  });

  // Click the close 'X' button on BelugaPopup
  await page.click('.popup-overlay.show .popup-close-btn');
  await page.waitForTimeout(50);

  const popupClosed = await page.evaluate(() => {
    const p = document.querySelector('.popup-overlay.show:not(#authModalOverlay)');
    return !p;
  });

  // Test 3: window.BelugaPopup.confirm() and cancel button (ยกเลิก)
  if (hasPopup) {
    await page.evaluate(() => {
      window.BelugaPopup.confirm({
        title: 'ยืนยันการทำรายการ',
        message: 'คุณต้องการดำเนินการต่อหรือไม่?'
      });
    });
  }
  await page.waitForTimeout(100);

  const confirmOpen = await page.evaluate(() => {
    const p = document.querySelector('.popup-overlay.show:not(#authModalOverlay)');
    return !!p;
  });

  // Click 'ยกเลิก' button
  await page.click('.popup-overlay.show [data-act="cancel"]');
  await page.waitForTimeout(50);

  const confirmClosed = await page.evaluate(() => {
    const p = document.querySelector('.popup-overlay.show:not(#authModalOverlay)');
    return !p;
  });

  return {
    test1_auth_modal_open: isOpen,
    test1_auth_modal_close_immediate: isClosedImmediate,
    test2_popup_open: popupOpen,
    test2_popup_close_x_immediate: popupClosed,
    test3_confirm_open: confirmOpen,
    test3_confirm_cancel_immediate: confirmClosed
  };
}
