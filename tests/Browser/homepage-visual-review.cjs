// New photographic evidence complements, never replaces, the original approved references.
const fs = require('fs'), crypto = require('crypto');
const {chromium} = require(process.env.PLAYWRIGHT_MODULE || 'playwright');
(async () => {
    const base = process.env.PUBLIC_TEST_URL, dir = process.env.HOMEPAGE_VISUAL_DIR;
    const mode = process.env.HOMEPAGE_VISUAL_MODE || 'compare';
    if (!base || !dir) throw Error('Set PUBLIC_TEST_URL and HOMEPAGE_VISUAL_DIR');
    if (mode === 'capture' && fs.existsSync(dir+'/before-375.json')) throw Error('Refusing to overwrite pre-change photographic reference');
    fs.mkdirSync(dir+'/external', {recursive: true});
    const browser = await chromium.launch({executablePath: process.env.CHROMIUM_PATH || '/usr/bin/chromium', args: ['--no-sandbox']});
    try {
        const context = await browser.newContext({reducedMotion: 'reduce'});
        const pending = new Set();
        const capture = async response => {
            if (new URL(response.url()).origin === new URL(base).origin) return;
            try {
                const key = crypto.createHash('sha256').update(response.url()).digest('hex');
                const body = await response.body();
                fs.writeFileSync(dir+'/external/'+key+'.bin', body);
                fs.writeFileSync(dir+'/external/'+key+'.json', JSON.stringify({url: response.url(), status: response.status(), contentType: response.headers()['content-type']}));
            } catch { /* Failed response remains visible in per-page evidence. */ }
        };
        if (mode === 'capture') context.on('response', response => {const p=capture(response);pending.add(p);p.finally(()=>pending.delete(p));});
        else await context.route('**/*', async route => {
            const url = route.request().url();
            if (new URL(url).origin === new URL(base).origin) return route.continue();
            const key = crypto.createHash('sha256').update(url).digest('hex'), meta = dir+'/external/'+key+'.json';
            if (!fs.existsSync(meta)) return route.continue(); // New optimized photo URL; inspect its real rendered bytes.
            const saved = JSON.parse(fs.readFileSync(meta));
            return route.fulfill({status:saved.status, contentType:saved.contentType, body:fs.readFileSync(dir+'/external/'+key+'.bin')});
        });
        const page = await context.newPage();
        for (const width of [375, 768, 1440]) {
            await page.setViewportSize({width, height:1000});
            await page.goto(base, {waitUntil:'load', timeout:60000});
            await page.evaluate(() => document.fonts.ready);
            await page.addStyleTag({content:'*,*::before,*::after{animation:none!important;transition:none!important;caret-color:transparent!important} [data-aos]{opacity:1!important;transform:none!important}'});
            await page.evaluate(async () => {
                for (let y=0;y<document.body.scrollHeight;y+=500) {scrollTo({top:y,behavior:'instant'});await new Promise(r=>setTimeout(r,40));}
                // Decode hidden desktop-only lazy images too, for photographic inspection only.
                await Promise.all([...document.querySelectorAll('main img,#header img')].map(async i=>{
                    i.loading='eager';
                    await Promise.race([i.decode().catch(()=>{}),new Promise(r=>setTimeout(r,15000))]);
                }));
                scrollTo({top:0,behavior:'instant'});
            });
            await page.waitForTimeout(500);
            const evidence = await page.evaluate(() => ({fonts:document.fonts.status, images:[...document.querySelectorAll('main img')].map(i=>({src:i.currentSrc,loaded:i.complete&&i.naturalWidth>0})), geometry:[...document.querySelectorAll('main,main *,#header,#header *')].map(e=>{const r=e.getBoundingClientRect();return {tag:e.tagName,x:r.x,y:r.y,w:r.width,h:r.height};})}));
            if(evidence.images.some(i=>!i.loaded)) throw Error('Photograph not decoded at '+width);
            fs.writeFileSync(dir+'/'+(mode==='capture'?'before':'after')+'-'+width+'.json',JSON.stringify(evidence,null,2));
            for(const [region,selector] of [['main','main'],['header','#header']]) await page.locator(selector).screenshot({path:dir+'/'+(mode==='capture'?'before':'after')+'-'+region+'-'+width+'.png',animations:'disabled'});
            console.log(JSON.stringify({width,mode,photographsDecoded:evidence.images.length}));
        }
        await Promise.allSettled([...pending]);
    } finally {await browser.close();}
})().catch(e=>{console.error(e);process.exitCode=1;});
