import qrcodebin from 'pages/qrcode/bins/bin.page.vue';
import report1 from 'pages/reports/report1/report1.page.vue';

const routes = [
  {
    path: '/', component: () => import('layouts/MainLayout.vue'),

    children: [
      { path: '', component: () => import('pages/Index.vue') },
      { path: '/hospital', component: () => import('pages/hospital/hospital.page.vue') },
      { path: '/factory', component: () => import('pages/factory/factory.page.vue') },
      { path: '/tankno', component: () => import('pages/tankno/tankno.page.vue') },
      { path: '/wastetype', component: () => import('pages/wastetype/wastetype.page.vue') },
      { path: '/user', component: () => import('pages/user/user.page.vue') },
      { path: '/login', component: () => import('pages/login/login.page.vue') },
      { path: '/trans', component: () => import('pages/transectionbyplan/transection.page.vue') },
      // { path: '/trans', component: () => import('pages/transection/transection.page.vue') },
      { path: '/menuqrcode', component: () => import('pages/qrcode/menu.page.vue') },
      { path: '/contract', component: () => import('pages/contract/contract.page.vue') },

      { path: '/buyitem/bin', component: () => import('pages/qrcode/buyitem/buyitem.page.vue') },
      { path: '/buyitem/car', component: () => import('pages/qrcode/buyitem/buyitem.page.vue') },
      // { path: '/buyitem/user', component: () => import('pages/qrcode/buyitem/buyitem.page.vue') },
      { path: '/buyitem/other', component: () => import('pages/qrcode/buyitem/buyitem.page.vue') },

      { path: '/damage/bin', component: () => import('pages/qrcode/damage/damage.page.vue') },
      { path: '/plans', component: () => import('pages/plans/plans.page.vue') },

      { name: 'qrcodebin', path: '/qrcode/bin', component: qrcodebin, props: true },

      { name: 'report1', path: '/reports/1', component: report1, props: true },

    ]
  }
]

// Always leave this as last one
if (process.env.MODE !== 'ssr') {
  routes.push({
    path: '*',
    component: () => import('pages/Error404.vue')
  })
}

export default routes
