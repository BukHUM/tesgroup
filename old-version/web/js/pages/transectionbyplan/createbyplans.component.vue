<template>
    <div >
        <div class="row bg-1 padd-1">
            <div class="col-2 box-text">
                รายการสำหรับวันที่
            </div>
            <div class="col-3 padd-r-1">
                <q-input ref="txtDate" type="date" outlined v-model="indate" dense @change="getDATA" />
            </div>
            <div class="col-4 box-text">
                ตามแผนงาน :
                <span v-if="inday=='1'">วันอาทิตย์</span>
                <span v-if="inday=='2'">วันจันทร์</span>
                <span v-if="inday=='3'">วันอังคาร</span>
                <span v-if="inday=='4'">วันพุธ</span>
                <span v-if="inday=='5'">วันพฤหัสบดี</span>
                <span v-if="inday=='6'">วันศุกร์</span>
                <span v-if="inday=='7'">วันเสาร์</span>

                /

                <span v-if="inday=='12'">สัปดาห์แรกของเดือน</span>
                <span v-if="inday=='45'">สัปดาห์สุดท้ายของเดือน</span>
                <span v-if="inday=='12,45'">สัปดาห์แรกของเดือน, สัปดาห์สุดท้ายของเดือน</span>
                <span v-if="inday!='12' && inday!='45'">สัปดาห์ที่ {{inweek}}</span>

            </div>
            <div class="col-3 text-right">
                <q-btn color="orange" @click="btnBACK">ออกจากการบันทึก</q-btn>
            </div>
        </div>
        <br>
        <div class="bg-1 padd-1">
            <div class="dv-search-">
                <div class="row">
                    <div class="col-3">
                        <q-select outlined dense v-model="zone_id" :options="option_insite" label="สาย" />
                    </div>
                    <div class="col-6 text-center">
                        <h5 style="margin:5px;">รายการตามแผนงาน</h5>
                    </div>
                    <div class="col-3 text-right">
                        <!-- <q-btn color="green" @click="btnSAVE">ยืนยัน-บันทึกรายการตามแผนงาน</q-btn> -->
                    </div>
                </div>
            </div>
            
            <br>
            
            <div class="row row-th line-top">
                <div class="col-2">
                    # ชื่อแผนงาน
                </div>
                <div class="col-4">
                    ชื่อโรงพยาบาล
                </div>
                <div class="col-4">
                    ชื่อโรงกำจัดมูลฝอย
                </div>
                <div class="col-2">
                    พนักงานขับรถ
                </div>
            </div> 
            <div  v-for="(d,indx) in GetterPlanDetails" :key="indx">
                <div v-if="zone_id=='-' || ('สาย-'+d.zone_id)==zone_id" class="row row-td">
                    <div class="col-2">
                        {{indx+1}}. {{d.plan_name}}
                    </div>
                    <div class="col-4">
                        {{d.hospital_name}} 
                    </div>
                    <div class="col-4">
                        {{d.factory_name}} 
                    </div>
                    <div class="col-2">
                        {{d.driver_name}} 
                    </div>
                </div>
            </div>
        </div>

        <br>

        <div class="bg-1 row padd-1">
            <div class="col-12 text-right">
                <q-btn color="green" @click="btnSAVE">ยืนยัน-บันทึกรายการตามแผนงาน</q-btn>
            </div>
        </div>
        
        <!-- ------------------------------------------ Dialog-SAVE ---------------------------------------------------->
        <q-dialog v-model="saveDialog" persistent transition-show="scale" transition-hide="scale">
          <q-card class="bg-teal text-white" style="width: 300px">
            <q-card-section>
              <div class="text-h6">บันทึกข้อมูล</div>
            </q-card-section>

            <q-card class="text-black">
                <br>
                <q-card-section class="q-pt-none">
                ยืนยัน การบันทึกข้อมูล คลิก ยืนยัน !!!
                </q-card-section>
            </q-card>
            
            <q-card-actions align="right" class="bg-white text-teal line-top" >
              <q-btn flat label="ยืนยัน" color="primary" @click="saveData();saveDialog=false;" />
              <q-btn flat label="ย้อนกลับ" color="orange" v-close-popup />
            </q-card-actions>
          </q-card>
        </q-dialog>
        <!-- ---------------------------------------------------------------------------------------------------------->

    </div>
</template>
<script>
import { mapGetters } from 'vuex';
import { Loading,QSpinnerGears } from 'quasar';
import { formattedNowYMD } from 'src/store/myfunc'
export default {
    data() {
        return {
            inday:'',
            inweek:'',
            indate:formattedNowYMD(),
            zone_id:'-',
            option_insite:[],
            saveDialog:false,
            // datas:[],
        }
    },
    mounted() {

        this.getZone();
        this.getDATA();
    },
    computed: {
      ...mapGetters({
          GetterPlanDetails: 'planstransport/GetterPlanDetails',
          GetterZone: 'planstransport/GetterZone',
      }),
    },
    methods: {
        setOptionInSite(){
            this.option_insite=[];
            this.option_insite.push('-');
            for (let index = 0; index < this.GetterZone.length; index++) {
                const d = this.GetterZone[index];
                const zone_id = 'สาย-' + d.zone_id;
                this.option_insite.push(zone_id);
            };
        },
        getZone(){
            Loading.show();
            const param = {plan_name:""};
            this.$store.dispatch('planstransport/getPlansTransport',param)
            .then((res)=>{
                Loading.hide();
                this.setOptionInSite();
            })
            .catch((err)=>{
                Loading.hide();
            })            
        },
        getDATA(plan_name){
            Loading.show();
            const param = {date:this.indate};
            this.$store.dispatch('planstransport/getPlansTransportDetails',param)
            .then((res)=>{
                this.inday = res.data.inday;
                this.inweek = res.data.inweek;
                Loading.hide();
            })
            .catch((err)=>{
                Loading.hide();
            })
        },
        btnBACK(){
            this.$emit("btnBACK",null);
        },
        btnSAVE(){
            this.saveDialog=true;
        },
        saveData(){
            Loading.show();
            const param = {date:this.indate,};
            this.$store.dispatch('planstransport/createTransectionsByPlans',param)
            .then((res)=>{
                console.log(res);
                Loading.hide();
                this.$emit("saveSUCCESS",null);
            })
            .catch((err)=>{
                Loading.hide();
            })
        },
    },
}
</script>
<style scoped>
    .box-text{
        padding-top: 10px;
    }
    .padd-1{
        padding: 15px;;
    }
    .padd-r-1{
        padding-right: 25px;
    }
    .bg-1{
        background: rgb(255, 255, 255);
        box-shadow: 0px 0px 15px rgb(235, 235, 235);
    }
    .row-th{
        font-size: 12pt;
        color: rgb(49, 49, 49);
        padding-bottom: 5px;
    }
    .row-td{
        height: 300px;
        overflow: auto;
        padding-top: 5px;;
        font-size: 10pt;
        color: rgb(112, 112, 112);
        background-color: rgb(252, 250, 250);
    }
    .dv-search{
        height: 0px;
    }
    .line-top{
        border-top: solid 1px rgb(224, 224, 224);
        padding-top: 10px;
    }

</style>