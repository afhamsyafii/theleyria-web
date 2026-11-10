// Use an isolated, migrated QA database with a Super Admin and an enquiry (#1).
// Never run this mutation test against production or real customer records.
const { chromium } = require(process.env.PLAYWRIGHT_MODULE || 'playwright');
(async () => {
    const base = process.env.ADMIN_TEST_URL || 'http://127.0.0.1:8001';
    if (!process.env.ADMIN_TEST_EMAIL || !process.env.ADMIN_TEST_PASSWORD) throw Error('Set synthetic ADMIN_TEST_EMAIL and ADMIN_TEST_PASSWORD');
    const browser = await chromium.launch({executablePath:process.env.CHROMIUM_PATH || '/usr/bin/chromium', args:['--no-sandbox']});
    try {
        const page = await browser.newPage(); const errors = []; const failures = [];
        page.on('pageerror', error => errors.push(error.message));
        await page.goto(base+'/admin');
        if (!page.url().endsWith('/login')) throw Error('Guest not redirected');
        await page.getByLabel('Email').fill(process.env.ADMIN_TEST_EMAIL);
        await page.getByLabel('Password', {exact:true}).fill(process.env.ADMIN_TEST_PASSWORD);
        await page.getByRole('button', {name:'Log in'}).click();
        await page.getByRole('heading', {name:'Studio overview'}).waitFor();
        let checks = 0;
        for (const width of [320,375,390,768,1024,1440]) {
            await page.setViewportSize({width,height:1000});
            for (const path of ['/admin','/admin/enquiries','/admin/enquiries/1','/admin/calendar?month=2027-06','/admin/calendar/create?date=2027-06-12']) {
                const response = await page.goto(base+path);
                if (response.status()!==200) failures.push(path+' HTTP '+response.status());
                if(await page.evaluate(()=>document.documentElement.scrollWidth>innerWidth)) failures.push(path+' overflow at '+width);
                checks++;
            }
        }
        await page.goto(base+'/admin/enquiries?search=QA+Couple');
        await page.getByRole('link', {name:'#1 · QA Couple',exact:true}).click();
        await page.getByLabel('Add internal note').fill('Synthetic browser follow-up note.');
        await page.getByLabel('Status', {exact:true}).selectOption('contacted');
        await page.getByLabel('Follow-up date').fill('2027-01-15');
        await page.getByRole('button',{name:'Save enquiry'}).click();
        await page.getByRole('status').waitFor();
        await page.getByRole('link',{name:'Plan this date'}).click();
        await page.getByLabel('Date status').selectOption('tentative');
        await page.getByRole('button',{name:'Save date status'}).click();
        await page.getByRole('status').waitFor();
        await page.locator('.calendar-day.state-tentative').click();
        await page.getByLabel('Date status').selectOption('confirmed');
        await page.getByRole('button',{name:'Save date status'}).click();
        await page.getByRole('status').waitFor();
        if(await page.locator('.calendar-day.state-confirmed').count()!==1) failures.push('No confirmed calendar card');
        await page.goto(base+'/admin/calendar/create?date=2027-06-12');
        await page.getByLabel('Date status').selectOption('blocked');
        await page.getByRole('button',{name:'Save date status'}).click();
        await page.getByRole('alert').waitFor();
        if(!await page.getByRole('alert').innerText().then(t=>t.includes('already has an entry'))) failures.push('Conflict feedback missing');
        await page.goto(base+'/admin/enquiries');
        const downloadPromise = page.waitForEvent('download');
        await page.getByRole('link',{name:'Export filtered CSV'}).click();
        const download = await downloadPromise;
        if(download.suggestedFilename()!=='theleyria-enquiries.csv') failures.push('Export filename');
        console.log(JSON.stringify({viewportChecks:checks,failures,jsErrors:errors},null,2));
        if(failures.length || errors.length) process.exitCode = 1;
        if(process.env.ADMIN_SCREENSHOT_DIR) {
            await page.setViewportSize({width:1440,height:1000});await page.goto(base+'/admin');await page.screenshot({path:process.env.ADMIN_SCREENSHOT_DIR+'/dashboard.png',fullPage:true});
            await page.setViewportSize({width:375,height:900});await page.goto(base+'/admin/calendar?month=2027-06');await page.screenshot({path:process.env.ADMIN_SCREENSHOT_DIR+'/calendar-mobile.png',fullPage:true});
        }
    } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode=1; });
