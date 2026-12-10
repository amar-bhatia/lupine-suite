const { start, login, go, shot, pickMulti } = require('./lib');
(async()=>{
  const { browser, page } = await start();
  await login(page);
  await go(page,'pos',1200);
  await page.evaluate(()=>{ $('#CompanyAddress').prop('selectedIndex',1).trigger('change'); });
  await page.waitForTimeout(600);
  await pickMulti(page,'.particular-selector','Wireless Mouse');
  await page.fill('.qty','2'); await page.keyboard.press('Tab'); await page.waitForTimeout(700);
  await shot(page,'pos',[
    {label:'Your billing Address',n:1},{label:'Payment Mode',n:2},
    {label:'Particular',n:3},{label:'Quantity',n:4},{sel:'.add-particular',n:5,pos:'bl'},{sel:'table',text:'Receivable Amount',n:6}],{region:{h:1100}});
  await browser.close();
})();
