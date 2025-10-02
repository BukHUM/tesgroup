<template>
    <div>
        <q-dialog v-model="showDialog" persistent transition-show="scale" transition-hide="scale">
          <q-card class="bg-teal text-white" style="width: 900px">
            <q-card-section>
              <div class="text-h6">ลงแผนงาน-ประจำวัน {{dataTable.length}} รายการ</div>
              <div>ชื่อแผนงาน : {{planName}}</div>
            </q-card-section>

                <q-card>
                    <q-card-section class="text-black">
                        <div class="row">
                            <div class="col-12">แผนงานสำหรับวันที่</div>
                        </div>
                        <div class="row">
                            <div class="col-12">
                                <q-input type="date" outlined v-model="indate" dense @change="checkDATA" />
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-12 font-size-1">&nbsp;* โปรดตรวจสอบข้อมูลวันที่ให้ถูกต้องก่อนกดปุ่มยืนยัน</div>
                        </div>
                        <br>
                        <div class="row text-center">
                            <div v-if="transections.length>0" class="col-12 font-size-2">
                                "{{planName}}"&nbsp;&nbsp;&nbsp;ได้ทำการบันทึกไปแล้วจำนวน {{transections.length}} รายการ !!! 
                                <br/>
                                ระบบจะทำการบันทึกข้อมูลเพิ่มอีก {{dataTable.length}} รายการ
                                <br/>
                                หากคุณแน่ใจและต้องการบันทึกเพิ่มอีก กดปุ่มยืนยัน
                            </div>
                        </div>                        
                    </q-card-section>
                </q-card>
            <q-card-actions align="right" class="bg-white text-teal border-top-1">
                <div>
                    <q-btn flat label="ยืนยัน" color="primary" @click="confirmSaveData();" />
                    <q-btn flat color="red" label="ย้อนกลับ" class="cancel" v-close-popup />
                </div>
            </q-card-actions>
          </q-card>
        </q-dialog> 


        <!-- ------------------------------------------ Dialog-SAVE ---------------------------------------------------->
        <q-dialog v-model="saveDialog" persistent transition-show="scale" transition-hide="scale">
          <q-card class="text-white bg-1" style="width: 400px">
            <q-card-section>
              <div class="text-h6">บันทึกข้อมูล</div>
            </q-card-section>

            <q-card>
                <br>
                <q-card-section class="q-pt-none text-black text-center">
                ยืนยันการบันทึกลงแผนงานประจำวัน
                <br>
                สำหรับวันที่ {{indate}} จำนวน {{dataTable.length}} รายการ คลิกยืนยัน
                </q-card-section>
            </q-card>


            <q-card-actions align="right" class="bg-white text-teal border-top-1">
              <q-btn flat label="ยืนยัน" color="primary" @click="saveData();" />
              <q-btn flat label="ย้อนกลับ" class="cancel" v-close-popup />
            </q-card-actions>
          </q-card>
        </q-dialog>   

        <!-- ------------------------------------------ ERROR-DIALOG ---------------------------------------------------->
        <q-dialog v-model="errDialog" persistent transition-show="scale" transition-hide="scale">
          <q-card class="text-white" style="width: 400px; background:red;">
            <q-card-section>
              <div class="text-h6">ผิดพลาด!!!</div>
            </q-card-section>

            <q-card>
                <br>
                <q-card-section class="q-pt-none text-black text-center">
                {{errMessage}}
                </q-card-section>
            </q-card>

            <q-card-actions align="right" class="bg-white text-teal border-top-1">
              <!-- <q-btn flat label="ยืนยัน" color="primary" @click="saveData();" /> -->
              <q-btn flat label="ย้อนกลับ" class="cancel" v-close-popup />
            </q-card-actions>
          </q-card>
        </q-dialog>          
        
             

    </div>
</template>
<script>
import { Loading,QSpinnerGears } from 'quasar';
import { mapGetters } from 'vuex';
export default {
    computed: {
      ...mapGetters({
            GetterTransections: 'planstransport/GetterTransections',
      }),
    },
    data() {
        return {
            planName:'',
            dataTable:[],
            indate:null,
            showDialog:false,
            saveDialog:false,
            errDialog:false,
            errMessage:'',
            transections:[],
            option_date:[],
        }
    },
    methods: {
        setOprionDate(){
            
        },
        checkDATA(){
            Loading.show();
            let plan_id = '';
            for (let index = 0; index < this.dataTable.length; index++) {
                const d = this.dataTable[index];
                if(plan_id!=''){plan_id+=",";}
                plan_id += "" + d.id + "";
            }
            plan_id = "(" + plan_id + ")";
            const param = {plan_id:plan_id,doc_date:this.indate};
            // console.log(param);
            this.$store.dispatch('planstransport/checkTransection',param)
            .then((res)=>{
                this.transections = this.GetterTransections;
                Loading.hide();
            })
            .catch((err)=>{
                this.transections = [];
                Loading.hide();});               
        },
        confirmSaveData(){
            if(this.indate==null){
                this.errDialog=true;
                this.errMessage = 'โปรดเลือกวันที่ !!!';
                return;
            }
            this.saveDialog=true;
        },
        saveData(){
            const param = {plan_name:planName,doc_date:this.indate};
            // console.log(param);
            this.$store.dispatch('planstransport/saveNewTransections',param)
            .then((res)=>{
                console.log(res);
                this.transections = this.GetterTransections;
                Loading.hide();
            })
            .catch((err)=>{
                console.log(res);
                this.transections = [];
                Loading.hide();});  
        },
    },
}
</script>
<style scoped>
    .border-top-1{
        border-top:solid 1px rgb(230, 230, 230);
    }
    .font-size-1{
        font-size: 9pt;
        color: rgb(255, 187, 0);
    }
    .bg-1{
        background: rgb(0, 119, 255);
    }
    .font-size-2{
        font-size: 12pt;
        color: red;
    }    
</style>
