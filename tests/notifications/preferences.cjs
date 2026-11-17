const fs=require('node:fs'),path=require('node:path'),vm=require('node:vm'),assert=require('node:assert/strict');
const source=fs.readFileSync(path.join(__dirname,'../../packages/component/com_opranesimai/media/app/app.js'),'utf8');
const storage=new Map(),events={},elements=new Map(),calls=[];let created=0,unsubscribed=0,prompts=0,subscription=null;
const element=id=>{if(!elements.has(id))elements.set(id,{textContent:'',hidden:false,setAttribute(){}});return elements.get(id);};
class Audio {constructor(){this.state='suspended';}async resume(){this.state='running';}async close(){this.state='closed';}}
const context=vm.createContext({URL,URLSearchParams,Uint8Array,atob,btoa,localStorage:{getItem:k=>storage.get(k)??null,setItem:(k,v)=>storage.set(k,v)},document:{getElementById:element,addEventListener:(n,fn)=>events[n]=fn},window:{PushManager:function(){},Notification:{},AudioContext:Audio},Notification:{permission:'granted',requestPermission:async()=>{prompts++;return 'granted';}},location:{href:'https://example.com/media/com_opranesimai/app/index.html',pathname:'/media/com_opranesimai/app/index.html'},reg:{active:{postMessage:m=>calls.push(m)},pushManager:{getSubscription:async()=>subscription,subscribe:async()=>{created++;subscription={endpoint:'https://fcm.googleapis.com/test',unsubscribe:async()=>{unsubscribed++;subscription=null;}};return subscription;}}}});
// Functions are in an IIFE. Expose only test entry points from the actual source.
const harness=source.slice(0,source.indexOf('async function start(){'))+`\napi=async(action)=>({saved:true});registration=reg;session={user:{id:1},publicKey:'BAAA'};
 globalThis.test={preference,savePreference,pushState,togglePush,unlockSound,noticeSound,set:(name,v)=>{if(name==='sound')soundWanted=v;else pushWanted=v;},user:id=>session.user.id=id};})();`;
vm.runInContext(harness,context);
(async()=>{
 const t=context.test;assert.equal(t.preference('sound'),true);assert.equal(t.preference('push'),true);
 await t.pushState();assert.equal(created,1);assert.equal(prompts,0);assert.equal(element('push').textContent,'Išjungti pranešimus');
 await t.pushState();assert.equal(created,1,'Existing subscriptions reused');
 await t.togglePush();assert.equal(unsubscribed,1);assert.equal(t.preference('push'),false);
 await t.pushState();assert.equal(created,1,'Opt-out prevents automatic resubscription');
 t.user(2);assert.equal(t.preference('push'),true,'Preference belongs to account');t.user(1);
 t.savePreference('sound',false);assert.equal(t.preference('sound'),false);t.set('sound',false);events.pointerdown({target:{id:'list'}});assert.equal(t.noticeSound.active(),false);
 t.set('sound',true);events.pointerdown({target:{id:'list'}});await Promise.resolve();assert.equal(t.noticeSound.active(),true,'First interaction unlocks audio without separate Sound click');
 context.Notification.permission='default';t.set('push',true);await t.pushState();assert.equal(prompts,0,'No unsolicited permission request');assert.equal(created,1);
 assert.match(element('push').textContent,/Leisti/);
 console.log('PASS: defaults on, persistent per-account opt-out, granted permission auto-subscribe, no repeated subscription, gesture audio unlock, no permission prompt without click.');
})().catch(e=>{console.error(e);process.exitCode=1;});
