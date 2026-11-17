const fs=require('node:fs'),path=require('node:path'),vm=require('node:vm'),assert=require('node:assert/strict');
const source=fs.readFileSync(path.join(__dirname,'../../packages/component/com_opranesimai/media/app/sw.js'),'utf8');
function worker({count=3,status=200,network=false,supported=true,muted=false}={}){
 const events={},shown=[],badges=[],requests=[];let closed=0;
 const scope='https://example.com/sub/media/com_opranesimai/app/';
 const context={caches:{open:async()=>({match:async()=>({text:async()=>muted?'off':'on'}),put:async()=>{}})},Response,URL,URLSearchParams,AbortController,setTimeout,clearTimeout,fetch:async(url,options)=>{
  requests.push({url,options});if(network)throw Error('offline');return {status,ok:status===200,json:async()=>({ok:true,data:{unread:count}})};
 },self:{registration:{scope,showNotification:async(title,options)=>shown.push({title,...options}),getNotifications:async()=>[{close:()=>closed++}]},navigator:supported?{setAppBadge:async n=>badges.push(n),clearAppBadge:async()=>badges.push(0)}:{},clients:{matchAll:async()=>[],openWindow:async()=>{}},addEventListener:(name,handler)=>events[name]=handler}};
 vm.runInNewContext(source,context);
 return {shown,badges,requests,get closed(){return closed;},async event(type,data={}){let pending;events[type]({...data,waitUntil:p=>pending=p});await pending;}};
}
(async()=>{
 const w=worker();await w.event('push');assert.deepEqual(w.badges,[3]);assert.match(w.shown[0].body,/3/);assert.equal(w.shown[0].silent,false);assert.equal(w.requests[0].options.cache,'no-store');assert.equal(w.requests[0].options.credentials,'same-origin');assert.equal(w.requests[0].url.pathname,'/sub/index.php');assert.equal(w.requests[0].url.searchParams.get('action'),'badge');
 for(const options of [{network:true},{status:500},{count:-1},{count:'3'}]){const fallback=worker(options);await fallback.event('push');assert.equal(fallback.shown.length,1);assert.deepEqual(fallback.badges,[]);}
 const guest=worker({status:401});await guest.event('push');assert.deepEqual(guest.badges,[0]);assert.match(guest.shown[0].body,/Prisijunkite/);
 const quiet=worker({muted:true});await quiet.event('push');assert.equal(quiet.shown[0].silent,true);
 const android=worker({supported:false});await android.event('push');assert.equal(android.shown.length,1);
 const zero=worker({count:0});await zero.event('message',{source:{url:'https://example.com/sub/media/com_opranesimai/app/index.html'},data:{type:'refresh-badge'}});assert.deepEqual(zero.badges,[0]);assert.equal(zero.closed,1);
 const clear=worker();await clear.event('message',{source:{url:'https://example.com/sub/media/com_opranesimai/app/index.html'},data:{type:'clear-private'}});assert.deepEqual(clear.badges,[0]);assert.equal(clear.closed,1);assert.equal(clear.requests.length,0);
 const foreign=worker();await foreign.event('message',{source:{url:'https://evil.example/'},data:{type:'refresh-badge'}});assert.equal(foreign.requests.length,0);
 // No window clients are present in these tests: push is independent of an open app.
 console.log('PASS: closed-app push, count, no-store auth, Android fallback, offline/error/401 fallback, clear on read/logout, foreign messages rejected.');
})().catch(e=>{console.error(e);process.exitCode=1;});
