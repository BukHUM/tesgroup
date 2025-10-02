<template>
    <q-page>
        <div class="my-page">
            <div class="text-center" style="font-size:16pt;">
              สัญญาจ้าง - {{ GetterContractHospital.hospital_name }}
            </div>            
            <div class="q-pa-md">

              <div class="dv-btn-new">
                <q-btn class="btn-new" round color="secondary" icon="add" size="lg" @click="addNewData()" >
                  <q-tooltip>เพิ่มรายการใหม่</q-tooltip>                
                </q-btn>
              </div>

              <div style="text-align: left; height:0px; position: relative; z-index:9; width: 100%; left:150px; top:15px; ">
                <div class="dv-select-search">
                    <q-select dense filled v-model="searchCOL" :options="options_search" label="ค้นหา" />
                </div>
                <div class="dv-txt-search">
                    <q-input standout="bg-teal text-white" v-model="txtSearch" dense label="ข้อความ" @change="getData()"  />
                </div>
              </div>

              <q-table 
                title="สัญญาจ้าง"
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
                    </q-td>
                  </q-tr>
                </template>
              </q-table>
            </div>
        </div>

        <!-- ------------------------------------------ Dialog ------------------------------------------------------- -->
        <q-dialog v-model="openedDialog" persistent >
            <q-card style="width:960x; min-width:960px; max-width: 90vw; ">
              <q-card-section class="row items-center q-pb-none">
                <div class="text-h6">ข้อมูลสัญญาจ้าง ({{actMode}})</div>
                <q-space />
                <q-btn icon="close" flat round dense v-close-popup />
              </q-card-section>            

              <q-separator />


              <q-card-section style="height: 68vh;max-height: 70vh;" class="scroll"> 
                <div class="bg-1">
                <h4 class="text-center" style="margin:0px;margin-bottom:15px;">บันทึกสัญญา</h4>
                  <!-- <p v-for="n in 15" :key="n">Lorem ipsum dolor sit amet consectetur adipisicing elit. Rerum repellendus sit voluptate voluptas eveniet porro. Rerum blanditiis perferendis totam, ea at omnis vel numquam exercitationem aut, natus minima, porro labore.</p> -->
                  <div  style="display:inline-block; width:275px;"><q-input standout="bg-teal text-white" v-model="contract.contract_no" dense label="เลขที่สัญญาจ้าง"  /></div>&nbsp;
                  <div  style="display:inline-block; width:275px;"><q-input standout="bg-teal text-white" type="date" v-model="contract.start_date" dense label="วันที่เริ่มสัญญา"  /></div>&nbsp;
                  <div  style="display:inline-block; width:275px;"><q-input standout="bg-teal text-white" type="date" v-model="contract.end_date" dense label="วันที่สิ้นสุดสุด"  /></div>
                  <br><br>

                  <div  style="display:inline-block; width:275px;"><q-input standout="bg-teal text-white" type="number" v-model="contract.start_weight" dense label="น้ำหนักยกมา"  /></div>&nbsp;
                  <div  style="display:inline-block; width:275px;"><q-input standout="bg-teal text-white" type="number" v-model="contract.weight" dense label="น้ำหนักตามสัญญา"  /></div>&nbsp;
                  <div  style="display:inline-block; width:275px;"><q-input standout="bg-teal text-white" type="number" v-model="contract.limit_month_kg" dense label="น้ำหนักต่อเดือน"  /></div>&nbsp;
                  <br><br>

                  <div  style="display:inline-block; width:275px;"><q-input standout="bg-teal text-white" type="number" v-model="contract.alert_weight" dense label="แจ้งเตือนที่น้ำหนัก"  /></div>&nbsp;
                  <div  style="display:inline-block; width:275px;"><q-input standout="bg-teal text-white" type="date" v-model="contract.alert_at" dense label="แจ้งเตือนเมื่อถึงวันที่"  /></div>&nbsp;
                  <div  style="display:inline-block; width:275px;"><q-input standout="bg-teal text-white" type="number" v-model="contract.alert_day" dense label="ความถึ่การแจ้งเตือน(วัน)"  /></div>&nbsp;
                  <br><br>

                  <q-select standout="bg-teal text-white" dense class="dv-option-warning" v-model="contract.warning" :options="options_warning" label="มีค่าปรับ หากเก็บขนไม่ตรงกำหนด" />
                  <br>

                  <q-input standout="bg-teal text-white" v-model="contract.note" dense label="หมายเหตุ"  /><br>


                  <div class="row">
                      <div class="col-4 padd-right-1">
                        <q-select dense filled  v-model="contract.tankcar" :options="option_tankcar" label="สถานะ - การขนย้ายถังมูลฝอย" />
                      </div>
                      <div class="col-4 padd-right-1">
                        <q-input standout="bg-teal text-white" v-if="contract.tankcar==option_tankcar[1] || contract.tankcar==option_tankcar[2]" type="number" v-model="contract.qty" dense label="จำนวนถัง ขึ้น-ลง" />
                      </div>
                      <div class="col-4">
                          <q-select standout="bg-teal text-white" dense class="dv-option-completed1" v-model="contract.completed" :options="options_contract" label="สถานะสัญญา" />
                      </div>
                  </div>

                  <br>




                  <q-toggle size="lg" v-model="contract.inactive" class="q-toggle" />
                  <q-input standout="bg-teal text-white" v-model="contract.inactive" dense label="สถานะใช้งาน" style="width:150px;" readonly /><br>
                </div>

                <!-- <hr> -->
                <br>
                <div class="bg-1">
                <h4 class="text-center" style="margin:15px 0px;">บันทึกแผนการเข้าเก็บขน</h4>
                  <dataworker ref="dataworker" />
                </div>


                <div :class="actMode=='แก้ไข'?'':'HIDE'" >
                    <h6 class="style-1" >
                      กำหนดวันเข้าเก็บขน
                      &nbsp;
                      <div style="display:inline-block;">
                        <q-input standout="bg-teal text-white" style="width:160px;" type="date" v-model="contract.gen_from_date" dense label="เริ่มจากวันที่" @blur="startCreateDateChange()" />
                      </div>
                      &nbsp;
                      <div style="display:inline-block;">
                        <q-input standout="bg-teal text-white" style="width:160px;" type="date" v-model="contract.gen_to_date" dense label="ถึงวันที่" @blur="endCreateDateChange()" />
                      </div>
                      &nbsp;
                      <div style="display:inline-block;position:relative;top:-5px;margin-left:5px;">
                        <q-btn color="primary" label="สร้างวันที่เก็บขน" @click="createDate()" />
                      </div>
                    </h6>

                    <dataweeks ref="dataweeks1" @createDate="createDate" />
                    <dataweeks ref="dataweeks2" @createDate="createDate" />
                    <dataweeks ref="dataweeks3" @createDate="createDate" />
                    <dataweeks ref="dataweeks4" @createDate="createDate" />
                    <dataweeks ref="dataweeks5" @createDate="createDate" />
                    <dataweeks ref="dataweeks6" @createDate="createDate" />
                    <dataweeks ref="dataweeks0" @createDate="createDate" />
                </div>


                    <!-- <tablePlans ref="tablePlans" @editData="editData" @viewData="viewData" @returnData="returnData" /> -->

                    <div style="clear:both;"></div>

              </q-card-section>

              <q-separator />

              <q-card-actions align="right">
                <!-- <q-btn flat label="บันทึกข้อมูล" color="primary" v-close-popup />
                <q-btn flat label="ยกเลิกการบันทึก" class="cancel" v-close-popup /> -->
                <q-btn flat label="บันทึกข้อมูล" color="primary" @click="secondDialog=true"/>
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
import dataweeks from './components/dataweeks.component';
import dataworker from './components/dataworker.component';
import { mapGetters } from 'vuex';
import * as myfunc from '../../store/myfunc';
import { Loading,QSpinnerGears } from 'quasar';
export default {
    components:{
        dataweeks,
        dataworker,
    },  
    data() {
        return {
          // startCreateDate:'yyyy-mm-dd',
          // endCreateDate:'yyyy-mm-dd',
          actMode: '',
          openedDialog: false,
          secondDialog: false,
          txtSearch:'',
          columns: [
              {
              name: 'id',
              required: true,
              label: 'เลขที่บันทึก',
              align: 'left',
              field: 'id',
              sortable: true,
              style: 'width: 50px',
              },
              {
              name: 'contract_no',
              required: true,
              label: 'เลขที่สัญญาจ้าง',
              align: 'left',
              field: 'contract_no',
              sortable: true,
              style: 'width: 150px',
              },    
              {
              name: 'start_date',
              required: true,
              label: 'วันที่เริ่มสัญญา',
              align: 'left',
              field: 'start_date',
              sortable: true,
              style: 'width: 150px',
              },  
              {
              name: 'end_date',
              required: true,
              label: 'วันที่สิ้นสุด',
              align: 'left',
              field: 'end_date',
              sortable: true,
              style: 'width: 150px',
              },    
              {
              name: 'weight',
              required: true,
              label: 'นน.สัญญา',
              align: 'left',
              field: 'weight',
              sortable: true,
              style: 'width: 150px',
              },
              {
              name: 'limit_month_kg',
              required: true,
              label: 'นน./เดือน',
              align: 'left',
              field: 'limit_month_kg',
              sortable: true,
              style: 'width: 150px',
              },                                                                  
              // {
              // name: 'note',
              // align: 'left',
              // label: 'หมายเหตุ',
              // field: 'note',
              // sortable: true,
              // classes: 'col-hospital-name',
              // },
              

          ],
          data: [],
          contract:{
            id:'',
            contract_no:'',
            hos_id:'',
            weight:'',
            start_weight:'',
            note:'',
            start_date:'',
            end_date:'',
            limit_month_kg:'',
            alert_weight:'',
            alert_day:'',
            alert_at:'',
            gen_from_date:'',
            gen_to_date:'',
            driver_id:'',
            worker_id1: "",
            worker_id2: "",
            worker_id3: "",
            worker_id4: "",
            worker_id5: "",
            car_id:'',
            waste_type_id:'',
            factory_id:'',
            time_in:'',
            time_out:'',
            arr_chk:'',
            completed:'',
            inactive: true,
            tank_ids:'',
            qty:'',
            tankcar:'',
            data:[], 
          },
          searchCOL:'เลขที่สัญญา',
          options_search:['เลขที่สัญญา'],
          option_tankcar:['1.ห้ามขนย้ายถัง' , '2.ต้องนำถังขึ้นรถ' , '3.นำถังขึ้นรถ-บางถัง'], // ['N.ห้ามขนย้ายถัง' , 'Y.ต้องนำถังขึ้นรถ' , 'X.นำถังขึ้นรถ-บางถัง']
          // options_search:['เลขที่สัญญา','น้ำหนักถังมูลฝอย'],
          options_contract: ['', 'จบสัญญา'],
          options_warning: ['ไม่มีค่าปรับ','มีค่าปรับ']
      }
    },
    computed: {
      ...mapGetters({
          GetterContractData: 'hospital/GetterContractData',
          GetterContractHospital: 'hospital/GetterContractHospital',
          GetterContractTransection: 'hospital/GetterContractTransection',
      }),
    },
    mounted() {
      document.getElementById('headerPageNAME').innerHTML = 'สัญญาจ้าง';
      this.getData();
    },
    methods: {
      createDate(){
        if(this.contract.data.length>0){
          this.$refs.dataweeks0.fetchDataByCreateClick(this.contract);
          this.$refs.dataweeks1.fetchDataByCreateClick(this.contract);
          this.$refs.dataweeks2.fetchDataByCreateClick(this.contract);
          this.$refs.dataweeks3.fetchDataByCreateClick(this.contract);
          this.$refs.dataweeks4.fetchDataByCreateClick(this.contract);
          this.$refs.dataweeks5.fetchDataByCreateClick(this.contract);
          this.$refs.dataweeks6.fetchDataByCreateClick(this.contract);
        }

        this.$refs.dataweeks1.createDate(this.contract.gen_from_date,this.contract.gen_to_date);
        this.$refs.dataweeks2.createDate(this.contract.gen_from_date,this.contract.gen_to_date);
        this.$refs.dataweeks3.createDate(this.contract.gen_from_date,this.contract.gen_to_date);
        this.$refs.dataweeks4.createDate(this.contract.gen_from_date,this.contract.gen_to_date);
        this.$refs.dataweeks5.createDate(this.contract.gen_from_date,this.contract.gen_to_date);
        this.$refs.dataweeks6.createDate(this.contract.gen_from_date,this.contract.gen_to_date);
        this.$refs.dataweeks0.createDate(this.contract.gen_from_date,this.contract.gen_to_date);
      },
      startCreateDateChange(){
        if(this.contract.gen_from_date==''){this.contract.gen_from_date='yyyy-mm-dd';}
      },
      endCreateDateChange(){
        if(this.contract.gen_to_date==''){this.contract.gen_to_date='yyyy-mm-dd';}
      },      
      getData(){
        this.getDataSub();
      },
      getDataSub(){
        this.filterFn_searchData();
        for(let i=0;i<this.data.length;i++){
          if(this.data[i].inactive+''=='0'){this.data[i].inactive=true;}
          if(this.data[i].inactive+''=='1'){this.data[i].inactive=false;}
          if(this.data[i].tankcar+''=='N'){this.data[i].tankcar=this.option_tankcar[0];}
          if(this.data[i].tankcar+''=='Y'){this.data[i].tankcar=this.option_tankcar[1];}
          if(this.data[i].tankcar+''=='X'){this.data[i].tankcar=this.option_tankcar[2];}
        }        
      },
      addNewData(){
        this.actMode='สร้างใหม่';
        this.wastetype = {
            waste_name: '', 
            note: '', 
            inactive: true, 
        };
        this.contract ={
            id:'',
            contract_no:'',
            hos_id:this.GetterContractHospital.id,
            weight:'',
            start_weight:'',
            note:'',
            start_date:'yyyy-mm-dd',
            end_date:'yyyy-mm-dd',
            limit_month_kg:'',
            alert_weight:'',
            alert_day:'',
            alert_at:'yyyy-mm-dd',
            inactive: true,
            gen_from_date:'yyyy-mm-dd',
            gen_to_date:'yyyy-mm-dd',
            driver_id:'',
            worker_id1: "",
            worker_id2: "",
            worker_id3: "",
            worker_id4: "",
            worker_id5: "",
            car_id:'',
            waste_type_id:'',
            factory_id:'',
            time_in:'',
            time_out:'',
            arr_chk:'',
            completed:'',
            warning:this.options_warning[0],
            qty:'',
            tank_ids:'',
            tankcar:'',
          };
        this.openedDialog = true;
        this.contract.tankcar = this.option_tankcar[2];
        myfunc.timeout(100).then(()=>{
          // this.$refs.dataweeks0.fetchData(0,this.contract);
          // this.$refs.dataweeks1.fetchData(1,this.contract);
          // this.$refs.dataweeks2.fetchData(2,this.contract);
          // this.$refs.dataweeks3.fetchData(3,this.contract);
          // this.$refs.dataweeks4.fetchData(4,this.contract);
          // this.$refs.dataweeks5.fetchData(5,this.contract);
          // this.$refs.dataweeks6.fetchData(6,this.contract);
          this.$refs.dataworker.fetchDataInDialog(this.contract);

          this.getTransectionContract(this.contract.id);

          Loading.hide();
        });
      },
      editData(d){
        console.log(d);
        this.actMode='แก้ไข';
        this.contract = {
            id: d.id,
            contract_no: d.contract_no,
            hos_id: d.hos_id,
            weight: d.weight=='.00'?'':d.weight,
            start_weight: d.start_weight=='.00'?'':d.start_weight,
            note: d.note,
            start_date: d.start_date,
            end_date: d.end_date,
            limit_month_kg: d.limit_month_kg=='.00'?'':d.limit_month_kg,
            alert_weight: d.alert_weight=='.00'?'':d.alert_weight,
            alert_day: d.alert_day=='.00'?'':d.alert_day,
            alert_at: d.alert_at+''=='null'?'yyyy-mm-dd':d.alert_at,
            inactive: d.inactive,

            gen_from_date:d.gen_from_date+''=='null'?'yyyy-mm-dd':d.gen_from_date,
            gen_to_date:d.gen_to_date+''=='null'?'yyyy-mm-dd':d.gen_to_date,
            driver_id:d.driver_id,
            worker_id1:d.worker_id1,
            worker_id2:d.worker_id2,
            worker_id3:d.worker_id3,
            worker_id4:d.worker_id4,
            worker_id5:d.worker_id5,
            car_id:d.car_id,
            waste_type_id:d.waste_type_id,
            factory_id:d.factory_id,
            time_in:d.time_in,
            time_out:d.time_out,
            arr_chk:d.arr_chk,
            completed:d.completed+''=='0'?'':'จบสัญญา',
            warning:this.options_warning[d.warning],
            tank_ids:(d.tank_ids+'').replace('null',''),
            qty:(d.qty+'').replace('null',''),
            tankcar:d.tankcar, //=='N'?this.option_tankcar[0]:d.tankcar=='Y'?this.option_tankcar[1]:this.option_tankcar[2],
          };
        if(this.contract.qty=='0'){this.contract.qty='';}
        this.getTransectionContract(this.contract.id);
      },
      getTransectionContract(contract_id){
        Loading.show();
        this.contract.data = [];
          this.$store.dispatch('hospital/getTransectionContract',{contract_id:contract_id}).then((res)=>{
            this.contract.data = JSON.parse(JSON.stringify(this.GetterContractTransection));
              this.openedDialog = true;
              myfunc.timeout(100).then(()=>{
                this.$refs.dataweeks0.fetchData(0,this.contract);
                this.$refs.dataweeks1.fetchData(1,this.contract);
                this.$refs.dataweeks2.fetchData(2,this.contract);
                this.$refs.dataweeks3.fetchData(3,this.contract);
                this.$refs.dataweeks4.fetchData(4,this.contract);
                this.$refs.dataweeks5.fetchData(5,this.contract);
                this.$refs.dataweeks6.fetchData(6,this.contract);
                this.$refs.dataworker.fetchDataInDialog(this.contract);
                Loading.hide();
              })
              .catch((err)=>{
                Loading.hide();
                alert(JSON.stringify(err));
              });
          });
      },
      toggle(v){
        if(v+''=='0'){ return true; }
        if(v+''=='1'){ return false; }
      },
      filterFn_searchData(){
        let col = this.searchCOL;
        let txt = this.txtSearch.trim();
        //let data = [];
        if(txt==''){
          this.data = this.GetterContractData;
        }else{
          switch(col){
            case 'เลขที่สัญญา':
              this.data = this.GetterContractData.filter(function(d){if(d.contract_no.indexOf(txt)==-1){return false;}else{return true}});
              break;
          };
        }
        //this.data = data;
      },
      saveData(){
        //let transectionDate = this.getJsonStringTransectionDate();
        let arr_chk = "";
        arr_chk += this.$refs.dataweeks0.checkSelectCheckBox();
        arr_chk += this.$refs.dataweeks1.checkSelectCheckBox();
        arr_chk += this.$refs.dataweeks2.checkSelectCheckBox();
        arr_chk += this.$refs.dataweeks3.checkSelectCheckBox();
        arr_chk += this.$refs.dataweeks4.checkSelectCheckBox();
        arr_chk += this.$refs.dataweeks5.checkSelectCheckBox();
        arr_chk += this.$refs.dataweeks6.checkSelectCheckBox();
        this.contract.arr_chk = arr_chk;
        this.contract.driver_id=this.$refs.dataworker.getID('driver');
        this.contract.worker_id1=this.$refs.dataworker.getID('worker1');
        this.contract.worker_id2=this.$refs.dataworker.getID('worker2');
        this.contract.worker_id3=this.$refs.dataworker.getID('worker3');
        this.contract.worker_id4=this.$refs.dataworker.getID('worker4');
        this.contract.car_id=this.$refs.dataworker.getID('car');
        this.contract.waste_type_id=this.$refs.dataworker.getID('wastetype');
        this.contract.factory_id=this.$refs.dataworker.getID('factory');
        this.contract.time_in=this.$refs.dataworker.getID('timein');
        this.contract.time_out=this.$refs.dataworker.getID('timeout');
        this.contract.tank_ids=this.$refs.dataworker.getID('tankno');
        // this.contract.qty=this.$refs.dataworker.getID('qty');
        
        
        let contract = JSON.parse(JSON.stringify(this.contract));
        if(contract.start_date=='yyyy-mm-dd' || contract.start_date==''){alert('โปรดตรวจสอบ-วันที่เริ่มสัญญา !!!');return;}
        if(contract.end_date=='yyyy-mm-dd' || contract.end_date==''){alert('โปรดตรวจสอบ-วันที่สิ้นสุดสัญญา !!!');return;}
        if(contract.contract_no.trim()==''){alert('โปรดตรวจสอบ-เลขที่สัญญา !!!');return;}
        if(contract.weight.trim()==''){alert('โปรดตรวจสอบ-น้ำหนักตามสัญญา !!!');return;}
        if(contract.alert_at=='yyyy-mm-dd'){contract.alert_at='';}
        contract.inactive = contract.inactive==true ? '0':'1';
        contract.limit_month_kg = contract.limit_month_kg.trim()=='' ? '0':contract.limit_month_kg;
        contract.start_weight = contract.start_weight.trim()=='' ? '0':contract.start_weight;
        contract.alert_weight = contract.alert_weight.trim()=='' ? '0':contract.alert_weight;
        contract.alert_day = contract.alert_day.trim()=='' ? '0':contract.alert_day;
        contract.alert_at = contract.alert_at.trim()=='yyyy-mm-dd' ? '':contract.alert_at;

        contract.gen_from_date = contract.gen_from_date.trim()=='yyyy-mm-dd' ? '':contract.gen_from_date;
        contract.gen_to_date = contract.gen_to_date.trim()=='yyyy-mm-dd' ? '':contract.gen_to_date;
        contract.completed = contract.completed.trim()==''?'0':'1';
        contract.warning = contract.warning==this.options_warning[0]?'0':'1';

        contract.tankcar=contract.tankcar==this.option_tankcar[0]?'N':contract.tankcar==this.option_tankcar[1]?'Y':'X';
        contract.qty=contract.tankcar=='N'?'0':contract.qty+'';
        contract.qty=contract.qty.replace('null','0');

        contract.data = this.getJsonStringTransectionDate();


        // console.log(contract);
        Loading.show();
        this.$store.dispatch('hospital/saveDataContract',contract)
        .then(res=>{
          // console.log(res);
          if(res.fnsuccess=='true'){
            this.secondDialog=false;
            this.openedDialog=false;
            this.getDataSub();
            Loading.hide();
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
      getJsonStringTransectionDate(){
        let data = [];
        let trans = [
          this.$refs.dataweeks0,
          this.$refs.dataweeks1,
          this.$refs.dataweeks2,
          this.$refs.dataweeks3,
          this.$refs.dataweeks4,
          this.$refs.dataweeks5,
          this.$refs.dataweeks6,
          ];
        let week = 0;
        trans.forEach(element => {
          element.transectionDate.forEach(d => {
            let can_use = d.can_use==true?"0":"1";
            let newdata = d.new==true?"0":"1";
            let opened = d.opened==true?"0":"1";

            let tmp = {
                  can_use: can_use,
                  contract_id: this.contract.id,
                  hos_id: this.contract.hos_id,
                  id: d.id,
                  inactive: d.inactive,
                  tn_date: d.tn_date,
                  week: d.week,
                  new: newdata,
                  opened: opened,
              };
            data.push(tmp);
          });
          week++;
        });
        console.log(data);
        return data;
      },


    },
}
</script>

<style scoped>
.padd-right-1{
  padding-right: 15px;
}
.HIDE{
  display: none;
}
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
.block-0{
  display: inline-block;
  /* width: 160px; */
}
.block-1{
  display: inline-block;
  width: 140px;
  height: 15px;
}
.block-2{
  display: inline-block;
  width: 240px;
}
.block-3{
  display: inline-block;
  width: 300px;
}
.mar-right-1{
  margin-right: 10px;;
}
.mar-1{
  margin: 0;
  margin-top: 25px;
}
.box-day{
  margin-top: 10px;;
  border-top: solid 1px gainsboro;
  padding-top: 8px;
}
.float-1{
  float: left;
  font-size: 9pt;
}
.q-toggle{
  position:absolute;
  left:95px;
  margin-top: -5px;
  z-index:1
}
.toggle-1{
  position:unset;height:30px;margin-left:-10px;
}
.dv-option-completed{
  position: absolute;
  margin-left:360px;
  width: 160px;
}
.style-1{
  padding: 15px;
  margin-bottom: 15px;
  background-color: rgb(243, 243, 243);
}
.cancel{
  color:rgb(255, 140, 140);
}
.bg-1{
  padding: 15px;
  padding-top: 20px;
  padding-bottom: 0px;
  background-color: rgb(245, 245, 245);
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
td{
  font-size: 8pt;;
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