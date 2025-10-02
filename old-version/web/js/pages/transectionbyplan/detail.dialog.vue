<template>
    <div>
        <q-dialog v-model="mainDialog" persistent transition-show="scale" transition-hide="scale">
            <q-card style="width: 780px; max-width: 80vw;">
                <q-card-section class="row items-center q-pb-none">
                    <div class="text-h6">แก้ไขน้ำหนักมูลฝอย</div>
                    <q-space />
                    <q-btn icon="close" flat round dense v-close-popup />
                </q-card-section>            

                <q-separator />

                <q-card-section style="max-height: 60vh;" class="scroll">
                    <div class="q-pa-md">
                      <div class="box-header">
                        <div class="q-pa-md text-h6">
                          <div>รายการเก็บขน</div>
                        </div>
                        <div style="padding:15px;padding-top:0px;">
                          <div class="row">
                              <div class="col-4 padd-right-1">
                                  <q-input type="date" standout="bg-teal text-white" v-model="transection.doc_date" readonly dense />
                              </div>
                              <div class="col-8">
                                  <q-input standout="bg-teal text-white" v-model="transection.ref_no" readonly dense label="เลขที่เอกสาร" />
                              </div>
                          </div>
                          <myselect ref="hospital"></myselect>
                          <div class="row">
                              <div class="col-6 padd-right-1">
                              <myselect ref="wastetype"></myselect>
                              </div>
                              <div class="col-6">
                              <myselect ref="factory"></myselect>
                              </div>
                          </div>
                          <div class="row">
                              <div class="col-6 padd-right-1">
                              <myselect ref="driver"></myselect>
                              </div>
                              <div class="col-6">
                              <myselect ref="car"></myselect>
                              </div>
                          </div>                    
                        </div>
                      </div>
                    </div>

                    <br>



                    <div class="q-pa-md" style="margin-top:-10px;">
                        <q-table
                            title="รายการน้ำหนักมูลฝอย"
                            :data="detail"
                            :columns="columns"
                            row-key="seq"
                            binary-state-sort
                        >
                            <template v-slot:body="props">
                            <q-tr :props="props" :class="props.row.inactive==true ? '' : 'color-gray'">

                                <q-td key="seq" :props="props">
                                    {{ props.row.seq }}
                                </q-td>



                                <q-td key="waste_name" :props="props">
                                    {{ props.row.waste_name }}
                                    <q-popup-edit v-model="props.row.waste_type_id" buttons persistent @save="(v, iv) => { selected_waste(props.row) }">
                                      <template v-slot:title>
                                        <div class="text-italic text-primary" style="font-size:10pt;width:200px;">
                                          แก้ไข ประเภทมูลฝอย
                                        </div>
                                      </template>
                                      <q-select 
                                        filled emit-value map-options dense autofocus
                                        option-value="id"
                                        option-label="waste_name"
                                        v-model="props.row.waste_type_id" 
                                        :options="options_waste" 
                                        label="ประเภทมูลฝอย"
                                        />
                                    </q-popup-edit>
                                </q-td>



                                <q-td key="tank_weight" :props="props">
                                    <div class="text-pre-wrap">
                                      {{ props.row.tank_weight }}
                                    </div>
                                    <q-popup-edit v-model="props.row.tank_id" buttons persistent @save="(v, iv) => { selected_tankno(props.row) }">
                                        <template v-slot:title>
                                          <div class="text-italic text-primary" style="font-size:10pt;width:200px;">
                                            แก้ไข น้ำหนักถัง
                                          </div>
                                        </template>
                                        <q-select 
                                          filled emit-value map-options dense autofocus
                                          option-value="id"
                                          option-label="tank_weight"
                                          v-model="props.row.tank_id" 
                                          :options="options_tank" 
                                          label="น้ำหนักถัง"
                                          />
                                        <!-- <q-input type="text" v-model="props.row.tank_weight" dense autofocus /> -->
                                    </q-popup-edit>
                                </q-td>



                                <q-td key="waste_weight" :props="props">
                                    {{ props.row.waste_weight }}
                                    <q-popup-edit v-model="props.row.waste_weight" buttons persistent @save="(v, iv) => { waste_weight_change(props.row) }">
                                        <template v-slot:title>
                                          <div class="text-italic text-primary" style="font-size:10pt;width:200px;">
                                            แก้ไข น้ำหนักมูลฝอย
                                          </div>
                                        </template>                                       
                                        <q-input type="number" v-model="props.row.waste_weight" dense autofocus />
                                    </q-popup-edit>
                                </q-td>


                                <q-td key="tank_waste_weight" :props="props">{{ props.row.tank_waste_weight }}</q-td>


                                <!-- <q-td key="inactiveTH" :props="props">
                                    {{ props.row.inactiveTH }}
                                    <q-popup-edit v-model="props.row.inactive" buttons persistent @save="(v, iv) => { inactive_change(props.row) }">
                                        <template v-slot:title>
                                          <div class="text-italic text-primary" style="font-size:10pt;">
                                            แก้ไข สถานะใช้งาน
                                          </div>
                                        </template>
                                        <div style="height:25px;">
                                          <q-toggle v-model="props.row.inactive" style="padding:0; margin:0; position:relative; left:30%; top:-10px;" />
                                        </div>
                                    </q-popup-edit>
                                </q-td> -->


                                <q-td key="btn" :props="props">
                                  <div class="row">
                                    <div class="col-6">
                                      <q-btn class="btn-edit" size="sm" color="positive" round icon="add" @click="addNewData(props)">
                                        <q-tooltip>เพิ่มแถวใหม่</q-tooltip>
                                      </q-btn>
                                    </div>
                                    <div class="col-6">
                                      <q-btn class="btn-edit" size="sm" color="negative" round icon="remove" @click="removeData(props)" v-if="props.row.btn!='new11111'">
                                        <q-tooltip>ลบรายการนี้</q-tooltip>
                                      </q-btn>                                  
                                    </div>
                                  </div>
                                </q-td>


                            </q-tr>
                            </template>
                        </q-table>
                        <br><br><br>
                    </div>








                </q-card-section>

                <q-separator />

                <q-card-actions align="right">
                    <!-- <q-btn flat label="ตกลง" color="primary" @click="secondDialog=true" /> -->
                    <q-btn flat label="ตกลง" color="primary" @click="saveData()" />
                    <q-btn flat label="ออกจากการบันทึก" class="cancel" v-close-popup/>
                </q-card-actions>
            </q-card>
        </q-dialog> 


        <!-- ------------------------------------------ Dialog-SAVE ---------------------------------------------------->
        <q-dialog v-model="secondDialog" persistent transition-show="scale" transition-hide="scale">
          <q-card class="bg-teal text-white" style="width: 300px">
            <q-card-section>
              <div class="text-h6">บันทึกข้อมูล</div>
            </q-card-section>

            <q-card-section class="q-pt-none">
              ยืนยัน การบันทึกข้อมูลน้ำหนักมูลฝอย คลิก ยืนยัน !!!
            </q-card-section>

            <q-card-actions align="right" class="bg-white text-teal">
              <q-btn flat label="ยืนยัน" color="primary" @click="saveData();" />
              <q-btn flat label="ย้อนกลับ" class="cancel" v-close-popup />
            </q-card-actions>
          </q-card>
        </q-dialog>

    </div>
</template>
<script>
import { mapGetters } from 'vuex';
import * as myfunc from '../../store/myfunc';
import myselect from './select.component';
export default {
    computed: {
        ...mapGetters({
            GetterTankNo:'tankno/GetterTankNo',
            GetterWasteType:'wastetype/GetterWasteType',
        }),
    },
    components:{
        myselect,
    },
    data(){
        return{
            mainDialog:true,
            secondDialog:false,
            columns: [
              { name: 'seq', align: 'center', label: 'ลำดับ', field: 'seq', sortable: true },
              { name: 'waste_name', label: 'ประเภทมูลฝอย', field: 'waste_name', sortable: true, style: 'width: 10px' },
              { name: 'tank_weight', label: 'นน.ถัง', field: 'tank_weight' },
              { name: 'waste_weight', label: 'นน.มูลฝอย', field: 'waste_weight' },
              { name: 'tank_waste_weight', label: 'นน.มูลฝอย+ถัง', field: 'tank_waste_weight', sortable: true, sort: (a, b) => parseInt(a, 10) - parseInt(b, 10) },
              // { name: 'inactiveTH', label: 'สถานะ', field: 'inactiveTH', sortable: true, sort: (a, b) => parseInt(a, 10) - parseInt(b, 10) }, 
              { name: 'btn', label: '' }
            ],
            detail:[],
            transection:[],
            options_waste: [],
            options_tank: [],
        }
    },
    methods:{
        test(){
          console.log(this.detail);
        },
        fetch_wastetype(){
          this.options_waste = JSON.parse(JSON.stringify(this.GetterWasteType));
          this.options_tank  = JSON.parse(JSON.stringify(this.GetterTankNo));          
        },
        addNewData(d){
          const r = d.key-1;
          let dtl = []; // JSON.parse(JSON.stringify(this.detail));
          let no = 1;
          for (let i = 0; i < this.detail.length; i++) {
            this.detail[i].seq = no;
            dtl.push(this.detail[i]);
            if(i==r){
              no++;
              let row = JSON.parse(JSON.stringify(this.detail[i]));
              row.seq = no;
              row.inactive = true;
              row.inactiveTH = 'ใช้งาน';
              row.waste_weight = '';
              row.tank_waste_weight = row.tank_weight;
              row.btn = 'new';
              dtl.push(row);
            }
            no++;
          }
          this.detail = dtl;
          //console.log(this.detail);
        },
        removeData(d){
          const r = d.key-1;
          let dtl = []; // JSON.parse(JSON.stringify(this.detail));
          let no = 1;
          for (let i = 0; i < this.detail.length; i++) {
            if(r!=i){
              this.detail[i].seq = no;
              dtl.push(this.detail[i]);
              no++;
            }
          }
          this.detail = dtl;
          //console.log(this.detail);
        },
        saveData(){
          //console.log(this.detail);
          this.$store.commit('transection/setTransectionDTL',this.detail);
          this.mainDialog = false;
        },
        selected_waste(d){
          const id = d.waste_type_id;
          const w = this.options_waste;
          for(let i=0;i<w.length;i++){
            if(w[i].id == id){
              d.waste_name = w[i].waste_name;
              break;
            }
          }
        },
        selected_tankno(d){
          const id = d.tank_id;
          const tank = this.options_tank;
          for(let i=0;i<tank.length;i++){
            if(tank[i].id == id){
              d.tank_weight = tank[i].tank_weight;
              d.tank_waste_weight = parseFloat(d.waste_weight) + parseFloat(d.tank_weight);
              break;
            }
          }
        },
        waste_weight_change(d){
          d.tank_waste_weight = parseFloat(d.waste_weight) + parseFloat(d.tank_weight);
        },
        inactive_change(d){
          if(d.inactive==true){d.inactiveTH='ใช้งาน';};
          if(d.inactive==false){d.inactiveTH='งดใช้';};
        },
        fetchDetail(data){
          this.transection = data.transection;
          this.fetchDataInDialog();
          this.detail = [];
          let detail = data.detail;
          for (let i = 0; i < detail.length; i++) {
            let d = detail[i];
            d.inactiveTH = 'ใช้งาน';
            d.btn = '';
            if(d.inactive==false){d.inactiveTH = 'งดใช้';};
            this.detail.push(d);
          }
          //console.log(this.detail);
        },
        fetchDataInDialog(){
            let d = JSON.parse(JSON.stringify(this.transection));
            myfunc.timeout(100)
            .then(res=>{
                this.$refs.hospital.fetch_hospital();
                this.$refs.factory.fetch_factory();
                this.$refs.wastetype.fetch_wastetype();
                this.$refs.driver.fetch_driver();
                this.$refs.car.fetch_cars();
                // this.$refs.worker1.fetch_worker();
                // this.$refs.worker2.fetch_worker();
                // this.$refs.worker3.fetch_worker();
                // this.$refs.worker4.fetch_worker();
                // this.$refs.worker5.fetch_worker();
                // this.$refs.tankno.fetch_tankno();

                this.$refs.hospital.title = 'โรงพยาบาล';
                this.$refs.factory.title = 'โรงกำจัดมูลฝอย';
                this.$refs.wastetype.title = 'ประเภทมูลฝอย';
                this.$refs.driver.title = 'พนักงานขับรถ';
                this.$refs.car.title = 'รถทะเบียน';
                // this.$refs.worker1.title = 'เลือกพนักงานเก็บขน1';
                // this.$refs.worker2.title = 'เลือกพนักงานเก็บขน2';
                // this.$refs.worker3.title = 'เลือกพนักงานเก็บขน3';
                // this.$refs.worker4.title = 'เลือกพนักงานเก็บขน4';
                // this.$refs.worker5.title = 'เลือกพนักงานเก็บขน5';
                // this.$refs.tankno.title = 'เลือกน้ำหนักถัง';

                this.$refs.hospital.selected_data=d.hospital_id;
                this.$refs.factory.selected_data=d.factory_id;
                this.$refs.wastetype.selected_data=d.waste_type_id;
                this.$refs.driver.selected_data=d.driver_id;
                this.$refs.car.selected_data=d.car_id;
                // this.$refs.worker1.selected_data=d.worker_id1;
                // this.$refs.worker2.selected_data=d.worker_id2;
                // this.$refs.worker3.selected_data=d.worker_id3;
                // this.$refs.worker4.selected_data=d.worker_id4;
                // this.$refs.worker5.selected_data=d.worker_id5;

                // let tankno = [];
                // const arr = (d.tank_ids+'').split(',');
                // for(let i=0; i<arr.length; i++){
                //     tankno.push(parseInt(arr[i]));
                // }
                // console.log(tankno);
                // this.$refs.tankno.selected_tankno=tankno;

                this.$refs.hospital.readonly=true;
                this.$refs.factory.readonly=true;
                this.$refs.wastetype.readonly=true;
                this.$refs.driver.readonly=true;
                this.$refs.car.readonly=true;
                // this.$refs.worker1.readonly=this.readonly;
                // this.$refs.worker2.readonly=this.readonly;
                // this.$refs.worker3.readonly=this.readonly;
                // this.$refs.worker4.readonly=this.readonly;
                // this.$refs.worker5.readonly=this.readonly;
                // this.$refs.tankno.readonly=this.readonly;

                this.fetch_wastetype();
            })
        },
    },
}
</script>
<style scoped>
.color-gray{
  color: #c5c5c5;
}
.box-header{
    /*background-color:#f3f3f3;*/
    padding:3px;
    box-shadow: 0px 0px 5px #c5c5c5;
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
  width:150px;
}
.dv-txt-search{
  display:inline-block;
  margin-left:15px;
  width:calc(100% - 640px);
}
.padd-right-1{
  /*padding-right: 15px;*/
}
</style>