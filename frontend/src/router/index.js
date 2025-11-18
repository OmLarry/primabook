import { createRouter, createWebHistory } from 'vue-router'

// --- USER PAGES ---
const Home          = () => import('@/pages/Home.vue')
const BookingItem   = () => import('@/pages/BookingItem.vue')
const BookingOption = () => import('@/pages/BookingOption.vue')
const News          = () => import('@/pages/News.vue')
const Post          = () => import('@/pages/Post.vue')
const About         = () => import('@/pages/About.vue')
const SignUp        = () => import('@/pages/SignUp.vue')
const Login         = () => import('@/pages/Login.vue')

// --- ADMIN PAGES ---
const AdminLayout     = () => import('@/pages/admin/AdminLayout.vue')
const AdminDashboard  = () => import('@/pages/admin/AdminDashboard.vue')
const AdminItems      = () => import('@/pages/admin/AdminItems.vue')
const AdminBanners    = () => import('@/pages/admin/AdminBanners.vue')
const AdminPosts      = () => import('@/pages/admin/AdminPosts.vue')
const AdminPages      = () => import('@/pages/admin/AdminPages.vue')
const AdminOptions    = () => import('@/pages/admin/AdminItemOptions.vue') // <– sudah benar
const AdminUsers      = () => import('@/pages/admin/AdminUsers.vue')

const router = createRouter({
  history: createWebHistory(),
  routes: [
    // --- PUBLIC / USER ---
    { path: '/', name: 'Home', component: Home },
    { path: '/booking/:slug', name: 'BookingItem', component: BookingItem },
    { path: '/booking/:slug/option/:id', name: 'BookingOption', component: BookingOption },
    { path: '/news', name: 'News', component: News },
    { path: '/news/:slug', name: 'Post', component: Post },
    { path: '/about', name: 'About', component: About },
    { path: '/visi-misi', component: () => import('@/pages/VisiMisi.vue') },
    { path: '/signup', name: 'SignUp', component: SignUp },
    { path: '/login', name: 'Login', component: Login },    
    { path: '/booking/payment/:code', name: 'BookingPayment', component: () => import('@/pages/BookingPayment.vue') },

    // --- ADMIN SECTION ---
    {
      path: '/admin',
      component: AdminLayout,
      children: [
        { path: '', name: 'AdminDashboard', component: AdminDashboard },
        { path: 'items', name: 'AdminItems', component: AdminItems },
        { path: 'banners', name: 'AdminBanners', component: AdminBanners },
        { path: 'posts', name: 'AdminPosts', component: AdminPosts },
        { path: 'pages', name: 'AdminPages', component: AdminPages },
        { path: 'bookings', name: 'AdminBookings', component: () => import('@/pages/admin/AdminBookings.vue') },

        // ✅ solusi A: route "AdminOptions" sudah bernama dan aktif
        { path: 'options', name: 'AdminOptions', component: AdminOptions },

        { path: 'users', name: 'AdminUsers', component: AdminUsers },
      ]
    }
  ],
  scrollBehavior() {
    return { top: 0 }
  }
})

export default router
