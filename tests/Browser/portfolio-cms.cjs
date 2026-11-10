// Mutates only an isolated QA database/storage with synthetic approved photographs.
const {chromium}=require(process.env.PLAYWRIGHT_MODULE||'playwright');
(async()=>{
const base=process.env.PORTFOLIO_TEST_URL||'http://127.0.0.1:8003';if(!process.env.PORTFOLIO_TEST_PASSWORD)throw Error('Set PORTFOLIO_TEST_PASSWORD for synthetic QA accounts');
const browser=await chromium.launch({executablePath:process.env.CHROMIUM_PATH||'/usr/bin/chromium',args:['--no-sandbox']});
try{
const page=await browser.newPage(),guest=await browser.newPage();const errors=[],failures=[];for(const p of [page,guest])p.on('pageerror',e=>errors.push(e.message));
async function login(role){await page.goto(base+'/login');await page.getByLabel('Email').fill(role+'@example.test');await page.getByLabel('Password',{exact:true}).fill(process.env.PORTFOLIO_TEST_PASSWORD);await page.getByRole('button',{name:'Log in'}).click();await page.getByRole('heading',{name:'Studio overview'}).waitFor();}
async function save(){await page.getByRole('button',{name:'Save collection',exact:true}).click();await page.locator('.admin-notice').filter({hasText:'Collection saved'}).waitFor();}
async function pick(id,buttonName,count){await page.getByRole('button',{name:buttonName,exact:true}).click();const box=page.locator('#'+id);await box.locator('.picker-grid input').first().waitFor();for(let i=0;i<count;i++)await box.locator('.picker-grid input').nth(i).check();await box.getByRole('button',{name:'Use selected images'}).click();await box.waitFor({state:'hidden'});}
await login('editor');await page.goto(base+'/admin/portfolio/create');
await page.getByLabel('Collection title',{exact:true}).fill('QA Celebration');await page.getByLabel('Category',{exact:true}).selectOption({label:'QA Weddings'});
await page.getByLabel('Short description',{exact:true}).fill('Synthetic portfolio validation only.');await page.getByLabel('Editorial introduction',{exact:true}).fill('A controlled editorial story for browser validation.');
await page.getByLabel('Location',{exact:true}).fill('Private QA location');
await pick('portfolio-cover','Choose cover',1);await pick('portfolio-gallery','Add gallery images',2);
const originalFirst=await page.locator('.portfolio-builder li p').first().innerText();
await page.locator('.portfolio-builder li').nth(1).dragTo(page.locator('.portfolio-builder li').first());
await page.waitForFunction(value=>document.querySelector('.portfolio-builder li p').innerText!==value,originalFirst);
await page.locator('.portfolio-builder textarea').first().fill('First frame caption');await save();
const editUrl=page.url(),id=editUrl.match(/portfolio\/(\d+)/)[1];
if(await page.locator('#status option[value=published]').count())failures.push('Editor publish option visible');
if(await page.locator('.portfolio-builder li p').first().innerText()===originalFirst)failures.push('Drag order not saved');
await page.locator('.portfolio-builder li').first().getByRole('button',{name:/Move .* down/}).click();await save();
await page.goto(base+'/admin/portfolio/'+id+'/preview');if(!await page.getByRole('status').filter({hasText:'Private preview'}).count())failures.push('Preview missing');
if((await guest.goto(base+'/portfolio/qa-celebration')).status()!==404)failures.push('Draft public');
await page.goto(editUrl);await page.getByRole('button',{name:'Sign out',exact:true}).click();await login('admin');
await page.goto(base+'/admin/portfolio-categories');
const categoryForm=page.locator('section.admin-card').last().locator('form.admin-form');
await categoryForm.getByLabel('Category name').fill('QA Additional Category');
await categoryForm.getByRole('button',{name:'Save category'}).click();
await page.locator('.admin-notice').filter({hasText:'Category saved'}).waitFor();
const categoryCard=page.locator('section.admin-card').filter({has:page.getByRole('heading',{name:'QA Additional Category',exact:true})});
page.once('dialog',dialog=>dialog.accept());await categoryCard.getByRole('button',{name:'Delete category'}).click();
await page.locator('.admin-notice').filter({hasText:'Category deleted'}).waitFor();
await page.goto(editUrl);
await page.getByLabel('SEO title',{exact:true}).fill('QA Celebration editorial');await page.getByLabel('Publication status',{exact:true}).selectOption('published');await save();
let checks=0;for(const width of [320,375,390,768,1024,1440,1920]){for(const p of [page,guest])await p.setViewportSize({width,height:1000});for(const [p,path] of [[page,'/admin/portfolio'],[page,new URL(editUrl).pathname],[page,'/admin/portfolio-categories'],[guest,'/portfolio'],[guest,'/portfolio/qa-celebration']]){const r=await p.goto(base+path);if(r.status()!==200)failures.push(path+' HTTP '+r.status());if(await p.evaluate(()=>document.documentElement.scrollWidth>innerWidth))failures.push(path+' overflow '+width);checks++;}}
await guest.goto(base+'/portfolio?category=qa-weddings');if(!await guest.getByRole('heading',{name:'QA Celebration',exact:true}).count())failures.push('Category filter');
await guest.goto(base+'/portfolio/qa-celebration');if(await guest.getByText('Private QA location',{exact:true}).count())failures.push('Private location exposed');
const derivative=await guest.locator('.collection-cover img').getAttribute('src');
await guest.locator('.collection-frame button').first().click();const initial=await guest.locator('#gallery-caption').innerText();await guest.keyboard.press('ArrowRight');await guest.waitForFunction(value=>document.getElementById('gallery-caption').innerText!==value,initial);
await guest.getByRole('button',{name:'Zoom',exact:true}).click();await guest.keyboard.press('Escape');if(await guest.locator('dialog[x-ref]').evaluate(el=>el.open))failures.push('Escape');
await guest.locator('.collection-frame button').first().click();const caption=await guest.locator('#gallery-caption').innerText();await guest.locator('dialog[x-ref]').evaluate(el=>{for(const [name,x] of [['touchstart',200],['touchend',20]]){const event=new Event(name,{bubbles:true});Object.defineProperty(event,'changedTouches',{value:[{screenX:x}]});el.dispatchEvent(event);}});await guest.waitForFunction(value=>document.getElementById('gallery-caption').innerText!==value,caption);await guest.keyboard.press('Escape');
if(!(await guest.request.get(derivative)).headers()['cache-control'].includes('no-store'))failures.push('Cache header');
if((await guest.request.get(derivative.replace(/\/large$/,'/master'))).status()!==404)failures.push('Master exposed');
if(process.env.PORTFOLIO_SCREENSHOT_DIR){await guest.setViewportSize({width:1440,height:1000});await guest.goto(base+'/portfolio/qa-celebration');await guest.waitForTimeout(1200);await guest.screenshot({path:process.env.PORTFOLIO_SCREENSHOT_DIR+'/collection-desktop.png',fullPage:true});await page.setViewportSize({width:375,height:850});await page.goto(editUrl);await page.screenshot({path:process.env.PORTFOLIO_SCREENSHOT_DIR+'/editor-mobile.png',fullPage:true});}
await page.goto(editUrl);await page.getByLabel('Publication status',{exact:true}).selectOption('draft');await save();
if((await guest.request.get(derivative)).status()!==404)failures.push('Unpublished image accessible');if((await guest.request.get(base+'/portfolio/qa-celebration')).status()!==404)failures.push('Unpublished detail accessible');
await page.getByLabel('Publication status',{exact:true}).selectOption('published');await save();
console.log(JSON.stringify({viewportChecks:checks,failures,jsErrors:errors},null,2));if(failures.length||errors.length)process.exitCode=1;
}finally{await browser.close();}
})().catch(e=>{console.error(e);process.exitCode=1;});
