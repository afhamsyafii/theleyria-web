// Mutation test: use only an isolated database/private storage and synthetic accounts.
const { chromium } = require(process.env.PLAYWRIGHT_MODULE || 'playwright');
(async () => {
    if(!process.env.MEDIA_TEST_PASSWORD || !process.env.MEDIA_TEST_IMAGE) throw Error('Set MEDIA_TEST_PASSWORD and MEDIA_TEST_IMAGE for the isolated QA fixtures');
    const base = process.env.MEDIA_TEST_URL || 'http://127.0.0.1:8002';
    const browser = await chromium.launch({executablePath:process.env.CHROMIUM_PATH || '/usr/bin/chromium',args:['--no-sandbox']});
    try {
        const page = await browser.newPage(); const errors=[]; const failures=[];
        page.on('pageerror',error=>errors.push(error.message));
        async function login(email) {
            await page.goto(base+'/login'); await page.getByLabel('Email').fill(email);
            await page.getByLabel('Password',{exact:true}).fill(process.env.MEDIA_TEST_PASSWORD);
            await page.getByRole('button',{name:'Log in'}).click(); await page.getByRole('heading',{name:'Studio overview'}).waitFor();
        }
        await login(process.env.MEDIA_TEST_EDITOR || 'editor@example.test');
        const baseline = (await (await page.request.get(base+'/admin/media', {headers:{Accept:'application/json'}})).json()).pagination.total;
        await page.locator('[data-nav-group="website"] summary').click();
        await page.getByRole('link',{name:'Media library',exact:true}).click();
        await page.getByLabel('Drop photographs here or choose files').setInputFiles(process.env.MEDIA_TEST_IMAGE);
        const transfer = await page.evaluateHandle(() => {
            const data = new DataTransfer();
            for (const file of document.querySelector('#images').files) data.items.add(file);
            return data;
        });
        await page.locator('.media-drop').dispatchEvent('drop', {dataTransfer: transfer});
        await transfer.dispose();
        await page.getByRole('button',{name:'Upload privately'}).click();
        await page.locator('.admin-notice').filter({hasText:'photographs uploaded privately'}).waitFor();
        const mediaLink = await page.locator('.media-card a').first().getAttribute('href');
        await page.locator('.media-card a').first().click();
        await page.getByLabel('Image title').fill('QA ceremony');
        await page.getByLabel('Alternative text').fill('Synthetic warm-toned photograph for browser validation');
        await page.getByLabel('Caption (optional)').fill('QA caption');
        await page.getByLabel('Client publication approval').selectOption('1');
        await page.getByRole('button',{name:'Save image metadata'}).click();
        await page.locator('.admin-notice').filter({hasText:'Image metadata saved'}).waitFor();
        if(await page.getByRole('button',{name:'Delete this image'}).count()) failures.push('Editor deletion control visible');
        const detailResponse=await page.request.get(mediaLink+'/image/full');
        if(detailResponse.status()!==200 || !detailResponse.headers()['content-type'].includes('image/webp')) failures.push('Derivative response');
        const originalResponse=await page.request.get(mediaLink+'/image/master');
        if(originalResponse.status()!==404) failures.push('Master route exposed');
        let checks=0;
        for(const width of [320,375,390,768,1024,1440]) {
            await page.setViewportSize({width,height:1000});
            for(const path of ['/admin/media','/admin/media?view=list',new URL(mediaLink).pathname]) {
                const response=await page.goto(base+path);
                if(response.status()!==200) failures.push(path+' HTTP '+response.status());
                if(await page.evaluate(()=>document.documentElement.scrollWidth>innerWidth))failures.push(path+' overflow '+width);
                checks++;
            }
        }
        await page.goto(base+'/admin/media');
        await page.getByRole('button',{name:'Choose reusable images'}).click();
        await page.locator('#media-picker .picker-grid label').first().waitFor();
        await page.locator('#media-picker .picker-grid input').first().check();
        await page.getByRole('button',{name:'Use selected images'}).click();
        await page.getByRole('status').filter({hasText:'Selected image references:'}).waitFor();
        await page.getByRole('link',{name:'QA ceremony',exact:false}).first().click();
        await page.getByLabel('Caption (optional)').fill('Unsaved QA change');
        const dialogPromise=page.waitForEvent('dialog');
        const navigate = page.getByRole('link',{name:'Media library',exact:true}).first().click({noWaitAfter:true});
        const dialog=await dialogPromise;
        if(dialog.type()!=='beforeunload')failures.push('Unsaved-change guard missing');
        await dialog.dismiss(); await navigate;
        await page.getByRole('button',{name:'Save image metadata'}).click();
        await page.locator('.admin-notice').waitFor();
        if(process.env.MEDIA_SCREENSHOT_DIR) {
            await page.setViewportSize({width:1440,height:1000});await page.goto(base+'/admin/media');await page.screenshot({path:process.env.MEDIA_SCREENSHOT_DIR+'/library-desktop.png',fullPage:true});
            await page.setViewportSize({width:375,height:850});await page.goto(mediaLink);await page.screenshot({path:process.env.MEDIA_SCREENSHOT_DIR+'/metadata-mobile.png',fullPage:true});
        }
        await page.getByRole('button',{name:'Log out',exact:true}).click();
        await login(process.env.MEDIA_TEST_ADMIN || 'admin@example.test');
        await page.goto(base+'/admin/media'); await page.getByRole('checkbox',{name:'Select QA ceremony'}).check();
        page.once('dialog',dialog=>dialog.accept());
        await page.getByRole('button',{name:'Delete selected images'}).click();
        await page.locator('.admin-notice').filter({hasText:'Selected images deleted'}).waitFor();
        if((await (await page.request.get(base+'/admin/media', {headers:{Accept:'application/json'}})).json()).pagination.total !== baseline) failures.push('Deleted image remains in library');
        if((await page.request.get(mediaLink+'/image/thumb')).status()!==404)failures.push('Deleted preview remains accessible');
        console.log(JSON.stringify({viewportChecks:checks,failures,jsErrors:errors},null,2));
        if(failures.length||errors.length)process.exitCode=1;
    } finally {await browser.close();}
})().catch(error=>{console.error(error);process.exitCode=1;});
