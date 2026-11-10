// Normal local middleware smoke: never submit to production/customer infrastructure.
const {request}=require(process.env.PLAYWRIGHT_MODULE||'playwright');
(async()=>{
    const base=process.env.NAVIGATION_CSRF_URL;
    if(process.env.THELEYRIA_QA!=='1'||!base||new URL(base).hostname!=='127.0.0.1')throw Error('Explicit loopback QA required');
    const client=await request.newContext({baseURL:base});
    try{
        const html=await(await client.get('/contact')).text();
        const token=html.match(/name="_token"\s+value="([^"]+)"/)?.[1];
        if(!token)throw Error('Form token missing');
        const noToken=await client.post('/contact',{form:{},maxRedirects:0});
        const badToken=await client.post('/contact',{form:{_token:'incorrect'},maxRedirects:0});
        const valid=await client.post('/contact',{form:{_token:token,full_name:'Synthetic CSRF navigation',email:'csrf-navigation@example.test',phone:'+60123456789',venue:'Synthetic local venue',event_date:'2027-11-30',event_type:'Wedding',service:'Please advise',message:'Synthetic normal-middleware enquiry; no live email.',privacy_consent:'1'},maxRedirects:0});
        const success=await client.get('/contact');
        const result={missingToken:noToken.status(),invalidToken:badToken.status(),validSubmission:valid.status(),successFeedback:(await success.text()).includes('Your enquiry has been received.')};
        console.log(JSON.stringify(result,null,2));
        if(result.missingToken!==419||result.invalidToken!==419||result.validSubmission!==302||!result.successFeedback)process.exitCode=1;
    }finally{await client.dispose();}
})().catch(e=>{console.error(e);process.exitCode=1;});
