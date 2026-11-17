(()=>{
'use strict';
// Message IDs remain in memory only. Opening an existing inbox never sounds.
class NoticeSound {
 constructor(){this.context=null;this.latest=null;}
 active(){return this.context?.state==='running';}
 async enable(preview=true){
  const Audio=window.AudioContext||window.webkitAudioContext;
  if(!Audio)throw new Error('Ši naršyklė nepalaiko žinutės garso.');
  if(!this.context||this.context.state==='closed')this.context=new Audio();
  await this.context.resume();
  if(!this.active())throw new Error('Naršyklė neįjungė garso. Paspauskite dar kartą.');
  if(preview)this.play();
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
// Canonicalise only the path: never modify the https:// scheme or query values.
const appLocation=new URL(location.href);
appLocation.pathname=appLocation.pathname.replace(/\/{2,}/g,'/');
if(appLocation.pathname!==location.pathname){location.replace(appLocation.href);return;}
const $=id=>document.getElementById(id),root=new URL('../../../',appLocation),endpoint=new URL('index.php',root);
let session=null,filter='all',items=[],selected=0,registration=null,installPrompt=null,nonce='',busy=false,epoch=0;
const noticeSound=new NoticeSound();
let soundWanted=true,pushWanted=true,pushWorking=false,sentTrash=false;
function preference(name,fallback=true){try{return localStorage.getItem('opranesimai.'+session.user.id+'.'+name)!=='off';}catch{return fallback;}}
function savePreference(name,value){try{localStorage.setItem('opranesimai.'+session.user.id+'.'+name,value?'on':'off');}catch{status('Naršyklė neleidžia išsaugoti nustatymų šiame įrenginyje.');}}
function soundSync(){registration?.active?.postMessage({type:'sound-preference',enabled:soundWanted});}
function unlockSound(){if(session&&soundWanted&&!noticeSound.active())noticeSound.enable(false).then(soundLabel).catch(()=>{});}
// Reuse the first normal interaction instead of requiring an extra Sound click each visit.
document.addEventListener('pointerdown',e=>{if(e.target?.id!=='sound')unlockSound();},{passive:true});
document.addEventListener('keydown',e=>{if(e.target?.id!=='sound')unlockSound();});
function soundLabel(){if(!$('sound'))return;$('sound').textContent=soundWanted?'Išjungti garsą':'Įjungti garsą';$('sound').setAttribute('aria-pressed',String(soundWanted));$('sound').title=soundWanted&&!noticeSound.active()?'Garsas pasirinktas. Naršyklė gali jį aktyvuoti po pirmo paspaudimo programėlėje.':'Garsas šiame įrenginyje';}

const format=value=>value?new Date(value.replace(' ','T')+'Z').toLocaleString('lt-LT',{dateStyle:'medium',timeStyle:'short'}):'—';
const node=(tag,text,cls)=>{const n=document.createElement(tag);if(text!==undefined)n.textContent=text;if(cls)n.className=cls;return n;};
const button=(text,fn,cls)=>{const b=node('button',text,cls);b.type='button';b.onclick=()=>guard(fn);return b;};
function status(text){$('status').textContent=text;}
async function guard(fn){try{await fn();}catch(e){status(e.message);}}
function clearPrivate(){session=null;badge(0);$('health-panel').replaceChildren();epoch++;noticeSound.reset();session=null;items=[];selected=0;$('list').replaceChildren();$('detail').replaceChildren();$('groups').replaceChildren();$('compose-form').reset();$('compose-dialog').close();$('app').hidden=true;['logout','push','sound','reset-devices','setup','compose','sent','trash','health','health-panel'].forEach(id=>$(id)&&($(id).hidden=true));document.body.classList.remove('detail-open');$('login').hidden=false;}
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
function badge(count){
 count=Math.max(0,Number(count)||0);$('unread').textContent=count;
 if(navigator.setAppBadge){(count?navigator.setAppBadge(count):navigator.clearAppBadge()).catch(()=>{});}
 // Worker refreshes from the server; never trust a stale tab's count.
 if(registration?.active)registration.active.postMessage({type:session?'refresh-badge':'clear-private'});
}
function senderControls(){if($('reset-devices'))$('reset-devices').hidden=!session;$('compose').hidden=!session?.manager;$('sent').hidden=!session?.manager;$('trash').hidden=!session?.manager;$('health').hidden=!session?.canSetup;}
async function showHealth(){
 const data=await api('health'),panel=$('health-panel');panel.replaceChildren();panel.hidden=false;
 panel.append(node('h2','Foninių pranešimų patikra'));
 panel.append(node('p',data.remember?'✓ Joomla prisijungimo prisiminimas įjungtas.':'Reikia įjungti Joomla įskiepius „System – Remember Me“ ir „Authentication – Cookie“.'));
 panel.append(node('p',data.taskPlugin?'✓ Foninio siuntimo įskiepis įjungtas.':'Reikia įjungti „Task – oPranešimai“ įskiepį.'));
 const active=data.tasks.filter(t=>Number(t.state)===1);
 panel.append(node('p',active.length?'Aktyvių siuntimo užduočių: '+active.length: 'Joomla planuoklyje sukurkite „oPranešimai: telefono pranešimai“ užduotį kas minutę.'));
 for(const t of active)panel.append(node('p','Paskutinis paleidimas: '+format(t.last_execution)+' · Rezultatas: '+t.last_exit_code+' · Kitas: '+format(t.next_execution)));
 if(!active.some(t=>t.last_execution&&Date.now()-new Date(t.last_execution.replace(' ','T')+'Z').getTime()<300000))panel.append(node('p','Nėra neseno užduoties paleidimo. Serverio cron turi vykdyti Joomla planuoklį kas minutę, net kai svetainėje nėra lankytojų.'));
 panel.append(node('p','Eilė: '+(data.queue.map(q=>q.status+': '+q.total).join(' · ')||'tuščia')));
 panel.append(node('p','Garsą ir ikonėlės ženkliuką valdo telefono pranešimų nustatymai. Android skaičiaus rodymas priklauso nuo paleidiklio.'));
 const link=node('a','Atverti Joomla planuoklį','button');link.href=new URL('administrator/index.php?option=com_scheduler',root);panel.append(link);
}

function renderList(){
 $('list').replaceChildren();
 if(!items.length){$('list').append(node('p',filter==='unread'?'Visi pranešimai perskaityti.':'Pranešimų dar nėra.','muted'));}
 for(const item of items){
  const b=button('',()=>openNotice(item.id),'notice'+(!item.read_at?' unread':'')+(Number(item.id)===selected?' selected':''));
  const meta=node('div',undefined,'meta');meta.append(node('span',Number(item.requires_response)?'REIKIA ATSAKYMO':'PRANEŠIMAS'),node('span',format(item.created_at)));
  b.append(meta,node('h3',item.title),node('p',item.body,'excerpt'));if(item.answer)b.append(node('span',item.answer==='yes'?'Atsakėte: Taip':'Atsakėte: Ne','badge'));
  const entry=node('section',undefined,'inbox-entry');entry.append(b);
  if(session){
   const controls=node('div',undefined,'tools entry-actions');
   const remove=button(filter==='trash'?'Atkurti':'Ištrinti iš mano dėžutės',()=>personalNotice(filter==='trash'?'unhide':'hide',item.id),'danger');
   remove.setAttribute('aria-label','Ištrinti pranešimą: '+item.title);controls.append(remove);entry.append(controls);
  }
  $('list').append(entry);
 }
}
async function loadInbox(append=false){const rows=await api('inbox',{filter,before:append&&items.length?items.at(-1).id:0});if(!append&&filter==='all')noticeSound.observe(rows,document.visibilityState==='visible');items=append?[...items,...rows]:rows;$('more').hidden=rows.length<30;renderList();}
function detailStart(){const d=$('detail');d.replaceChildren();d.append(button('← Į dėžutę',()=>{document.body.classList.remove('detail-open');selected=0;renderList();},'back'));document.body.classList.add('detail-open');return d;}
async function openNotice(id){
 const item=await api('notice',{id});selected=Number(id);const d=detailStart();d.append(node('span',Number(item.requires_response)?'REIKIA ATSAKYMO':'PRANEŠIMAS','eyebrow'),node('h2',item.title),node('p',(item.sender||'Administratorius')+' · '+format(item.created_at),'meta'),node('div',item.body,'body message-body'));
 if(Number(item.requires_response)){
  const box=node('section',undefined,'response');box.append(node('h3','Jūsų atsakymas'),node('p',item.answer?'Atsakymas išsaugotas. Jį galite pakeisti.':'Patvirtinkite savo pasirinkimą. Administratorius matys jūsų atsakymą.'));
  const controls=node('div',undefined,'tools');for(const [answer,label,cls]of[['yes','✓ Taip','yes'],['no','✕ Ne','no']]){
   const b=button(label,async()=>{controls.querySelectorAll('button').forEach(x=>x.disabled=true);try{await api('respond',{id,answer},true);await openNotice(id);await loadInbox();status('Jūsų atsakymas išsaugotas.');}finally{controls.querySelectorAll('button').forEach(x=>x.disabled=false);}},cls);b.setAttribute('aria-pressed',String(item.answer===answer));controls.append(b);
  }box.append(controls);d.append(box);
 }
 if(!item.read_at&&document.visibilityState==='visible'){await api('read',{id},true);const local=items.find(x=>Number(x.id)===selected);if(local)local.read_at=new Date().toISOString();badge(Math.max(0,Number($('unread').textContent)-1));}
 d.append(d.querySelector('.back'));
 renderList();
}
async function showSent(trashed=false){
 sentTrash=trashed;
 selected=0;const rows=await api('sent',{trashed:trashed?1:0});const d=detailStart();d.append(node('span','ADMINISTRAVIMAS','eyebrow'),node('h2',trashed?'Atšaukti visiems':'Išsiųsti ir atsakymai'),node('p',trashed?'Pranešimai paslėpti nuo visų gavėjų. Galite atkurti arba ištrinti galutinai.':'Naujausi 100 siuntimų. Perskaitymas nėra atsakymas „Taip“.','muted'));
 d.append(button('Mano pašalinti siuntimai',()=>personalSent()));
 if(!rows.length)d.append(node('p',trashed?'Šiukšlinė tuščia.':'Dar nieko neišsiuntėte.','body'));
 for(const row of rows){
  const entry=node('section',undefined,'sent-entry');
  const b=button('',()=>showResults(row.id),'result');
  b.append(node('h3',row.title),node('p',format(row.created_at)+' · Gavėjų: '+row.total+' · Perskaitė: '+row.seen+(Number(row.requires_response)?' · Taip: '+row.yes_count+' · Ne: '+row.no_count:''),'muted'));
  entry.append(b);const controls=node('div',undefined,'tools entry-actions');
  controls.append(button('Pašalinti tik iš mano sąrašo',()=>personalNotice('hide',row.id,true)));
  const actions=trashed?[['Atkurti visiems','restore'],['Galutinai ištrinti visiems','purge']]:[['Atšaukti visiems','trash']];
  for(const [label,action]of actions){const control=button(label,()=>changeNotice(action,row.id,'sent'),action==='restore'?'':'danger');control.setAttribute('aria-label',label+' pranešimą: '+row.title);controls.append(control);}
  entry.append(controls);d.append(entry);
 }
}
async function showResults(id){
 const data=await api('results',{id});const d=detailStart();d.append(button('← Į sąrašą',()=>showSent(sentTrash)),node('h2',data.notice.title),node('div',data.notice.body,'body message-body'));
 const controls=node('div',undefined,'tools admin-actions');
 if(data.notice.trashed){
  d.append(node('p','Pranešimas šiukšlinėje. Gavėjai jo nemato.','trash-note'));
  controls.append(button('Atkurti',()=>changeNotice('restore',id)),button('Ištrinti galutinai',()=>changeNotice('purge',id),'danger'));
 }else controls.append(button('Atšaukti visiems',()=>changeNotice('trash',id),'danger'));
 d.append(controls);
 const counts={yes:0,no:0,none:0};for(const r of data.recipients)counts[r.answer||'none']++;
 const summary=node('div',undefined,'summary');for(const text of ['Gavėjų: '+data.recipients.length,'Taip: '+counts.yes,'Ne: '+counts.no,'Neatsakė: '+counts.none])summary.append(node('span',text));if(Number(data.notice.requires_response))d.append(summary);
 const actions=node('div',undefined,'tools');actions.append(button('Atsisiųsti visą sąrašą CSV',()=>downloadCsv(data.recipients,id)));if(Number(data.notice.requires_response))actions.append(button('Atsakę „Taip“ · CSV',()=>downloadCsv(data.recipients.filter(r=>r.answer==='yes'),id)));d.append(actions);
 const wrap=node('div',undefined,'table-wrap'),table=node('table'),head=node('tr');for(const label of ['Narys','Atsakymas','Perskaitė','Atsakymo laikas'])head.append(node('th',label));const thead=node('thead');thead.append(head);table.append(thead);const tbody=node('tbody');for(const r of data.recipients){const tr=node('tr');for(const value of [r.name||'Pašalintas narys',r.answer==='yes'?'Taip':r.answer==='no'?'Ne':Number(data.notice.requires_response)?'Neatsakė':'Neprašoma',format(r.read_at),format(r.answered_at)])tr.append(node('td',value));tbody.append(tr);}table.append(tbody);wrap.append(table);d.append(wrap);
}
async function personalNotice(action,id,sent=false){
 await api(action,{id},true);
 if(sent)await showSent(false);
 else {selected=0;document.body.classList.remove('detail-open');$('detail').replaceChildren();}
 await loadInbox();badge((await api('badge')).unread);
 status(action==='hide'?'Pašalinta tik iš jūsų sąrašo. Kitų gavėjų pranešimai ir atsakymai nepakeisti.':'Atkurta jūsų sąraše.');
}
async function personalSent(){
 const rows=await api('sent',{personal:1});const d=detailStart();d.append(node('h2','Mano pašalinti siuntimai'));
 for(const row of rows){const e=node('section',undefined,'sent-entry');e.append(node('h3',row.title),button('Atkurti mano sąraše',async()=>{await api('unhide',{id:row.id},true);await personalSent();await loadInbox();}));d.append(e);}
 d.append(d.querySelector('.back'));
}
async function changeNotice(action,id,origin='detail'){
 const prompts={trash:'Perkelti į šiukšlinę? Pranešimas bus paslėptas nuo visų gavėjų. Jį galėsite atkurti.',purge:'Galutinai ištrinti šį pranešimą ir visus jo atsakymus? Šio veiksmo atšaukti negalima.'};
 if(prompts[action]&&!window.confirm(prompts[action]))return;
 await api(action,{id},true);
 if(origin==='inbox'){
  if(selected===Number(id)){$('detail').replaceChildren(node('p','Pranešimas perkeltas į šiukšlinę.','muted'));selected=0;document.body.classList.remove('detail-open');}
 }else await showSent(origin==='sent'?sentTrash:action!=='restore');
 await loadInbox();badge((await api('badge')).unread);
 status(action==='restore'?'Pranešimas atkurtas. Ankstesni telefono perspėjimai pakartotinai nesiunčiami.':action==='purge'?'Pranešimas ir jo atsakymai ištrinti.':'Pranešimas perkeltas į šiukšlinę.');
}
function csvCell(value){let s=String(value??'');if(/^[\s]*[=+@-]/.test(s)||/^[\t\r\n]/.test(s))s="'"+s;return '"'+s.replaceAll('"','""')+'"';}
function downloadCsv(rows,id){const values=[['Nario ID','Vardas','Atsakymas','Perskaitė (UTC)','Atsakė (UTC)'],...rows.map(r=>[r.user_id,r.name,r.answer==='yes'?'Taip':r.answer==='no'?'Ne':'',r.read_at,r.answered_at])];const blob=new Blob(['\uFEFF'+values.map(r=>r.map(csvCell).join(';')).join('\r\n')],{type:'text/csv;charset=utf-8'});const url=URL.createObjectURL(blob),a=node('a');a.href=url;a.download='pranesimas-'+Number(id)+'.csv';a.click();setTimeout(()=>URL.revokeObjectURL(url),1000);}
const groupsChosen=()=>Array.from($('groups').querySelectorAll('input:checked'),x=>x.value);
async function compose(){const groups=await api('groups');$('compose-form').reset();$('groups').replaceChildren();$('compose-error').textContent='';$('audience').textContent='';nonce=Array.from(crypto.getRandomValues(new Uint8Array(16)),x=>x.toString(16).padStart(2,'0')).join('');for(const group of groups){const label=node('label'),input=node('input');input.type='checkbox';input.value=group.id;label.append(input,document.createTextNode(group.title));$('groups').append(label);}$('compose-dialog').showModal();}
async function makeSubscription(){
 const raw=atob(session.publicKey.replaceAll('-','+').replaceAll('_','/'));
 const sub=await registration.pushManager.subscribe({userVisibleOnly:true,applicationServerKey:Uint8Array.from(raw,c=>c.charCodeAt(0))});
 try{await api('subscribe',{endpoint:sub.endpoint},true);}catch(e){await sub.unsubscribe();throw e;}
 return sub;
}
async function pushState(){
 if(!registration||!session||pushWorking)return;
 soundSync();
 if(!('PushManager'in window)||!('Notification'in window)){$('notification-help').textContent='Telefono pranešimams reikia palaikomos naršyklės; iPhone pridėkite programėlę į pradžios ekraną.';return;}
 $('push').hidden=!session.publicKey;
 if(!session.publicKey){$('notification-help').textContent='Telefono pranešimus dar turi parengti administratorius.';return;}
 pushWorking=true;
 try{
  let sub=await registration.pushManager.getSubscription();
  if(!pushWanted&&sub){await api('unsubscribe',{endpoint:sub.endpoint},true);await sub.unsubscribe();sub=null;}
  if(pushWanted&&Notification.permission==='granted'){
   if(!sub)sub=await makeSubscription();else await api('subscribe',{endpoint:sub.endpoint},true);
  }
  $('push').textContent=sub?'Išjungti pranešimus':Notification.permission==='default'&&pushWanted?'Leisti telefono pranešimus':'Įjungti pranešimus';
  $('push').setAttribute('aria-pressed',String(!!sub));
  $('notification-help').textContent=!pushWanted?'Telefono pranešimai išjungti jūsų pasirinkimu.':Notification.permission==='denied'?'Telefono pranešimai užblokuoti naršyklėje. Leiskite juos svetainės nustatymuose.':sub?'': 'Vieną kartą paspauskite „Leisti telefono pranešimus“ ir suteikite leidimą. Vėliau nustatymas atkuriamas automatiškai.';
 }finally{pushWorking=false;}
}
async function resetDevices(){
 if(!window.confirm('Atstatyti jūsų telefono pranešimų registracijas? Kituose jūsų įrenginiuose reikės vėl įjungti pranešimus. Žinutės ir atsakymai nebus ištrinti.'))return;
 await api('resetdevices',{},true);
 pushWanted=true;savePreference('push',true);
 status('Senos jūsų įrenginių registracijos pašalintos.');
 await pushState();
 if(!registration||!('Notification'in window)||Notification.permission!=='granted')status('Registracijos atstatytos. Paspauskite „Įjungti pranešimus“ ir leiskite telefono pranešimus.');
}
async function togglePush(){
 if(!registration||!session?.publicKey||pushWorking)return;
 // Request permission directly in this explicit click, before asynchronous work.
 if(Notification.permission!=='granted'){
  const permission=await Notification.requestPermission();
  if(permission!=='granted'){await pushState();return;}
  pushWanted=true;
 }else{
  const sub=await registration.pushManager.getSubscription();pushWanted=!sub;
 }
 savePreference('push',pushWanted);await pushState();
}
async function start(){
 const login=new URL('index.php',root);login.search=new URLSearchParams({option:'com_opranesimai',task:'session.login',format:'raw',return:btoa(new URL('index.html',appLocation).pathname)});$('login-link').href=login;
 if('serviceWorker'in navigator){navigator.serviceWorker.register('./sw.js',{updateViaCache:'none'}).then(()=>navigator.serviceWorker.ready).then(async reg=>{registration=reg;if(session)await pushState();}).catch(()=>{});}
 session=await api('bootstrap');soundWanted=preference('sound');pushWanted=preference('push');if(!soundWanted)noticeSound.disable();else unlockSound();if($('sound'))$('sound').hidden=false;soundLabel();$('login').hidden=true;$('app').hidden=false;$('logout').hidden=false;$('greeting').textContent='Sveiki, '+session.user.name;badge(session.unread);senderControls();$('setup').hidden=!session.canSetup||!!session.publicKey;await loadInbox();status('Dėžutė atnaujinta.');await pushState();
}
if($('sound'))$('sound').onclick=()=>guard(async()=>{soundWanted=!soundWanted;savePreference('sound',soundWanted);soundLabel();soundSync();if(soundWanted){await noticeSound.enable();}else noticeSound.disable();status(soundWanted?'Garsas įjungtas. Pasirinkimas išsaugotas.':'Garsas išjungtas. Pasirinkimas išsaugotas.');});
if($('retry'))$('retry').onclick=()=>guard(start);
$('health').onclick=()=>guard(showHealth);
$('compose').onclick=()=>guard(compose);$('sent').onclick=()=>guard(()=>showSent(false));$('trash').onclick=()=>guard(()=>showSent(true));$('cancel-compose').onclick=()=>$('compose-dialog').close();$('more').onclick=()=>guard(()=>loadInbox(true));$('push').onclick=()=>guard(togglePush);
$('setup').onclick=()=>guard(async()=>{const data=await api('setup',{},true);session.publicKey=data.publicKey;$('setup').hidden=true;status('Raktas parengtas. Įjunkite Joomla planuoklio įskiepį ir kas minutę vykdomą pranešimų užduotį.');await pushState();});
$('preview').onclick=async()=>{try{const result=await api('preview',{groups:groupsChosen()},true);$('audience').textContent='Unikalių aktyvių gavėjų: '+result.count;$('compose-error').textContent='';}catch(e){$('compose-error').textContent=e.message;}};
$('compose-form').onsubmit=async event=>{event.preventDefault();if(busy)return;busy=true;$('publish').disabled=true;$('compose-error').textContent='';try{const form=new FormData(event.target);const result=await api('publish',{title:form.get('title'),body:form.get('body'),requires_response:form.has('requires_response')?1:0,groups:groupsChosen(),nonce},true);$('compose-dialog').close();await showResults(result.id);await loadInbox();status('Pranešimas įrašytas į gavėjų dėžutes. Telefono pranešimus pristatys planuoklis.');}catch(e){$('compose-error').textContent=e.message;}finally{busy=false;$('publish').disabled=false;}};
if($('reset-devices'))$('reset-devices').onclick=()=>guard(resetDevices);
$('logout').onclick=()=>guard(async()=>{if(registration){const sub=await registration.pushManager?.getSubscription();if(sub){await api('unsubscribe',{endpoint:sub.endpoint},true);await sub.unsubscribe();}}await api('logout',{},true);clearPrivate();status('Atsijungėte.');});
document.querySelectorAll('[data-filter]').forEach(b=>b.onclick=()=>guard(async()=>{filter=b.dataset.filter;document.querySelectorAll('[data-filter]').forEach(x=>x.setAttribute('aria-pressed',String(x===b)));await loadInbox();document.body.classList.remove('detail-open');}));
window.addEventListener('beforeinstallprompt',e=>{e.preventDefault();installPrompt=e;$('install').hidden=false;});$('install').onclick=()=>guard(async()=>{if(installPrompt){await installPrompt.prompt();installPrompt=null;$('install').hidden=true;}});
window.addEventListener('offline',()=>status('Nėra interneto. Atsakymai bus išsaugoti tik atkūrus ryšį ir paspaudus dar kartą.'));
document.addEventListener('visibilitychange',()=>{if(document.visibilityState==='visible'&&!polling)guard(start);});
window.addEventListener('online',()=>guard(start));window.addEventListener('pageshow',e=>{if(e.persisted){clearPrivate();guard(start);}});
if('serviceWorker'in navigator)navigator.serviceWorker.addEventListener('message',event=>{if(event.data?.type==='inbox-updated'&&session&&document.visibilityState==='visible')guard(async()=>{const fresh=await api('badge');$('unread').textContent=fresh.unread;await loadInbox();});});
let polling=false;setInterval(async()=>{if(!session||document.visibilityState!=='visible'||polling||busy||$('compose-dialog').open)return;polling=true;try{const fresh=await api('bootstrap');if(fresh.user.id!==session.user.id){clearPrivate();await start();return;}session=fresh;senderControls();badge(fresh.unread);noticeSound.observe(await api('inbox',{filter:'all'}),document.visibilityState==='visible');soundLabel();if(items.length<=30)await loadInbox();}catch(e){status(e.message);}finally{polling=false;}},60000);
guard(start);

})();


