'use client';
import { createContext, useContext, useEffect, useState } from 'react';
import { api, clearToken, getToken, setToken } from './api';

type User = { id:number; name:string; email:string; phone?:string|null; roles:string[] };
type AuthCtx = { user: User|null; loading:boolean; login:(email:string,password:string)=>Promise<void>; logout:()=>Promise<void>; hasRole:(...r:string[])=>boolean; };
const Ctx = createContext<AuthCtx>(null as any);

export function AuthProvider({children}:{children:React.ReactNode}) {
  const [user,setUser]=useState<User|null>(null);
  const [loading,setLoading]=useState(true);
  useEffect(()=>{(async()=>{
    const t=getToken(); if(!t){setLoading(false);return;}
    try{ const r=await api<{user:User}>('/auth/me'); setUser(r.user);} catch{ clearToken(); }
    finally{ setLoading(false); }
  })();},[]);
  async function login(email:string,password:string){ const r=await api<{token:string;user:User}>('/auth/login',{method:'POST',body:JSON.stringify({email,password})}); setToken(r.token); setUser(r.user); }
  async function logout(){ try{ await api('/auth/logout',{method:'POST'});} catch{} clearToken(); setUser(null); }
  const hasRole=(...r:string[])=>!!user && r.some(x=>user.roles.includes(x));
  return <Ctx.Provider value={{user,loading,login,logout,hasRole}}>{children}</Ctx.Provider>;
}
export function useAuth(){ return useContext(Ctx); }
