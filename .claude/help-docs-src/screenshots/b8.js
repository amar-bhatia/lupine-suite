const { start, login, go, shot } = require('./lib');
(async()=>{
  const { browser, page } = await start();
  await login(page);
  await go(page,'manage-clients',1500);
  await page.click('table.dataTable tbody tr:first-child td:first-child'); await page.waitForTimeout(600);
  const info = await page.evaluate(()=>Array.from(document.querySelectorAll('tr.child a, tr.child button')).map(e=>e.title+'|'+e.className));
  console.log(info.join('\n'));
  await shot(page,'client-row-actions',[{sel:'tr.child .manage-details',n:1,pos:'bl'},{sel:'tr.child a[title="edit"]',n:2,pos:'bl'},{sel:'tr.child [title="delete"]',n:3,pos:'bl'},{sel:'table.dataTable tbody tr:first-child td:first-child',n:4,pos:'bl'}],{region:{h:420,y:160}});
  await browser.close();
})();
