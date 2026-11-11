// Full public link inventory and journeys on explicitly isolated Phase 3E.2 fixtures.
const fs=require('fs'),path=require('path'),{execFileSync}=require('child_process');
const {chromium,firefox}=require(process.env.PLAYWRIGHT_MODULE||'playwright');
(async()=>{
    const base=process.env.PUBLIC_TEST_URL,output=process.env.NAVIGATION_REPORT_DIR;
    if(process.env.THELEYRIA_QA!=='1'||!base||new URL(base).hostname!=='127.0.0.1'||!output)throw Error('Explicit loopback QA/output required');
    fs.mkdirSync(output,{recursive:true});
    const fixture=mode=>execFileSync(process.env.PHP_BINARY||'php',[path.join(__dirname,'../Staging/seed-navigation.php'),mode],{cwd:path.join(__dirname,'../..'),env:process.env,stdio:['ignore','pipe','pipe']});
    const browser=await chromium.launch({executablePath:process.env.CHROMIUM_PATH||'/usr/bin/chromium',args:['--no-sandbox']});
    const failures=[],jsErrors=[],inventory=[],states=[],responsive=[];let checks=0;
    const check=(ok,message)=>{checks++;if(!ok)failures.push(message);};
    const context=await browser.newContext(),page=await context.newPage();page.on('pageerror',e=>jsErrors.push(e.message));
    async function inspect(url,state){
        const response=await page.goto(url,{waitUntil:'load'});
        check(response.status()===200,state+' HTTP '+url);
        const row=await page.evaluate(()=>({path:location.pathname+location.search,links:[...document.querySelectorAll('a')].map(a=>({href:a.getAttribute('href'),boundHref:a.getAttribute(':href'),label:(a.getAttribute('aria-label')||a.innerText||a.querySelector('img')?.alt||'').replace(/\s+/g,' ').trim(),disabled:a.getAttribute('aria-disabled'),role:a.getAttribute('role'),title:a.title,demo:a.dataset.homeDemo,rel:a.rel,target:a.target,visible:!!(a.offsetWidth||a.offsetHeight||a.getClientRects().length)})),forms:[...document.forms].map(f=>({method:f.method,action:f.action})),buttons:[...document.querySelectorAll('button')].map(b=>({label:(b.getAttribute('aria-label')||b.innerText).trim(),type:b.type})),privateLeak:document.documentElement.outerHTML.includes('PRIVATE NAVIGATION')}));
        inventory.push({state,...row});check(!row.privateLeak,state+' private content leak '+url);
        const next=[];
        for(const link of row.links){
            if(link.disabled==='true'){check(link.href===null&&link.role==='link'&&!!link.title,state+' improperly inactive '+row.path);continue;}
            if(link.href===null){check(!link.visible&&!!link.boundHref,state+' unnamed/missing destination '+row.path);continue;}
            check(link.href.trim()!==''&&link.href!=='#',state+' empty destination '+row.path);
            check(!!link.label,state+' inaccessible link '+row.path+' '+link.href);
            if(link.target==='_blank')check(link.rel.split(/\s+/).includes('noopener')&&link.rel.split(/\s+/).includes('noreferrer'),state+' external opener '+link.href);
            const u=new URL(link.href,base);
            if(u.origin===new URL(base).origin){
                check(!u.pathname.startsWith('/admin')&&!u.pathname.startsWith('/profile'),state+' private destination '+u.pathname);
                if(u.hash&&u.pathname===new URL(url).pathname){check(await page.locator('[id="'+decodeURIComponent(u.hash.slice(1))+'"]').count()>0,state+' fragment '+link.href);}
                if(u.pathname!=='/login'){u.hash='';u.searchParams.sort();next.push(u.href);}
                else check((await page.request.get(u.href)).status()===200,'Login route');
            }else{
                check(['https:','mailto:','tel:'].includes(u.protocol),state+' unsafe external scheme '+link.href);
                if(u.hostname==='wa.me')check(/^\/[1-9][0-9]{6,14}$/.test(u.pathname),'WhatsApp number shape');
            }
        }
        for(const form of row.forms)check(new URL(form.action).origin===new URL(base).origin,state+' external form');
        for(const button of row.buttons)check(!!button.label,state+' unnamed button '+row.path);
        return next;
    }
    async function crawl(state){
        const queue=[base+'/'],seen=new Set();
        while(queue.length){const url=queue.shift();if(seen.has(url))continue;seen.add(url);if(seen.size>100)throw Error('Unexpected unbounded link graph');for(const next of await inspect(url,state))if(!seen.has(next))queue.push(next);}
        states.push({state,reachable:[...seen].map(u=>new URL(u).pathname+new URL(u).search)});
        return seen;
    }
    try{
        await crawl('published-cookie-unavailable');
        for(const url of ['/stories/private-navigation-story','/services/private-navigation-service','/packages/private-navigation-package','/journal/private-navigation-article','/cookie-policy'])check((await page.request.get(base+url)).status()===404,'Draft accessible '+url);
        const sitemap=await(await page.request.get(base+'/sitemap.xml')).text();check(!sitemap.includes('private-navigation'),'Private sitemap');
        await page.setViewportSize({width:390,height:1000});await page.goto(base+'/');
        await page.getByRole('button',{name:'Open main menu'}).click();check(await page.locator('#mobile-menu').evaluate(e=>e.open),'Mobile menu open');await page.keyboard.press('Escape');check(!await page.locator('#mobile-menu').evaluate(e=>e.open),'Mobile menu Escape');
        // Real Tab order now follows genuine CMS destinations; the seven demo controls were removed.
        const targets=new Set(await page.locator('a[data-home-content]').evaluateAll(es=>es.map(e=>e.href)));
        await page.evaluate(()=>{document.activeElement?.blur();window.scrollTo(0,0);});const reached=new Set();
        for(let n=0;n<120&&reached.size<targets.size;n++){
            await page.keyboard.press('Tab');const focus=await page.evaluate(()=>({kind:document.activeElement?.dataset.homeContent,href:document.activeElement?.href}));
            if(focus.kind){reached.add(focus.href);check(targets.has(focus.href),'Keyboard reaches a genuine public CMS destination');}
        }
        check(reached.size===targets.size&&targets.size>0,'Every published homepage card is reachable in Tab order');
        await page.goto(base+'/packages');await page.getByRole('link',{name:'Request quotation: Synthetic navigation package',exact:true}).click();
        check(await page.locator('#package_id option:checked').innerText()==='Synthetic navigation package','Published package preselection');
        await page.locator('#full_name').fill('Synthetic Navigation Journey');await page.locator('#email').fill('navigation@example.test');await page.locator('#phone').fill('+60123456789');await page.locator('#venue').fill('Synthetic venue');await page.locator('#event_date').fill('2027-11-30');await page.locator('#event_type').selectOption('Wedding');await page.locator('#service').selectOption('Please advise');await page.locator('#message').fill('Synthetic navigation enquiry, no live communication.');await page.locator('#privacy_consent').check();await page.getByRole('button',{name:'Send your enquiry'}).click();await page.getByRole('heading',{name:'Your enquiry has been received.'}).waitFor();fixture('journey-check');check(true,'Stored historical package snapshot');
        fixture('legal-cta');await page.goto(base+'/');check(await page.locator('main a[aria-disabled="true"]').count()===1,'Unpublished selected home policy CTA; no demo controls remain');
        await page.goto(base+'/about');check(await page.locator('a[aria-disabled="true"]').count()===1,'Unpublished shared CTA');
        fixture('publish-cookies');await crawl('policies-published');
        fixture('withdraw');await crawl('targets-withdrawn');
        for(const url of ['/stories/navigation-story','/services/navigation-service','/packages/navigation-package','/portfolio/qa-linked-collection'])check((await page.request.get(base+url)).status()===404,'Withdrawn destination public '+url);
        await page.goto(base+'/journal/navigation-article');check(!await page.getByText('Synthetic story context',{exact:true}).count(),'Withdrawn inline related label');
        fixture('clear-whatsapp');await page.goto(base+'/');check(await page.locator('a[href^="https://wa.me/"]').count()===0,'Cleared WhatsApp remains active');check(await page.locator('a[title^="WhatsApp is currently unavailable"]').count()===1,'Cleared hero WhatsApp explanation');
        // Current public pages at all requested widths in both available engines.
        for(const [engine,name] of [[browser,'Chromium'],[null,'Firefox']]){
            let runner=engine,ctx;
            if(name==='Firefox'){
                if(!process.env.FIREFOX_QA_PROFILE)throw Error('Set isolated Firefox profile with supplied CA trusted');
                ctx=await firefox.launchPersistentContext(process.env.FIREFOX_QA_PROFILE,{headless:true});
            }else ctx=await runner.newContext();
            const p=await ctx.newPage();p.on('pageerror',e=>jsErrors.push(name+': '+e.message));
            for(const width of [320,375,390,768,1024,1440,1920])for(const route of ['/','/about','/portfolio','/stories','/services','/packages','/experience','/journal','/faq','/contact']){
                await p.setViewportSize({width,height:1000});const response=await p.goto(base+route,{waitUntil:'load'});const overflow=await p.evaluate(()=>document.documentElement.scrollWidth>innerWidth);responsive.push({engine:name,width,route,status:response.status(),overflow});check(response.status()===200&&!overflow,name+' responsive '+width+' '+route);
            }
            await p.setViewportSize({width:375,height:1000});await p.goto(base+'/');await p.getByRole('button',{name:'Open main menu'}).click();check(await p.locator('#mobile-menu').evaluate(e=>e.open),name+' menu');await p.getByRole('link',{name:'Packages',exact:true}).first().click();check(new URL(p.url()).pathname==='/packages',name+' menu destination');
            await ctx.close();
        }
        fs.writeFileSync(output+'/inventory.json',JSON.stringify({states,inventory,responsive,checks,failures,jsErrors,externalValidation:'Syntax and opener protection only; no external messaging, email or ownership verification.'},null,2));
        console.log(JSON.stringify({checks,states:states.map(s=>({state:s.state,reachable:s.reachable.length})),responsive:responsive.length,failures,jsErrors},null,2));
        if(failures.length||jsErrors.length)process.exitCode=1;
    }finally{await context.close();await browser.close();}
})().catch(e=>{console.error(e);process.exitCode=1;});
