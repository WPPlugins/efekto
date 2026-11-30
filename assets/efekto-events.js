/* Efekto: automatic Lead/Contact/Schedule events for the Facebook tracking code. Generated from Efekto (plugin 1.2.1) - do not edit by hand. */
(function(w,d){var o={};
var G='';
function ev(n,id){var t=Date.now();if(o[n]&&t-o[n]<5e3)return;o[n]=t;if(w.fbq){if(id)w.fbq('track',n,{},{eventID:id});else w.fbq('track',n);}if(G&&n==='Lead'&&w.gtag)try{w.gtag('event','conversion',{send_to:G,transaction_id:id||''});}catch(x){}}
function nid(){return 'efk.'+Date.now().toString(36)+'.'+Math.random().toString(36).slice(2,10);}
var E=nid(),L='',J='',C='',T=0,ls=null;try{ls=w.localStorage;}catch(x){}
function ck(n){try{var m=('; '+d.cookie).match(new RegExp('; '+n+'=([^;]+)'));return m?decodeURIComponent(m[1]):'';}catch(x){return '';}}
try{var q=String(w.location.search||'').match(/[?&]fbclid=([^&#]+)/);if(q){C=decodeURIComponent(q[1]);T=Date.now();if(ls)ls.setItem('efk_fbc',T+'|'+C);}
else if(ls){var v=String(ls.getItem('efk_fbc')||'').split('|');if(v[1]&&Date.now()-v[0]<7776e6){T=+v[0];C=v[1];}}}catch(x){}
var K={},KN=['gclid','gbraid','wbraid','utm_source','utm_medium','utm_campaign','utm_content','utm_term'];
try{var sq=new URLSearchParams(w.location.search||''),nk=0;for(var ki=0;ki<KN.length;ki++){var kv=sq.get(KN[ki]);if(kv&&kv.length<300){K[KN[ki]]=kv;nk=1;}}
if(nk&&ls)ls.setItem('efk_src',Date.now()+'|'+JSON.stringify(K));else if(ls){var sv=String(ls.getItem('efk_src')||''),si=sv.indexOf('|');if(si>0&&Date.now()-sv.slice(0,si)<7776e6)K=JSON.parse(sv.slice(si+1))||{};}}catch(x){}
function tr(){var c=ck('_fbc')||(C?'fb.1.'+T+'.'+C:''),u='',a='';try{u=String(w.location.href).slice(0,900);a=String(w.navigator.userAgent).slice(0,400);}catch(x){}
var r={fbclid:C,fbc:c,fbp:ck('_fbp'),page_url:u,user_agent:a,efk_eid:E};for(var kk in K)if(K[kk])r[kk]=K[kk];return r;}
function bad(f){return !f||!f.querySelector||f.querySelector('input[type=search],input[name=s],input[type=password],[name=add-to-cart],[name=comment_post_ID]')||(f.matches&&f.matches('.cart,.woocommerce-cart-form,.checkout,.woocommerce-checkout,.comment-form'));}
function tagF(f){try{if(bad(f)||!f.appendChild)return;var t=tr();for(var k in t){if(!t[k])continue;
var n=U[k],i=f.querySelector('input[name="'+k+'"],input[name$="['+k+']"],input[name="'+n+'"],input[name$="['+n+']"]');if(i&&i.type!=='hidden')continue;
if(!i){i=d.createElement('input');i.type='hidden';i.name=k;f.appendChild(i);}i.value=t[k];}}catch(x){}}
var U={fbclid:'fbclid',fbc:'fbc',fbp:'fbp',page_url:'pageurl',user_agent:'useragent',efk_eid:'efkeid',gclid:'gclid',gbraid:'gbraid',wbraid:'wbraid',utm_source:'utm_source',utm_medium:'utm_medium',utm_campaign:'utm_campaign',utm_content:'utm_content',utm_term:'utm_term'};
function tagX(){try{var l=d.querySelectorAll('iframe[src*=jotform],iframe[src*="jotfor.ms"],iframe[src*="tally.so"],a[href*=jotform],a[href*="jotfor.ms"],a[href*="tally.so"]');for(var i=0;i<l.length;i++){var e=l[i],at=e.tagName==='IFRAME'?'src':'href',u=e.getAttribute(at)||'';
if(e.getAttribute('data-efk')||!/^https:\/\/([a-z0-9-]+\.)*(jotform\.[a-z.]+|jotfor\.ms|tally\.so)\//i.test(u))continue;
e.setAttribute('data-efk','1');J=J||E;var t=tr(),p=[],h='',x=u.indexOf('#');t.efk_eid=J;if(x>-1){h=u.slice(x);u=u.slice(0,x);}
for(var k in U)if(t[k]&&!new RegExp('[?&]'+U[k]+'=').test(u))p.push(U[k]+'='+encodeURIComponent(t[k]));
if(p.length)e.setAttribute(at,u+(u.indexOf('?')>-1?'&':'?')+p.join('&')+h);}}catch(x){}}
function tagA(){tagX();try{for(var i=0;i<d.forms.length;i++)tagF(d.forms[i]);}catch(x){}}
var mt=0;try{new MutationObserver(function(){if(!mt)mt=setTimeout(function(){mt=0;tagA();},500);}).observe(d.documentElement,{childList:true,subtree:true});}catch(x){}
d.addEventListener('focusin',function(e){var f=e.target&&e.target.form;if(f)tagF(f);},true);
function lead(id){ev('Lead',(typeof id==='string'&&id)||L||E);}
d.addEventListener('submit',function(e){var f=e.target;if(bad(f))return;tagF(f);L=E;E=nid();try{w.sessionStorage.setItem('efk_last',L);}catch(x){}lead();},true);
var W='submit_success wpformsAjaxSubmitSuccess gform_confirmation_loaded nfFormSubmitResponse';
('wpcf7mailsent '+W).split(' ').forEach(function(n){d.addEventListener(n,lead,true);});
function jq(){var $=w.jQuery;if($&&!jq.on){jq.on=1;$(d).on(W,lead);}}
function rdy(){jq();tagA();}rdy();d.addEventListener('DOMContentLoaded',rdy);w.addEventListener('load',rdy);
d.addEventListener('click',function(e){var a=e.target&&e.target.closest&&e.target.closest('a[href]');if(!a)return;var h=a.getAttribute('href')||'';
if(/^(tel:|mailto:|whatsapp:)|wa\.me\/|api\.whatsapp\.com/i.test(h))ev('Contact');
else if(/calendly\.com|booksy\.com|calendar\.app\.google|calendar\.google\.com\/calendar\/appointments/i.test(h))ev('Schedule');},true);
function ty(){try{var u=w.location.pathname+' '+w.location.search;try{u=decodeURIComponent(u);}catch(x){}u=u.toLowerCase();
if(!/(^|[\/?&=_ -])(dzi[e\u0119]kuj|thank-?you|thank_you|thanks([\/?&=._# -]|$))/.test(u)&&!/(^|[\/?&=_ -])(sukces|success)([\/?&=.# ]|$)/.test(u))return;
var s=null;try{s=w.sessionStorage;}catch(x){}if(s){if(s.getItem('efk_ty'))return;s.setItem('efk_ty','1');}lead(s&&s.getItem('efk_last'));}catch(x){}}
ty();
w.addEventListener('message',function(e){try{var o=String(e.origin||''),m=e.data,t=typeof m==='string'?m:'';
if(!t){try{t=JSON.stringify(m)||'';}catch(x){}}
if(t.indexOf('Tally.FormSubmitted')>-1)return lead(J);
if(m&&m.type==='hsFormCallback'&&m.eventName==='onFormSubmitted')return lead();
if(/typeform\.com$/i.test(o)&&m&&(m.type==='form-submit'||m.type==='submit'))return lead();
/* JotForm has no documented submit event: heuristic on messages from jotform domains */
if(/jotform\.[a-z.]+$/i.test(o)&&/submi(t|ssion)|thank-?you/i.test(t))return lead(J);
}catch(x){}});
})(window,document);
