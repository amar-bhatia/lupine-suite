const { start, login, go, shot } = require('./lib');
(async()=>{
  const { browser, page } = await start();
  await login(page);
  await go(page,'gstr',1000);
  await page.evaluate(()=>{ $('#GSTIN,select').first().prop('selectedIndex',1); $('#DateFrom').val('2026-12-01'); $('#DateTo').val('2026-12-11'); });
  await page.click('.btn:has-text("Filter")'); await page.waitForTimeout(2500);
  await shot(page,'report-gstr',[{label:'Your GSTIN',n:1},{label:'Date from',n:2},{label:'Invoice Type',n:3},{sel:'.btn',text:'Filter',n:4,pos:'bl'},{sel:'.btn',text:'Export GSTR-1',n:5,pos:'bl'},{sel:'.btn',text:'Export GSTR-3B',n:6,pos:'br'},{sel:'th',text:'Place Of Supply',n:7}],{region:{h:800}});
  await browser.close();
})();
