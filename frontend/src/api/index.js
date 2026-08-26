import axios from 'axios'

const API_BASE_URL = import.meta.env.VITE_API_URL || '/api'

const api = axios.create({
    baseURL: API_BASE_URL,
    timeout: 10000,
    headers: {
        'Content-Type': 'application/json',
    },
})

// 请求拦截器
api.interceptors.request.use(
    (config) => {
        return config
    },
    (error) => {
        return Promise.reject(error)
    }
)

// 响应拦截器
api.interceptors.response.use(
    (response) => {
        return response.data
    },
    (error) => {
        console.error('API Error:', error)
        return Promise.reject(error)
    }
)

export default {
    // 会员相关
    members: {
        list: (params) => api.get('/members', { params }),
        get: (id) => api.get(`/members/${id}`),
        create: (data) => api.post('/members', data),
        update: (id, data) => api.put(`/members/${id}`, data),
        delete: (id) => api.delete(`/members/${id}`),
        search: (keyword) => api.get(`/members/search/${keyword}`),
    },

    // 课程相关
    courses: {
        list: (params) => api.get('/courses', { params }),
        get: (id) => api.get(`/courses/${id}`),
        create: (data) => api.post('/courses', data),
        update: (id, data) => api.put(`/courses/${id}`, data),
        delete: (id) => api.delete(`/courses/${id}`),
    },

    // 预约相关
    bookings: {
        list: (params) => api.get('/bookings', { params }),
        getByMember: (memberId) => api.get(`/bookings/member/${memberId}`),
        create: (data) => api.post('/bookings', data),
        cancel: (id) => api.delete(`/bookings/${id}`),
    },

    // 交易相关
    transactions: {
        list: (params) => api.get('/transactions', { params }),
        getByMember: (memberId) => api.get(`/transactions/member/${memberId}`),
        recharge: (data) => api.post('/transactions/recharge', data),
    },
}
