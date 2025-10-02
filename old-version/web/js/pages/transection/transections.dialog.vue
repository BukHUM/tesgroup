<template>
    <div>

        <!-- ------------------------------------------ Dialog ENTER DATA-------------------------------------------- -->
        <q-dialog v-model="openedDialog" persistent >
          <q-card style="width: 700px; max-width: 80vw;">
            <q-card-section class="row items-center q-pb-none">
              <div class="text-h6">บันทึกรายการ ({{actMode}})</div>
              <q-space />
              <q-btn icon="close" flat round dense v-close-popup />
            </q-card-section>            

            <q-separator />

            <q-card-section style="max-height: 60vh;" class="scroll">

              <myselect ref="hospital" @selectHospitalChange="selectHospitalChange"></myselect>

              <br>

              <div class="row">
                <div class="col-4 padd-right-1">
                  <q-select standout="bg-teal text-white" dense class="dv-option-warning" v-model="transection.doc_date"   :options="options_doc_date" label="วันที่เก็บขน" />
                  <!-- <br>
                  <q-input type="date" standout="bg-teal text-white" v-model="transection.doc_date" dense :readonly="readonly" /> -->
                </div>
                <div class="col-8">
                  <q-input standout="bg-teal text-white" v-model="transection.ref_no" dense label="เลขที่เอกสาร" :readonly="readonly" />
                </div>
              </div>

              <br>

              <div class="row">
                <div class="col-6 padd-right-1">
                  <q-input type="time" standout="bg-teal text-white" v-model="transection.time_in" label="เวลาเข้า" dense :readonly="readonly" />
                </div>
                <div class="col-6">
                  <q-input type="time" standout="bg-teal text-white" v-model="transection.time_out" label="เวลาออก" dense :readonly="readonly" />
                </div>
              </div>              

              <br>

              <div class="row">
                <div class="col-6 padd-right-1">
                  <myselect ref="wastetype"></myselect>
                </div>
                <div class="col-6">
                  <myselect ref="factory"></myselect>
                </div>
              </div>

              <br>

              <div class="row">
                <div class="col-6 padd-right-1">
                  <myselect ref="driver"></myselect>
                </div>
                <div class="col-6">
                  <myselect ref="car"></myselect>
                  <!-- <q-input standout="bg-teal text-white" v-model="transection.ref_no" dense label="ทะเบียนรถ"  /> -->
                </div>
              </div>

              <br>
              
              <div class="row">
                <div class="col-6 padd-right-1">
                  <myselect ref="worker1"></myselect>
                </div>
                <div class="col-6">
                  <myselect ref="worker2"></myselect>
                </div>
              </div>

              <br>
              
              <div class="row">
                <div class="col-6 padd-right-1">
                  <myselect ref="worker3"></myselect>
                </div>
                <div class="col-6">
                  <myselect ref="worker4"></myselect>
                </div>
              </div>

              <br>

              <div class="row">
                <div class="col-6 padd-right-1">
                  <myselect ref="worker5"></myselect>
                </div>
                <div class="col-6">
                  <myselect ref="tankno"></myselect>
                </div>
              </div>

              <br>

              <q-input :readonly="readonly" standout="bg-teal text-white" v-model="transection.note" dense label="หมายเหตุ"  /><br>
              


              <div class="row">
                <div class="col-6 padd-right-1">
                  <q-select dense filled  v-model="transection.tankcar" :options="option_tankcar" label="สถานะ - การขนย้ายถังมูลฝอย" :readonly="readonly"/>
                </div>
                <div class="col-6">
                  <div style="float:right">
                    <q-toggle v-if="!readonly" size="lg" v-model="transection.inactive" class="q-toggle-left" />
                    <q-input standout="bg-teal text-white" v-model="transection.inactive" dense label="สถานะใช้งาน" style="width:150px;" readonly />
                  </div>
                  <div style="clear:both"></div>
                </div>
              </div>

              <br>

              <div class="row" v-if="transection.tankcar==option_tankcar[1] || transection.tankcar==option_tankcar[2]">
                <div class="col-6 padd-right-1">
                  <q-input standout="bg-teal text-white" type="number" v-model="transection.qty" dense label="จำนวนถัง ขึ้น-ลง" :readonly="readonly" />
                </div>
              </div>              

              
              <br><br><br>



            </q-card-section>

            <q-separator />

            <q-card-actions align="right">
              <!-- <q-btn flat label="บันทึกข้อมูล" color="primary" v-close-popup />
              <q-btn flat label="ยกเลิกการบันทึก" class="cancel" v-close-popup /> -->
              <q-btn flat label="แก้ไข-น้ำหนักมูลฝอย" class="approve" @click="editWeigth()" v-if="transection.id+''!='' && transection.approve_edit_by+''!='null' && transection.edit_by+''=='null'" />
              <q-btn flat label="* โปรดรอการอนุมัติแก้ไขข้อมูล" disable class="request" v-if="transection.id+''!='' && transection.approve_edit_by+''=='null' && transection.request_edit_by+''!='null'" />
              <q-btn flat label="ขออนุมัติแก้ไขข้อมูล"  class="request" @click="secondDialogRequest=true" v-if="transection.transection_id!='0' && transection.request_edit_by+''=='null'" />
              <q-btn flat label="บันทึกข้อมูล" color="primary" @click="secondDialog=true"  :disable="readonly"/>
              <q-btn flat label="ออกจากการบันทึก" class="cancel" v-close-popup/>
            </q-card-actions>
          </q-card>
        </q-dialog>
        <!-- -------------------------------------------------------------------------------------------------------- -->


        <!-- ------------------------------------------ Dialog-SAVE ---------------------------------------------------->
        <q-dialog v-model="secondDialog" persistent transition-show="scale" transition-hide="scale">
          <q-card class="bg-teal text-white" style="width: 300px">
            <q-card-section>
              <div class="text-h6">บันทึกข้อมูล</div>
            </q-card-section>

            <q-card-section class="q-pt-none">
              ยืนยัน การบันทึกข้อมูล คลิก ยืนยัน !!!
            </q-card-section>

            <q-card-actions align="right" class="bg-white text-teal">
              <q-btn flat label="ยืนยัน" color="primary" @click="saveData();secondDialog=false;" />
              <q-btn flat label="ย้อนกลับ" class="cancel" v-close-popup />
            </q-card-actions>
          </q-card>
        </q-dialog>
        
        <q-dialog v-model="secondDialogRequest" persistent transition-show="scale" transition-hide="scale">
          <q-card class="bg-teal text-white" style="width: 300px">
            <q-card-section>
              <div class="text-h6">ขออนุมัติแก้ไขข้อมูล</div>
            </q-card-section>

            <q-card-section class="q-pt-none">
              ยืนยัน ขออนุมัติแก้ไขข้อมูล คลิก ยืนยัน !!!
            </q-card-section>

            <q-card-actions align="right" class="bg-white text-teal">
              <q-btn flat label="ยืนยัน" color="primary" @click="saveRequest('request');secondDialog=false;" />
              <q-btn flat label="ย้อนกลับ" class="cancel" v-close-popup />
            </q-card-actions>
          </q-card>          
        </q-dialog>

        <q-dialog v-model="secondDialogApprove" persistent transition-show="scale" transition-hide="scale">
          <q-card class="bg-teal text-white" style="width: 300px">
            <q-card-section>
              <div class="text-h6">อนุมัติเพื่อแก้ไขข้อมูล</div>
            </q-card-section>

            <q-card-section class="q-pt-none">
              ยืนยัน อนุมัติเพื่อแก้ไขข้อมูล คลิก ยืนยัน !!!
            </q-card-section>

            <q-card-actions align="right" class="bg-white text-teal">
              <q-btn flat label="ยืนยัน" color="primary" @click="saveRequest('approve');secondDialog=false;" />
              <q-btn flat label="ย้อนกลับ" class="cancel" v-close-popup />
            </q-card-actions>
          </q-card>          
        </q-dialog>        
        <!-- -------------------------------------------------------------------------------------------------------- -->



        <detaildialog ref="detaildialog" v-if="secondDialogWeight"></detaildialog>
    </div>
</template>
<script>
import { mapGetters } from 'vuex';
import { Loading,QSpinnerGears } from 'quasar';
import * as myfunc from '../../store/myfunc';
import myselect from './select.component';
import detaildialog from './detail.dialog';
export default {
    components:{
        myselect,
        detaildialog,
    }, 
    computed: {
        ...mapGetters({
            // GetterUser: 'users/GetterDataLogin',
            GetterDetail: 'transection/GetterDetail',
            GetterDataContract: 'transection/GetterDataContract',
            GetterDataTnContract: 'transection/GetterDataTnContract',
        }),
    },
    mounted() {
      Loading.show();
      this.$store.dispatch("transection/getAllHospitalPlan","").then((res)=>{
        Loading.hide();
      }).catch((err)=>{
        Loading.hide();
        alert('Error!!! ' + JSON.stringify(err));
        console.log(err);
      })
    },
    data(){
        return{
            actMode: '',
            openedDialog: false,
            secondDialog: false,
            secondDialogRequest:false,
            readonly:false,
            secondDialogWeight:false,
            secondDialogApprove:false,
            transection:[],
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
            option_tankcar:['1.ห้ามขนย้ายถัง' , '2.ต้องนำถังขึ้นรถ' , '3.นำถังขึ้นรถ-บางถัง'],
            options_doc_date:[''],

        }
    },
    methods: {
      getData(){
        if(this.searchDAY=='-'){
          // this.filterFn_searchData();
        }else{
          this.filterFn_SeachDAY();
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
      formattedDateYMD(d) {
        let month = String(d.getMonth() + 1);
        let day = String(d.getDate());
        const year = String(d.getFullYear());

        if (month.length < 2) month = '0' + month;
        if (day.length < 2) day = '0' + day;

        return `${year}-${month}-${day}`;
      },
      editWeigth(){
        this.secondDialogWeight=true;
        setTimeout(() => {
          this.$refs.detaildialog.mainDialog = true;
          const detail = JSON.parse(JSON.stringify(this.GetterDetail));
          const data = { detail : detail, transection : this.transection };
          this.$refs.detaildialog.fetchDetail(data);
          //this.openedDialog = false;
        }, 100);
      },
      addNewData(){
        this.actMode='สร้างใหม่';
        const d = new Date();
        this.transection={
          id:'',
          // doc_date:this.formattedDateYMD(d), 
          doc_date:'', 
          ref_no:'',
          hospital_id:'',
          factory_id:'',
          driver_id:'',
          worker_id1:'',
          worker_id2:'',
          worker_id3:'',
          worker_id4:'',
          worker_id5:'',
          car_id:'',
          waste_type_id:'',
          tank_ids:'',
          note:'',
          ref_transection_id:'',
          transection_id:'',  // คือ transection_id จากตาราาง tb_transection_dtl
          request_edit_by:'',
          approve_edit_by:'',
          edit_by:'',
          new_transection_id:'',          
          inactive: true,
          tankcar: '', // 'ห้ามขนย้ายถัง' , 'ต้องนำถังขึ้นรถ' , 'นำถังขึ้นรถบางถังได้'
          qty: 0,
        },

        this.openedDialog = true;
        this.fetchDataInDialog({id:''});
      },
      editData(d){
        this.actMode='แก้ไข';
        this.setTransection(d);
        //console.log(this.transection);
        this.openedDialog = true;
        this.fetchDataInDialog(d);
      },
      setTransection(d){
        let id = d.id;
        let ref_transection_id = d.ref_transection_id;
        let ref_no = d.ref_no;
        let doc_date = d.doc_date;
        if(this.searchDAY!='-'){
          ref_transection_id = id;
          id = '';
          ref_no = '';
          doc_date = '';
        }
        
        this.transection={
          id:id, 
          doc_date:doc_date, 
          ref_no:ref_no,
          time_in:d.time_in, 
          time_out:d.time_out, 
          hospital_id:d.hospital_id,
          factory_id:d.factory_id,
          driver_id:d.driver_id,
          worker_id1:d.worker_id1,
          worker_id2:d.worker_id2,
          worker_id3:d.worker_id3,
          worker_id4:d.worker_id4,
          worker_id5:d.worker_id5,
          car_id:d.car_id,
          waste_type_id:d.waste_type_id,
          tank_ids:d.tank_ids,
          // tank_ids:'',
          note:d.note,
          ref_transection_id:ref_transection_id,
          transection_id:d.transection_id,  // คือ transection_id จากตาราาง tb_transection_dtl
          request_edit_by:d.request_edit_by,
          approve_edit_by:d.approve_edit_by,
          edit_by:d.edit_by,
          new_transection_id:d.new_transection_id,
          inactive: true,
          tankcar:d.tankcar=='Y' ? this.option_tankcar[1] : d.tankcar=='N' ? this.option_tankcar[0] : d.tankcar=='X' ? this.option_tankcar[2] : '',
          qty:d.qty,
        };
        //console.log(this.transection);
        
      },      
      toggle(v){
        if(v+''=='0'){ return true; }
        if(v+''=='1'){ return false; }
      },
      saveRequest(act_type){
        Loading.show();
        let transection = JSON.parse(JSON.stringify(this.transection));
            transection.act_type = act_type;
        if(act_type=='edit'){
            transection.inactive = transection.inactive==true ? 0:1;
            transection.hospital_id = this.$refs.hospital.selected_data;
            transection.factory_id  = this.$refs.factory.selected_data;
            transection.driver_id   = this.$refs.driver.selected_data;
            transection.worker_id1  = this.$refs.worker1.selected_data;
            transection.worker_id2  = this.$refs.worker2.selected_data;
            transection.worker_id3  = this.$refs.worker3.selected_data;
            transection.worker_id4  = this.$refs.worker4.selected_data;
            transection.worker_id5  = this.$refs.worker5.selected_data;
            transection.car_id      = this.$refs.car.selected_data;
            transection.waste_type_id = this.$refs.wastetype.selected_data;
            transection.tank_ids = this.$refs.tankno.conv_selected_tankno();
            transection.dtl = JSON.stringify(this.GetterDetail);
        }
        console.log(transection);
        this.$store.dispatch('transection/saveRequest',transection)
          .then(res=>{
            //console.log(res);
            if(res.fnsuccess=='true'){
              this.secondDialog=false;
              this.openedDialog=false;
              this.secondDialogRequest=false;
              this.secondDialogWeight=false;
              this.secondDialogApprove=false;
              this.$store.dispatch('transection/getTransection')
              .then(res=>{Loading.hide();this.$emit('getData', 'saveRequest');})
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
      saveData(){
        if(this.transection.tankcar==''){
          alert('โปรดเลือก สถานะ-การขนย้ายถังมูลฝอยก่อน !!!');
          return;
        }
        if(this.transection.tankcar==this.option_tankcar[0]){
          if(parseInt(this.transection.qty)==0){
            alert('โปรดกรอกจำนวนถัง ขึ้น-ลง !!!');
            return;
          }
        }
        Loading.show();
        if((this.transection.approve_edit_by+'').replace('null','') != ''){
            this.saveRequest('edit');
            return;
        }

        let transection = JSON.parse(JSON.stringify(this.transection));
        transection.inactive = transection.inactive==true ? 0:1;
        transection.tankcar = transection.tankcar==this.option_tankcar[0] ? 'N': transection.tankcar==this.option_tankcar[1] ? 'Y': transection.tankcar==this.option_tankcar[2] ? 'X': '';
        transection.qty = transection.tankcar==this.option_tankcar[0] ? 0: transection.qty;
        transection.hospital_id = this.$refs.hospital.selected_data;
        transection.factory_id  = this.$refs.factory.selected_data;
        transection.driver_id   = this.$refs.driver.selected_data;
        transection.worker_id1  = this.$refs.worker1.selected_data;
        transection.worker_id2  = this.$refs.worker2.selected_data;
        transection.worker_id3  = this.$refs.worker3.selected_data;
        transection.worker_id4  = this.$refs.worker4.selected_data;
        transection.worker_id5  = this.$refs.worker5.selected_data;
        transection.car_id      = this.$refs.car.selected_data;
        transection.waste_type_id = this.$refs.wastetype.selected_data;
        transection.tank_ids = this.$refs.tankno.conv_selected_tankno();
        if(this.searchDAY!='-'){ transection.ref_transection_id = transection.id; }
        console.log(transection);
        Loading.show();
        this.$store.dispatch('transection/saveData',transection)
          .then(res=>{
            //console.log(res);
            if(res.fnsuccess=='true'){
              this.secondDialog=false;
              this.openedDialog=false;
              this.$store.dispatch('transection/getTransection')
              .then(res=>{Loading.hide();this.$emit('getData', 'saveData');})
              .catch(err=>{Loading.hide();alert(JSON.stringify(err));});
            } else {
              Loading.hide();
              //alert(res.msg);
              alert(JSON.stringify(res));
              this.$emit('getData', 'saveData Error !!!');
              this.secondDialog=false;
              this.openedDialog=false;
            }
          })
          .catch(err=>{
            Loading.hide();
            alert(JSON.stringify(err));
          })
      },
      fetchDataInDialog(d){
        myfunc.timeout(100)
        .then(res=>{
          this.$refs.hospital.fetch_hospital();
          this.$refs.factory.fetch_factory();
          this.$refs.wastetype.fetch_wastetype();
          this.$refs.driver.fetch_driver();
          this.$refs.worker1.fetch_worker();
          this.$refs.worker2.fetch_worker();
          this.$refs.worker3.fetch_worker();
          this.$refs.worker4.fetch_worker();
          this.$refs.worker5.fetch_worker();
          this.$refs.car.fetch_cars();
          this.$refs.tankno.fetch_tankno();

          this.$refs.hospital.title = 'เลือกโรงพยาบาล';
          this.$refs.factory.title = 'เลือกโรงกำจัดมูลฝอย';
          this.$refs.wastetype.title = 'เลือกประเภทมูลฝอย';
          this.$refs.driver.title = 'เลือกพนักงานขับรถ';
          this.$refs.worker1.title = 'เลือกพนักงานเก็บขน1';
          this.$refs.worker2.title = 'เลือกพนักงานเก็บขน2';
          this.$refs.worker3.title = 'เลือกพนักงานเก็บขน3';
          this.$refs.worker4.title = 'เลือกพนักงานเก็บขน4';
          this.$refs.worker5.title = 'เลือกพนักงานเก็บขน5';
          this.$refs.car.title = 'เลือกรถทะเบียน';
          this.$refs.tankno.title = 'เลือกน้ำหนักถัง';

          if(d.id+''!=''){
            this.$refs.hospital.selected_data=d.hospital_id;
            this.$refs.factory.selected_data=d.factory_id;
            this.$refs.wastetype.selected_data=d.waste_type_id;
            this.$refs.driver.selected_data=d.driver_id;
            this.$refs.worker1.selected_data=d.worker_id1;
            this.$refs.worker2.selected_data=d.worker_id2;
            this.$refs.worker3.selected_data=d.worker_id3;
            this.$refs.worker4.selected_data=d.worker_id4;
            this.$refs.worker5.selected_data=d.worker_id5;
            this.$refs.car.selected_data=d.car_id;

            let tankno = [];
            const arr = (d.tank_ids+'').split(',');
            for(let i=0; i<arr.length; i++){
              // tankno.push(parseInt(arr[i]));
              tankno.push(arr[i].toString());
            }
            this.$refs.tankno.selected_tankno=tankno;
          }

            if(d.id+''==''){
              this.readonly=false;
            }else{
              this.readonly=true;
              if(d.transection_id+''=='null' || d.transection_id+''=='0'){this.readonly=false;} // ยังไม่ได้ลงลายเซ็นต์  สามารถแก้ไขได้
              if(d.request_edit_by+''!='null' && d.approve_edit_by+''=='null'){this.readonly=true;} //ขออนุมัติแก้ไขแล้วแต่ยังไม่มีคนตรวจสอบ  ยังแก้ไขไม่ได้
              if(d.approve_edit_by+''!='null' && d.edit_by+''=='null'){this.readonly=false;} // อนุมัติแล้วแต่ยังไม่มีคนแก้ไข  สามรถแก้ไขได้
  
              this.$refs.hospital.readonly=this.readonly;
              this.$refs.factory.readonly=this.readonly;
              this.$refs.wastetype.readonly=this.readonly;
              this.$refs.driver.readonly=this.readonly;
              this.$refs.worker1.readonly=this.readonly;
              this.$refs.worker2.readonly=this.readonly;
              this.$refs.worker3.readonly=this.readonly;
              this.$refs.worker4.readonly=this.readonly;
              this.$refs.worker5.readonly=this.readonly;
              this.$refs.car.readonly=this.readonly;
              this.$refs.tankno.readonly=this.readonly;
            }

        })        
      },
      selectHospitalChange(){
        Loading.show();
        let hosid = this.$refs.hospital.selected_data;
        let param = {hosid: hosid};
        this.$store.dispatch("transection/getTransectionPlanByHos",param).then((res)=>{
          Loading.hide()
            this.options_doc_date = [];
            this.GetterDataTnContract.forEach(d => {
              let opt = {value:d.tn_contract_id+':'+d.contract_id, label:d.tn_date1}
              this.options_doc_date.push(opt);
            });
            if(this.options_doc_date.length>0){
              this.transection.doc_date=this.options_doc_date[0].label;
              let id = this.options_doc_date[0].value;
              this.fetchDataInDialogByPlan(id);
            }
        }).catch((err)=>{
          Loading.hide();
          alert('เกิดผิดพลาด!!! '+ JSON.stringify(err));
          console.log(err);
        });
      },
      fetchDataInDialogByPlan(id){
        console.log(this.GetterDataContract);
        let arr = id.toString().split(":");
        let tn_contract_id = arr[0].toString().trim();
        let contract_id = arr[1].toString().trim();
        this.GetterDataContract.forEach(d => {
          if(contract_id==d.id){
              console.log(d);
              this.$refs.hospital.title = 'เลือกโรงพยาบาล';
              this.$refs.factory.title = 'เลือกโรงกำจัดมูลฝอย';
              this.$refs.wastetype.title = 'เลือกประเภทมูลฝอย';
              this.$refs.driver.title = 'เลือกพนักงานขับรถ';
              this.$refs.worker1.title = 'เลือกพนักงานเก็บขน1';
              this.$refs.worker2.title = 'เลือกพนักงานเก็บขน2';
              this.$refs.worker3.title = 'เลือกพนักงานเก็บขน3';
              this.$refs.worker4.title = 'เลือกพนักงานเก็บขน4';
              this.$refs.worker5.title = 'เลือกพนักงานเก็บขน5';
              this.$refs.car.title = 'เลือกรถทะเบียน';
              this.$refs.tankno.title = 'เลือกน้ำหนักถัง';

              this.$refs.hospital.selected_data=d.hos_id;
              this.$refs.factory.selected_data=d.factory_id;
              this.$refs.wastetype.selected_data=d.waste_type_id;
              this.$refs.driver.selected_data=d.driver_id;
              this.$refs.worker1.selected_data=d.worker_id1;
              this.$refs.worker2.selected_data=d.worker_id2;
              this.$refs.worker3.selected_data=d.worker_id3;
              this.$refs.worker4.selected_data=d.worker_id4;
              this.$refs.worker5.selected_data=d.worker_id5;
              this.$refs.car.selected_data=d.car_id;

              let tankno = [];
              // const arr = (d.tank_ids+'').split(',');
              // for(let i=0; i<arr.length; i++){
              //   // tankno.push(parseInt(arr[i]));
              //   tankno.push(arr[i].toString());
              // }
              this.$refs.tankno.selected_tankno=tankno;

              this.transection.time_in = d.time_in;
              this.transection.time_out = d.time_out;
              this.transection.note = d.note;
          }
        });
      },
    },    
}
</script>


<style scoped>
.col-hospital-code{
    width: 50px; 
}
.col-zone-id{
    max-width: 50px;
}
.col-tel{
    max-width: 100px;
}
.q-toggle-left{
  position:absolute;
  margin-top: -5px;
  margin-left: 80px;
  z-index:1
}
.q-toggle-right{
  position:absolute;
  margin-top: -5px;
  margin-left: 110px;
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
  width:150px;
}
.dv-txt-search{
  display:inline-block;
  margin-left:15px;
  width:calc(100% - 640px);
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