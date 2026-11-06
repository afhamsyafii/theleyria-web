// Optional browser regression checks; start the local server on port 8000 first.
const { chromium } = require(process.env.PLAYWRIGHT_MODULE || 'playwright');
(async () => {
const browser = await chromium.launch({executablePath:process.env.CHROMIUM_PATH || '/usr/bin/chromium',headless:true,args:['--no-sandbox']});
const page = await browser.newPage(); const errors=[]; page.on('pageerror', e=>errors.push(e.message));
const failures=[]; let checks=0;
for(const width of [320,375,768,1024,1440,1920]){
 await page.setViewportSize({width,height:1000});
 for(const path of ['about','portfolio','stories','services','packages','experience','faq','contact']){
  const response=await page.goto('http://127.0.0.1:8000/'+path); await page.waitForTimeout(100);
  if(response.status()!==200) failures.push(path+': HTTP '+response.status());
  const overflow=await page.evaluate(()=>document.documentElement.scrollWidth>innerWidth);
  if(overflow) failures.push(path+': overflow at '+width);
  if(await page.locator('h1').count()!==1) failures.push(path+': heading count');
  checks++;
 }
}
await page.setViewportSize({width:375,height:850});await page.goto('http://127.0.0.1:8000/about');
await page.getByRole('button',{name:'Open main menu'}).click();
if(!await page.locator('#mobile-menu').evaluate(el=>el.open)) failures.push('mobile dialog failed');
await page.getByRole('link',{name:'Packages',exact:true}).first().click();
if(!page.url().endsWith('/packages')) failures.push('mobile menu destination');
await page.goto('http://127.0.0.1:8000/portfolio');
await page.getByRole('button',{name:'Portraits',exact:true}).click();
await page.waitForFunction(() => [...document.querySelectorAll('.gallery-frame')].filter(el => getComputedStyle(el).display !== 'none').length === 1);
if(await page.locator('.gallery-frame:visible').count()!==1) failures.push('gallery filter');
await page.getByRole('button',{name:/Enlarge sample.*portrait/}).click();
if(!await page.locator('dialog[x-ref]').evaluate(el=>el.open)) failures.push('lightbox open');
const initial=await page.locator('#gallery-caption').innerText();await page.keyboard.press('ArrowRight');
if(initial===await page.locator('#gallery-caption').innerText()) failures.push('lightbox keyboard next');
await page.getByRole('button',{name:'Zoom',exact:true}).click();
if(await page.getByRole('button',{name:'Zoom',exact:true}).getAttribute('aria-pressed')!=='true')failures.push('zoom');
await page.keyboard.press('Escape');
if(await page.locator('dialog[x-ref]').evaluate(el=>el.open))failures.push('Escape close');
await page.goto('http://127.0.0.1:8000/faq');await page.getByLabel('Find an answer').fill('zzzz');
await page.getByRole('status').waitFor({state:'visible'});
await page.getByLabel('Find an answer').fill('cost');
await page.waitForFunction(() => [...document.querySelectorAll('details.faq-item')].filter(el => getComputedStyle(el).display !== 'none').length === 1);
if(await page.locator('details:visible').count()!==1)failures.push('FAQ search');
await page.locator('summary:visible').click();
if(!await page.locator('details:visible').evaluate(el=>el.open))failures.push('FAQ accordion');
await page.setViewportSize({width:1440,height:1100});
await page.goto('http://127.0.0.1:8000/about');
await page.setViewportSize({width:375,height:850});await page.goto('http://127.0.0.1:8000/contact');
console.log(JSON.stringify({pageViewportChecks:checks,failures,jsErrors:[...new Set(errors)]},null,2));
await browser.close(); if(failures.length||errors.length) process.exit(1);
})();
