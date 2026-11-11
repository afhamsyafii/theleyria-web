// Local synthetic CMS/publication/responsive checks; no external forms or live mail.
const fs=require('fs'),path=require('path'),cp=require('child_process');
const {chromium,firefox}=require(process.env.PLAYWRIGHT_MODULE||'playwright');
const AxeBuilder=require(process.env.AXE_MODULE||'/workspace/tooling/readiness-qa/tools/node_modules/@axe-core/playwright').default;
const applyContract=require('./homepage-contract.cjs');
const contrastBaseline=JSON.parse(fs.readFileSync(path.join(__dirname,'../Fixtures/homepage-cms-accessibility-baseline.json')));
const fingerprint=n=>JSON.stringify({classes:(n.html.match(/class="([^"]*)"/)?.[1]||'').trim().split(/\s+/).sort(),checks:n.any.map(a=>({id:a.id,data:a.data}))});
(async()=>{
    const base=process.env.PUBLIC_TEST_URL,output=process.env.HOMEPAGE_CMS_REPORT_DIR;
    if(process.env.THELEYRIA_QA!=='1'||!base||new URL(base).hostname!=='127.0.0.1'||!output)throw Error('Explicit isolated loopback QA required');
    fs.mkdirSync(output,{recursive:true});
    const state=(mode,...args)=>{const result=JSON.parse(cp.execFileSync('php',['tests/Staging/seed-homepage-cms.php',mode,...args],{stdio:'pipe',encoding:'utf8'}));if(result.mode!==mode||result.synthetic_only!==true)throw Error('Incomplete synthetic fixture operation '+mode);return result;};
    const checks=[],responsive=[],accessibility=[],errors=[],failures=[],styles=[];
    const check=(ok,message)=>{checks.push({message,pass:!!ok});if(!ok)failures.push(message);};
    const chromiumBrowser=await chromium.launch({executablePath:process.env.CHROMIUM_PATH||'/usr/bin/chromium',args:['--no-sandbox']});
    try{
        for(const name of ['chromium','firefox']){
            const context=name==='chromium'?await chromiumBrowser.newContext({reducedMotion:'reduce'}):await firefox.launchPersistentContext(process.env.FIREFOX_QA_PROFILE,{headless:true,reducedMotion:'reduce'});
            try{
                const page=await context.newPage();page.on('pageerror',e=>errors.push({browser:name,error:e.message}));
                for(const mode of ['empty','one','two','full','withdrawn']){
                    state(mode);
                    for(const width of [320,375,390,768,1024,1440,1920]){
                        await page.setViewportSize({width,height:1000});
                        const response=await page.goto(base,{waitUntil:'load',timeout:60000});
                        await page.evaluate(()=>document.fonts.ready);
                        await page.evaluate(async()=>{for(let y=0;y<document.body.scrollHeight;y+=750){scrollTo({top:y,behavior:'instant'});await new Promise(r=>setTimeout(r,20));}await Promise.all([...document.querySelectorAll('main img')].filter(i=>i.getBoundingClientRect().width>0).map(async i=>{const loading=i.loading;i.loading="eager";try{await Promise.race([i.decode(),new Promise((_,reject)=>setTimeout(()=>reject(Error("Photograph decode deadline: "+i.currentSrc)),15000))]);}finally{i.loading=loading;}}));scrollTo({top:0,behavior:'instant'});});
                        await page.waitForTimeout(500); // Let the existing scroll header settle before exact DOM/screenshot capture.
                        const row=await page.evaluate(()=>({width:innerWidth,overflow:document.documentElement.scrollWidth>innerWidth,counts:Object.fromEntries(['featured-story','story','portfolio','package','testimonial'].map(k=>[k,document.querySelectorAll('[data-home-content="'+k+'"]').length])),broken:[...document.querySelectorAll('main img')].filter(i=>i.getBoundingClientRect().width>0&&(!i.complete||!i.naturalWidth)).map(i=>i.src),privateLeak:document.documentElement.outerHTML.includes('PRIVATE HOME')||document.documentElement.outerHTML.includes('PRIVATE COLLECTION'),emptyLinks:document.querySelectorAll('a[href=""]').length,fonts:[getComputedStyle(document.querySelector('h1')).fontFamily,getComputedStyle(document.body).fontFamily]}));
                        const expectedCount={empty:0,one:1,two:2,full:3,withdrawn:0}[mode],expectedStories={empty:0,one:0,two:1,full:3,withdrawn:0}[mode];
                        row.browser=name;row.state=mode;row.status=response.status();responsive.push(row);console.log(JSON.stringify({browser:name,state:mode,width,overflow:row.overflow,counts:row.counts}));
                        check(row.status===200&&!row.overflow&&!row.broken.length&&!row.privateLeak&&!row.emptyLinks,`${name}/${mode}/${width}: render privacy images reflow`);
                        check(row.counts.portfolio===expectedCount&&row.counts.package===expectedCount&&row.counts.testimonial===expectedCount&&row.counts.story===expectedStories&&row.counts['featured-story']===(expectedCount?1:0),`${name}/${mode}/${width}: exact slot capacity`);
                        check(row.fonts[0].includes('Cormorant')&&row.fonts[1].includes('Jost'),`${name}/${mode}/${width}: approved font families`);
                        if(mode==='empty'&&name==='chromium'){
                            const dom=await page.evaluate(()=>[...document.querySelectorAll('main,main *,#header,#header *')].map(el=>({tag:el.tagName.toUpperCase(),attributes:[...el.attributes].filter(a=>!['aria-controls','aria-haspopup','aria-expanded'].includes(a.name)).map(a=>[a.name.toLowerCase(),a.value]).sort(),text:[...el.childNodes].filter(n=>n.nodeType===Node.TEXT_NODE).map(n=>n.textContent.replace(/\s+/g,' ').trim()).filter(Boolean)})));
                            const original=JSON.parse(fs.readFileSync(path.join(__dirname,'../Fixtures/homepage-approved.json')));
                            // Approved fixture excludes Alpine/AOS runtime-only class tokens.
                            for(const n of dom)for(const a of n.attributes)if(a[0]==='class')a[1]=a[1].split(/\s+/).filter(c=>!['aos-init','aos-animate'].includes(c)&&!(n.tag==='BUTTON'&&Object.fromEntries(n.attributes).commandfor==='mobile-menu'&&c==='text-white')&&!(Object.fromEntries(n.attributes).id==='header'&&c==='border-transparent')).join(' ');
                            const expectedDom=applyContract(original);
                            dom.forEach((n,index)=>{
                                n.attributes=n.attributes.filter(([key,value])=>key!=='class'||value.trim()!==''||Object.fromEntries(expectedDom[index].attributes).class!==undefined).map(([key,value])=>[key,['href','src'].includes(key)?value.replace(/^https?:\/\/(?:localhost|127\.0\.0\.1)(?::\d+)?/,''):value]);
                            });
                            const normalized=JSON.stringify(applyContract.normalizeRuntime(dom)),expected=JSON.stringify(applyContract.normalizeRuntime(expectedDom));
                            if(normalized!==expected)fs.writeFileSync(output+'/dom-mismatch-'+width+'.json',JSON.stringify({dom,expected:applyContract(original)},null,2));
                            check(normalized===expected,'Exact empty-state original DOM contract '+width);
                        }
                        if(name==='chromium'&&['empty','full'].includes(mode)&&[375,768,1440].includes(width)){
                            await page.addStyleTag({content:'*,*::before,*::after{animation:none!important;transition:none!important;caret-color:transparent!important}[data-aos]{opacity:1!important;transform:none!important}'});
                            await page.locator('main').screenshot({path:output+'/'+mode+'-main-'+width+'.png',animations:'disabled'});
                            await page.locator('#header').screenshot({path:output+'/'+mode+'-header-'+width+'.png',animations:'disabled'});
                            const geometry=await page.evaluate(()=>[...document.querySelectorAll('main,main *,#header,#header *')].map(e=>{const r=e.getBoundingClientRect();return{tag:e.tagName,x:r.x,y:r.y,w:r.width,h:r.height};}));
                            fs.writeFileSync(output+'/'+mode+'-geometry-'+width+'.json',JSON.stringify(geometry));
                        }
                        if(mode==='full'&&name==='chromium'&&[375,1440].includes(width)){
                            const axe=await new AxeBuilder({page}).withTags(['wcag2a','wcag2aa','wcag21aa','wcag22aa']).analyze();
                            const baseline=contrastBaseline.results.find(r=>r.width===width);
                            const known=new Set(baseline.violations.flatMap(v=>v.nodes.map(n=>JSON.stringify({classes:(n.html.match(/class="([^"]*)"/)?.[1]||'').trim().split(/\s+/).sort(),checks:n.checks}))));
                            const introduced=axe.violations.flatMap(v=>v.nodes.filter(n=>v.id!=='color-contrast'||!known.has(fingerprint(n))).map(n=>({id:v.id,target:n.target})));
                            accessibility.push({width,newFindings:introduced,violations:axe.violations.map(v=>({id:v.id,impact:v.impact,nodes:v.nodes.map(n=>({target:n.target,summary:n.failureSummary}))})),incomplete:axe.incomplete.map(v=>v.id)});
                            check(!introduced.length,'No accessibility regressions against unmodified merged-homepage scan '+width);
                        }
                        if(mode==='full'&&width===1440){
                            const links=await page.locator('a[data-home-content]').evaluateAll(es=>es.map(e=>e.href));
                            check(new Set(links).size===links.length,'No repeated published destination '+name);
                            for(const url of links){const r=await context.request.get(url);check(r.status()===200,'Published homepage destination '+name+' '+new URL(url).pathname);}
                            const pictures=await page.locator('[data-home-content] img').evaluateAll(es=>es.map(e=>({src:e.src,srcset:e.srcset,loading:e.loading,decoding:e.decoding,ratio:getComputedStyle(e).aspectRatio,fit:getComputedStyle(e).objectFit,position:getComputedStyle(e).objectPosition})));
                            styles.push({browser:name,pictures});
                            check(pictures.every(i=>new URL(i.src).pathname.startsWith('/photographs/')&&i.srcset&&i.loading==='lazy'&&i.decoding==='async'&&i.fit==='cover'),'CMS derivative markup and crop '+name);
                            const link=page.locator('[data-home-content="story"]').first();await link.focus();
                            check(await link.evaluate(e=>e===document.activeElement),'Keyboard dynamic link focus '+name);await page.keyboard.press('Enter');await page.waitForURL('**/stories/home-story-1');
                        }
                    }
                }
                await page.setViewportSize({width:390,height:1000});await page.goto(base);await page.getByRole('button',{name:'Open main menu'}).click();check(await page.locator('#mobile-menu').evaluate(e=>e.open),'Mobile menu '+name);await page.keyboard.press('Escape');check(!await page.locator('#mobile-menu').evaluate(e=>e.open),'Mobile menu Escape '+name);
            }finally{await context.close();}
        }
        state('hidden-price');
        const context=await chromiumBrowser.newContext({viewport:{width:390,height:1000}}),page=await context.newPage();
        await page.goto(base);const html=await page.content();check(!html.includes('1,288.25')&&!html.includes('1288.25')&&!html.includes('8765.43'),'Hidden and quotation amounts absent from HTML');
        state('full');const priorCount=state('journey-count').count;await page.goto(base);await page.locator('[data-home-content="package"]').first().click();await page.getByRole('link',{name:'Request quotation',exact:true}).click();
        check(await page.locator('#package_id').inputValue()==='1','Homepage → package detail → Contact selection');
        await page.locator('#full_name').fill('Synthetic Homepage CMS Journey');await page.locator('#email').fill('homepage-cms@example.test');await page.locator('#phone').fill('+60123456789');await page.locator('#event_date').fill('2027-12-18');await page.locator('#venue').fill('Synthetic local venue');await page.locator('#event_type').selectOption({label:'Wedding'});await page.locator('#message').fill('Synthetic isolated CMS enquiry. Never send live email.');await page.locator('#privacy_consent').check();await page.getByRole('button',{name:'Send your enquiry'}).click();await page.waitForLoadState('load');check(await page.getByRole('status').count()>0,'Synthetic enquiry success with normal CSRF');state('journey-check',String(priorCount));check(true,'Exactly one newly submitted enquiry and trusted snapshot verified');
        const photo=await context.request.get(base+'/photographs/7/large');check(photo.status()===200,'Shared supporting photo public before withdrawal');state('withdrawn');await page.goto(base);check(await page.locator('[data-home-content]').count()===0,'Next-request all groups withdrawn');check((await context.request.get(base+'/photographs/7/large')).status()===404,'Owner-only media revoked');check((await context.request.get(base+'/photographs/7/master')).status()===404,'Master inaccessible');await context.close();
        state('full');
        const nojs=await chromiumBrowser.newContext({javaScriptEnabled:false,viewport:{width:375,height:1000}}),p=await nojs.newPage();await p.goto(base);check(await p.locator('[data-home-content="story"]').count()===3,'CMS rendering without JavaScript');await p.locator('[data-home-content="package"]').first().click();check(new URL(p.url()).pathname==='/packages/home-package-0','CMS package navigation without JavaScript');await nojs.close();
    }finally{await chromiumBrowser.close();fs.writeFileSync(output+'/results.json',JSON.stringify({method:'Synthetic local records; Chromium/Firefox; seven widths; five content states; external communications disabled. No physical devices/field CWV/full WCAG claim.',responsive,accessibility,styles,checks,errors,failures},null,2));}
    console.log(JSON.stringify({responsive:responsive.length,checks:checks.length,accessibility,errors,failures},null,2));
    if(failures.length||errors.length)process.exitCode=1;
})().catch(e=>{console.error(e);process.exitCode=1;});
