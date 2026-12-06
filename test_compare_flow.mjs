export default async function run(page, ui) {
  // Add 2 items to compare via localStorage
  await page.evaluate(() => {
    localStorage.setItem('beluga.compare.v1', JSON.stringify([
      { id: 16, categoryId: 3 },
      { id: 18, categoryId: 3 }
    ]));
  });

  await page.reload();
  await page.waitForTimeout(600);

  // Check if compare matrix table is rendered
  const hasTable = await page.evaluate(() => {
    const table = document.querySelector('[data-compare-matrix] table');
    return {
      tableExists: !!table,
      rowsCount: table ? table.querySelectorAll('tr').length : 0,
      headers: table ? Array.from(table.querySelectorAll('th')).map(th => th.innerText.trim()) : [],
      cells: table ? Array.from(table.querySelectorAll('td')).map(td => td.innerText.trim()).slice(0, 10) : []
    };
  });

  return hasTable;
}
