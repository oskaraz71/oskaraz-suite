const fs=require('node:fs'),path=require('node:path'),vm=require('node:vm'),assert=require('node:assert/strict');
const source=fs.readFileSync(path.join(__dirname,'../../packages/component/com_opranesimai/media/app/app.js'),'utf8');
const prefix=source.slice(0,source.indexOf('let session='));
const loginCode=source.match(/const login=new URL\('index\.php',root\);[^\n]+/)[0];
function run(href){let redirected=null;const link={};const parsed=new URL(href);const context=vm.createContext({URL,URLSearchParams,btoa,document:{getElementById:()=>link},location:{href,pathname:parsed.pathname,replace:url=>{redirected=url;}}});vm.runInContext(prefix+loginCode+'\n})();',context);return {redirected,login:link.href};}
for(const [input,canonical,home] of [
 ['https://example.com//media/com_opranesimai/app/index.html','https://example.com/media/com_opranesimai/app/index.html','/'],
 ['https://example.com///media//com_opranesimai/app/index.html?v=0.1.5','https://example.com/media/com_opranesimai/app/index.html?v=0.1.5','/'],
 ['https://example.com/joomla//media/com_opranesimai/app/index.html','https://example.com/joomla/media/com_opranesimai/app/index.html','/joomla/'],
 ['https://example.com/media/com_opranesimai/app/index.html','https://example.com/media/com_opranesimai/app/index.html','/'],
 ['https://example.com//media/com_opranesimai/app/index.html?next=https://example.net//x','https://example.com/media/com_opranesimai/app/index.html?next=https://example.net//x','/']
]){
 const first=run(input);assert.equal(first.redirected,input===canonical?null:canonical);
 const result=run(canonical);assert.equal(result.redirected,null);assert.equal(result.login.pathname,home+'index.php');
 assert.equal(atob(result.login.searchParams.get('return')),home+'media/com_opranesimai/app/index.html');
 assert.equal(result.login.origin,'https://example.com');assert.equal(result.login.searchParams.get('task'),'session.login');assert.equal(result.login.searchParams.get('format'),'raw');
}
console.log('PASS: duplicate slashes, canonical launch, Joomla subdirectory, preserved query, safe login and return URLs.');
