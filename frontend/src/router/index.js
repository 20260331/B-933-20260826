import { createRouter, createWebHistory } from 'vue-router'
import Members from '../views/Members.vue'
import Courses from '../views/Courses.vue'
import Bookings from '../views/Bookings.vue'
import Transactions from '../views/Transactions.vue'

const router = createRouter({
    history: createWebHistory(),
    routes: [
        {
            path: '/',
            name: 'members',
            component: Members,
            meta: { title: '会员管理' }
        },
        {
            path: '/courses',
            name: 'courses',
            component: Courses,
            meta: { title: '课程管理' }
        },
        {
            path: '/bookings',
            name: 'bookings',
            component: Bookings,
            meta: { title: '预约管理' }
        },
        {
            path: '/transactions',
            name: 'transactions',
            component: Transactions,
            meta: { title: '交易记录' }
        }
    ]
})

router.beforeEach((to, from, next) => {
    document.title = `${to.meta.title} - 健身房会员管理系统`
    next()
})

export default router
