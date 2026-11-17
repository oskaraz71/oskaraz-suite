'use strict';
const CACHE='opranesimai-shell-0.3.2';
const ASSETS=['./index.html','./app.css?v=0.3.2','./app.js?v=0.3.2','./manifest.webmanifest','./icon-192.png','./icon-512.png'];
self.addEventListener('install',event=>event.waitUntil(caches.open(CACHE).then(cache=>cache.addAll(ASSETS))));
self.addEventListener('activate',event=>event.waitUntil(caches.keys().then(keys=>Promise.all(keys.filter(k=>k.startsWith('opranesimai-shell-')&&k!==CACHE).map(k=>caches.delete(k)))).then(()=>self.clients.claim())));
self.addEventListener('fetch',event=>{
 const url=new URL(event.request.url);
 // Never intercept Joomla API, login, or other private requests.
 if(event.request.method!=='GET'||!ASSETS.some(p=>new URL(p,self.registration.scope).href===url.href)){return;}
 event.respondWith(fetch(event.request).catch(()=>caches.match(event.request)));
});
async function unreadCount(){
 const url=new URL('../../../index.php',self.registration.scope);
 url.search=new URLSearchParams({option:'com_opranesimai',task:'api.request',format:'raw',action:'badge'});
 const abort=new AbortController(),timeout=setTimeout(()=>abort.abort(),4000);
 try{
  const response=await fetch(url,{credentials:'same-origin',cache:'no-store',headers:{Accept:'application/json'},signal:abort.signal});
  if(response.status===401)return null;
  if(!response.ok)throw new Error('Badge unavailable');
  const result=await response.json(),count=result.data?.unread;
  if(!result.ok||!Number.isSafeInteger(count)||count<0)throw new Error('Invalid badge');
  return count;
 }finally{clearTimeout(timeout);}
}
async function badge(count){
 try{if(self.navigator.setAppBadge){if(count)await self.navigator.setAppBadge(count);else await self.navigator.clearAppBadge();}}catch{}
}
async function closeNotifications(){
 const notices=await self.registration.getNotifications({tag:'opranesimai-inbox'});notices.forEach(n=>n.close());
}
const SETTINGS='opranesimai-device-settings';
const soundURL=new URL('./sound-preference',self.registration.scope).href;
async function soundEnabled(){try{const saved=await (await caches.open(SETTINGS)).match(soundURL);return !saved||(await saved.text())!=='off';}catch{return true;}}
async function push(){
 let count;
 try{count=await unreadCount();}catch{/* Network failure must not suppress the visible push. */}
 if(count!==undefined)await badge(count||0);
 // Always visible: userVisibleOnly and iOS forbid silent background pushes.
 const body=count===null?'Gavote pranešimą. Prisijunkite ir atverkite savo dėžutę.':
  count===0?'Pranešimų dėžutė atnaujinta. Visi pranešimai perskaityti.':
  Number.isInteger(count)?'Neperskaitytų pranešimų: '+count+'. Atverkite savo dėžutę.':
  'Gavote naują pranešimą. Atverkite savo dėžutę.';
 await self.registration.showNotification('oPranešimai',{body,icon:'./icon-192.png',badge:'./icon-192.png',tag:'opranesimai-inbox',silent:!(await soundEnabled()),renotify:true,data:{url:new URL('index.html',self.registration.scope).href}});
 const clients=await self.clients.matchAll({type:'window'});clients.forEach(client=>client.postMessage({type:'inbox-updated'}));
}
self.addEventListener('push',event=>event.waitUntil(push()));
self.addEventListener('message',event=>{
 if(!event.source?.url?.startsWith(self.registration.scope))return;
 if(event.data?.type==='sound-preference'&&typeof event.data.enabled==='boolean')event.waitUntil(caches.open(SETTINGS).then(cache=>cache.put(soundURL,new Response(event.data.enabled?'on':'off'))));
 if(event.data?.type==='clear-private')event.waitUntil(Promise.all([badge(0),closeNotifications()]));
 if(event.data?.type==='refresh-badge')event.waitUntil((async()=>{
  try{const count=await unreadCount();await badge(count||0);if(!count)await closeNotifications();}catch{}
 })());
});
self.addEventListener('notificationclick',event=>{
 event.notification.close();const target=new URL('index.html',self.registration.scope).href;
 event.waitUntil(self.clients.matchAll({type:'window',includeUncontrolled:true}).then(async clients=>{const client=clients.find(c=>new URL(c.url).pathname===new URL(target).pathname);if(client){await client.focus();client.postMessage({type:'inbox-updated'});return;}return self.clients.openWindow(target);}));
});
