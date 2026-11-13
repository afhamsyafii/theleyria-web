// New observations only: never updates an approved homepage fixture/baseline.
const fs=require('fs'),path=require('path');
const {chromium}=require(process.env.PLAYWRIGHT_MODULE||'playwright');
const AxeBuilder=require(process.env.AXE_MODULE||'@axe-core/playwright').default;
const mode=process.argv[2], dir=process.env.PHASE3G_REPORT_DIR;
if(!['before','after'].includes(mode)||!dir||process.env.PHASE3F_QA!=='1'||!/^http:\/\/127\.0\.0\.1:8016$/.test(process.env.PUBLIC_TEST_URL||''))throw Error('Explicit guarded loopback configuration required');
const selectors=['body:not(.public-page):not(.studio-admin) main > section.bg-sand > div > div[data-aos] > p.text-gray-500','body:not(.public-page):not(.studio-admin) main > section.bg-\\[\\#1f1f1f\\] .text-white\\/45'];
(async()=>{fs.mkdirSync(dir,{recursive:true});const b=await chromium.launch({executablePath:process.env.CHROMIUM_PATH||'/usr/bin/chromium',args:['--no-sandbox']});const observations=[];
try{const c=await b.newContext({reducedMotion:'reduce'}),p=await c.newPage();
for(const page of ['home','about'])for(const width of [375,768,1440]){
await p.setViewportSize({width,height:1000});await p.goto(process.env.PUBLIC_TEST_URL+(page==='home'?'/':'/about'),{waitUntil:'load'});await p.evaluate(()=>document.fonts.ready);
await p.addStyleTag({content:'*,*::before,*::after{animation:none!important;transition:none!important;caret-color:transparent!important}[data-aos]{opacity:1!important;transform:none!important}'});
await p.evaluate(async()=>{for(const i of document.images){i.loading='eager';await i.decode();}scrollTo({top:0,behavior:'instant'});});await p.waitForTimeout(300);
const state=await p.evaluate(selectors=>{const main=document.querySelector('main').getBoundingClientRect();return {dom:[...document.querySelectorAll('main,main *,#header,#header *')].map(e=>({tag:e.tagName,attrs:[...e.attributes].map(a=>[a.name,a.value]).sort(),text:[...e.childNodes].filter(n=>n.nodeType===3).map(n=>n.textContent.replace(/\s+/g,' ').trim()).filter(Boolean)})),geometry:[...document.querySelectorAll('main *,#header *')].map(e=>{const r=e.getBoundingClientRect();return [r.x,r.y,r.width,r.height].map(n=>Math.round(n*100)/100);}),allowedText:selectors.flatMap(s=>[...document.querySelectorAll(s)]).map(e=>{const r=document.createRange();r.selectNodeContents(e);return{color:getComputedStyle(e).color,rects:[...r.getClientRects()].map(r=>({x:r.x-main.x,y:r.y-main.y,width:r.width,height:r.height}))};}),overflow:document.documentElement.scrollWidth>innerWidth};},selectors);
const name=page+'-'+width;for(const [region,selector]of [['main','main'],['header','#header']])await p.locator(selector).screenshot({path:path.join(dir,mode+'-'+name+'-'+region+'.png'),animations:'disabled'});
let violations=[];if(page==='home'){const a=await new AxeBuilder({page:p}).withTags(['wcag2a','wcag2aa','wcag21aa','wcag22aa']).analyze();violations=a.violations.map(v=>({id:v.id,impact:v.impact,nodes:v.nodes.length}));if(mode==='after'&&a.violations.some(v=>v.id==='color-contrast'))throw Error('Homepage contrast remains at '+width);}
if(mode==='before'){const dest=path.join(dir,'before-'+name+'.json');if(fs.existsSync(dest))throw Error('Refusing to overwrite reference');fs.writeFileSync(dest,JSON.stringify(state));}
else{const before=JSON.parse(fs.readFileSync(path.join(dir,'before-'+name+'.json')));for(const k of ['dom','geometry'])if(JSON.stringify(before[k])!==JSON.stringify(state[k]))throw Error('Unexpected '+k+' change '+name);if(state.overflow)throw Error('Horizontal overflow '+name);}
observations.push({page,width,mode,violations,allowedText:state.allowedText});}
fs.writeFileSync(path.join(dir,mode+'-results.json'),JSON.stringify(observations,null,2));console.log(JSON.stringify({passed:true,observations:observations.length,homepageContrastNodes:observations.filter(x=>x.page==='home').map(x=>({width:x.width,nodes:x.violations.filter(v=>v.id==='color-contrast').reduce((n,v)=>n+v.nodes,0)}))}));
}finally{await b.close();}})().catch(e=>{console.error(e);process.exitCode=1;});
