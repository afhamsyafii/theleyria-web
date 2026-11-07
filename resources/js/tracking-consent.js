export function registerTrackingConsent(Alpine) {
 Alpine.data('trackingConsent', config => ({
  open:false,loaded:false,key:'theleyria-consent:'+config.signature,
  init(){let decision=null;try{decision=localStorage.getItem(this.key);}catch{}this.open=decision===null;if(decision==='allow')this.load();},
  choose(allow){try{localStorage.setItem(this.key,allow?'allow':'deny');}catch{if(allow){this.open=true;return;}}this.open=false;if(allow)this.load();else if(this.loaded){if(config.ga4_id)window['ga-disable-'+config.ga4_id]=true;window.gtag?.('consent','update',{analytics_storage:'denied',ad_storage:'denied',ad_user_data:'denied',ad_personalization:'denied'});this.clearCookies();location.reload();}},
  clearCookies(){for(const item of document.cookie.split(';')){const name=item.split('=')[0].trim();if(!/^(_ga(?:_|$)|_gid$|_gat|_gac_|_gcl_)/.test(name))continue;document.cookie=name+'=; Max-Age=0; Path=/; SameSite=Lax';const parts=location.hostname.split('.');for(let i=0;i<parts.length-1;i++)document.cookie=name+'=; Max-Age=0; Path=/; Domain=.'+parts.slice(i).join('.')+'; SameSite=Lax';}},
  load(){if(this.loaded)return;this.loaded=true;window.dataLayer=window.dataLayer||[];window.gtag=window.gtag||function(){window.dataLayer.push(arguments);};window.gtag('consent','default',{analytics_storage:'denied',ad_storage:'denied',ad_user_data:'denied',ad_personalization:'denied'});window.gtag('consent','update',{analytics_storage:'granted',ad_storage:'denied',ad_user_data:'denied',ad_personalization:'denied'});
   if(/^G-[A-Z0-9]{4,20}$/.test(config.ga4_id||'')){const script=document.createElement('script');script.async=true;script.src='https://www.googletagmanager.com/gtag/js?id='+encodeURIComponent(config.ga4_id);document.head.append(script);window.gtag('js',new Date());window.gtag('config',config.ga4_id,{anonymize_ip:true,allow_google_signals:false,allow_ad_personalization_signals:false});}
   if(/^GTM-[A-Z0-9]{4,20}$/.test(config.gtm_id||'')){window.dataLayer.push({'gtm.start':Date.now(),event:'gtm.js'});const script=document.createElement('script');script.async=true;script.src='https://www.googletagmanager.com/gtm.js?id='+encodeURIComponent(config.gtm_id);document.head.append(script);}
  },
 }));
}
