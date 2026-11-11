// Synthetic local frontend acceptance; never point form submission at customer infrastructure.
const {chromium} = require(process.env.PLAYWRIGHT_MODULE || 'playwright');
(async()=>{
    const base=process.env.PUBLIC_TEST_URL;
    if(process.env.THELEYRIA_QA!=='1'||!base||new URL(base).hostname!=='127.0.0.1')throw Error('Explicit loopback QA required');
    const browser=await chromium.launch({executablePath:process.env.CHROMIUM_PATH||'/usr/bin/chromium',args:['--no-sandbox']});
    const failures=[],errors=[],formats=[],density=[];let checks=0;
    const check=(ok,message)=>{checks++;if(!ok)failures.push(message);};
    try{
        const context=await browser.newContext({viewport:{width:390,height:1000}}),page=await context.newPage();
        page.on('pageerror',e=>errors.push(e.message));
        const photos=[];page.on('request',r=>{if(r.url().startsWith('https://images.unsplash.com/'))photos.push(r.url());});
        await page.goto(base,{waitUntil:'load'});
        check(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth),'Homepage overflow');
        check(!photos.some(p=>p.includes('photo-1522673607200')),'Closing photograph eagerly downloaded');
        check(await page.locator('[data-aos]').first().evaluate(e=>e.classList.contains('aos-init')),'Original animation initialization');
        await page.getByRole('button',{name:'Open main menu'}).click();
        check(await page.locator('#mobile-menu').evaluate(e=>e.open),'Mobile menu');
        await page.keyboard.press('Escape');check(!await page.locator('#mobile-menu').evaluate(e=>e.open),'Menu Escape');
        const cta=page.locator('a[aria-label$="open contact and enquiry options"]');
        check(await cta.getAttribute('href')==='/contact','Enquiry URL');
        check((await cta.getAttribute('aria-label')).toLowerCase().includes((await cta.innerText()).trim().toLowerCase()),'Accessible name includes visible label');
        await cta.focus();await page.keyboard.press('Enter');await page.waitForURL('**/contact');
        check(page.url().endsWith('/contact'),'Keyboard CTA destination');
        await page.locator('#full_name').fill('Synthetic Homepage Performance Couple');
        await page.locator('#email').fill('homepage-performance@example.test');
        await page.locator('#phone').fill('+60123456789');
        await page.locator('#event_date').fill('2027-09-18');
        await page.locator('#venue').fill('Synthetic local QA venue');
        await page.locator('#event_type').selectOption({label:'Wedding'});
        await page.locator('#service').selectOption({label:'Wedding Photography'});
        await page.locator('#message').fill('Synthetic local homepage acceptance enquiry. Do not send live email.');
        await page.locator('#privacy_consent').check();
        await page.getByRole('button',{name:'Send your enquiry'}).click();
        await page.waitForLoadState('load');
        check(await page.getByRole('status').count()>0,'Contact success feedback');
        check(await page.locator('#form-errors').count()===0,'Contact validation');
        await context.close();
        const nojs=await browser.newContext({javaScriptEnabled:false,viewport:{width:375,height:1000}}),staticPage=await nojs.newPage();
        await staticPage.goto(base,{waitUntil:'load'});
        check(await staticPage.locator('main img').first().evaluate(i=>i.complete&&i.naturalWidth>0),'Hero without JavaScript');
        check(await staticPage.locator('main img').count()===5,'All five fixed photographs without JavaScript; empty CMS groups have no demo photos');
        const hidden=await staticPage.locator('[data-aos]').evaluateAll(nodes=>nodes.filter(e=>getComputedStyle(e).opacity==='0').length);
        check(hidden===0,'Editorial content hidden without JavaScript');
        await staticPage.locator('a[aria-label$="open contact and enquiry options"]').click();
        check(staticPage.url().endsWith('/contact'),'No-JavaScript Contact navigation');await nojs.close();
        for(const [width,dpr] of [[390,1],[390,2],[390,3],[1440,1]]){
            const ctx=await browser.newContext({deviceScaleFactor:dpr,viewport:{width,height:1000}}),p=await ctx.newPage();
            await p.goto(base,{waitUntil:'load'});
            await p.evaluate(async()=>{for(let y=0;y<document.body.scrollHeight;y+=600){scrollTo({top:y,behavior:'instant'});await new Promise(r=>setTimeout(r,60));}scrollTo({top:0,behavior:'instant'});});
            const photos=await p.locator('main img').evaluateAll(async images=>Promise.all(images.filter(i=>i.getBoundingClientRect().width>0).map(async i=>{await i.decode();const decoded=new Image();decoded.src=i.currentSrc;await decoded.decode();const r=i.getBoundingClientRect();return {src:i.currentSrc,decodedWidth:decoded.naturalWidth,targetWidth:Math.max(r.width,r.height*Number(i.getAttribute('width'))/Number(i.getAttribute('height')))*devicePixelRatio};})));
            density.push({width,dpr,photos});check(photos.every(i=>i.decodedWidth+1>=i.targetWidth),'Photograph undersampling at '+width+'px / DPR '+dpr);await ctx.close();
        }
        for(const [label,accept,expected] of [['webp','image/webp,image/jpeg;q=0.8','image/webp'],['jpeg','image/jpeg','image/jpeg']]){
            const ctx=await browser.newContext({viewport:{width:390,height:850}}),p=await ctx.newPage();let mime=null;
            await ctx.route('https://images.unsplash.com/**',route=>route.continue({headers:{...route.request().headers(),accept}}));
            p.on('response',r=>{if(r.url().includes('photo-1519741497674')&&r.url().includes('w=1536'))mime=r.headers()['content-type'];});
            await p.goto(base,{waitUntil:'load'});check(await p.locator('main img').first().evaluate(i=>i.complete&&i.naturalWidth>0),label+' decoding');
            formats.push({label,mime});check(mime?.startsWith(expected),label+' negotiated response');await ctx.close();
        }
        console.log(JSON.stringify({checks,failures,jsErrors:errors,density,formats},null,2));
        if(failures.length||errors.length)process.exitCode=1;
    }finally{await browser.close();}
})().catch(e=>{console.error(e);process.exitCode=1;});
