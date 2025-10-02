 <template>
    <q-layout view="hHh Lpr lff" container style="" class="shadow-2 q-layout" >
      <q-header elevated class="q-header" v-if="true">
        <q-toolbar>
          <q-btn flat @click="drawer = !drawer" round dense icon="menu" />
          <q-toolbar-title class="row">
            <div class="col-2 companyName">T.E.S.GROUP</div>
            <div id="headerPageNAME" class="col-8 text-center .pagename"></div>
            <div class="col-2 text-right" @click="logOut()">
              <div v-if="userName.full_name!=''">
                <div class="userName">
                  {{userName.full_name}}
                </div>
                <img :src="userName.img" alt="" class="imgUser">
              </div>
              <div v-if="userName.full_name==''">
                Login
              </div>
            </div>
          </q-toolbar-title>
        </q-toolbar>
      </q-header>

      <q-drawer
        v-if="GetterShowMenu"
        
        v-model="drawer"
        show-if-above

        :mini="miniState"
        @mouseover="miniState = false"
        @mouseout="miniState = true"
        mini-to-overlay

        :width="280"
        :breakpoint="500"
        bordered
        content-class="q-drawer12"
      >
        <q-scroll-area class="fit" v-if="GetterShowMenu">
          <q-list padding >

            <q-item :active="menu=='user'" @click="menu_click('user')" clickable v-ripple>
              <q-item-section avatar>
                <q-icon name="supervisor_account" size="md" />
              </q-item-section>

              <q-item-section>
                ผู้ใช้งาน
              </q-item-section>
            </q-item>

            <q-item :active="menu=='hospital'" @click="menu_click('hospital')" clickable v-ripple>
              <q-item-section avatar>
                <q-icon name="local_hospital" size="md" />
              </q-item-section>

              <q-item-section>
                โรงพยาบาล
              </q-item-section>
            </q-item>

            <q-item :active="menu=='factory'" @click="menu_click('factory')" clickable v-ripple>
              <q-item-section avatar>
                <q-icon name="whatshot" size="md" />
              </q-item-section>

              <q-item-section>
                โรงกำจัดมูลฝอย
              </q-item-section>
            </q-item>

            <!-- <q-separator /> -->

            <!-- <q-item :active="menu=='tank'" @click="menu_click('tank')" clickable v-ripple>
              <q-item-section avatar>
                <q-icon name="delete_sweep" size="md" />
              </q-item-section>

              <q-item-section>
                เบอร์ถัง
              </q-item-section>
            </q-item> -->

            <!-- <q-separator /> -->

            <q-item :active="menu=='type'" @click="menu_click('type')" clickable v-ripple>
              <q-item-section avatar>
                <q-icon name="ballot" size="md" />
              </q-item-section>

              <q-item-section>
                ประเภทมูลฝอย
              </q-item-section>
            </q-item>


            <!-- <q-separator /> -->

            <!-- <q-item :active="menu=='transection'" @click="menu_click('plans')" clickable v-ripple>
              <q-item-section avatar>
                <q-icon name="queue" size="md" />
              </q-item-section>

              <q-item-section>
                แผนงานเก็บขน
              </q-item-section>
            </q-item> -->

            <!-- <q-separator /> -->

            <q-item :active="menu=='transection'" @click="menu_click('trans')" clickable v-ripple>
              <q-item-section avatar>
                <q-icon name="queue" size="md" />
              </q-item-section>

              <q-item-section>
                บันทึกรายการ
              </q-item-section>
            </q-item>

            <!-- <q-separator /> -->

            <q-item :active="menu=='menu_qrcode'" @click="menu_click('menu_qrcode')" clickable v-ripple>
              <q-item-section avatar>
                <i class="fas fa-qrcode" style="font-size:24pt;"></i>
                <!-- <q-icon name="qrcode" size="md" /> -->
              </q-item-section>

              <q-item-section>
                การอัพเดท , สร้างQrCode
              </q-item-section>
            </q-item>            

            <!-- <q-separator /> -->

            <q-item :active="menu=='report'" @click="menu_click('report')" clickable v-ripple>
              <q-item-section avatar>
                <q-icon name="list_alt" size="md" />
              </q-item-section>

              <q-item-section>
                รายงาน
              </q-item-section>
            </q-item>

          </q-list>
        </q-scroll-area>
      </q-drawer>

      <!-- <q-page-container>
        <q-page padding>
          <p v-for="n in 15" :key="n">
            Lorem ipsum dolor sit amet consectetur adipisicing elit. Fugit nihil praesentium molestias a adipisci, dolore vitae odit, quidem consequatur optio voluptates asperiores pariatur eos numquam rerum delectus commodi perferendis voluptate?
          </p>
        </q-page>
      </q-page-container> -->


    <q-dialog v-model="promptQRCODE" persistent>
      <q-card style="min-width: 350px">
        <q-card-section>
          <div class="text-h6">Your Password</div>
        </q-card-section>

        <q-card-section class="q-pt-none">
          <q-input dense v-model="passwordPERMIT" type="password" autofocus @keyup.enter="prompt = false" />
        </q-card-section>

        <q-card-actions align="right" class="text-primary">
          <q-btn flat label="Cancel" v-close-popup />
          <q-btn flat label="Goto Page" v-close-popup @click="checkPERMIT()" />
        </q-card-actions>
      </q-card>
    </q-dialog>


      <q-page-container class="q-page-container">
        <router-view></router-view>
      </q-page-container>

    <preparedata ref="prepare"></preparedata>
    </q-layout>


</template>

<script>
import * as host from '../store/host';
import preparedata from './prepare.data';
import { mapGetters } from 'vuex';
export default {
  components:{
      preparedata
  },
  data () {
    return {
      passwordPERMIT:'',
      promptQRCODE:false,
      drawer: false,
      miniState: true,
      menu:'',
      //showMenu: true,
    }
  },
  computed:{
    ...mapGetters({
        GetterUsers: 'users/GetterDataLogin',
        GetterShowMenu: 'users/GetterShowMenu',
        GetterDepartment: 'users/GetterDepartment',
    }),
    userName(){
      // console.log(this.GetterUsers);
      let uName = {full_name:'',img:''};
       if(this.GetterUsers.length>0){
         uName.full_name = this.GetterUsers[0].full_name;
         uName.img = host.imgItemURL + this.GetterUsers[0].user_img;
       }
      return uName;
    }
  },
  mounted() {
    this.chkLogin();
    //this.$refs.prepare.load();
},
  methods: {
    checkPERMIT(){
      if(this.passwordPERMIT == 'tes2020'){this.$router.push('/menuqrcode');};      
      if(this.passwordPERMIT == 'ะำห2020'){this.$router.push('/menuqrcode');};      
    },
    menu_click(v){
      //console.log(this.GetterUsers);
      if(this.GetterUsers.length==0){
        if(this.$router.currentRoute.path != '/login'){this.$router.push('/login');};
        return;
      }
      
      this.menu = v;
      switch (v){
        case '':
          return;
        case 'user':
          if(this.$router.currentRoute.path != '/user'){this.$router.push('/user');};
          return;
        case 'hospital':
          if(this.$router.currentRoute.path != '/hospital'){this.$router.push('/hospital');};
          return;
        case 'factory':
          if(this.$router.currentRoute.path != '/factory'){this.$router.push('/factory');};
          return;
        case 'tank':
          if(this.$router.currentRoute.path != '/tankno'){this.$router.push('/tankno');};
          return;
        case 'type':
          if(this.$router.currentRoute.path != '/wastetype'){this.$router.push('/wastetype');};
          return;
        case 'plans':
          if(this.$router.currentRoute.path != '/plans'){this.$router.push('/plans');};
          return;          
        case 'trans':
          if(this.$router.currentRoute.path != '/trans'){this.$router.push('/trans');};
          return;
        case 'menu_qrcode':
          this.passwordPERMIT = '';
          this.promptQRCODE = true;
          return;          
        case 'report':
          window.open(host.hostPDFURL + 'AUTH.aspx?a=' + this.GetterUsers[0].uname , '_blank');
          // if(this.$router.currentRoute.path != '/report'){this.$router.push('/reports/1');};
          return;
      }
    },
    logOut(){
      localStorage.removeItem(host.tokenName);
      localStorage.removeItem(host.secretCode);
      this.$store.commit('users/setUser',[]);
      this.$router.push('/login');
      this.$store.commit('users/setShowMenu',false);
    },
    chkLogin(){
      let page = '/';
      let cur_page = this.$router.currentRoute.path.toString();
      if(cur_page.substring(1,8)=='reports'){
        
        this.$store.commit('users/setShowMenu',false);
        page = cur_page;
      }
      this.$store.dispatch('users/chkLocalToken',page)
      .then(res =>{
        if(res.data.fnsuccess==true){
          this.$refs.prepare.load().then((v)=>{
            console.log('load: ->' + v);
            if(v==false){
              this.$router.push('/login');
            } else{
              this.$store.commit('users/setShowMenu',true);
            }
          });
        }
        //console.log(res);
      })
      .catch(err =>{
        console.log(err);
      })
    },
  },
}

</script>

<style scoped>
.q-header{
    background:linear-gradient(orangered, rgb(255, 138, 95));
    color: white;
}
.q-drawer{
    background-color: rgba(255, 68, 0, 0.5);
    color: orangered;
}
.q-layout{
  height: 100vh;
}
.q-page-container{
  background-color: rgba(240, 240, 240, 0.5);
}
.companyName{
  position: relative;
  /*top: 12px;*/
}
.pagename{
  font-size: 14pt;
}
.imgUser{
  margin-top: -10px;
  margin-left: -53px;
  /*height:65px;*/
  min-height: 65px;
  width:65px;
  border-radius: 50px 50px;
  cursor: pointer;
  position: absolute;
  z-index: 999;
  border:solid 3px white;
  box-shadow: 0px 0px 8px black;
  background-color: rgba(255, 255, 255, 0.5);
}
.userName{
  font-size:8pt;
  display:inline-block;
  position: relative;
  top: 0px;
  left: -65px;
  cursor: pointer;
}
</style>