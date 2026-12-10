const { start, login, go, shot, pickMulti, pickMultiIdx } = require('./lib');
(async()=>{
  const { browser, page } = await start();
  await login(page);
  await go(page,'create-invoice',1200);
  await page.evaluate(()=>{ $('#CompanyAddress').prop('selectedIndex',1).trigger('change'); });
  await page.waitForTimeout(600);
  await pickMulti(page,'#ClientID','Asterline');
  await page.evaluate(()=>{ const o=$('#ClientBillingStateID option').filter(function(){return $(this).text().trim()=='Maharashtra'}).val(); $('#ClientBillingStateID').val(o).multiselect('refresh').trigger('change'); }); await page.waitForTimeout(900);
  await page.fill('#ClientBillingAddress','Plot 14, Baner Road, Pune 411045');
  await page.evaluate(()=>{$('#ClientInvoiceDate').val('2026-12-11');$('#ClientInvoiceDueDate').val('2026-12-26');}); await page.waitForTimeout(300);
  await shot(page,'invoice-create-top',[
    {label:'Your billing Address',n:1},{label:'Your GSTIN',n:2},{label:'Select Client',n:3},{label:'Invoice No',n:4},
    {label:'Invoice Date',n:5},{label:'Due Date',n:6},{label:'Client Billing state',n:7},{label:'Billing Address',n:8}],{region:{h:640}});
  await go(page,'asset/1',1200);
  await shot(page,'asset-card',[{sel:'h3,h4,h2,.box-title',text:'Book depreciation',n:1},{sel:'h3,h4,h2,.box-title',text:'What has happened',n:2},{sel:'h3,h4,h2,.box-title',text:'Physical verification',n:3}],{region:{h:1500}});
  await go(page,'financial-report',1000);
  await page.evaluate(()=>{ $('select').filter(function(){return this.options.length>1}).first().prop('selectedIndex',1); $('#FromDate,[name=FromDate]').val('2026-04-01'); $('#ToDate,[name=ToDate]').val('2026-12-11'); });
  await page.click('button:has-text("Get Report")'); await page.waitForTimeout(2500);
  await shot(page,'report-financial',[{label:'Your GST',n:1},{label:'From Date',n:2},{label:'To Date',n:3},{sel:'button',text:'Get Report',n:4,pos:'tr'},{sel:'.info-box',n:5,pos:'br',nth:0}],{region:{h:560}});
  await go(page,'gstr',1000);
  await page.evaluate(()=>{ $('#DateFrom,[name=DateFrom],[name=FromDate]').first().val('2026-12-01'); $('#DateTo,[name=DateTo],[name=ToDate]').first().val('2026-12-11'); });
  const inputs = await page.evaluate(()=>Array.from(document.querySelectorAll('#form-filter input')).map(e=>e.name+'|'+e.id));
  console.log(inputs.join(' ; '));
  await go(page,'create-receipt/430',1200);
  await shot(page,'receipt-create',[{label:'Amount Received',n:1},{label:'Payment Date',n:2},{label:'Payment Mode',n:3},{sel:'button',text:'Save Receipt',n:4,pos:'tr'}],{region:{h:700}});
  await browser.close();
})();
