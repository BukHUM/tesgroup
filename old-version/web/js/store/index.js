import Vue from 'vue'
import Vuex from 'vuex'

import hospital from './hospital'
import factory from './factory'
import tankno from './tankno'
import wastetype from './wastetype'
import users from './users'
import transection from './transection'
import buyitem from './buyitem'
import damage from './damage'
import planstransport from './planstransport'

Vue.use(Vuex)


export default function (/* { ssrContext } */) {
  const Store = new Vuex.Store({
    modules: {
      hospital,
      factory,
      tankno,
      wastetype,
      users,
      transection,
      buyitem,
      damage,
      planstransport,
    },

    // enable strict mode (adds overhead!)
    // for dev mode only
    strict: process.env.DEV
  })

  return Store
}
