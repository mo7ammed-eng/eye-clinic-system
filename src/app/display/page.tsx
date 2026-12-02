'use client';
import { useEffect, useState } from 'react';
import { api } from '@/lib/api';
export default function Display(){
  const [data,setData]=useState<any>(null);
  useEffect(()=>{ const load=()=>api('/queue/display').then(setData).catch(()=>{}); load(); const t=setInterval(load,5000); return ()=>clearInterval(t); },[]);
  return <main className="container"><div className="card" style={{padding:32,marginTop:24,textAlign:'center'}}>
    <div style={{color:'var(--muted)'}}>Now Serving</div>
    <div style={{fontSize:96,fontWeight:900,color:'var(--primary)',lineHeight:1}}>{data?.current?.queue_number ?? '?'}</div>
    <div style={{marginTop:8}} className="badge">{data?.current?.status ?? 'waiting'}</div>
    <h3 style={{marginTop:32}}>Next</h3>
    <div style={{display:'flex',gap:12,justifyContent:'center',flexWrap:'wrap'}}>{(data?.waiting||[]).map((w:any)=><div key={w.queue_number} className="card" style={{padding:'12px 18px',minWidth:72,fontSize:28,fontWeight:800}}>{w.queue_number}</div>)}</div>
  </div></main>;
}
