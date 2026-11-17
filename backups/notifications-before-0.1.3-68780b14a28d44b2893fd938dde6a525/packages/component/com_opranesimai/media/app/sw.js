'use strict';
const CACHE='opranesimai-shell-0.1.2';
const ASSETS=['./index.html','./app.css','./app.js','./sound.js','./manifest.webmanifest','./icon-192.png','./icon-512.png'];
self.addEventListener('install',event=>event.waitUntil(caches.open(CACHE).then(cache=>cache.addAll(ASSETS))));
self.addEventListener('activate',event=>event.waitUntil(caches.keys().then(keys=>Promise.all(keys.filter(k=>k.startsWith('opranesimai-shell-')&&k!==CACHE).map(k=>caches.delete(k)))).then(()=>self.clients.claim())));
self.addEventListener('fetch',event=>{
 const url=new URL(event.request.url);
 // Never intercept Joomla API, login, or other private requests.
 if(event.request.method!=='GET'||url.search||!ASSETS.some(p=>new URL(p,self.registration.scope).href===url.href)){return;}
 event.respondWith(fetch(event.request).catch(()=>caches.match(event.request)));
});
self.addEventListener('push',event=>event.waitUntil(self.registration.showNotification('oPranešimai',{body:'Gavote naują pranešimą. Atverkite savo dėžutę.',icon:'./icon-192.png',badge:'./icon-192.png',tag:'opranesimai-inbox',silent:false,renotify:true,data:{url:new URL('index.html',self.registration.scope).href}})));
self.addEventListener('notificationclick',event=>{
 event.notification.close();const target=new URL('index.html',self.registration.scope).href;
 event.waitUntil(self.clients.matchAll({type:'window',includeUncontrolled:true}).then(async clients=>{const client=clients.find(c=>c.url===target);if(client){return client.focus();}return self.clients.openWindow(target);}));
});
