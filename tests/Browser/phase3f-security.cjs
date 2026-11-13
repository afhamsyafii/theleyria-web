// Real TLS/cookies/CSRF, MySQL and native reset broker. Never print tokens or capture reset pages.
const fs=require('fs'),cp=require('child_process'),path=require('path');
const {request,firefox}=require(process.env.PLAYWRIGHT_MODULE||'playwright');
(async()=>{
 if(process.env.PHASE3F_QA!=='1'||process.env.COMMUNICATION_LIVE_DELIVERY!=='false'||!/^theleyria_audit_[a-f0-9]{12}$/.test(process.env.DB_DATABASE||''))throw Error('Explicit disposable staging required');
 const base='https://127.0.0.1:8446',root=process.env.PHASE3F_ROOT,checks=[],driver=process.env.SESSION_DRIVER;
 let phase='start';const contexts=[];const secrets=[];
 const check=(ok,name)=>{phase=name;checks.push({name,passed:!!ok});if(!ok)throw Error('Check failed');};
 const run=(args,extra={})=>cp.spawnSync('php',args,{encoding:'utf8',env:{...process.env,...extra}});
 const fixture=(mode,...args)=>{const p=run(['tests/Staging/phase3f-staff.php',mode,...args],{APP_ENV:'local'});const r=JSON.parse(p.stdout);check(p.status===0&&r.synthetic_only,'Guarded fixture '+mode);return r;};
 const email=name=>name+(['security-owner','security-backup'].includes(name)?'-'+driver:'')+'@example.test';
 const status=name=>fixture('status',name).account;
 const token=html=>{const t=html.match(/name="_token"\s+value="([^"]+)"/);check(!!t,'Native CSRF token available');return t[1];};
 async function client(cookies=[]){const c=await request.newContext({baseURL:base,storageState:{cookies,origins:[]}});contexts.push(c);return c;}
 async function login(c,name,password=process.env.QA_PASSWORD,remember=false){const get=await c.get('/login');const r=await c.post('/login',{form:{_token:token(await get.text()),email:email(name),password,remember:remember?'on':''}});return new URL(r.url()).pathname==='/admin';}
 async function edit(owner,name,changes={}){const u=status(name),r=await owner.get('/admin/users/'+u.id+'/edit');return owner.post('/admin/users/'+u.id,{form:{_method:'put',_token:token(await r.text()),name:'Synthetic '+name,email:email(name),role:u.admin_role||'none',is_active:u.is_active?'1':'0',version:String(u.staff_version),current_password:process.env.QA_PASSWORD,reviewed:'1',...changes}});}
 function issue(file,name='setup',extra={}){return run(['artisan','staff:setup-link',name+'@example.test','--output='+file],{APP_URL:base,APP_ENV:'production',...extra});}
 const parseLink=file=>{const url=new URL(fs.readFileSync(file,'utf8').trim());secrets.push(url.href,url.pathname.split('/').at(-1));return url;};
 async function reset(c,url,password){const r=await c.get(url.href);return c.post('/reset-password',{form:{_token:token(await r.text()),email:url.searchParams.get('email'),token:url.pathname.split('/').at(-1),password,password_confirmation:password}});}
 try{
  for(const name of['first','second','expired','invalid'])fs.rmSync(path.join(root,'handoff',name+'-'+driver),{force:true});fs.rmSync(path.join(root,'unsafe-'+driver),{force:true,recursive:true});fixture('seed');const owner=await client(),target=await client();check((await owner.get('/login')).headers()['strict-transport-security']==='max-age=31536000','Production HTTPS HSTS applied');check((await owner.post('/login',{form:{email:email('security-owner'),password:process.env.QA_PASSWORD}})).status()===419,'Missing CSRF rejected');check((await owner.post('/login',{form:{_token:'invalid',email:email('security-owner'),password:process.env.QA_PASSWORD}})).status()===419,'Invalid CSRF rejected');check(await login(owner,'security-owner'),'Owner native login');check(await login(target,'session',process.env.QA_PASSWORD,true),'Target native remember login');
  const storage=await target.storageState(),remember=storage.cookies.filter(c=>c.name.startsWith('remember_')),session=storage.cookies.find(c=>c.name===process.env.SESSION_COOKIE);
  check(session?.secure&&session.httpOnly&&session.sameSite==='Lax','Secure HttpOnly SameSite session cookie');check(remember.length===1,'Native remember cookie exists');
  const sessionEvidence=fixture('status','session');check(driver==='database'?sessionEvidence.database_sessions>0:sessionEvidence.file_sessions>0,'Actual '+driver+' session persisted');
  const recalled=await client(remember);check(new URL((await recalled.get('/admin')).url()).pathname==='/admin','Native remember recovery before revocation');
  const u=status('session');await edit(owner,'session',{role:'admin',current_password:'wrong'});check(status('session').staff_version===u.staff_version,'Wrong operator password cannot change role');
  await edit(owner,'session',{role:'admin'});check(status('session').admin_role==='admin','Role updated through protected HTTP form');
  check(new URL((await target.get('/admin')).url()).pathname==='/login','Role update revokes existing session');
  const stale=await client(remember);check(new URL((await stale.get('/admin')).url()).pathname==='/login','Old remember cookie rejected after role update');
  check(await login(target,'session'),'New role can freshly authenticate');await edit(owner,'session',{is_active:'0'});check(new URL((await target.get('/admin')).url()).pathname==='/login','Deactivation revokes session');check(!await login(target,'session'),'Inactive native login rejected');
  await edit(owner,'session',{is_active:'1'});check(await login(target,'session'),'Reactivation requires fresh login');check((await target.get('/admin/users',{headers:{Accept:'application/json'}})).status()===403,'Admin cannot manage staff');
  const pub=await client();check(await login(pub,'public-isolation')===false,'Ordinary account has no admin redirect');check((await pub.get('/admin/users/99999',{headers:{Accept:'application/json'}})).status()===403,'Ordinary cross-ID JSON denied');
  const own=status('security-owner');await edit(owner,'security-owner',{role:'editor'});check(status('security-owner').staff_version===own.staff_version,'Self lockout blocked');
  const feedback=await client(),feedbackForm=await feedback.get('/forgot-password'),feedbackToken=token(await feedbackForm.text());const invalidPayload={_token:feedbackToken,token:'x'.repeat(64),password:'Synthetic-Valid-Password123!',password_confirmation:'Synthetic-Valid-Password123!'};const knownFeedback=await (await feedback.post('/reset-password',{form:{...invalidPayload,email:'session@example.test'}})).text(),unknownFeedback=await (await feedback.post('/reset-password',{form:{...invalidPayload,email:'unknown-reset-submission@example.test'}})).text();check(knownFeedback.includes('This password reset token is invalid.')&&unknownFeedback.includes('This password reset token is invalid.')&&!unknownFeedback.includes('find a user'),'Invalid reset feedback does not reveal account existence');
  const dir=path.join(root,'handoff');fs.mkdirSync(dir,{recursive:true,mode:0o700});const one=path.join(dir,'first-'+driver),two=path.join(dir,'second-'+driver),expired=path.join(dir,'expired-'+driver);
  check(issue(one).status===0,'Private setup file issued without email');check((fs.statSync(one).mode&0o777)===0o600,'Setup file owner-only');check(issue(one).status!==0,'Setup overwrite refused');
  check(issue(two).status===0,'Replacement setup token issued');const first=parseLink(one),second=parseLink(two),guest=await client();
  const form=await guest.get(second.href);check(form.headers()['referrer-policy']==='no-referrer'&&form.headers()['cache-control'].includes('no-store')&&form.headers()['x-robots-tag'].includes('noindex'),'Reset page private headers');
  const old=await reset(guest,first,'Synthetic-New-Password123!');check(new URL(old.url()).pathname!=='/login'&&status('setup').password_setup_required,'Previous token invalidated');
  const valid=await reset(guest,second,'Synthetic-New-Password123!');check(new URL(valid.url()).pathname==='/login'&&!status('setup').password_setup_required,'Native one-time setup succeeds');
  check(new URL((await reset(guest,second,'Synthetic-New-Password123!')).url()).pathname!=='/login','Used token cannot reset again');
  check(await login(guest,'setup','Synthetic-New-Password123!'),'Recipient chosen password authenticates');
  check(issue(expired).status===0,'Ready account recovery file issued');const exp=parseLink(expired);fixture('expire');const expClient=await client();check(new URL((await reset(expClient,exp,'Expired-Password123!')).url()).pathname!=='/login','Expired token rejected');
  const invalid=path.join(dir,'invalid-'+driver);check(issue(invalid,'inactive').status!==0&&!fs.existsSync(invalid),'Inactive setup issuance refused');
  const publicPath=path.join(process.cwd(),'public','phase3f-'+driver);fs.mkdirSync(publicPath,{mode:0o700});try{check(issue(path.join(publicPath,'never-written')).status!==0&&!fs.existsSync(path.join(publicPath,'never-written')),'Public-root setup file refused');}finally{fs.rmdirSync(publicPath);}
  const openDir=path.join(root,'unsafe-'+driver);fs.mkdirSync(openDir,{mode:0o755});fs.chmodSync(openDir,0o755);check(issue(path.join(openDir,'never-written')).status!==0,'Broad directory permissions refused');
  const audit=JSON.stringify(fixture('audit').audit);check(![...secrets,process.env.QA_PASSWORD,'Synthetic-New-Password123!'].some(s=>audit.includes(s)),'Audit contains no passwords or setup URLs/tokens');
  const logoutPage=await owner.get('/admin');await owner.post('/logout',{form:{_token:token(await logoutPage.text())}});check(new URL((await owner.get('/admin')).url()).pathname==='/login','Native logout invalidates owner session');
  // Profile imports only local test TLS and the supplied proxy CA; TLS validation stays on.
  if(driver==='file'){
   const profile=process.env.FIREFOX_QA_PROFILE;const browser=await firefox.launchPersistentContext(profile,{headless:true});try{const page=await browser.newPage();let leaked=false;page.on('request',r=>{if((r.headers().referer||'').includes('/reset-password/'))leaked=true;});await page.goto(exp.href,{waitUntil:'load'});check(!leaked,'Browser does not forward reset token in referrers');}finally{await browser.close();}
  }
  fs.writeFileSync(path.join(process.env.PHASE3F_REPORT_DIR,'security-'+driver+'.json'),JSON.stringify({driver,https:true,csrf:'native production middleware',passed:true,checks},null,2));console.log(JSON.stringify({driver,passed:true,checks:checks.length}));
 }catch(error){let safeError=String(error.message||error).replace(/https?:\/\/[^\s"']+/g,'[url omitted]');for(const value of[...secrets,process.env.QA_PASSWORD,process.env.APP_KEY,'Synthetic-New-Password123!'])if(value)safeError=safeError.split(value).join('[redacted]');console.error(safeError);fs.writeFileSync(path.join(process.env.PHASE3F_REPORT_DIR,'security-'+driver+'.json'),JSON.stringify({driver,passed:false,failedPhase:phase,checks},null,2));console.error('Security staging failed at '+phase);process.exitCode=1;}finally{for(const c of contexts)await c.dispose();}
})().catch(()=>{console.error('Private security staging setup failed; inspect configuration without printing secrets');process.exitCode=1;});
