import axios from 'axios'
const api=axios.create({baseURL:'/api',headers:{Accept:'application/json'}})
api.interceptors.request.use(c=>{const t=localStorage.getItem('token'); if(t) c.headers.Authorization='Bearer '+t; return c})
api.interceptors.response.use(r=>r,e=>{ if(e.response?.status===403 && String(e.response.data?.message||'').startsWith('This account has been disabled')){ localStorage.removeItem('token'); if(location.pathname!=='/login') location.assign('/login') } return Promise.reject(e) })
export default api
