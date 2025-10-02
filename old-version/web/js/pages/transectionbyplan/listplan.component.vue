<template>
    <div>

    <q-dialog v-model="openedDialogPlan" persistent>
        <q-card style="max-width: 80vw; width:900px; min-width:900px; ">
            <q-card-section class="row items-center q-pb-none">
                <div class="text-h6">บันทึกรายการตามแผน</div>
                <q-space />
                <q-btn icon="close" flat round dense v-close-popup />
            </q-card-section>            

            <q-separator />      


            <div style="">
                <div class="row" style="padding:15px;">
                    <div class="col-4" style="padding-right:15px;">
                        <q-input standout="bg-teal text-white" type="date" v-model="tn_date" dense label="วันที่เก็บขนตามแผน" />
                    </div>
                    <div class="col-4" style="padding-right:15px;">
                        <q-select standout="bg-teal text-white" dense v-model="zone_id" :options="options_onsite" label="สายงาน" />
                    </div>
                    <div class="col-4">
                        <q-btn color="primary" label="แสดงรายการแผน" @click="getTransectionsPlanByDate()" />
                    </div>
                </div>              


                <q-card-section style="height: 50vh;" class="scroll">

                    <q-card class="my-card text-black box-select" v-for="d of data" :key="d.tn_contract_id">
                        <div class="row">
                            <div class="col-11">
                                <q-card-section>
                                    <div class="text-h6" style="font-size:10pt;">
                                        {{d.hospital_name}} &nbsp;&nbsp;&nbsp; สาย {{d.zone_id}} &nbsp;&nbsp; สัญญาเก็บขน {{d.contract_no}}
                                    </div>
                                    <div class="text-subtitle2" style="font-size:9pt;">
                                        <div class="chkChangeEMP" v-if="!d.saved">
                                            <q-checkbox v-model="d.change_emp" size="sm" label="" @input="changeEmp();" >
                                                <q-tooltip>แก้ไขข้อมูล</q-tooltip>
                                            </q-checkbox>
                                        </div>
                                        {{dispWorkerName(d)}}
                                        <div style="color:red;">
                                            <div style="color:blue;">{{d.change_dtl}}</div>
                                            <div v-if="d.is_alert_at=='T'">
                                                *แจ้งเตือนการต่อสัญญาหรือวันสิ้นสุดเข้าเก็บขน ({{d.alert_at}})
                                            </div>
                                            <div v-if="d.is_alert_weight=='T'">
                                                *แจ้งเตือนการต่อสัญญาหรือสิ้นสุดน้ำหนักเก็บขน ({{d.total_waste_weight}}กก. / {{d.alert_weight}}กก.)
                                            </div>
                                        </div>
                                    </div>
                                    
                                </q-card-section>
                                <!-- <q-card-section class="q-pt-none">
                                    123456789
                                </q-card-section> -->
                            </div>
                            <div class="col-1">
                                <q-checkbox v-model="d.can_save" :disable="d.is_alert" v-if="!d.saved" size="80px" style="margin-top:5px;" />
                                <!-- <q-checkbox v-model="checked" disable v-if="d.saved && !d.is_alert" size="80px" style="margin-top:5px;" /> -->
                                <!-- <q-icon name="style" v-if="d.saved && !d.is_alert" style="font-size: 12em;" /> -->
                                <i v-if="d.saved && !d.is_alert" class="fas fa-check-circle icon-1"  >
                                    <q-tooltip>บันทึกแล้ว</q-tooltip>
                                </i>
                            </div>
                        </div>
                    </q-card>

                </q-card-section>


                <q-separator /> 
                <q-card-section class="row q-pb-none" style="padding-bottom:15px;">
                    <div v-if="showBtnSave">
                        &nbsp;
                        <q-checkbox v-model="all_change_emp" size="sm" label="" @input="AllSelectChangeEmp();"  >
                            <q-tooltip>แก้ไขทั้งหมด</q-tooltip>
                        </q-checkbox>                    
                        <q-btn :disable="!showBtnChangeEMP" color="primary" label="แก้ไขข้อมูล" @click="showDialogEDIT()" />
                    </div>
                    <q-space />
                    <div v-if="showBtnSave" >
                        <q-btn color="primary" label="บันทึกรายการ" @click="btnSaveClick()" />
                        &nbsp;
                    </div>
                    <q-btn color="warning" label="ปิดหน้าต่าง" v-close-popup  />
                </q-card-section>
            </div>
        </q-card>
    </q-dialog>


<!-- ----------------------------------------------------------------------------------------------------------------------- -->
    <q-dialog v-model="openedDialogPlanEdit" persistent>
        <q-card style="max-width: 80vw; width:900px; min-width:900px; ">
            <q-card-section class="row items-center q-pb-none">
                <div class="text-h6">แก้ไขข้อมูล</div>
                <q-space />
                <q-btn icon="close" flat round dense v-close-popup />
            </q-card-section>            

            <q-separator />      


            <div style="">
                <q-card-section style="height: 60vh;" class="scroll">

                    <div class="row">
                        <!-- <div class="col-6 padd-right-1">
                        <myselect ref="wastetype"></myselect>
                        </div> -->
                        <div class="col-12">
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
                        <!-- <myselect ref="tankno"></myselect> -->
                        </div>
                    </div>

                    <br>

                    <!-- <q-input standout="bg-teal text-white"  dense label="หมายเหตุ"  /><br> -->
                    
                </q-card-section>


                <q-separator /> 
                <q-card-section class="row items-center q-pb-none" style="padding-bottom:15px;">
                    <q-space />
                    <q-btn color="primary" label="ตกลง" @click="dispNameEditWorker()" />
                    &nbsp;&nbsp;&nbsp;
                    <q-btn color="warning" label="ย้อนกลับ" @click="openedDialogPlanEdit=false" />
                </q-card-section>                 
            </div>
        </q-card>
    </q-dialog>
<!-- ----------------------------------------------------------------------------------------------------------------------- -->





    <q-dialog v-model="openedDialogConfSave" persistent>
        <q-card style="max-width: 30vw; width:420px; min-width:420px; ">
            <q-card-section class="row items-center q-pb-none">
                <div class="text-h6">บันทึกรายการตามแผน</div>
                <q-space />
                <q-btn icon="close" flat round dense v-close-popup />
            </q-card-section>            
            <q-separator /> 

            <q-card-section style="" class="scroll text-center">
                <h6 style="margin:15px 0px; font-size:12pt;">ยืนยันบันทึกรายการเก็บขนที่เลือกหรือไม่???</h6>
            </q-card-section>

            <q-separator /> 
            <q-card-section class="row items-center q-pb-none" style="padding-bottom:15px;">
                <q-space />
                <q-btn color="primary" label="ยืนยันบันทึกรายการ" @click="saveDATA()" />
                &nbsp;&nbsp;&nbsp;
                <q-btn color="warning" label="ย้อนกลับ" v-close-popup />
            </q-card-section> 
        </q-card>
    </q-dialog>




    </div>
</template>
<script>
import { mapGetters } from 'vuex';
import { Loading,QSpinnerGears } from 'quasar';
import * as myfunc from '../../store/myfunc';
import myselect from './select.component';

export default {
    components:{
        myselect,
    }, 
    computed: {
        ...mapGetters({
            // GetterUser: 'users/GetterDataLogin',
            GetterHospitalAllZone: 'hospital/GetterHospitalAllZone',
            GetterDataTnPlan: 'transection/GetterDataTnPlan',
        }),
    },
    mounted() {

    },
    data(){
        return{
            tn_date:"yyyy-MM-dd",
            openedDialogPlan:false,
            openedDialogPlanEdit:false,
            openedDialogConfSave:false,
            options_onsite:[{label:"ทุกสาย",value:"all"}],
            zone_id:{label:"ทุกสาย",value:"all"},
            chk:true,
            data:[],
            showBtnChangeEMP:false,
            showBtnSave:false,
            all_change_emp:false,
            checked:true,
        }
    },
    methods: {
        btnSaveClick(){
            let i = 0;
            this.data.forEach(d => {
                if(d.can_save){i++;}
            })
            if(i==0){
                alert('โปรดเลือกรายการที่ต้องการบันทึก!!!');
            } else{
                this.openedDialogConfSave=true;
            }
        },
        saveDATA(){
            Loading.show();            
            let data = [];
            this.data.forEach(d => {
                if(d.can_save){
                    let factory_id = d.tmp_factory_id==''?d.factory_id:d.tmp_factory_id;
                    let driver_id = d.tmp_driver_id==''?d.driver_id:d.tmp_driver_id;
                    let worker_id1 = d.tmp_worker_id1==''?d.worker_id1:d.tmp_worker_id1;
                    let worker_id2 = d.tmp_worker_id2==''?d.worker_id2:d.tmp_worker_id2;
                    let worker_id3 = d.tmp_worker_id3==''?d.worker_id3:d.tmp_worker_id3;
                    let worker_id4 = d.tmp_worker_id4==''?d.worker_id4:d.tmp_worker_id4;
                    let worker_id5 = d.tmp_worker_id5==''?d.worker_id5:d.tmp_worker_id5;
                    let car_id = d.tmp_car_id==''?d.car_id:d.tmp_car_id;

                    let tmp = {
                        doc_date:this.tn_date,
                        hospital_id:d.hospital_id,
                        factory_id:factory_id,
                        driver_id:driver_id,
                        worker_id1:worker_id1,
                        worker_id2:worker_id2,
                        worker_id3:worker_id3,
                        worker_id4:worker_id4,
                        worker_id5:worker_id5,
                        car_id:car_id,
                        waste_type_id:d.waste_type_id,
                        tank_ids:d.tank_ids,
                        time_in:d.time_in,
                        time_out:d.time_out,
                        tankcar:d.tankcar,
                        qty:(d.qty+'').replace("null",'0'),
                        contract_id:d.contract_id,
                        tn_contract_id:d.tn_contract_id,
                    };
                    data.push(tmp);
                }
            });
            let param = {dtl: data};
            // console.log(param);
            this.$store.dispatch("transection/savePlanByDate",param).then((res)=>{
                Loading.hide();
                this.openedDialogConfSave=false;
                this.getTransectionsPlanByDate();
                setTimeout(() => {
                    this.$emit("refreshTransection","");
                }, 100);
            }).catch((err)=>{
                Loading.hide();
                this.openedDialogConfSave=false;
                alert('Error!!! '+JSON.stringify(err));
                console.log(err);
            })
        },
        AllSelectChangeEmp(){
            let i = 0;
            for (let index = 0; index < this.data.length; index++) {
                if(this.data[index].can_save){
                    i++;
                    this.data[index].change_emp = this.all_change_emp;
                } else {
                    this.data[index].change_emp = false;
                }
            }
            if(i==0){
                this.all_change_emp=false;
                this.showBtnChangeEMP=false;
                } else {
                this.showBtnChangeEMP=this.all_change_emp;
            }
            // if(this.data.length==i){
            //     this.showBtnChangeEMP=this.all_change_emp;
            // } else {
            //     this.all_change_emp=false;
            //     this.showBtnChangeEMP=false;
            // }
        },
        dispNameEditWorker(){
            let nameEditWorker1 = this.$refs.driver.getLabelOption();
            let nameEditWorker2 = this.$refs.worker1.getLabelOption();
            let nameEditWorker3 = this.$refs.worker2.getLabelOption();
            let nameEditWorker4 = this.$refs.worker3.getLabelOption();
            let nameEditWorker5 = this.$refs.worker4.getLabelOption();
            let nameEditWorker6 = this.$refs.worker5.getLabelOption();
            let nameEditWorker7 = this.$refs.car.getLabelOption();
            let nameEditWorker8 = this.$refs.factory.getLabelOption();
            // let nameEditWorker9 = this.$refs.tankno.getLabelOptionTankNo();


            // nameEditWorker += nameEditWorker9==''?'':', #ถัง:'+nameEditWorker9

            this.data.forEach(d => {
                if(d.change_emp){
                    d.tmp_driver_id=nameEditWorker1==''?d.tmp_driver_id:this.$refs.driver.selected_data;
                    d.tmp_worker_id1=nameEditWorker2==''?d.tmp_worker_id1:this.$refs.worker1.selected_data;
                    d.tmp_worker_id2=nameEditWorker3==''?d.tmp_worker_id2:this.$refs.worker2.selected_data;
                    d.tmp_worker_id3=nameEditWorker4==''?d.tmp_worker_id3:this.$refs.worker3.selected_data;
                    d.tmp_worker_id4=nameEditWorker5==''?d.tmp_worker_id4:this.$refs.worker4.selected_data;
                    d.tmp_worker_id5=nameEditWorker6==''?d.tmp_worker_id5:this.$refs.worker5.selected_data;
                    d.tmp_car_id=nameEditWorker7==''?d.tmp_car_id:this.$refs.car.selected_data;
                    d.tmp_factory_id=nameEditWorker8==''?d.tmp_factory_id:this.$refs.factory.selected_data;

                    d.tmp_driver_name=nameEditWorker1==''?d.tmp_driver_name:nameEditWorker1;
                    d.tmp_worker_name1=nameEditWorker2==''?d.tmp_worker_name1:nameEditWorker2;
                    d.tmp_worker_name2=nameEditWorker3==''?d.tmp_worker_name2:nameEditWorker3;
                    d.tmp_worker_name3=nameEditWorker4==''?d.tmp_worker_name3:nameEditWorker4;
                    d.tmp_worker_name4=nameEditWorker5==''?d.tmp_worker_name4:nameEditWorker5;
                    d.tmp_worker_name5=nameEditWorker6==''?d.tmp_worker_name5:nameEditWorker6;
                    d.tmp_car_no=nameEditWorker7==''?d.tmp_car_no:nameEditWorker7;
                    d.tmp_factory_name=nameEditWorker8==''?d.tmp_factory_name:nameEditWorker8; 
                    
                    let nameEditWorker = "";
                    nameEditWorker += d.tmp_driver_name==''?'':''+d.tmp_driver_name;
                    nameEditWorker += d.tmp_worker_name1==''?'':nameEditWorker==''?d.tmp_worker_name1:', '+d.tmp_worker_name1;
                    nameEditWorker += d.tmp_worker_name2==''?'':nameEditWorker==''?d.tmp_worker_name2:', '+d.tmp_worker_name2;
                    nameEditWorker += d.tmp_worker_name3==''?'':nameEditWorker==''?d.tmp_worker_name3:', '+d.tmp_worker_name3;
                    nameEditWorker += d.tmp_worker_name4==''?'':nameEditWorker==''?d.tmp_worker_name4:', '+d.tmp_worker_name4;
                    nameEditWorker += d.tmp_worker_name5==''?'':nameEditWorker==''?d.tmp_worker_name5:', '+d.tmp_worker_name5;
                    nameEditWorker += d.tmp_car_no==''?'':nameEditWorker==''?d.tmp_car_no:', #รถ:'+d.tmp_car_no;
                    nameEditWorker += d.tmp_factory_name==''?'':nameEditWorker==''?d.tmp_factory_name:', '+d.tmp_factory_name;  
                    
                    d.change_dtl = nameEditWorker;
                    d.change_emp = false;
                }
            });
            this.openedDialogPlanEdit=false;
            this.showBtnChangeEMP=false;
            this.all_change_emp=false;
        },
        showDialogEDIT(){
            this.openedDialogPlanEdit=true;
            setTimeout(() => {
                // this.$refs.hospital.fetch_hospital();
                this.$refs.factory.fetch_factory();
                // this.$refs.wastetype.fetch_wastetype();
                this.$refs.driver.fetch_driver();
                this.$refs.worker1.fetch_worker();
                this.$refs.worker2.fetch_worker();
                this.$refs.worker3.fetch_worker();
                this.$refs.worker4.fetch_worker();
                this.$refs.worker5.fetch_worker();
                this.$refs.car.fetch_cars();
                // this.$refs.tankno.fetch_tankno();

                // this.$refs.hospital.title = 'เลือกโรงพยาบาล';
                this.$refs.factory.title = 'เลือกโรงกำจัดมูลฝอย';
                // this.$refs.wastetype.title = 'เลือกประเภทมูลฝอย';
                this.$refs.driver.title = 'เลือกพนักงานขับรถ';
                this.$refs.worker1.title = 'เลือกพนักงานเก็บขน1';
                this.$refs.worker2.title = 'เลือกพนักงานเก็บขน2';
                this.$refs.worker3.title = 'เลือกพนักงานเก็บขน3';
                this.$refs.worker4.title = 'เลือกพนักงานเก็บขน4';
                this.$refs.worker5.title = 'เลือกพนักงานเก็บขน5';
                this.$refs.car.title = 'เลือกรถทะเบียน';
                // this.$refs.tankno.title = 'เลือกน้ำหนักถัง';                
            }, 100);
        },
        changeEmp(){
            let i = 0;
            let unchk = false;
            this.data.forEach(d => {
                if(d.change_emp){i++;}else{unchk=true;}
            });
            this.all_change_emp=unchk==true?false:true;
            this.showBtnChangeEMP=i==0?false:true;            
        },
        dispWorkerName(d){
            let name = (d.driver_name+'').replace('null','');;
            if(name!=""){if((d.worker_name1+'').replace('null','')!=""){name+=", "}; }; name+=(d.worker_name1+'').replace('null','');
            if(name!=""){if((d.worker_name2+'').replace('null','')!=""){name+=", "}; }; name+=(d.worker_name2+'').replace('null','');
            if(name!=""){if((d.worker_name3+'').replace('null','')!=""){name+=", "}; }; name+=(d.worker_name3+'').replace('null','');
            if(name!=""){if((d.worker_name4+'').replace('null','')!=""){name+=", "}; }; name+=(d.worker_name4+'').replace('null','');
            if(name!=""){if((d.worker_name5+'').replace('null','')!=""){name+=", "}; }; name+=(d.worker_name5+'').replace('null','');
            name+=', #รถ:'+d.car_no+', '+d.factory_name 
            return name;
        },
        getTransectionsPlanByDate(){
            this.data = [];
            if(this.tn_date==''){this.tn_date='yyyy-MM-dd';}
            Loading.show();
            let param = {tn_date: this.tn_date, zone_id: this.zone_id.value};
            // console.log(param);
            this.$store.dispatch("transection/getPlanByDate",param)
            .then((res)=>{
                console.log(this.GetterDataTnPlan);
                this.GetterDataTnPlan.forEach(d => {
                    d.change_emp=false;
                    d.can_save=true;
                    d.change_dtl='';
                    d.saved=d.saved=='F'?false:true;
					d.tmp_driver_id='';
					d.tmp_driver_name='';
					d.tmp_worker_id1='';
					d.tmp_worker_name1='';
					d.tmp_worker_id2='';
					d.tmp_worker_name2='';
					d.tmp_worker_id3='';
					d.tmp_worker_name3='';
					d.tmp_worker_id4='';
					d.tmp_worker_name4='';
					d.tmp_worker_id5='';
					d.tmp_worker_name5='';
					d.tmp_factory_id='';
                    d.tmp_factory_name='';
                    d.tmp_car_id='';
                    d.tmp_car_no='';
                    d.can_save=true;
                    d.is_alert=d.is_alert_weight=='T' || d.is_alert_at=='T'?true:false;
                    if(d.is_alert){d.saved=true;}
                    if(d.saved){d.can_save=false;}

                    //if(d.is_alert){d.can_save=false;}
                     this.data.push(d);
                });
                console.log(this.data);
                Loading.hide();
                let i = 0;
                this.data.forEach(d => {
                    if(d.can_save){i++;}
                })
                if(i==0){
                    //alert('โปรดเลือกรายการที่ต้องการบันทึก!!!');
                    this.showBtnSave=false;
                } else{
                    this.showBtnSave=true;
                }                
            }).catch((err)=>{
                Loading.hide();
                alert("Error!!! "+JSON.stringify(err));
                console.log(err);
            });
        },        
        setZONE(){
            this.options_onsite = [{label:"ทุกสาย",value:"all"}];
            this.GetterHospitalAllZone.forEach(d => {
                this.options_onsite.push({label:"สาย. "+d.zone_id,value:d.zone_id});
            });

            this.zone_id = this.options_onsite[0];
        },
        searchPlan() {
            this.$store.dispatch("transection/getAllDatePlan","").then((res)=>{

            }).catch((err)=>{
                alert("Error!!! "+JSON.stringify(err));
                console.log(err);
            }); 
        }       
    },

}
</script>
<style scoped>
.icon-1{
    font-size: 10em; 
    padding: 15px;
    margin-left: -20px;
    color:rgb(0, 255, 0);
}
.box-select{
    /* background: radial-gradient(circle, #35a2ff 0%, #014a88 100%);  */
background: rgb(0,170,255);
background: linear-gradient(90deg, rgba(0,170,255,1) 0%, rgba(255,96,0,0.8225665266106442) 0%, rgba(255,231,154,0) 100%);
    /* background: rgb(247, 247, 247); */
    font-size:5pt;
    margin-bottom: 15px;
    color: black;
}
.chkChangeEMP{
    display: inline-block;
    margin-top: -5px;
}
.padd-right-1{
    padding-right: 15px;;
}
</style>