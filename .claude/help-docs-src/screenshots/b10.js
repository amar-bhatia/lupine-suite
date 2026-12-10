const { start, login, go, shot } = require('./lib');
(async()=>{
  const { browser, page } = await start();
  await login(page);
  await go(page,'add-stock',1200);
  await shot(page,'stock-add',[
    {label:'Select Your GSTIN',n:1},{label:'Select Vendor',n:2},{label:'Invoice No',n:3},{label:'Select Item',n:4},{label:'Qty',n:5},{label:'Batch No',n:6},{label:'Expiry Date',n:7},{label:'Start Expiry Reminder',n:8},{sel:'.box-footer button',n:9,pos:'tl'}],{region:{h:1100}});
  await browser.close();
})();
