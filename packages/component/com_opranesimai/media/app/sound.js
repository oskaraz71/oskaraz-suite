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
