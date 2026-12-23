import { defineStore } from 'pinia'
import api from '../services/api'
export const useAuthStore = defineStore('auth',{
  state:()=>({user:null,token:localStorage.getItem('token'),roles:[],permissions:[]}),
  actions:{
    async login(email,password){ const r=await api.post('/login',{email,password}); this.token=r.data.token; this.user=r.data.user; this.roles=r.data.roles||[]; this.permissions=r.data.permissions||[]; localStorage.setItem('token',this.token) },
    async me(){ if(!this.token) return; const r=await api.get('/me'); this.user=r.data.user; this.roles=r.data.roles||[]; this.permissions=r.data.permissions||[] },
    logout(){ localStorage.removeItem('token'); this.user=null; this.token=null; this.roles=[]; this.permissions=[] }
  }
})
