<template>
    <q-page>
        <div class="my-page">
            <div v-if="!newMode" class="q-pa-md">


              <div style="min-width: 900px; border:solid 2px gray; ">

                <div class="dv-btn-new">
                  <q-btn class="btn-new" round color="secondary" icon="add" size="lg" v-if="user_permit.insert" @click="addNewData()" >
                    <q-tooltip>เพิ่มรายการใหม่</q-tooltip>                
                  </q-btn>
                </div>

                <div style="text-align: left; height:0px; position: relative; z-index:9; width: 100%; left:160px; top:15px; ">
                        <div class="dv-select-search-day" style="width:200px; padding-right:15px;">
                            <!-- <q-select dense filled v-model="searchDAY_multi" multiple :options="options_day" label="ข้อมูลเก็บขนตามวัน" @input="select_day_change()" /> -->
                            <q-select dense filled v-model="searchParentZone" :options="options_parent_zone" label="ภูมิภาค" @input="select_change()" />
                        </div>                    
                        <div class="dv-select-search">
                            <q-select dense filled v-model="searchCOL" :options="options_search" label="ค้นหา" @input="select_change()" />
                        </div>
                        <div class="dv-txt-search" >
                            <q-input standout="bg-teal text-white" v-model="txtSearch" dense label="ข้อความ" @change="getData()"  />
                        </div>
                      &nbsp;
                      <div style="clear:both"></div>
                </div>

                <q-table
                  title="บันทึกรายการ"
                  :data="data"
                  :columns="columns"
                  row-key="id"
                >

                  <template v-slot:header="props">


                    <!-- <q-tr>
                      <q-th colspan="6" style="text-align:left;padding-left:160px;">
                        <div class="dv-select-search-day" style="margin-left:0px;width:200px;">
                            <q-select dense filled v-model="searchDAY" :options="options_day" label="ข้อมูลเก็บขนตามวัน" @input="select_change()" />
                        </div>
                        <div style="clear:both"></div>
                        <br>
                      </q-th>
                    </q-tr> -->



                    <q-tr :props="props">
                      <q-th auto-width v-if="searchDAY!='-'"/>
                      <q-th
                        v-for="col in props.cols"
                        :key="col.name"
                        :props="props"
                      >
                        {{ col.label }}
                      </q-th>
                      <q-th auto-width v-if="searchDAY=='-'"/>
                    </q-tr>
                  </template>

                  <template v-slot:body="props">
                    <q-tr :props="props">
                      <q-td auto-width v-if="searchDAY!='-'">
                        <q-btn v-if="props.row.ref_transection_id+''=='0' || props.row.ref_transection_id+''=='null'" class="btn-edit" size="sm" round color="accent" icon="restore_page" @click="editData(props.row)" >
                          <q-tooltip>สร้างรายการ</q-tooltip>
                        </q-btn>
                        <div style="color:#9f9f9f; font-size:5pt;" v-else>
                          created
                        </div>
                      </q-td>
                      <q-td 
                        :style="colorWarning"
                        v-for="col in props.cols"
                        :key="col.name"
                        :props="props"
                      >
                          <div :class="props.row.inactive==false ? 'inactive-false':''">{{col.value}}</div>
                      </q-td>
                      <q-td auto-width v-if="searchDAY=='-'">
                        <q-btn class="btn-edit" size="sm" round icon="create" @click="editData(props.row)" :color="showBtnEditColor(props.row)" >
                          <q-tooltip>แก้ไขรายการ</q-tooltip>
                        </q-btn>
                        <!-- <q-btn class="btn-edit" size="sm" round icon="create" @click="editData(props.row)" :color="showBtnEditColor(props.row)" v-if="props.row.edit_by+''=='null'">
                          <q-tooltip>แก้ไขรายการ</q-tooltip>
                        </q-btn> -->
                        <q-btn class="btn-edit" size="sm" round color="primary" icon="assignment_turned_in" @click="setTransection(props.row);" v-if="showBtnApprove(props.row)">
                          <q-tooltip>อนุมัติแก้ไขรายการ</q-tooltip>
                        </q-btn>
                      </q-td>
                    </q-tr>
                  </template>
                </q-table>
              </div>

            </div>

            <createbyplans v-if="newMode" ref="createbyplans" @btnBACK="btnBACK" @saveSUCCESS="saveSUCCESS"/>
        </div>

        <preparedata ref="prepare"></preparedata>
        <transectiondialog ref="transectiondialog" v-if="secondDialogTransection" @getData="getData"></transectiondialog>
        <listplan ref="listplan" v-if="secondDialogTransection" @refreshTransection="refreshTransection"></listplan>

    </q-page>
</template>

<script>
import { mapGetters } from 'vuex';
import * as myfunc from '../../store/myfunc';
import * as myfunc1 from '../../store/host';
import { Loading,QSpinnerGears } from 'quasar';
import preparedata from '../../layouts/prepare.data';
import transectiondialog from './transections.dialog';
import createbyplans from './createbyplans.component';
import listplan from './listplan.component';

export default {
    components:{
      preparedata,
      transectiondialog,
      createbyplans,
      listplan,
    },
    data() {
        return {
          user_permit:{
            open:false,
            insert:false,
            update:false,
          },
          update_by:'',


          newMode:false,
          secondDialogWeight:false,
          secondDialogTransection:false,
          columns: [
              {
              name: 'doc_date',
              required: true,
              label: 'วันที่เก็บขน',
              align: 'left',
              field: 'doc_date',
              //field: row => row.hospital_code,
              //format: val => `${val}`,
              sortable: true,
              style: 'width: 100px',
              },
              {
              name: 'ref_no',
              align: 'left',
              label: 'เลขที่เอกสาร',
              field: 'ref_no',
              sortable: true,
              classes: '',
              },
              {
              name: 'hospital_name',
              align: 'left',
              label: 'โรงพยาบาล',
              field: 'hospital_name',
              sortable: true,
              classes: '',
              style: 'width: 250px; overflow: hidden;',
              },
              {
              name: 'driver_name',
              align: 'left',
              label: 'พนักงานขับรถ',
              field: 'driver_name',
              sortable: true,
              classes: '',
              },              
              {
              name: 'id',
              align: 'left',
              label: 'เลขที่บันทึก',
              field: 'id',
              sortable: true,
              classes: '',
              },
          ],
          data: [],
          txtSearch:this.formattedNowDMY(), //'07-05-2020', //this.formattedNowDMY(),
          searchCOL:'วันที่เก็บขน',
          options_search:['วันที่เก็บขน','เลขที่เอกสาร','โรงพยาบาล','โรงกำจัด','พนักงานขับรถ','พนักงานเก็บขน','สาย'],
          colorWarning:'',
          searchDAY:'-',
          searchDAY_multi:[],
          options_day:['-','เก็บขนวันอาทิตย์','เก็บขนวันจันทร์','เก็บขนวันอังคาร','เก็บขนวันพุธ','เก็บขนวันพฤหัสบดี','เก็บขนวันศุกร์','เก็บขนวันเสาร์'],
          searchParentZone:'-',
          options_parent_zone:['-']
      }
    },
    computed: {
      ...mapGetters({
          GetterDataLogin: 'users/GetterDataLogin',
          GetterDepartment_level: 'users/GetterDepartment_level',           
          GetterTransection: 'transection/GetterTransection',
          GetterUser: 'users/GetterDataLogin',
          GetterDetail: 'transection/GetterDetail',
          GetterParentZone: 'hospital/GetterParentZone',
      }),
    },
    mounted() {
      document.getElementById('headerPageNAME').innerHTML = 'บันทึกรายการ';

      this.user_permit = myfunc1.getPermit('transection',this.GetterDataLogin,this.GetterDepartment_level);
      if(this.user_permit.open==false){
        alert('คุณไม่ได้รับสิทธิ์ในการทำงานนี้!!!');
        this.$router.push('/');
        return;
      }


      this.$refs.prepare.load();
      this.fetch_all_parent_zone();
      this.getData();
      this.getAllZone();
    },
    methods: {
      refreshTransection(){
        this.getData();
      },
      getAllZone(){
        this.$store.dispatch("hospital/getHospitalAllZone","")
        .then((res)=>{}).catch((err)=>{
            alert("Error!!! "+JSON.stringify(err));
            console.log(err);
        });      
      },
      showBtnEditColor(d){
        let color = 'warning';
        if(d.transection_id+''=='null'){ color = 'primary';}
        if(d.transection_id+''=='0'){ color = 'primary';}
        color = 'primary';
        return color;
      },
      showBtnApprove(d){
        let show = false;
        if(this.GetterUser.length>0){
          let user_level = this.GetterUser[0].user_level+'';
          if(d.request_edit_by+''!='null' && d.approve_edit_by+''=='null' && (user_level.substr(0,1)=='3' || user_level.substr(0,1)=='4')){
            show = true;
          }
        }
        return show;
      },
      getData(){
        if(this.searchDAY=='-'){
          this.filterFn_searchData();
        }else{
          this.filterFn_SeachDAY();
        }
      },
      changeInactive(){
        for(let i=0;i<this.data.length;i++){
          if(this.data[i].inactive+''=='0'){this.data[i].inactive=true;}
          if(this.data[i].inactive+''=='1'){this.data[i].inactive=false;}
        }
      },
      formattedNowDMY() {
        let d = new Date();
        let month = String(d.getMonth() + 1);
        let day = String(d.getDate());
        const year = String(d.getFullYear());

        if (month.length < 2) month = '0' + month;
        if (day.length < 2) day = '0' + day;

        return `${day}-${month}-${year}`;
      },
      getDetail(d){
        Loading.show();
        const param = {id:d.id};
        this.$store.dispatch('transection/getDetail',param)        
        .then(()=>{
          let dtl = JSON.parse(JSON.stringify(this.GetterDetail));
          //alert(dtl.length + ' / ' + d.transection_id);
          if(dtl.length>0 && (d.transection_id+''=='0' || d.transection_id+''=='null')){
                this.getData();
                alert('ข้อมูลมีการเปลี่ยนแปลง ระบบจะทำการโหลดข้อมูลใหม่ โปรดลองใหม่อีกครั้ง!!!');
            } else {
                Loading.hide();
                this.secondDialogTransection = true;
                setTimeout(() => {
                  this.update_by = myfunc1.getUpdateName(d.update_by,this.GetterDataLogin) + '  ' + d.updated_at;

                  this.$refs.transectiondialog.searchDAY = this.searchDAY;
                  this.$refs.transectiondialog.editData(d);
                  this.$refs.transectiondialog.user_permit = this.user_permit;
                  this.$refs.transectiondialog.update_by = this.update_by;
                },100);
                //this.detail = this.GetterDetail;
          }
        })
        .catch((err)=>{
          Loading.hide();
          alert(err);
          console.log(err);
        })
      },      
      addNewData(){
        // this.newMode=true;
        this.secondDialogTransection = true;
        setTimeout(() => {
          
          this.$refs.transectiondialog.addNewData();
          this.$refs.transectiondialog.openedDialogPlan = true;
          this.update_by = ''
          this.$refs.transectiondialog.update_by = this.update_by;

          // //เปิดใช้งานบันทึกข้อมูลตามแผน PLAN
          // this.$refs.listplan.openedDialogPlan = true;
          // setTimeout(() => {
          //   this.$refs.listplan.showBtnChangeEMP = false;
          //   this.$refs.listplan.tn_date="2020-11-02";
          //   this.$refs.listplan.setZONE();
          //   // this.$refs.listplan.tn_date="yyyy-MM-dd";
          //   this.$refs.listplan.getTransectionsPlanByDate();
          //   this.$refs.listplan.all_change_emp=false;
          // },100)


        },100)
      },
      btnBACK(){
        this.newMode=false;
      },
      saveSUCCESS(){
        this.newMode=false;
        this.getData();
      },
      editData(d){
        this.getDetail(d);
        // this.secondDialogTransection = true;
        // setTimeout(() => {
        //   this.$refs.transectiondialog.searchDAY = this.searchDAY;
        //   this.$refs.transectiondialog.editData(d);
        // },100)        
      },
      setTransection(d){
        this.secondDialogTransection = true;
        setTimeout(() => {
          this.$refs.transectiondialog.searchDAY = this.searchDAY;
          this.$refs.transectiondialog.setTransection(d);
          this.$refs.transectiondialog.secondDialogApprove=true;
        },100)         
      },       
      filterFn_searchData(){
        this.colorWarning='';
        let col = this.searchCOL;
        let txt = this.txtSearch.trim();
        //let data = [];
        const params = new FormData();
        let colName = '';
        
        // let params = {inactive:0};
        if(txt==''){
          //console.log(this.GetterTransection);
          //this.data = this.GetterTransection;
        }else{
          switch(col){
            case 'วันที่เก็บขน':
              txt = txt.replace('/','-');
              let arr = txt.split('-');
                  if(arr.length==3){
                    if(arr[2].length==4){txt=arr[2]+'-'+arr[1]+'-'+arr[0]}
                  } else { alert('โปรดกรอกรูปแบบวันที่ วว/ดด/ปีค.ศ. ('+this.formattedNowDMY()+')');return }
              // params = {doc_date:txt,and_or:'and'};
              colName='doc_date';
              break;
            case 'เลขที่เอกสาร':
              // params = {ref_no:txt,and_or:'and'};
              colName='ref_no';
              break;
            case 'โรงพยาบาล':
              // params = {hospital:txt,and_or:'and'};
              colName='hospital';
              break;
            case 'โรงกำจัด':
              // params = {factory:txt,and_or:'and'};
              colName='factory';
              break;
            case 'พนักงานขับรถ':
              // params = {driver:txt,and_or:'and'};
              colName='driver';
              break;
            case 'พนักงานเก็บขน':
              // params = {worker:txt,and_or:'and'};
              colName='worker';
              break;
            case 'สาย':
              // params = {zone:txt,and_or:'and'};
              colName='zone';
              break;
          };
        };


        if(this.searchParentZone+''!='-'){
          let parent_zone_id = this.filterFn_get_parent_zone_id()
          params.append('parent_zone_id',parent_zone_id);
        } else {
          params.append('parent_zone_id','');
        }
        if(colName!=''){
          params.append(colName,txt);
        }
          params.append("and_or",'and');  

        
        Loading.show();
        this.$store.dispatch('transection/getTransection',params)
        .then(res=>{
          console.log(res);
          Loading.hide(); this.data = this.GetterTransection;this.changeInactive()})
        .catch(err=>{Loading.hide(); this.data = []; console.log(err);})
        //this.data = data;
      },
      select_change(){
        this.txtSearch = '';
        this.options_search = ['วันที่เก็บขน','เลขที่เอกสาร','โรงพยาบาล','โรงกำจัด','พนักงานขับรถ','พนักงานเก็บขน','สาย'];
        this.data = [];
        // this.txtSearch = '';
        if(this.searchDAY=='-'){
          this.filterFn_searchData();
        }else{
          this.options_search = ['โรงพยาบาล'];
          if(this.searchCOL != 'โรงพยาบาล'){this.searchCOL = 'โรงพยาบาล';this.txtSearch = '';}
          this.filterFn_SeachDAY()
        }
      },
      filterFn_SeachDAY(){
        this.colorWarning='color:#BDB76B;';
        let day = 0;
        if(this.searchDAY.indexOf('อาทิตย์')!=-1){ day=(1);}
        if(this.searchDAY.indexOf('จันทร์')!=-1){ day=(2);}
        if(this.searchDAY.indexOf('อังคาร')!=-1){ day=(3);}
        if(this.searchDAY.indexOf('พุธ')!=-1){ day=(4);}
        if(this.searchDAY.indexOf('พฤหัส')!=-1){ day=(5);}
        if(this.searchDAY.indexOf('ศุกร์')!=-1){ day=(6);}
        if(this.searchDAY.indexOf('เสาร์')!=-1){ day=(7);}
        let col = this.searchCOL;
        let txt = this.txtSearch.trim();
        //let data = [];
        // let params = {day:day};

        const params = new FormData();
        params.append('day',day);
        let colName = '';

        if(txt==''){
          //console.log(this.GetterTransection);
          //this.data = this.GetterTransection;
        }else{
          switch(col){
            case 'วันที่เก็บขน':
              txt = txt.replace('/','-');
              let arr = txt.split('-');
                  if(arr.length==3){
                    if(arr[2].length==4){txt=arr[2]+'-'+arr[1]+'-'+arr[0]}
                  } else { alert('โปรดกรอกรูปแบบวันที่ วว/ดด/ปีค.ศ. ('+this.formattedNowDMY()+')');return }
              // params = {doc_date:txt,and_or:'and'};
              colName='doc_date';
              break;
            case 'เลขที่เอกสาร':
              // params = {ref_no:txt,and_or:'and'};
              colName='ref_no';
              break;
            case 'โรงพยาบาล':
              // params = {hospital:txt,and_or:'and'};
              colName='hospital';
              break;
            case 'โรงกำจัด':
              // params = {factory:txt,and_or:'and'};
              colName='factory';
              break;
            case 'พนักงานขับรถ':
              // params = {driver:txt,and_or:'and'};
              colName='driver';
              break;
            case 'พนักงานเก็บขน':
              // params = {worker:txt,and_or:'and'};
              colName='worker';
              break;
            case 'สาย':
              // params = {zone:txt,and_or:'and'};
              colName='zone';
              break;
          };
        };

        if(this.searchParentZone+''!='-'){
          let parent_zone_id = this.filterFn_get_parent_zone_id()
          params.append('parent_zone_id',parent_zone_id);
        } else {
          params.append('parent_zone_id','');
        }
        if(colName!=''){
          params.append(colName,txt);
        }
          params.append("and_or",'and');        

        Loading.show();
        console.log(params);
        this.$store.dispatch('transection/getTransectionByDAY',params)
        .then(res=>{Loading.hide(); this.data = this.GetterTransection;this.changeInactive()})
        .catch(err=>{Loading.hide(); this.data = []; console.log(err);})        
      },
      fetch_all_parent_zone(){
        //console.log(this.GetterHospitalType);
        this.options_parent_zone = ['-'];
        let d = this.GetterParentZone;
        for(let i=0;i<d.length;i++){
          let parent_zone_name = d[i].parent_zone_name;
          this.options_parent_zone.push(parent_zone_name);
        }
      },
      filterFn_get_parent_zone_id(){
        let txt = this.searchParentZone+'';
        let parent_zone_id = '';
        for(let i=0;i<this.GetterParentZone.length;i++){
          let id1 = this.GetterParentZone[i].id;
          let parent_zone_name = this.GetterParentZone[i].parent_zone_name;
          if(txt==parent_zone_name){parent_zone_id=id1;break;}
        }
        return parent_zone_id;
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
  color:rgb(255, 104, 104);
}
.request{
  color:rgb(255, 178, 62);
}
.approve{
  color:rgb(0, 187, 40);
}
.dv-btn-new{
  position: relative;
  z-index: 99;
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
.dv-select-search-day{
  display:inline-block;
  width:165px;
}
.dv-select-search{
  display:inline-block;
  width:165px;
}
.dv-txt-search{
  display:inline-block;
  margin-left:15px;
  width:calc(100% - 670px);
}
.padd-right-1{
  padding-right: 15px;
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