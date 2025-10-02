<template>
    <q-page>
        <div class="my-page">
            <div class="q-pa-md">

              <div class="dv-btn-new">
                <q-btn class="btn-new" round color="secondary" icon="add" size="lg" v-if="user_permit.insert" @click="addNewData()" >
                  <q-tooltip>เพิ่มรายการใหม่</q-tooltip>                
                </q-btn>
              </div>

              <div style="text-align: left; height:0px; position: relative; z-index:9; width: 100%; left:230px; top:15px; ">
                <div class="dv-select-search">
                    <q-select dense filled v-model="searchCOL" :options="options_search" label="ค้นหา" />
                </div>
                <div class="dv-txt-search">
                    <q-input standout="bg-teal text-white" v-model="txtSearch" dense label="ข้อความ" @change="getData()"  />
                </div>
              </div>


              <q-table
                title="ผู้ใช้งาน"
                :data="data"
                :columns="columns"
                row-key="id"
              >

                <template v-slot:header="props">
                  <q-tr :props="props">
                    <q-th
                      v-for="col in props.cols"
                      :key="col.name"
                      :props="props"
                    >
                      {{ col.label }}
                    </q-th>
                    <q-th auto-width />
                  </q-tr>
                </template>

                <template v-slot:body="props">
                  <q-tr :props="props">
                    <q-td
                      v-for="col in props.cols"
                      :key="col.name"
                      :props="props"
                    >
                        <div :class="props.row.inactive==false ? 'inactive-false':''">{{col.value}}</div>
                        <!-- <div>{{col.value}}</div> -->
                    </q-td>
                    <q-td auto-width>
                      <q-btn class="btn-edit" size="sm" round color="primary" icon="create" @click="editData(props.row)" >
                        <q-tooltip>แก้ไขรายการ</q-tooltip>
                      </q-btn>
                    </q-td>
                  </q-tr>
                </template>
              </q-table>
            </div>
        </div>

        <!-- ------------------------------------------ Dialog ------------------------------------------------------- -->
        <q-dialog v-model="openedDialog" persistent >
          <q-card style="width: 700px; max-width: 80vw;">
            <q-card-section class="row items-center q-pb-none">
              <div class="text-h6">ข้อมูลผู้ใช้งาน ({{actMode}})</div>
              <q-space />
              <q-btn icon="close" flat round dense v-close-popup />
            </q-card-section>            

            <q-separator />

            <q-card-section style="max-height: 60vh;" class="scroll">
              <!-- <p v-for="n in 15" :key="n">Lorem ipsum dolor sit amet consectetur adipisicing elit. Rerum repellendus sit voluptate voluptas eveniet porro. Rerum blanditiis perferendis totam, ea at omnis vel numquam exercitationem aut, natus minima, porro labore.</p> -->
              <q-input standout="bg-teal text-white" v-model="users.uname" dense label="ชื่อเข้าใช้งาน"  /><br>
              <q-input standout="bg-teal text-white" v-model="users.full_name" dense label="ชื่อ-นามสกุลผู้ใช้งาน"  /><br>
              <q-input standout="bg-teal text-white" v-model="users.phone" dense label="เบอร์โทร"  /><br>
              <q-input standout="bg-teal text-white" v-model="users.email" dense label="อีเมล์"  /><br>
              <q-input standout="bg-teal text-white" v-model="users.user_code" dense label="รหัสพนักงาน"  /><br>
              <q-input standout="bg-teal text-white" v-model="users.qrcode" dense label="QR-CODE ... (หากว่างไว้ระบบจะสร้างให้อัตโนมัติ)" /><br>
              
              
              <!-- ตำแหน่งงาน -->
              <q-select
                filled
                v-model="users.user_level"
                :options="options_users_level"
                dense
                label="ตำแหน่งงาน"
              >
              <!-- <q-select
                filled
                v-model="users.level"
                use-input
                hide-selected
                fill-input
                @filter="filterFn_users_level"
                input-debounce="0"
                :options="options_users_level"
                dense
                label="ตำแหน่งงาน"
              > -->

                <template v-slot:no-option>
                  <q-item>
                    <q-item-section class="text-grey">
                      ไม่พบข้อมูล
                    </q-item-section>
                  </q-item>
                </template>
              </q-select><br>


              <q-input standout="bg-teal text-white" v-model="users.note" dense label="หมายเหตุ"  /><br>
              


              <!-- <q-uploader
                label="New Uploader"
                auto-upload
                :url="getUrl"
                multiple
                accept=".jpg, .png, .pdf, image/*"
              /><br> -->
    

              <div id="dv-image">
                  <div id="dv-user-img">
                    <div id="dv-user-img-sub">
                      <!-- <q-img :src="path_image + 'img' + users.id + '/' + users.user_img"></q-img> -->
                      <q-img :src="users.user_img.substr(0,3)!='img' ? path_image + users.user_img : path_image + 'img' + users.id + '/' + users.user_img"></q-img>
                    </div>
                  </div>

                  <!-- ----------------UPLOAD IMAGE-------------------->
                  <div id="dv-upload">
                      <q-uploader
                        label="โหลดรูปใหม่"
                        accept=".jpg, .png, .pdf, image/*"
                        url=""
                        @added="file_selected"
                      />
                  </div>
                  <!-- ------------------------------------------------>
                  <div style="clear: both;"></div>
                  {{users.user_img.substr(0,3)}}
              </div>



              <q-input standout="bg-teal text-white" readonly v-model="users.user_img" dense label="รูปภาพ"  /><br>

              
              <q-toggle size="lg" v-model="users.inactive" class="q-toggle" />
              <q-input standout="bg-teal text-white" v-model="users.inactive" dense label="สถานะใช้งาน" style="width:150px;" readonly />

              <br><q-input standout="bg-teal text-white" readonly v-model="update_by" dense label="วันที่แก้ไขล่าสุด"  /><br>

            </q-card-section><br>

            <q-separator />

            <q-card-actions align="right" >
                <q-btn flat label="บันทึกข้อมูล" color="primary" v-if="user_permit.update" @click="secondDialog=true"/>
                <q-btn flat label="ยกเลิกการบันทึก" class="cancel" v-close-popup/>
            </q-card-actions>
          </q-card>
        </q-dialog>
        <!-- -------------------------------------------------------------------------------------------------------- -->


        <!-- ------------------------------------------ Dialog ------------------------------------------------------- -->
        <q-dialog v-model="secondDialog" persistent transition-show="scale" transition-hide="scale">
          <q-card class="bg-teal text-white" style="width: 300px">
            <q-card-section>
              <div class="text-h6">บันทึกข้อมูล</div>
            </q-card-section>

            <q-card-section class="q-pt-none">
              ยืนยันการบันทึกข้อมูล คลิก ยืนยัน !!!
            </q-card-section>

            <q-card-actions align="right" class="bg-white text-teal">
              <q-btn flat label="ยืนยัน" color="primary" @click="saveData();secondDialog=false;" />
              <q-btn flat label="ย้อนกลับ" class="cancel" v-close-popup />
            </q-card-actions>
          </q-card>
        </q-dialog>
        <!-- -------------------------------------------------------------------------------------------------------- -->


    </q-page>
</template>

<script>
import { mapGetters } from 'vuex';
import * as myfunc from '../../store/host';
import { Loading,QSpinnerGears } from 'quasar';
export default {
    data() {
        return {
          user_permit:{
            open:false,
            insert:false,
            update:false,
          },
          update_by:'',


          actMode: '',
          openedDialog: false,
          secondDialog: false,
          txtSearch:'',
          columns: [
              {
              name: 'uname',
              required: true,
              label: 'ชื่อเข้าใช้งาน',
              align: 'left',
              field: 'uname',
              //field: row => row.hospital_code,
              //format: val => `${val}`,
              sortable: true,
              style: 'width: 100px',
              },
              {
              name: 'full_name',
              align: 'left',
              label: 'ชื่อ-นามสกุลผู้ใช้งาน',
              field: 'full_name',
              sortable: true,
              classes: 'col-hospital-name',
              },
              {
              name: 'phone',
              align: 'left',
              label: 'เบอร์โทร',
              field: 'phone',
              sortable: true,
              //classes: 'col-hospital-name',
              style: 'max-width: 200px',
              },
              {
              name: 'email',
              align: 'left',
              label: 'อีเมล์',
              field: 'email',
              sortable: true,
              //classes: 'col-hospital-name',
              style: 'max-width: 200px',
              },
              // {
              // name: 'user_img',
              // required: true,
              // label: 'รูปภาพ',
              // align: 'left',
              // field: 'user_img',
              // //field: row => row.hospital_code,
              // //format: val => `${val}`,
              // sortable: true,
              // style: 'font-size:5pt;',
              // },              // {
              // name: 'iron',
              // label: 'Iron (%)',
              // field: 'iron',
              // sortable: true,
              // sort: (a, b) => parseInt(a, 10) - parseInt(b, 10)
              // }
          ],
          data: [],
          users:{
            id:'',
            user_img: '', 
            uname: '', 
            full_name: '', 
            phone: '', 
            email: '', 
            note: '', 
            user_level: '',
            dep_id: '',
            dep_name: '',
            dep_inactive: '',
            inactive: true, 
            new_img: '', 
            update_by: '',
            updated_at: '',            
          },
          searchCOL:'ชื่อเข้าใช้งาน',
          options_search:['ชื่อเข้าใช้งาน','ชื่อ-นามสกุลผู้ใช้งาน','เบอร์โทร'],

          options_users_level: [],
          all_users_level:['ตำแหน่งงาน'],

          file_user_img: '',
          path_image: '',
          
      }
    },
    computed: {
      ...mapGetters({
          GetterDataLogin: 'users/GetterDataLogin',
          GetterDepartment_level: 'users/GetterDepartment_level',
          GetterUsers: 'users/GetterUsers',
          GetterPathImage: 'users/GetterPathImage',
          GetterDepartment: 'users/GetterDepartment',
      }),
    },
    mounted() {
      document.getElementById('headerPageNAME').innerHTML = 'ผู้ใช้งาน';


      if(this.GetterUsers.length<=0){
        console.log('data is empty!!!. Please check data in LayoutPage.');
        this.$router.push('/');
        return;
      };



      this.user_permit = myfunc.getPermit('user',this.GetterDataLogin,this.GetterDepartment_level);
      if(this.user_permit.open==false){
        alert('คุณไม่ได้รับสิทธิ์ในบุ่มการทำงานนี้!!!');
        this.$router.push('/');
        return;
      }

      this.fetch_all_users_level();
      this.getData();
    },
    methods: {
      file_selected(file){
        //console.log(file);
        this.file_user_img = file[0];
      },
      getData(){
        this.filterFn_searchData();
        for(let i=0;i<this.data.length;i++){
          if(this.data[i].inactive+''=='0'){this.data[i].inactive=true;}
          if(this.data[i].inactive+''=='1'){this.data[i].inactive=false;}
        }        
        this.path_image = myfunc.hostURL + this.GetterPathImage;
      }, 
      fetch_all_users_level(){
        //console.log(this.GetterDepartment);
        //console.log(this.GetterDataLogin);
        this.all_users_level = [''];
        let d = this.GetterDepartment;
        //alert(this.GetterDataLogin[0].permission)
        for(let i=0;i<d.length;i++){
          //console.log(d[i].dep_name);
          let dep_name = d[i].dep_name;
          if(this.GetterDataLogin[0].permission+''=='99'){
              const department1 = dep_name;
              this.all_users_level.push(department1);
          }else{
            if(d[i].inactive+''=='0'){
              const department = dep_name;
              this.all_users_level.push(department);
            }
          }
        }
        this.options_users_level = this.all_users_level;
      },
      filterFn_users_level (val, update, abort) {
        update(() => {
          const needle = val.toLowerCase()
          this.options_users_level = this.all_users_level.filter(v => v.toLowerCase().indexOf(needle) > -1)
        })
      },
      addNewData(){
        this.fetch_all_users_level();
        this.file_user_img='';
        this.actMode='สร้างใหม่';
        this.users = {
            id: '',
            user_img: '', 
            uname: '', 
            full_name: '', 
            phone: '', 
            email: '', 
            user_level: '',
            user_code: '',
            qrcode: '',
            note: '', 
            dep_id: '', 
            dep_name: '', 
            dep_inactive: '', 
            inactive: true,
            new_img: '',
            update_by: '',
            updated_at: '',
        };
        this.update_by = '';
        this.openedDialog = true;
      },
      editData(d){
        //console.log(d);
        this.file_user_img = '';

        this.fetch_all_users_level()
        //if(d.dep_inactive==0){this.fetch_all_users_level()} else { this.options_users_level=[]; }

        this.actMode='แก้ไข';
        this.users = {
            id: d.id,
            user_img: d.user_img, 
            uname: d.uname, 
            full_name: d.full_name, 
            phone: d.phone, 
            email: d.email, 
            user_level: d.dep_name, //this.recheck_UserLevel(d.level),
            user_code: d.user_code,
            qrcode: d.qrcode,
            note: d.note, 
            dep_id: d.dep_id, 
            dep_name: d.dep_name, 
            dep_inactive: d.dep_inactive, 
            inactive: d.inactive,
            new_img: '', 
            update_by: d.update_by,
            updated_at: d.updated_at,
          };
          this.update_by = myfunc.getUpdateName(this.users.update_by,this.GetterUsers) + '  ' + this.users.updated_at;
        //console.log(this.users);
        this.openedDialog = true;
      },
      recheck_UserLevel(dep_id){
        let d = this.GetterDepartment;
        //console.log(dep_id);
        //console.log(d);
        for (var i = 0; i < d.length;i++){
          if(dep_id == d[i].dep_id){
            return d[i].dep_name;
            break;
          }
        }
        return '';
      },
      toggle(v){
        if(v+''=='0'){ return true; }
        if(v+''!='0'){ return false; }
      },
      filterFn_searchData(){
        //console.log(this.GetterUsers);
        if(this.GetterUsers.length<=0){
          console.log('data is empty!!!. Please check data in LayoutPage.');
          this.$router.push('/');
        };
        let col = this.searchCOL;
        let txt = this.txtSearch.trim();
        //let data = [];
        if(txt==''){
          this.data = this.GetterUsers;
        }else{
          switch(col){
            case 'ชื่อเข้าใช้งาน':
              this.data = this.GetterUsers.filter(function(d){if(d.uname.indexOf(txt)==-1){return false;}else{return true}});
              break;
            case 'ชื่อ-นามสกุลผู้ใช้งาน':
              this.data = this.GetterUsers.filter(function(d){if((d.full_name+'').indexOf(txt)==-1){return false;}else{return true}});
              break;
            case 'เบอร์โทร':
              this.data = this.GetterUsers.filter(function(d){if((d.phone+'').indexOf(txt)==-1){return false;}else{return true}});
              break;
          };
        }
        //this.data = data;
      },
      saveData(){
        let users = JSON.parse(JSON.stringify(this.users));
        if(users.uname.trim()==''){
            alert('โปรดกรอกชื่อเข้าใช้งานก่อน!!!');
            return;          
        }        
        if(users.full_name.trim()==''){
            alert('โปรดกรอกชื่อ-นามสกุลก่อน!!!');
            return;          
        }        
        if(users.user_img.trim()==''){
          if(this.file_user_img.name==undefined){
            alert('โปรดเลือกรูปภาพก่อน!!!');
            return;
          }
        }
        if(users.user_level.trim()==''){
            alert('โปรดเลือกตำแหน่งพนักงานก่อน!!!');
            return;          
        }

        if(users.qrcode.trim()==''){
          users.qrcode=users.uname.trim();
        }

        // return;
        // console.log(users);
        users.user_level = this.convertLEVEL(users.user_level);
        users.new_img = this.file_user_img;
        users.inactive = users.inactive==true ? 0:1;
        users.qrcode = (users.qrcode+'').toUpperCase().trim();
        if(users.qrcode=='NULL'){users.qrcode=''};

        // console.log(users);
        Loading.show();
        this.$store.dispatch('users/saveData',users)
        .then(res=>{
           console.log(res);
          if(res.fnsuccess=='true'){

              if(this.file_user_img!=''){
                  const user_img = new FormData();
                  user_img.append('image', this.file_user_img);
                  user_img.append('img', res.id);
                  this.$store.dispatch('users/uploadImage', user_img)
                  .then(res=>{console.log(res); this.reloadData()})
                  .catch(err=>{console.log(err); this.reloadData()});
              } else { this.reloadData(); }

              // this.reloadData();
          } else {
              Loading.hide();
              //alert(res.msg);
              alert(JSON.stringify(res));
          }
        })
        .catch(err=>{
          Loading.hide();
          alert(JSON.stringify(err));
        })
      },
      reloadData(){
        this.secondDialog=false;
        this.openedDialog=false;
        this.$store.dispatch('users/getUsers')
        .then(res=>{Loading.hide();this.getData();})
        .catch(err=>{Loading.hide();alert(JSON.stringify(err));});
      },
      convertLEVEL(d){
        let dt = this.GetterDepartment;
        for(let i=0;i< dt.length;i++){
          if(dt[i].dep_name==d){
            return dt[i].dep_id;
            break;
          }
        }
        return d;
      },
      // checkPermit(act,vPageName,vGetterUsers,vGetterDepartment_level){
      //     var dep = vGetterDepartment_level; //this.GetterDepartment_level;
      //     var user = vGetterUsers; //this.GetterUsers;
      //     var user_level = user[0].user_level;
      //     var res = false;
      //     this.user_permit = {
      //       open:false,
      //       insert:false,
      //       update:false,
      //     };
      //     dep.forEach(d => {
      //         if(user_level==d.dep_id){
      //             var webpage = [];
      //             if(vPageName=='user'){webpage = (d.web_user+'').toUpperCase().split(",");}
      //             if(vPageName=='hospital'){webpage = (d.web_hospital+'').toUpperCase().split(",");}
      //             if(vPageName=='factory'){webpage = (d.web_factory+'').toUpperCase().split(",");}
      //             if(vPageName=='tank'){webpage = (d.web_tank+'').toUpperCase().split(",");}
      //             if(vPageName=='waste_type'){webpage = (d.web_waste_type+'').toUpperCase().split(",");}
      //             if(vPageName=='transection'){webpage = (d.web_transection+'').toUpperCase().split(",");}
      //             if(vPageName=='qrcode'){webpage = (d.web_qrcode+'').toUpperCase().split(",");}
      //             if(vPageName=='report'){webpage = (d.web_report+'').toUpperCase().split(",");}

      //             this.user_permit.open = webpage[0]=='Y'?true:false;
      //             if(webpage.length>1){this.user_permit.insert = webpage[1]=='NEW'?true:false;}
      //             if(webpage.length>2){this.user_permit.update = webpage[2]=='UPDATE'?true:false;}
                  
      //             if(act=='open'){res = this.user_permit.open;}
      //             if(act=='insert'){res = this.user_permit.insert;}
      //             if(act=='update'){res = this.user_permit.update;}
      //         }
      //     });
      //     // console.log(JSON.stringify(dep));
      //     // console.log(JSON.stringify('GetterDepartment_level: ->' + JSON.stringify(this.GetterDepartment_level)));
      //     return res;
      // },  



    },
}
</script>

<style scoped>
.my-page{
    padding-top: 30px;
}

.col-hospital-code{
    width: 50px;
}
.col-zone-id{
    max-width: 50px;
}
.col-tel{
    max-width: 100px;
}
.q-toggle{
  position:absolute;
  left:95px;
  margin-top: -5px;
  z-index:1
}
.cancel{
  color:rgb(255, 140, 140);
}
.dv-btn-new{
  position: relative;
  z-index: 1;
  text-align:right;
  padding-right:15px;
  height: 0px;
  } .btn-new{
    margin-top:15px;
}
.btn-edit{
  margin-right:15px;
}
.padding-left-1{
  padding-left:15px;
  width:70%;
}
.inactive-false{
    color: rgb(209, 209, 209);
}
.dv-select-search{
  display:inline-block;
  width:150px;
}
.dv-txt-search{
  display:inline-block;
  margin-left:15px;
  width:calc(100% - 500px);
}
#dv-image{
  padding:15px 0px;
  background-color:rgba(0, 0, 0, 0.04);
  margin-bottom: 20px;
}
#dv-user-img,#dv-upload{
  display:flex;
  float: left;
  width:50%;
}
#dv-user-img{
  text-align: center;
}
#dv-user-img-sub{
  width: 100%;
  max-width: 250px;;
  margin: 0 auto;
}
</style>
<style lang="sass">
.my-sticky-header-column-table
  /* height or max-height is important */
  /*height: 75vh*/

  /* specifying max-width so the example can
    highlight the sticky column on any browser window */
  /*max-width: 600px*/
  width: 100%

  td:first-child
    /* bg color is important for td; just specify one */
    background-color: #c1f4cd !important

  tr th
    position: sticky
    /* higher than z-index for td below */
    z-index: 2
    /* bg color is important; just specify one */
    background: #fff

  /* this will be the loading indicator */
  thead tr:last-child th
    /* height of all previous header rows */
    top: 48px
    /* highest z-index */
    z-index: 3
  thead tr:first-child th
    top: 0
    z-index: 1
  tr:first-child th:first-child
    /* highest z-index */
    z-index: 3

  td:first-child
    z-index: 1

  td:first-child, th:first-child
    position: sticky
    left: 0
</style>