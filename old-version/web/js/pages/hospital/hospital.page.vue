<template>
    <q-page>
        <div class="my-page">
            <div class="q-pa-md">

              <div class="dv-btn-new">
                <q-btn class="btn-new" round color="secondary" icon="add" v-if="user_permit.insert" size="lg" @click="addNewData()" >
                  <q-tooltip>เพิ่มรายการใหม่</q-tooltip>                
                </q-btn>
              </div>

              <div style="text-align: left; height:0px; position: relative; z-index:9; width: 100%; left:140px; top:15px; ">
                <div class="dv-select-search">
                    <q-select dense filled v-model="searchCOL" :options="options_search" label="ค้นหา" />
                </div>
                <div class="dv-txt-search">
                    <q-input standout="bg-teal text-white" v-model="txtSearch" dense label="ข้อความ" @change="getData()"  />
                </div>
              </div>


              <q-table
                title="โรงพยาบาล"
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
                    </q-td>
                    <q-td auto-width>
                      <q-btn class="btn-edit" size="sm" round color="primary" icon="create" @click="editData(props.row)" >
                        <q-tooltip>แก้ไขรายการ</q-tooltip>
                      </q-btn>
                      <!-- <q-btn class="btn-edit" size="sm" round color="primary"  @click="openContact(props.row)" >
                        <i class="fas fa-file-alt" style="font-size:14pt;"></i>
                        <q-tooltip>สัญญาจ้าง</q-tooltip>
                      </q-btn> -->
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
              <div class="text-h6">ข้อมูลโรงพยาบาล ({{actMode}})</div>
              <q-space />
              <q-btn icon="close" flat round dense v-close-popup />
            </q-card-section>            

            <q-separator />

            <q-card-section style="max-height: 60vh;" class="scroll">
              <!-- <p v-for="n in 15" :key="n">Lorem ipsum dolor sit amet consectetur adipisicing elit. Rerum repellendus sit voluptate voluptas eveniet porro. Rerum blanditiis perferendis totam, ea at omnis vel numquam exercitationem aut, natus minima, porro labore.</p> -->
              <q-input standout="bg-teal text-white" v-model="hospital.hospital_code" dense label="รหัสโรงพยาบาล เช่น. ก-0000"  /><br>
              <q-input standout="bg-teal text-white" v-model="hospital.hospital_name" dense label="ชื่อโรงพยาบาล"  /><br>
              <q-input standout="bg-teal text-white" v-model="hospital.tel" dense label="เบอร์โทรศัพท์"  /><br>
              <q-input standout="bg-teal text-white" v-model="hospital.latitude" dense label="ละติจูด"  /><br>
              <q-input standout="bg-teal text-white" v-model="hospital.longitude" dense label="ลองติจูด"  /><br>
              <q-input standout="bg-teal text-white" v-model="hospital.email011" dense label="อีเมล์ ตช.01/1"  /><br>
              <q-input standout="bg-teal text-white" v-model="hospital.email012" dense label="อีเมล์ ตช.01/2"  /><br>
              <q-input standout="bg-teal text-white" v-model="hospital.email02" dense label="อีเมล์ ตช.02"  /><br>
              <q-input standout="bg-teal text-white" v-model="hospital.email03" dense label="อีเมล์ ตช.03"  /><br>
              <q-input standout="bg-teal text-white" v-model="hospital.email04" dense label="อีเมล์ ตช.04"  /><br>
              <q-input standout="bg-teal text-white" v-model="hospital.email05" dense label="อีเมล์ ตช.05"  /><br>
              <q-input standout="bg-teal text-white" v-model="hospital.zone_id" dense label="สาย เช่น. 01"  /><br>

              <!-- ภูมิภาค -->
              <q-select
                filled
                v-model="parent_zone_name"
                use-input
                hide-selected
                fill-input
                input-debounce="0"
                :options="options_parent_zone"
                @filter="filterFn_parent_zone"
                dense
                label="ภูมิภาค"
              >
                <template v-slot:no-option>
                  <q-item>
                    <q-item-section class="text-grey">
                      ไม่พบข้อมูล
                    </q-item-section>
                  </q-item>
                </template>
              </q-select><br>

              <!-- ประเภทโรงพยาบาล -->
              <q-select
                filled
                v-model="hospital.hospital_type"
                use-input
                hide-selected
                fill-input
                input-debounce="0"
                :options="options_hospital_type"
                @filter="filterFn_hospital_type"
                dense
                label="ประเภทโรงพยาบาล เช่น. คลินิก"
              >
                <template v-slot:no-option>
                  <q-item>
                    <q-item-section class="text-grey">
                      ไม่พบข้อมูล
                    </q-item-section>
                  </q-item>
                </template>
              </q-select><br>

              <!-- ประเภทการชำระ 1 -->
              <q-select
                filled
                v-model="hospital.payment_type1"
                use-input
                hide-selected
                fill-input
                input-debounce="0"
                :options="options_payment_type"
                @filter="filterFn_payment_type"
                dense
                label="ประเภทการชำระ 1"
              >
                <template v-slot:no-option>
                  <q-item>
                    <q-item-section class="text-grey">
                      ไม่พบข้อมูล
                    </q-item-section>
                  </q-item>
                </template>
              </q-select><br>

              <!-- ประเภทการชำระ 2 -->
              <q-select
                filled
                v-model="hospital.payment_type2"
                use-input
                hide-selected
                fill-input
                input-debounce="0"
                :options="options_payment_type"
                @filter="filterFn_payment_type"
                dense
                label="ประเภทการชำระ 2"
              >
                <template v-slot:no-option>
                  <q-item>
                    <q-item-section class="text-grey">
                      ไม่พบข้อมูล
                    </q-item-section>
                  </q-item>
                </template>
              </q-select><br>

              <!-- ประเภทการชำระ 3 -->
              <q-select
                filled
                v-model="hospital.payment_type3"
                use-input
                hide-selected
                fill-input
                input-debounce="0"
                :options="options_payment_type"
                @filter="filterFn_payment_type"
                dense
                label="ประเภทการชำระ 3"
              >
                <template v-slot:no-option>
                  <q-item>
                    <q-item-section class="text-grey">
                      ไม่พบข้อมูล
                    </q-item-section>
                  </q-item>
                </template>
              </q-select><br>


              <q-input standout="bg-teal text-white" v-model="hospital.note" dense label="หมายเหตุ"  /><br>
              
              <q-toggle size="lg" v-model="hospital.inactive" class="q-toggle" />
              <q-input standout="bg-teal text-white" v-model="hospital.inactive" dense label="สถานะใช้งาน" style="width:150px;" readonly />
            
              <br><q-input standout="bg-teal text-white" readonly v-model="update_by" dense label="วันที่แก้ไขล่าสุด"  /><br>
            
            </q-card-section>

            <q-separator />

            <q-card-actions align="right">
              <!-- <q-btn flat label="บันทึกข้อมูล" color="primary" v-close-popup />
              <q-btn flat label="ยกเลิกการบันทึก" class="cancel" v-close-popup /> -->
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
import * as myfunc from '../../store/myfunc';
import * as myfunc1 from '../../store/host';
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
          openedDialogContact: false,
          txtSearch:'',
          parent_zone_name: '',
          columns: [
              {
              name: 'hospital_code',
              required: true,
              label: 'รหัสโรงพยาบาล',
              align: 'center',
              field: 'hospital_code',
              //field: row => row.hospital_code,
              //format: val => `${val}`,
              sortable: true,
              style: 'width: 100px',
              },
              {
              name: 'hospital_name',
              align: 'left',
              label: 'ชื่อโรงพยาบาล',
              field: 'hospital_name',
              sortable: true,
              classes: 'col-hospital-name',
              },
              {
              name: 'zone_id',
              align: 'left',
              label: 'สาย',
              field: 'zone_id',
              sortable: true,
              classes: 'col-zone-id',
              style: 'width: 50px',
              },
              {
              name: 'tel',
              align: 'left',
              label: 'เบอร์โทรศัพท์',
              field: 'tel',
              sortable: true,
              classes: 'col-tel',
              style: 'width: 200px',
              },

              // {
              // name: 'iron',
              // label: 'Iron (%)',
              // field: 'iron',
              // sortable: true,
              // sort: (a, b) => parseInt(a, 10) - parseInt(b, 10)
              // }
          ],
          data: [],
          hospital:{
            hospital_code: '', 
            hospital_name: '', 
            tel: '', 
            latitude: '', 
            longitude: '', 
            email011: '', 
            email012: '', 
            email02: '', 
            email03: '', 
            email04: '', 
            email05: '', 
            zone_id: '', 
            parent_zone_id: '',
            hospital_type: '', 
            payment_type1: '', 
            payment_type2: '', 
            payment_type3: '', 
            note: '',
            inactive: true, 
            update_by: '',
            updated_at: '',              
          },
          options_parent_zone: [],
          all_parent_zone:['Google', 'Facebook', 'Twitter', 'Apple', 'Oracle'],
          options_hospital_type: [],
          all_hospital_type:['Google', 'Facebook', 'Twitter', 'Apple', 'Oracle'],
          options_payment_type: [],
          all_payment_type:['Google', 'Facebook', 'Twitter', 'Apple', 'Oracle'],
          searchCOL:'เขต',
          options_search:['เขต','รหัสโรงพยาบาล','ชื่อโรงพยาบาล','ภูมิภาค'],
      }
    },
    computed: {
      ...mapGetters({
          GetterDataLogin: 'users/GetterDataLogin',
          GetterDepartment_level: 'users/GetterDepartment_level',        
          GetterHospital: 'hospital/GetterHospital',
          GetterHospitalType: 'hospital/GetterHospitalType',
          GetterPaymentType: 'hospital/GetterPaymentType',
          GetterParentZone: 'hospital/GetterParentZone',
      }),
    },
    mounted() {
      // console.log(JSON.stringify(this.GetterHospital));
      this.user_permit = myfunc1.getPermit('hospital',this.GetterDataLogin,this.GetterDepartment_level);
      if(this.user_permit.open==false){
        alert('คุณไม่ได้รับสิทธิ์ในการทำงานนี้!!!');
        this.$router.push('/');
        return;
      }

      document.getElementById('headerPageNAME').innerHTML = 'โรงพยาบาล';
      this.fetch_all_parent_zone();
      this.fetch_all_hospital_type();
      this.fetch_all_payment_type();
      this.getData();
    },
    methods: {
      getData(){
        this.filterFn_searchData();
        for(let i=0;i<this.data.length;i++){
          if(this.data[i].inactive+''=='0'){this.data[i].inactive=true;}
          if(this.data[i].inactive+''=='1'){this.data[i].inactive=false;}
        }
      }, 
      fetch_all_parent_zone(){
        //console.log(this.GetterHospitalType);
        this.all_parent_zone = [''];
        let d = this.GetterParentZone;
        for(let i=0;i<d.length;i++){
          let parent_zone_name = d[i].parent_zone_name;
          this.all_parent_zone.push(parent_zone_name);
        }
         this.options_parent_zone = this.all_parent_zone;
      },
      fetch_all_hospital_type(){
        //console.log(this.GetterHospitalType);
        this.all_hospital_type = [''];
        let d = this.GetterHospitalType;
        for(let i=0;i<d.length;i++){
          let hospital_type = d[i].hospital_type;
          this.all_hospital_type.push(hospital_type);
        }
         this.options_hospital_type = this.all_hospital_type;
      },
      fetch_all_payment_type(){
        this.all_payment_type = [''];
        let d = this.GetterPaymentType;
        for(let i=0;i<d.length;i++){
          let payment_type = d[i].payment_type;
          this.all_payment_type.push(payment_type);
        }
        this.options_payment_type = this.all_payment_type;
      },
      addNewData(){
        this.actMode='สร้างใหม่';
        this.hospital = {
          id:'',
          hospital_code: '', 
          hospital_name: '', 
          tel: '', 
          latitude: '', 
          longitude: '', 
          email011: '', 
          email012: '', 
          email02: '', 
          email03: '', 
          email04: '', 
          email05: '', 
          zone_id: '', 
          parent_zone_id: '',
          hospital_type: '', 
          payment_type1: '', 
          payment_type2: '', 
          payment_type3: '', 
          note: '',
          inactive: true, 
          update_by: '',
          updated_at: '',            
        };
        this.update_by = '';
        this.openedDialog = true;
      },
      openContact(d){
        // alert(d.hospital_name);
        let hos = {hos_id: d.id};
        Loading.show();
        this.$store.commit('hospital/setContractHospital',d);
        this.$store.dispatch('hospital/getContractData',hos)
        .then((res)=>{
          // console.log(res);
          Loading.hide();
          this.$router.push('/contract');
        })
        .catch((err)=>{
          Loading.hide();
          console.log(err);
        })
        
      },
      editData(d){
        console.log(this.GetterParentZone);
        this.actMode='แก้ไข';
        console.log(d);
        this.hospital = {
            id: d.id,
            hospital_code: d.hospital_code, 
            hospital_name: d.hospital_name, 
            tel: d.tel, 
            latitude: d.latitude, 
            longitude: d.longitude, 
            email011: d.email011, 
            email012: d.email012, 
            email02: d.email02, 
            email03: d.email03, 
            email04: d.email04, 
            email05: d.email05, 
            zone_id: d.zone_id, 
            parent_zone_id: d.parent_zone_id, 
            hospital_type: d.hospital_type, 
            payment_type1: d.payment_type1, 
            payment_type2: d.payment_type2, 
            payment_type3: d.payment_type3, 
            note: d.note,
            inactive: d.inactive, 
            update_by: d.updated_by,
            updated_at: d.updated_at,              
          };
        this.update_by = myfunc1.getUpdateName(this.hospital.update_by,this.GetterUsers) + '  ' + this.hospital.updated_at;
        this.filterFn_get_parent_zone_name(d.parent_zone_id);
        console.log(this.hospital);
        this.openedDialog = true;
      },
      filterFn_get_parent_zone_name(parent_zone_id){
        let txt = parent_zone_id+'';
        // console.log(txt);
        this.parent_zone_name = '';
        let GetterParentZone = this.GetterParentZone.filter(function(d){if((d.id+'').indexOf(txt)==-1){return false;}else{return true}});
        if(GetterParentZone.length>0){
          this.parent_zone_name = GetterParentZone[0].parent_zone_name;
        }
        // console.log(this.parent_zone_name);
      },
      filterFn_get_parent_zone_id(){
        let txt = this.parent_zone_name+'';
        this.hospital.parent_zone_id = '';
        for(let i=0;i<this.GetterParentZone.length;i++){
          let id = this.GetterParentZone[i].id;
          let parent_zone_name = this.GetterParentZone[i].parent_zone_name;
          if(txt==parent_zone_name){this.hospital.parent_zone_id=id;break;}
        }
        console.log(this.hospital.parent_zone_id);
      },
      toggle(v){
        if(v+''=='0'){ return true; }
        if(v+''=='1'){ return false; }
      },
      filterFn_parent_zone (val, update, abort) {
        update(() => {
          const needle = val.toLowerCase()
          this.options_parent_zone = this.all_parent_zone.filter(v => v.toLowerCase().indexOf(needle) > -1)
        })
      },
      filterFn_hospital_type (val, update, abort) {
        update(() => {
          const needle = val.toLowerCase()
          this.options_hospital_type = this.all_hospital_type.filter(v => v.toLowerCase().indexOf(needle) > -1)
        })
      },
      filterFn_payment_type (val, update, abort) {
        update(() => {
          const needle = val.toLowerCase()
          this.options_payment_type = this.all_payment_type.filter(v => v.toLowerCase().indexOf(needle) > -1)
        })
      },
      filterFn_searchData(){
        if(this.GetterHospital.length<=0){
          console.log('data is empty!!!. Please check data in LayoutPage.');
          this.$router.push('/');
        };
        let col = this.searchCOL;
        let txt = this.txtSearch.trim();
        //let data = [];
        if(txt==''){
          this.data = this.GetterHospital;
        }else{
          switch(col){
            case 'เขต':
              this.data = this.GetterHospital.filter(function(d){if(d.zone_id.indexOf(txt)==-1){return false;}else{return true}});
              break;
            case 'รหัสโรงพยาบาล':
              this.data = this.GetterHospital.filter(function(d){if(d.hospital_code.indexOf(txt)==-1){return false;}else{return true}});
              break;
            case 'ชื่อโรงพยาบาล':
              this.data = this.GetterHospital.filter(function(d){if(d.hospital_name.indexOf(txt)==-1){return false;}else{return true}});
              break;
            case 'ภูมิภาค':
              this.data = this.GetterHospital.filter(function(d){if(d.parent_zone_name.indexOf(txt)==-1){return false;}else{return true}});
              break;
          };
        }
        //this.data = data;
      },
      saveData(){
        this.filterFn_get_parent_zone_id()
        let hospital = JSON.parse(JSON.stringify(this.hospital));
        hospital.inactive = hospital.inactive==true ? 0:1;
        console.log(hospital);
        Loading.show();
        this.$store.dispatch('hospital/saveData',hospital)
        .then(res=>{
          if(res.fnsuccess=='true'){
            this.secondDialog=false;
            this.openedDialog=false;
            this.$store.dispatch('hospital/getHospital')
            .then(res=>{Loading.hide();this.getData();})
            .catch(err=>{Loading.hide();alert(JSON.stringify(err));});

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
  width:calc(100% - 440px);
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