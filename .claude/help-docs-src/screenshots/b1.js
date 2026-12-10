const { start, login, go, shot, pickMulti, BASE } = require('./lib');
(async()=>{
  const { browser, page } = await start();
  // login page
  await page.goto(BASE+'login'); await page.waitForTimeout(800);
  await page.fill('input[name="Username"]','admin@example.com'); await page.fill('input[name="Password"]','123456');
  await shot(page,'login',[
    {sel:'input[name="Username"]',n:1,pos:'l',pad:4},
    {sel:'input[name="Password"]',n:2,pos:'l',pad:4},
    {sel:'button.login100-form-btn',n:3,pos:'r',pad:4},
  ]);
  await login(page);
  await go(page,'dashboard',2000);
  await shot(page,'dashboard',[
    {sel:'.main-sidebar',n:1,pos:'tr',pad:0},
    {sel:'#search-sidebar-items',n:2,pos:'r'},
    {sel:'.navbar-custom-menu li:first-child a',n:3,pos:'bl'},
    {sel:'.user-menu',n:4,pos:'bl'},{sel:'.navbar-custom-menu a',text:'Help',n:9,pos:'bl'},
    {sel:'.small-box',n:5,pos:'tr',nth:0},
    {sel:'.small-box',n:6,pos:'tr',nth:1},
    {sel:'.box',text:'Reminders',n:7,pos:'tl',pad:0},{sel:'.box',text:'Inward/Outward reports',n:8,pos:'tl',pad:0},
  ]);
  // user menu
  await page.click('.user-menu > a'); await page.waitForTimeout(400);
  await shot(page,'user-menu',[
    {sel:'.user-menu .user-header',n:1,pos:'l'},
    {sel:'.user-footer .pull-left a',n:2,pos:'bl'},
    {sel:'.user-footer .pull-right a',n:3,pos:'br'},
  ],{clip:{x:900,y:0,width:466,height:300}});
  // sidebar expanded
  await go(page,'manage-invoices',1200);
  await shot(page,'sidebar-invoice',[
    {sel:'.sidebar-menu > li > a',text:'Finance',n:1,pos:'r'},
    {sel:'.treeview-menu > li > a',text:'Invoice',n:2,pos:'r',nth:0},
    {sel:'.treeview-menu .treeview-menu a',text:'Create',n:3,pos:'r',nth:0},
    {sel:'#search-sidebar-items',n:4,pos:'r'},
  ],{clip:{x:0,y:0,width:300,height:800}});
  await browser.close();
})();
