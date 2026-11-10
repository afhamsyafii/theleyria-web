// Optional browser regression checks; start the local server on port 8000 first.
const { chromium } = require(process.env.PLAYWRIGHT_MODULE || 'playwright');
(async () => {
const base = process.env.PUBLIC_TEST_URL || 'http://127.0.0.1:8000';
const browser = await chromium.launch({executablePath:process.env.CHROMIUM_PATH || '/usr/bin/chromium',headless:true,args:['--no-sandbox']});
const page = await browser.newPage(); const errors=[]; page.on('pageerror', e=>errors.push(e.message));
const failures=[]; let checks=0;
for(const width of [320,375,390,768,1024,1440,1920]){
 await page.setViewportSize({width,height:1000});
 for(const path of ['about','portfolio','stories','services','packages','experience','faq','contact']){
  const response=await page.goto(base+'/'+path); await page.waitForTimeout(100);
  if(response.status()!==200) failures.push(path+': HTTP '+response.status());
  const overflow=await page.evaluate(()=>document.documentElement.scrollWidth>innerWidth);
  if(overflow) failures.push(path+': overflow at '+width);
  if(await page.locator('h1').count()!==1) failures.push(path+': heading count');
  checks++;
 }
}
await page.setViewportSize({width:375,height:850});await page.goto(base+'/about');
await page.getByRole('button',{name:'Open main menu'}).click();
if(!await page.locator('#mobile-menu').evaluate(el=>el.open)) failures.push('mobile dialog failed');
await page.getByRole('link',{name:'Packages',exact:true}).first().click();
if(!page.url().endsWith('/packages')) failures.push('mobile menu destination');
await page.goto(base+'/portfolio');
if(await page.locator('.collection-card').count()) {
 await page.locator('.collection-card a').first().click();
 await page.locator('.collection-frame button').first().click();
 if(!await page.locator('dialog[x-ref]').evaluate(el=>el.open)) failures.push('lightbox open');
 await page.keyboard.press('ArrowRight');
 await page.getByRole('button',{name:'Zoom',exact:true}).click();
 await page.keyboard.press('Escape');
 if(await page.locator('dialog[x-ref]').evaluate(el=>el.open)) failures.push('Escape close');
} else if(!await page.getByRole('heading',{name:'Stories in the making.'}).count()) failures.push('Portfolio empty state');
await page.goto(base+'/faq');
const firstQuestion=await page.locator('.faq-question').count()?await page.locator('.faq-question').first().textContent():null;
await page.getByLabel('Find an answer').fill('zzzz');
await page.getByRole('status').filter({hasText:'No matching questions.'}).waitFor({state:'visible'});
if(firstQuestion){
 await page.getByLabel('Find an answer').fill(firstQuestion.trim());
 await page.locator('.faq-question').filter({hasText:firstQuestion.trim()}).first().waitFor();
 await page.locator('details.faq-item summary').first().click();
 if(!await page.locator('details.faq-item').first().evaluate(el=>el.open))failures.push('FAQ accordion');
}else{
 await page.getByLabel('Find an answer').fill('');
 await page.getByRole('heading',{name:'Answers are being prepared.'}).waitFor();
}
await page.setViewportSize({width:1440,height:1100});
await page.goto(base+'/about');
await page.setViewportSize({width:375,height:850});await page.goto(base+'/contact');
console.log(JSON.stringify({pageViewportChecks:checks,failures,jsErrors:[...new Set(errors)]},null,2));
await browser.close(); if(failures.length||errors.length) process.exit(1);
})();
