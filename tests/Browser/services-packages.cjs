// Mutates only an isolated QA database/private volume with synthetic approved imagery.
const {chromium} = require(process.env.PLAYWRIGHT_MODULE || 'playwright');
(async () => {
    const base = process.env.OFFERING_TEST_URL || 'http://127.0.0.1:8005';
    if (!process.env.OFFERING_TEST_PASSWORD) throw Error('Set OFFERING_TEST_PASSWORD for synthetic accounts');
    const browser = await chromium.launch({executablePath:process.env.CHROMIUM_PATH || '/usr/bin/chromium',args:['--no-sandbox']});
    try {
        const page = await browser.newPage(), guest = await browser.newPage();
        const failures = [], errors = [];
        for (const p of [page,guest]) p.on('pageerror', e => errors.push(e.message));
        const check = (condition,message) => { if (!condition) failures.push(message); };
        async function login(role) {
            await page.goto(base + '/login');
            await page.getByLabel('Email').fill(role + '@example.test');
            await page.getByLabel('Password',{exact:true}).fill(process.env.OFFERING_TEST_PASSWORD);
            await page.getByRole('button',{name:'Log in'}).click();
            await page.getByRole('heading',{name:'Studio overview'}).waitFor();
        }
        async function logout() { await page.getByRole('button',{name:'Sign out',exact:true}).click(); }
        async function save(kind) {
            await page.getByRole('button',{name:'Save ' + kind,exact:true}).click();
            await page.locator('.admin-notice').filter({hasText:'Content saved.'}).waitFor();
        }
        async function pick(button,count) {
            await page.getByRole('button',{name:button,exact:true}).click();
            const box = page.locator('#offering-media-picker');
            await box.locator('.picker-grid input').first().waitFor();
            for (let i=0;i<count;i++) await box.locator('.picker-grid input').nth(i).check();
            await box.getByRole('button',{name:'Use selected images'}).click();
            await box.waitFor({state:'hidden'});
        }
        async function drag(source,target) {
            await source.scrollIntoViewIfNeeded(); const from = await source.boundingBox();
            await page.mouse.move(from.x+from.width/2,from.y+from.height/2); await page.mouse.down();
            await page.mouse.move(from.x+from.width/2+15,from.y+from.height/2+15,{steps:8});
            await target.scrollIntoViewIfNeeded(); const to = await target.boundingBox();
            await page.mouse.move(to.x+to.width/2,to.y+to.height/2,{steps:20}); await page.mouse.up();
        }
        async function list(group,values) {
            for (const value of values) { await page.getByLabel('New '+group+' item',{exact:true}).fill(value); await page.getByRole('button',{name:'Add '+group+' item',exact:true}).click(); }
        }
        async function category(kind) {
            await page.goto(base+'/admin/catalog/'+kind+'/categories');
            const form = page.locator('section.admin-card').last().locator('form.admin-form');
            await form.getByLabel('Category name').fill('QA Temporary '+kind+' category');
            await form.getByRole('button',{name:'Save category'}).click();
            await page.locator('.admin-notice').filter({hasText:'Category saved.'}).waitFor();
            const card = page.locator('section.admin-card').filter({has:page.getByRole('heading',{name:'QA Temporary '+kind+' category',exact:true})});
            page.once('dialog',d=>d.accept()); await card.getByRole('button',{name:'Delete category'}).click();
            await page.locator('.admin-notice').filter({hasText:'Category deleted.'}).waitFor();
        }
        async function publish(url,kind) {
            await page.goto(url); await page.getByLabel('Publication status',{exact:true}).selectOption('published');
            await page.getByRole('checkbox',{name:/I approve the business offering/}).check(); await save(kind);
        }
        await login('admin'); await category('service'); await category('package');
        await page.goto(base+'/admin/add-ons');
        const addonForm=page.locator('section.admin-card').last().locator('form.admin-form');
        await addonForm.getByLabel('Add-on name',{exact:true}).fill('QA Optional Addition');
        await addonForm.getByLabel('Description',{exact:true}).fill('Synthetic addition only.');
        await addonForm.getByLabel('Optional price',{exact:true}).fill('25.50');
        await addonForm.getByLabel('Currency',{exact:true}).selectOption('SGD');
        await addonForm.getByLabel('Show add-on price').check(); await addonForm.getByLabel('Active (approved').check();
        await addonForm.getByRole('button',{name:'Save add-on'}).click();
        await page.locator('.admin-notice').filter({hasText:'Add-on saved.'}).waitFor();
        await logout(); await login('editor');
        await page.goto(base+'/admin/catalog/service/create');
        await page.getByLabel('Service name',{exact:true}).fill('QA Photography Service');
        await page.getByLabel('Service category',{exact:true}).selectOption({label:'QA Services'});
        await page.getByLabel('Short description',{exact:true}).fill('Synthetic editorial service for validation.');
        await page.getByLabel('Full description',{exact:true}).fill('Approved synthetic coverage copy.');
        await pick('Choose service cover',1); await pick('Add supporting photographs',2);
        const first = await page.locator('.offering-image-editor img').first().getAttribute('src');
        await drag(page.locator('.offering-image-editor li').last().getByRole('button',{name:'Drag photograph'}),page.locator('.offering-image-editor img').first());
        await page.waitForFunction(value=>document.querySelector('.offering-image-editor img').getAttribute('src')!==value,first);
        await page.locator('.offering-image-editor textarea').first().fill('Synthetic first frame');
        await list('features',['Approved first feature','Approved second feature']);
        await page.getByRole('button',{name:'Move features item down',exact:true}).first().click();
        await list('inclusions',['An approved inclusion']);
        await page.getByLabel('Selected portfolio examples').selectOption({label:'QA Linked Collection'});
        await page.getByLabel('Related wedding stories').selectOption({label:'QA Wedding Story'});
        await save('service'); const serviceEdit=page.url(), serviceId=serviceEdit.match(/service\/(\d+)/)[1];
        check(await page.locator('#status option[value=published]').count()===0,'Editor publish control');
        check((await page.locator('[data-list=features] ol input').first().inputValue())==='Approved second feature','Feature order persistence');
        check((await page.locator('.offering-image-editor img').first().getAttribute('src'))!==first,'Image drag persistence');
        await page.locator('.offering-image-editor li').first().getByRole('button',{name:'Image down',exact:true}).click(); await save('service');
        await page.goto(base+'/admin/catalog/service/'+serviceId+'/preview');
        await page.getByRole('status').filter({hasText:'Private service preview'}).waitFor();
        check((await guest.goto(base+'/services/qa-photography-service')).status()===404,'Draft service public');
        await page.goto(serviceEdit); await page.getByLabel('Service name',{exact:true}).fill('Unsaved synthetic name');
        const warning=page.waitForEvent('dialog'); const navigation=page.goto(base+'/admin/catalog/service');
        await (await warning).accept(); await navigation;
        await page.goto(base+'/admin/catalog/package/create');
        await page.getByLabel('Package name',{exact:true}).fill('QA Signature Collection');
        await page.getByLabel('Package category',{exact:true}).selectOption({label:'QA Packages'});
        await page.getByLabel('Short description',{exact:true}).fill('Synthetic package for validation only.');
        await page.getByLabel('Full description',{exact:true}).fill('Approved synthetic collection details.');
        await page.getByLabel('Pricing visibility',{exact:true}).selectOption('exact');
        await page.getByLabel('Base price (optional').fill('4321.10'); await pick('Choose package cover',1);
        await page.getByLabel('Coverage duration').fill('Approved QA duration');
        await page.getByLabel('Photographer count').fill('2');
        await list('inclusions',['Approved coverage']); await list('deliverables',['Approved deliverable']); await list('exclusions',['Unconfigured travel']);
        await save('package'); const packageEdit=page.url(), packageId=packageEdit.match(/package\/(\d+)/)[1];
        await logout(); await login('admin'); await publish(serviceEdit,'service');
        await page.goto(packageEdit); await page.getByLabel('Related services').selectOption({label:'QA Photography Service'});
        await page.getByLabel('Optional add-ons').selectOption({label:'QA Optional Addition'});
        await page.getByLabel('Selected portfolio examples').selectOption({label:'QA Linked Collection'});
        await page.getByLabel('Publication status',{exact:true}).selectOption('published');
        await page.getByRole('checkbox',{name:/I approve the business offering/}).check(); await save('package');
        await page.goto(base+'/admin/catalog/package/create'); await page.getByLabel('Package name',{exact:true}).fill('QA Quotation Collection');
        await page.getByLabel('Package category',{exact:true}).selectOption({label:'QA Packages'});
        await page.getByLabel('Pricing visibility',{exact:true}).selectOption('quotation');
        await page.getByLabel('Base price (optional').fill('87654321.09'); await page.getByLabel('Currency',{exact:true}).selectOption('SGD');
        await pick('Choose package cover',1); await page.getByLabel('Publication status',{exact:true}).selectOption('published');
        await page.getByRole('checkbox',{name:/I approve the business offering/}).check(); await save('package');
        const secondEdit=page.url(), secondId=secondEdit.match(/package\/(\d+)/)[1];
        const compare='/packages?compare[]='+packageId+'&compare[]='+secondId;
        let checks=0;
        for(const width of [320,375,390,768,1024,1440,1920]) {
            for(const p of [page,guest]) await p.setViewportSize({width,height:1000});
            for(const [p,path] of [[page,'/admin/catalog/service'],[page,new URL(serviceEdit).pathname],[page,'/admin/catalog/package'],[page,new URL(packageEdit).pathname],[page,'/admin/catalog/service/categories'],[page,'/admin/catalog/package/categories'],[page,'/admin/add-ons'],[guest,'/services'],[guest,'/services/qa-photography-service'],[guest,'/packages'],[guest,'/packages/qa-signature-collection'],[guest,compare],[guest,'/contact?package_id='+packageId]]) {
                const response=await p.goto(base+path);check(response.status()===200,path+' HTTP '+response.status());
                check(!await p.evaluate(()=>document.documentElement.scrollWidth>innerWidth),path+' overflow '+width); checks++;
            }
        }
        await guest.goto(base+'/packages/qa-signature-collection');
        check(await guest.getByText('MYR 4,321.10',{exact:true}).count()>0,'Exact price');
        check(await guest.getByText('SGD 25.50',{exact:true}).count()>0,'Independent add-on currency');
        check(!await guest.content().then(html=>html.includes('87654321.09')),'Private quotation amount');
        await guest.goto(base+'/packages');
        await guest.getByLabel('QA Signature Collection',{exact:true}).check(); await guest.getByLabel('QA Quotation Collection',{exact:true}).check();
        await guest.getByRole('button',{name:'Compare selected collections'}).click();
        await guest.getByRole('heading',{name:'Room for what matters.'}).waitFor();
        check(!await guest.content().then(html=>html.includes('87654321.09')),'Comparison private price');
        await guest.goto(base+'/services/qa-photography-service');
        const derivative=await guest.locator('.collection-cover img').getAttribute('src');
        check((await guest.request.get(derivative.replace(/\/large$/,'/master'))).status()===404,'Master denial');
        await guest.locator('.story-photograph button').first().click(); const before=await guest.locator('#gallery-caption').innerText();
        await guest.keyboard.press('ArrowRight'); await guest.waitForFunction(value=>document.getElementById('gallery-caption').innerText!==value,before);
        await guest.getByRole('button',{name:'Zoom',exact:true}).click(); await guest.keyboard.press('Escape');
        await guest.goto(base+'/packages/qa-signature-collection');
        await guest.getByRole('link',{name:'Request quotation',exact:true}).first().click();
        check(await guest.getByLabel('Selected package').inputValue()===packageId,'Package CTA preselection');
        await guest.getByLabel('Selected service').selectOption(serviceId);
        await guest.getByLabel('Full name').fill('QA Offering Couple'); await guest.getByLabel('Email').fill('offering-couple@example.test');
        await guest.getByLabel('Phone / WhatsApp').fill('+60 12345678'); await guest.getByLabel('Wedding / event date').fill('2027-06-13');
        await guest.getByLabel('Venue / location').fill('QA venue'); await guest.getByLabel('Event type').selectOption('Wedding');
        await guest.getByLabel('Interested service').selectOption('Please advise'); await guest.getByLabel('Tell us about your celebration').fill('Synthetic enquiry for services and packages validation.');
        await guest.getByLabel(/I agree that TheLeyria/).check(); await guest.getByRole('button',{name:'Send your enquiry'}).click();
        await guest.getByRole('heading',{name:'Your enquiry has been received.'}).waitFor();
        await page.goto(base+'/admin/enquiries?search=QA%20Offering%20Couple');
        await page.locator('tbody tr').filter({hasText:'QA Offering Couple'}).getByRole('link').first().click(); const enquiryUrl=page.url();
        check(await page.getByText('MYR 4,321.10').count()>0,'Enquiry historical price');
        await page.goto(packageEdit); await page.getByLabel('Package name',{exact:true}).fill('QA Renamed Signature');
        await page.getByLabel('Base price (optional').fill('654.32'); await page.getByLabel('Currency',{exact:true}).selectOption('SGD');
        await page.getByLabel('Pricing visibility',{exact:true}).selectOption('starting'); await save('package');
        await guest.goto(base+'/packages/qa-signature-collection'); check(await guest.getByText('Starting from SGD 654.32',{exact:true}).count()>0,'Starting price currency');
        await page.goto(enquiryUrl); check(await page.getByText('MYR 4,321.10').count()>0,'Snapshot changed after package edit');
        await page.goto(packageEdit); await page.getByLabel('Pricing visibility',{exact:true}).selectOption('hidden'); await save('package');
        await guest.goto(base+'/packages/qa-signature-collection'); check(!await guest.content().then(html=>html.includes('654.32')),'Hidden price leaked');
        await page.goto(packageEdit); await page.getByLabel('Pricing visibility',{exact:true}).selectOption('exact'); await page.getByLabel('Base price (optional').fill('12.345');
        const beforeValidation=await page.getByLabel('Publish at (MYT)').inputValue();
        await page.locator('form.admin-form').evaluate(form=>form.noValidate=true); await page.getByRole('button',{name:'Save package',exact:true}).click();
        await page.locator('#form-errors').waitFor(); check(await page.getByLabel('Publish at (MYT)').inputValue()===beforeValidation,'Publication time shifted on validation'); check(await page.getByLabel('Base price (optional').inputValue()==='12.345','Validation rehydration');
        await page.getByLabel('Base price (optional').fill('654.32'); await save('package');
        await page.goto(serviceEdit); await page.getByLabel('Publication status',{exact:true}).selectOption('draft'); await save('service');
        check((await guest.request.get(base+'/services/qa-photography-service')).status()===404,'Withdrawn service');
        check((await guest.request.get(derivative)).status()===200,'Shared package image withdrawn prematurely');
        for(const url of [packageEdit,secondEdit]) { await page.goto(url); await page.getByLabel('Publication status',{exact:true}).selectOption('draft'); await save('package'); }
        check((await guest.request.get(derivative)).status()===404,'Exclusive withdrawn derivative accessible');
        check((await guest.request.get(base+'/portfolio/qa-linked-collection')).status()===200,'Portfolio publication changed');
        check((await guest.request.get(base+'/stories/qa-wedding-story')).status()===200,'Story publication changed');
        await publish(serviceEdit,'service'); await publish(packageEdit,'package'); await publish(secondEdit,'package');
        check((await guest.request.get(base+'/packages/qa-signature-collection')).status()===200,'Republished package not visible');
        check((await guest.request.get(base+compare)).status()===200,'Republished comparison not visible');
        if(process.env.OFFERING_SCREENSHOT_DIR) {
            await guest.setViewportSize({width:1440,height:1000}); await guest.goto(base+compare); await guest.locator('#comparison').scrollIntoViewIfNeeded();
            await guest.screenshot({path:process.env.OFFERING_SCREENSHOT_DIR+'/comparison-desktop.png'});
            await guest.goto(base+'/services/qa-photography-service'); await guest.waitForTimeout(1100); await guest.screenshot({path:process.env.OFFERING_SCREENSHOT_DIR+'/service-desktop.png'});
            await page.setViewportSize({width:375,height:850}); await page.goto(packageEdit); await page.getByRole('heading',{name:'Pricing and coverage'}).scrollIntoViewIfNeeded(); await page.screenshot({path:process.env.OFFERING_SCREENSHOT_DIR+'/package-editor-mobile.png'});
        }
        console.log(JSON.stringify({viewportChecks:checks,failures,jsErrors:errors},null,2));
        if(failures.length||errors.length) process.exitCode=1;
    } finally { await browser.close(); }
})().catch(error=>{console.error(error);process.exitCode=1;});
