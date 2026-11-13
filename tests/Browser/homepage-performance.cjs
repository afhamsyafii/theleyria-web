// Repeatable local browser lab. Raw waterfalls/screenshots stay outside Git; never field CWV.
const fs = require('fs');
const {chromium} = require(process.env.PLAYWRIGHT_MODULE || 'playwright');

(async () => {
    const base = process.env.PUBLIC_TEST_URL;
    const output = process.env.HOMEPAGE_REPORT_DIR;
    if (!base || !output) throw Error('Set PUBLIC_TEST_URL and HOMEPAGE_REPORT_DIR');
    const sampleCount=Number(process.env.HOMEPAGE_SAMPLES||3);
    if(!Number.isInteger(sampleCount)||sampleCount<1)throw Error('Positive integer HOMEPAGE_SAMPLES required');
    if(![1,2,3].includes(Number(process.env.HOMEPAGE_DPR||1))||!Number.isInteger(Number(process.env.HOMEPAGE_HEIGHT||1000))||Number(process.env.HOMEPAGE_HEIGHT||1000)<400||Number(process.env.HOMEPAGE_HEIGHT||1000)>1200)throw Error('Invalid optional device profile');
    const widths=process.env.HOMEPAGE_WIDTHS?process.env.HOMEPAGE_WIDTHS.split(',').map(Number):[1440,768,390,375,320];
    if(!widths.length||widths.some(w=>!Number.isInteger(w)||w<320||w>1920))throw Error('Invalid HOMEPAGE_WIDTHS');
    fs.mkdirSync(output, {recursive: true});
    const browser = await chromium.launch({executablePath: process.env.CHROMIUM_PATH || '/usr/bin/chromium', args: ['--no-sandbox']});
    const results = [];
    try {
        for (const width of widths) {
            for (let sample = 1; sample <= sampleCount; sample++) {
                const context = await browser.newContext({viewport: {width, height: width < 768 ? Number(process.env.HOMEPAGE_HEIGHT || 1000) : 1000}, deviceScaleFactor: width < 768 ? Number(process.env.HOMEPAGE_DPR || 1) : 1, isMobile: width < 768 && process.env.HOMEPAGE_MOBILE_EMULATION === 'true', hasTouch: width < 768 && process.env.HOMEPAGE_MOBILE_EMULATION === 'true', reducedMotion: 'reduce', serviceWorkers: 'block'});
                const page = await context.newPage();
                const cdp = await context.newCDPSession(page);
                await cdp.send('Network.enable');
                await cdp.send('Network.setCacheDisabled', {cacheDisabled: false});
                await page.addInitScript(() => {
                    window.__homepageLab = {lcp: null, lcpElement: null, cls: 0, shifts: []};
                    new PerformanceObserver(list => {
                        for (const e of list.getEntries()) {
                            window.__homepageLab.lcp = e.startTime;
                            window.__homepageLab.lcpElement = {tag: e.element?.tagName, class: e.element?.className, src: e.element?.currentSrc, url: e.url};
                        }
                    }).observe({type: 'largest-contentful-paint', buffered: true});
                    new PerformanceObserver(list => {
                        for (const e of list.getEntries()) if (!e.hadRecentInput) {
                            window.__homepageLab.cls += e.value;
                            window.__homepageLab.shifts.push({time:e.startTime,value:e.value,sources:e.sources.map(s=>({tag:s.node?.tagName,class:s.node?.className,text:s.node?.textContent?.slice(0,120),previous:s.previousRect.toJSON(),current:s.currentRect.toJSON()}))});
                        }
                    }).observe({type: 'layout-shift', buffered: true});
                });
                for (const cache of ['cold', 'warm']) {
                    if (cache === 'warm') {
                        // Prime fully without shaping, even when the preceding cold load timed out.
                        await cdp.send('Network.emulateNetworkConditions', {offline: false, latency: 0, downloadThroughput: -1, uploadThroughput: -1});
                        await cdp.send('Emulation.setCPUThrottlingRate', {rate: 1});
                        await page.goto(base, {waitUntil: 'load', timeout: 60000});
                        await page.waitForTimeout(500);
                    }
                    const mobile = width !== 1440;
                    await cdp.send('Emulation.setCPUThrottlingRate', {rate: mobile ? 4 : 1});
                    await cdp.send('Network.emulateNetworkConditions', {offline: false, latency: mobile ? 150 : 0, downloadThroughput: mobile ? 200000 : -1, uploadThroughput: mobile ? 93750 : -1});
                    const resources = new Map();
                    const errors = [];
                    const start = e => resources.set(e.requestId, {url: e.request.url, type: e.type, start: e.timestamp, priority: e.request.initialPriority, bytes: 0, receivedBytes: 0});
                    const response = e => {
                        const r = resources.get(e.requestId);
                        if (r) Object.assign(r, {type: e.type, status: e.response.status, mime: e.response.mimeType, cached: !!(e.response.fromDiskCache || e.response.fromPrefetchCache), protocol: e.response.protocol, response: e.timestamp});
                    };
                    const data = e => {const r = resources.get(e.requestId); if (r) r.receivedBytes += e.encodedDataLength;};
                    const done = e => {const r = resources.get(e.requestId); if (r) Object.assign(r, {bytes: e.encodedDataLength, end: e.timestamp, finished: true});};
                    const failed = e => {const r = resources.get(e.requestId); if (r) Object.assign(r, {failed: e.errorText, cancelled: e.canceled, end: e.timestamp});};
                    const error = e => errors.push(e.message);
                    const consoleError = message => {if(message.type()==='error')errors.push('console: '+message.text());};
                    cdp.on('Network.requestWillBeSent', start); cdp.on('Network.responseReceived', response); cdp.on('Network.dataReceived', data); cdp.on('Network.loadingFinished', done); cdp.on('Network.loadingFailed', failed); page.on('pageerror', error);
                    page.on('console',consoleError);
                    let complete = true, timeout = null;
                    try {await page.goto(base, {waitUntil: 'load', timeout: 25000});} catch (e) {complete = false; timeout = e.message.split('\n')[0];}
                    await page.waitForTimeout(1500);
                    if (process.env.HOMEPAGE_SCROLL === '1') {
                        await page.evaluate(async () => {
                            for(let y=0;y<document.body.scrollHeight;y+=600){scrollTo({top:y,behavior:'instant'});await new Promise(r=>setTimeout(r,100));}
                            await Promise.all([...document.querySelectorAll('main img')].filter(i=>i.getBoundingClientRect().width>0).map(i=>Promise.race([i.decode().catch(()=>{}),new Promise(r=>setTimeout(r,15000))])));
                            scrollTo({top:0,behavior:'instant'});
                        });
                        await page.waitForTimeout(1500);
                    }
                    const metrics = await page.evaluate(() => {
                        const n = performance.getEntriesByType('navigation')[0];
                        return {
                            lcpMs: window.__homepageLab.lcp, lcpElement: window.__homepageLab.lcpElement, cls: window.__homepageLab.cls, shifts: window.__homepageLab.shifts,
                            fcpMs: performance.getEntriesByName('first-contentful-paint')[0]?.startTime ?? null,
                            ttfbMs: n.responseStart - n.requestStart, loadMs: n.loadEventEnd || null,
                            overflow: document.documentElement.scrollWidth > innerWidth,
                            images: [...document.querySelectorAll('main img')].map((i, index) => {
                                const r = i.getBoundingClientRect();
                                return {index, src: i.src, currentSrc: i.currentSrc, naturalWidth: i.naturalWidth, naturalHeight: i.naturalHeight, renderedWidth: r.width, renderedHeight: r.height, top: r.top, visibleAboveFold: r.top < innerHeight && r.bottom > 0 && r.width > 0, display: getComputedStyle(i).display, objectFit: getComputedStyle(i).objectFit, objectPosition: getComputedStyle(i).objectPosition, loading: i.loading, priority: i.fetchPriority, sizes: i.sizes, srcset: i.srcset, complete: i.complete}
                            }),
                            external: [...document.querySelectorAll('link[href],script[src]')].map(e => ({tag: e.tagName, rel: e.rel, url: e.href || e.src})).filter(e => e.url && new URL(e.url).origin !== location.origin)
                        };
                    });
                    const waterfall = [...resources.values()];
                    const images = waterfall.filter(r => r.type === 'Image');
                    const observed = list => list.reduce((n,r)=>n+(r.finished?r.bytes:r.receivedBytes),0);
                    const row = {width, sample, cache, complete, timeout, scope:process.env.HOMEPAGE_SCROLL==='1'?'full-scroll':'initial-load', ...metrics, totalBytes: waterfall.reduce((n,r) => n+r.bytes, 0), observedBytesIncludingPartial:observed(waterfall), imageBytes: images.reduce((n,r) => n+r.bytes, 0), imageObservedBytesIncludingPartial:observed(images), imageRequests: images.length, failedRequests: waterfall.filter(r => r.failed || r.status >= 400), consoleErrors: errors, waterfall};
                    results.push(row);
                    fs.writeFileSync(output+'/samples.json', JSON.stringify({method: sampleCount+' independent browser context(s) per viewport, each cold followed by a fully primed warm-cache navigation; 1440px unshaped, others 4x CPU/200000 bytes per second/150ms; desktop DPR1/1000px; mobile DPR'+(process.env.HOMEPAGE_DPR||'1')+'/'+(process.env.HOMEPAGE_HEIGHT||'1000')+'px, mobile emulation '+(process.env.HOMEPAGE_MOBILE_EMULATION==='true')+'; 25s load deadline +1.5s; totalBytes counts completed requests, observedBytesIncludingPartial includes received pending payloads; '+(process.env.HOMEPAGE_SCROLL==='1'?'full-scroll transfer, not initial-load LCP':'initial-load')+'; lab only', results}, null, 2));
                    console.log(JSON.stringify({width, sample, cache, complete, totalBytes: row.totalBytes, imageBytes: row.imageBytes, lcpMs: row.lcpMs, cls: row.cls}));
                    cdp.off('Network.requestWillBeSent', start); cdp.off('Network.responseReceived', response); cdp.off('Network.dataReceived', data); cdp.off('Network.loadingFinished', done); cdp.off('Network.loadingFailed', failed); page.off('pageerror', error);
                    page.off('console',consoleError);
                }
                await context.close();
            }
        }
    } finally {await browser.close();}
})().catch(e => {console.error(e); process.exitCode = 1;});
