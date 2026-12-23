import axios from 'axios'
const api=axios.create({baseURL:'/api',headers:{Accept:'application/json'}})
api.interceptors.request.use(c=>{const t=localStorage.getItem('token'); if(t) c.headers.Authorization='Bearer '+t; return c})
export default api
