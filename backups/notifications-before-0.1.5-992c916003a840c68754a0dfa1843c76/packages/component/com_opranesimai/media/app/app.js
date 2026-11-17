(()=>{
'use strict';
// Message IDs remain in memory only. Opening an existing inbox never sounds.
class NoticeSound {
 constructor(){this.context=null;this.latest=null;}
 active(){return this.context?.state==='running';}
 async enable(){
  const Audio=window.AudioContext||window.webkitAudioContext;
  if(!Audio)throw new Error('Ši naršyklė nepalaiko žinutės garso.');
  if(!this.context||this.context.state==='closed')this.context=new Audio();
  await this.context.resume();
  if(!this.active())throw new Error('Naršyklė neįjungė garso. Paspauskite dar kartą.');
  this.play();
 }
 disable(){const ctx=this.context;this.context=null;if(ctx)ctx.close().catch(()=>{});}
 reset(){this.latest=null;this.disable();}
 observe(rows,visible){
  const newest=rows.reduce((max,row)=>Math.max(max,Number(row.id)||0),0);
  const fresh=this.latest!==null&&rows.some(row=>Number(row.id)>this.latest&&!row.read_at);
  this.latest=Math.max(this.latest??0,newest);
  if(fresh&&visible)this.play();
 }
 play(){
  if(!this.active())return;
  const ctx=this.context,start=ctx.currentTime;
  // A short, soft two-note chime; no external audio file or tracking request.
  for(const [offset,frequency] of [[0,660],[0.16,880]]){
   const oscillator=ctx.createOscillator(),gain=ctx.createGain(),at=start+offset;
   oscillator.type='sine';oscillator.frequency.value=frequency;
   gain.gain.setValueAtTime(0,at);gain.gain.linearRampToValueAtTime(0.12,at+0.015);
   gain.gain.exponentialRampToValueAtTime(0.001,at+0.22);
   oscillator.connect(gain);gain.connect(ctx.destination);
   oscillator.onended=()=>{oscillator.disconnect();gain.disconnect();};
   oscillator.start(at);oscillator.stop(at+0.24);
  }
 }
}

'use strict';
const $=id=>document.getElementById(id),root=new URL('../../../',location.href),endpoint=new URL('index.php',root);
let session=null,filter='all',items=[],selected=0,registration=null,installPrompt=null,nonce='',busy=false,epoch=0;
const noticeSound=new NoticeSound();
function soundLabel(){if(!$('sound'))return;const active=noticeSound.active();$('sound').textContent=active?'Išjungti garsą':'Įjungti garsą';$('sound').setAttribute('aria-pressed',String(active));}
const format=value=>value?new Date(value.replace(' ','T')+'Z').toLocaleString('lt-LT',{dateStyle:'medium',timeStyle:'short'}):'—';
const node=(tag,text,cls)=>{const n=document.createElement(tag);if(text!==undefined)n.textContent=text;if(cls)n.className=cls;return n;};
const button=(text,fn,cls)=>{const b=node('button',text,cls);b.type='button';b.onclick=()=>guard(fn);return b;};
function status(text){$('status').textContent=text;}
async function guard(fn){try{await fn();}catch(e){status(e.message);}}
function clearPrivate(){epoch++;noticeSound.reset();session=null;items=[];selected=0;$('list').replaceChildren();$('detail').replaceChildren();$('groups').replaceChildren();$('compose-form').reset();$('compose-dialog').close();$('app').hidden=true;['logout','push','sound','setup','compose','sent'].forEach(id=>$(id)&&($(id).hidden=true));document.body.classList.remove('detail-open');$('login').hidden=false;}
async function api(action,data={},write=false){
 const requestEpoch=epoch;
 const url=new URL(endpoint);url.search=new URLSearchParams({option:'com_opranesimai',task:'api.request',format:'raw',action});
 const options={credentials:'same-origin',cache:'no-store',headers:{Accept:'application/json'}};
 if(write){const body=new URLSearchParams();for(const [k,v] of Object.entries(data)){if(Array.isArray(v))v.forEach(x=>body.append(k+'[]',x));else body.set(k,v);}if(session)body.set(session.csrf,'1');options.method='POST';options.body=body;}
 else for(const [k,v] of Object.entries(data))url.searchParams.set(k,v);
 let response;try{response=await fetch(url,options);}catch{throw new Error('Nėra ryšio. Patikrinkite internetą ir bandykite dar kartą.');}
 let result;try{result=await response.json();}catch{throw new Error('Svetainė negrąžino tinkamo atsakymo. Patikrinkite komponento diegimą.');}
 if(response.status===401){clearPrivate();throw new Error('Prisijunkite svetainės paskyra.');}
 if(!response.ok||!result.ok)throw new Error((result.message||'Veiksmas nepavyko.')+' [Veiksmas: '+action+']');
 if(requestEpoch!==epoch)throw new Error('Paskyra pasikeitė. Atnaujinkite dėžutę.');
 return result.data;
}
function badge(count){$('unread').textContent=count;if(navigator.setAppBadge){(count?navigator.setAppBadge(count):navigator.clearAppBadge()).catch(()=>{});}}
function renderList(){
 $('list').replaceChildren();
 if(!items.length){$('list').append(node('p',filter==='unread'?'Visi pranešimai perskaityti.':'Pranešimų dar nėra.','muted'));}
 for(const item of items){
  const b=button('',()=>openNotice(item.id),'notice'+(!item.read_at?' unread':'')+(Number(item.id)===selected?' selected':''));
  const meta=node('div',undefined,'meta');meta.append(node('span',Number(item.requires_response)?'KVIETIMAS':'PRANEŠIMAS'),node('span',format(item.created_at)));
  b.append(meta,node('h3',item.title),node('p',item.body,'excerpt'));if(item.answer)b.append(node('span',item.answer==='yes'?'Atsakėte: Taip':'Atsakėte: Ne','badge'));
  $('list').append(b);
 }
}
async function loadInbox(append=false){const rows=await api('inbox',{filter,before:append&&items.length?items.at(-1).id:0});if(!append&&filter==='all')noticeSound.observe(rows,document.visibilityState==='visible');items=append?[...items,...rows]:rows;$('more').hidden=rows.length<30;renderList();}
function detailStart(){const d=$('detail');d.replaceChildren();d.append(button('← Į dėžutę',()=>{document.body.classList.remove('detail-open');selected=0;renderList();},'back'));document.body.classList.add('detail-open');return d;}
async function openNotice(id){
 const item=await api('notice',{id});selected=Number(id);const d=detailStart();d.append(node('span',Number(item.requires_response)?'KVIETIMAS':'PRANEŠIMAS','eyebrow'),node('h2',item.title),node('p',(item.sender||'Administratorius')+' · '+format(item.created_at),'meta'),node('div',item.body,'body'));
 if(Number(item.requires_response)){
  const box=node('section',undefined,'response');box.append(node('h3','Jūsų atsakymas'),node('p',item.answer?'Atsakymas išsaugotas. Jį galite pakeisti.':'Patvirtinkite savo pasirinkimą. Administratorius matys jūsų atsakymą.'));
  const controls=node('div',undefined,'tools');for(const [answer,label,cls]of[['yes','✓ Taip','yes'],['no','✕ Ne','no']]){
   const b=button(label,async()=>{controls.querySelectorAll('button').forEach(x=>x.disabled=true);try{await api('respond',{id,answer},true);await openNotice(id);await loadInbox();status('Jūsų atsakymas išsaugotas.');}finally{controls.querySelectorAll('button').forEach(x=>x.disabled=false);}},cls);b.setAttribute('aria-pressed',String(item.answer===answer));controls.append(b);
  }box.append(controls);d.append(box);
 }
 if(!item.read_at&&document.visibilityState==='visible'){await api('read',{id},true);const local=items.find(x=>Number(x.id)===selected);if(local)local.read_at=new Date().toISOString();badge(Math.max(0,Number($('unread').textContent)-1));}
 renderList();
}
async function showSent(){
 selected=0;const rows=await api('sent');const d=detailStart();d.append(node('span','ADMINISTRAVIMAS','eyebrow'),node('h2','Išsiųsti ir atsakymai'),node('p','Naujausi 100 siuntimų. Perskaitymas nėra sutikimas dalyvauti.','muted'));
 if(!rows.length)d.append(node('p','Dar nieko neišsiuntėte.','body'));
 for(const row of rows){const b=button('',()=>showResults(row.id),'result');b.append(node('h3',row.title),node('p',format(row.created_at)+' · Gavėjų: '+row.total+' · Perskaitė: '+row.seen+(Number(row.requires_response)?' · Taip: '+row.yes_count+' · Ne: '+row.no_count:''),'muted'));d.append(b);}
}
async function showResults(id){
 const data=await api('results',{id});const d=detailStart();d.append(button('← Išsiųsti pranešimai',showSent),node('h2',data.notice.title),node('div',data.notice.body,'body'));
 const counts={yes:0,no:0,none:0};for(const r of data.recipients)counts[r.answer||'none']++;
 const summary=node('div',undefined,'summary');for(const text of ['Gavėjų: '+data.recipients.length,'Taip: '+counts.yes,'Ne: '+counts.no,'Neatsakė: '+counts.none])summary.append(node('span',text));if(Number(data.notice.requires_response))d.append(summary);
 const actions=node('div',undefined,'tools');actions.append(button('Atsisiųsti visą sąrašą CSV',()=>downloadCsv(data.recipients,id)));if(Number(data.notice.requires_response))actions.append(button('Dalyvaujantys · CSV',()=>downloadCsv(data.recipients.filter(r=>r.answer==='yes'),id)));d.append(actions);
 const wrap=node('div',undefined,'table-wrap'),table=node('table'),head=node('tr');for(const label of ['Narys','Atsakymas','Perskaitė','Atsakymo laikas'])head.append(node('th',label));const thead=node('thead');thead.append(head);table.append(thead);const tbody=node('tbody');for(const r of data.recipients){const tr=node('tr');for(const value of [r.name||'Pašalintas narys',r.answer==='yes'?'Taip':r.answer==='no'?'Ne':Number(data.notice.requires_response)?'Neatsakė':'Neprašoma',format(r.read_at),format(r.answered_at)])tr.append(node('td',value));tbody.append(tr);}table.append(tbody);wrap.append(table);d.append(wrap);
}
function csvCell(value){let s=String(value??'');if(/^[\s]*[=+@-]/.test(s)||/^[\t\r\n]/.test(s))s="'"+s;return '"'+s.replaceAll('"','""')+'"';}
function downloadCsv(rows,id){const values=[['Nario ID','Vardas','Atsakymas','Perskaitė (UTC)','Atsakė (UTC)'],...rows.map(r=>[r.user_id,r.name,r.answer==='yes'?'Taip':r.answer==='no'?'Ne':'',r.read_at,r.answered_at])];const blob=new Blob(['\uFEFF'+values.map(r=>r.map(csvCell).join(';')).join('\r\n')],{type:'text/csv;charset=utf-8'});const url=URL.createObjectURL(blob),a=node('a');a.href=url;a.download='pranesimas-'+Number(id)+'.csv';a.click();setTimeout(()=>URL.revokeObjectURL(url),1000);}
const groupsChosen=()=>Array.from($('groups').querySelectorAll('input:checked'),x=>x.value);
async function compose(){const groups=await api('groups');$('compose-form').reset();$('groups').replaceChildren();$('compose-error').textContent='';$('audience').textContent='';nonce=Array.from(crypto.getRandomValues(new Uint8Array(16)),x=>x.toString(16).padStart(2,'0')).join('');for(const group of groups){const label=node('label'),input=node('input');input.type='checkbox';input.value=group.id;label.append(input,document.createTextNode(group.title));$('groups').append(label);}$('compose-dialog').showModal();}
async function pushState(){
 if(!registration)return;
 if(!('PushManager'in window)){status('Dėžutė parengta. Telefono pranešimams naudokite palaikomą naršyklę; iPhone pirmiausia pridėkite programėlę į pradžios ekraną.');return;}
 const subscription=await registration.pushManager.getSubscription();
 $('push').hidden=!session.publicKey;
 if(subscription){await api('subscribe',{endpoint:subscription.endpoint},true);$('push').textContent='Išjungti pranešimus';}else $('push').textContent='Įjungti pranešimus';
}
async function togglePush(){
 if(!registration||!session.publicKey)return;
 const old=await registration.pushManager.getSubscription();if(old){await api('unsubscribe',{endpoint:old.endpoint},true);await old.unsubscribe();status('Pranešimai šiame įrenginyje išjungti.');}
 else {const permission=await Notification.requestPermission();if(permission!=='granted')throw new Error('Pranešimai neįjungti. Leidimą galite pakeisti naršyklės nustatymuose.');const raw=atob(session.publicKey.replaceAll('-','+').replaceAll('_','/'));const key=Uint8Array.from(raw,c=>c.charCodeAt(0));const sub=await registration.pushManager.subscribe({userVisibleOnly:true,applicationServerKey:key});try{await api('subscribe',{endpoint:sub.endpoint},true);}catch(e){await sub.unsubscribe();throw e;}status('Telefono pranešimai įjungti.');}
 await pushState();
}
async function start(){
 const login=new URL('index.php',root);login.search=new URLSearchParams({option:'com_users',view:'login',return:btoa(new URL('index.html',location.href).pathname)});$('login-link').href=login;
 if('serviceWorker'in navigator){navigator.serviceWorker.register('./sw.js',{updateViaCache:'none'}).then(()=>navigator.serviceWorker.ready).then(async reg=>{registration=reg;if(session)await pushState();}).catch(()=>{});}
 session=await api('bootstrap');if($('sound'))$('sound').hidden=false;soundLabel();$('login').hidden=true;$('app').hidden=false;$('logout').hidden=false;$('greeting').textContent='Sveiki, '+session.user.name;badge(session.unread);$('compose').hidden=!session.manager;$('sent').hidden=!session.manager;$('setup').hidden=!session.canSetup||!!session.publicKey;await loadInbox();status('Dėžutė atnaujinta.');await pushState();
}
if($('sound'))$('sound').onclick=()=>guard(async()=>{if(noticeSound.active()){noticeSound.disable();status('Žinutės garsas atvertoje dėžutėje išjungtas.');}else{await noticeSound.enable();status('Numatytasis garsas įjungtas šiam atvėrimui. Telefono perspėjimų garsą valdo telefono nustatymai.');}soundLabel();});
if($('retry'))$('retry').onclick=()=>guard(start);
$('compose').onclick=()=>guard(compose);$('sent').onclick=()=>guard(showSent);$('cancel-compose').onclick=()=>$('compose-dialog').close();$('more').onclick=()=>guard(()=>loadInbox(true));$('push').onclick=()=>guard(togglePush);
$('setup').onclick=()=>guard(async()=>{const data=await api('setup',{},true);session.publicKey=data.publicKey;$('setup').hidden=true;status('Raktas parengtas. Įjunkite Joomla planuoklio įskiepį ir kas minutę vykdomą pranešimų užduotį.');await pushState();});
$('preview').onclick=async()=>{try{const result=await api('preview',{groups:groupsChosen()},true);$('audience').textContent='Unikalių aktyvių gavėjų: '+result.count;$('compose-error').textContent='';}catch(e){$('compose-error').textContent=e.message;}};
$('compose-form').onsubmit=async event=>{event.preventDefault();if(busy)return;busy=true;$('publish').disabled=true;$('compose-error').textContent='';try{const form=new FormData(event.target);const result=await api('publish',{title:form.get('title'),body:form.get('body'),requires_response:form.has('requires_response')?1:0,groups:groupsChosen(),nonce},true);$('compose-dialog').close();await showResults(result.id);await loadInbox();status('Pranešimas įrašytas į gavėjų dėžutes. Telefono pranešimus pristatys planuoklis.');}catch(e){$('compose-error').textContent=e.message;}finally{busy=false;$('publish').disabled=false;}};
$('logout').onclick=()=>guard(async()=>{if(registration){const sub=await registration.pushManager?.getSubscription();if(sub){await api('unsubscribe',{endpoint:sub.endpoint},true);await sub.unsubscribe();}}await api('logout',{},true);clearPrivate();status('Atsijungėte.');});
document.querySelectorAll('[data-filter]').forEach(b=>b.onclick=()=>guard(async()=>{filter=b.dataset.filter;document.querySelectorAll('[data-filter]').forEach(x=>x.setAttribute('aria-pressed',String(x===b)));await loadInbox();document.body.classList.remove('detail-open');}));
window.addEventListener('beforeinstallprompt',e=>{e.preventDefault();installPrompt=e;$('install').hidden=false;});$('install').onclick=()=>guard(async()=>{if(installPrompt){await installPrompt.prompt();installPrompt=null;$('install').hidden=true;}});
window.addEventListener('offline',()=>status('Nėra interneto. Atsakymai bus išsaugoti tik atkūrus ryšį ir paspaudus dar kartą.'));
window.addEventListener('online',()=>guard(start));window.addEventListener('pageshow',e=>{if(e.persisted){clearPrivate();guard(start);}});
let polling=false;setInterval(async()=>{if(!session||document.visibilityState!=='visible'||polling||busy||$('compose-dialog').open)return;polling=true;try{const fresh=await api('bootstrap');if(fresh.user.id!==session.user.id){clearPrivate();await start();return;}session=fresh;badge(fresh.unread);noticeSound.observe(await api('inbox',{filter:'all'}),document.visibilityState==='visible');soundLabel();if(items.length<=30)await loadInbox();}catch(e){status(e.message);}finally{polling=false;}},15000);
guard(start);

})();
