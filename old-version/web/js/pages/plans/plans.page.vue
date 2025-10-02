<template>
    <q-page>
        <div class="my-page">
            <!-- <h3>แผนงาน-การเก็บขน</h3> -->
            <br>
            <div class="bg1 bg2 style-bottom font-1 max-height-1">
                <div class="row" >
                    <div class="col-5 padd1 padd2">
                        <compSelect  ref="plans" :class="!newPlan ? '':'hide'" @selectChange="selectChange" />
                        <q-input ref="txtNewPlans" outlined v-if="newPlan" v-model="input.plan_name" dense label="กรอกแผนงาน-การเก็บขนใหม่!!!" />
                        <!-- <q-select dense outlined v-model="planName" :options="options_planName" label="เลือกแผนงาน-การเก็บขน" /> -->
                    </div>
                    <div class="col-4 padd-left padd1 padd2">
                        <q-btn v-if="!newPlan" color="green" @click="btnNEWclick">NEW</q-btn>
                        <q-btn v-if="newPlan" color="red" @click="btnCancelNEWclick">ยกเลิกการสร้างแผนงานใหม่</q-btn>
                        &nbsp;&nbsp;&nbsp;<span v-if="input.id!=''" class="span-id">id #{{input.id}}</span>
                    </div>
                    <div class="col-3 padd-left padd1 padd2 text-right">
                        <q-btn v-if="dataTable.length>0" color="orange" @click="btnCreateTransectionClick">ลงแผนงาน-ประจำวัน {{dataTable.length}} รายการ</q-btn>
                    </div>
                </div>
            </div>

            <!-- <br> -->

            <div class="bg2 style-bottom font-1">
                <compDayofweek ref="compDayofweek" @checkChange_compDayofweek="checkChange_compDayofweek" />
                <compWeekOfMonth ref="compWeekOfMonth" @checkChange_compWeekOfMonth="checkChange_compWeekOfMonth" />
            </div>


            <div class="bg1 bg2 style-bottom">
                <div class="row ">
                    <div class="col-3 padd1 padd2">
                        <q-input outlined v-model="input.ref_no" dense label="เลขที่อ้างอิง" :disable="readonly" />
                    </div>
                    <div class="col-9 padd1 padd2">
                        <compSelect ref="hospital" @selectChange="selectChange" />
                    </div>
                </div>
                <div class="row ">
                    <div class="col-2 padd1 padd2">
                        <q-input type="time" outlined v-model="input.time_in" dense label="เวลาเข้า" :disable="readonly" />
                    </div>
                    <div class="col-2 padd1 padd2">
                        <q-input type="time" outlined v-model="input.time_out" dense label="เวลาออก" :disable="readonly" />
                    </div>
                    <div class="col-4 padd1 padd2">
                        <compSelect ref="wastetype" @selectChange="selectChange"/>
                    </div>
                    <div class="col-4 padd1 padd2">
                        <compSelect ref="car" @selectChange="selectChange"/>
                    </div>
                </div>
                <div class="row">
                    <div class="col-4 padd1 padd2">
                        <compSelect ref="factory" @selectChange="selectChange"/>
                    </div>
                    <div class="col-4 padd1 padd2">
                        <compSelect ref="driver" @selectChange="selectChange"/>
                    </div>
                    <div class="col-4 padd1 padd2">
                        <compSelect ref="worker1" @selectChange="selectChange"/>
                    </div>
                </div>                
                <div class="row">
                    <div class="col-4 padd1 padd2">
                        <compSelect ref="worker2" @selectChange="selectChange"/>
                    </div>
                    <div class="col-4 padd1 padd2">
                        <compSelect ref="worker3" @selectChange="selectChange"/>
                    </div>
                    <div class="col-4 padd1 padd2">
                        <compSelect ref="worker4" @selectChange="selectChange"/>
                    </div>
                </div>                
            </div>


            <div class="bg1 bg2 style-bottom">
                <div class="row ">
                    <div class="col-4 padd1 padd2">
                        <q-select dense outlined  v-model="input.tankcar" :options="option_tankcar" label="สถานะ - การขนย้ายถังมูลฝอย" @input="selectTankcarChange" :disable="readonly" />
                    </div>
                    <div class="col-2 padd1 padd2">
                        <div v-if="input.tankcar==option_tankcar[1] || input.tankcar==option_tankcar[2]">
                            <q-input ref="txtQTY" type="number" outlined v-model="input.qty" dense label="จำนวนถังขึ้นรถ" :disable="readonly" />
                        </div>
                    </div>
                    <div class="col-1 padd1 padd2">
                        <div style="">
                            <q-toggle size="lg" v-model="input.inactive" class="q-toggle-left" :disable="readonly" />
                            <q-input outlined v-model="input.inactive" dense label="สถานะใช้งาน" style="width:150px;" readonly />
                        </div>
                        <!-- <div style="clear:both"></div> -->
                    </div>
                    <div class="col-5 padd1 padd2 text-right">
                        <q-btn color="blue" @click="btnSAVEclick" :disable="readonly" class="font-2">บันทึกแผน</q-btn> &nbsp;
                        <q-btn color="red" @click="btnCANCELclick"  class="font-2">ยกเลิก</q-btn>
                        <!-- {{readonly}} {{editPlan}} -->
                    </div>
                </div>
            </div>


            <h5 class="text-center">ตารางโรงพยาบาล ตามแผนงาน-การเก็บขน</h5>
            <tablePlans ref="tablePlans" @editData="editData" @viewData="viewData" @returnData="returnData" />


            <createtransection ref="createTransection" />


            <!-- <br><br><br> -->
            <!-- {{input}} -->
            <!-- {{dayOfWeek}} -->
            <!-- <br> -->
            <!-- {{weekOfMonth}} -->

        </div>
    </q-page>
</template>
<script>
import compDayofweek from './components/dayofweek.component';
import compWeekOfMonth from './components/weekofmonth.component';
import compSelect from './components/select.component';
import tablePlans from './components/tableplans.component';
import createtransection from './components/createtransection.componrnt';
import { Loading,QSpinnerGears } from 'quasar';
export default {
    components:{
        compDayofweek,
        compWeekOfMonth,
        compSelect,
        tablePlans,
        createtransection,
    },
    data(){
        return {
            readonly:false,
            // planName:'',
            dayOfWeek:{
                sun:false,
                mon:false,
                tue:false,
                wed:false,
                thu:false,
                fri:false,
                sat:false,
            },
            weekOfMonth:{
                week1:false,
                week2:false,
                week3:false,
                week4:false,
                week5:false,
                week6:false,
                firstWeek:false,
                lastWeek:false,
            },
            input:{
                id:'',
                plan_name:'',
                inday:'',
                inweek:'',
                inactive:true,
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
                time_in:'',
                time_out:'',
                tankcar:'',
                qty:'',
                isedit:'N',
            },
            options_planName:['Plan-1','Plan-2','Plan-3'],
            option_tankcar:['1.ห้ามขนย้ายถัง' , '2.ต้องนำถังขึ้นรถ' , '3.นำถังขึ้นรถ-บางถัง'],
            newPlan:false,
            editPlan:false,
            dataTable:[],
        }
    },
    mounted() {
        document.getElementById('headerPageNAME').innerHTML = 'แผนงาน-การเก็บขน';
        this.getDATA("");
    },
    methods: {
        getDATA(plan_name){
            Loading.show();
            const param = {plan_name:plan_name};
            this.$store.dispatch('planstransport/getPlansTransport',param)
            .then((res)=>{
                Loading.hide();
                setTimeout(()=>{
                    this.$refs.plans.fetch_plans();
                    this.$refs.hospital.fetch_hospital();
                    this.$refs.wastetype.fetch_wastetype();
                    this.$refs.car.fetch_cars();
                    this.$refs.factory.fetch_factory();
                    this.$refs.driver.fetch_driver();
                    this.$refs.worker1.fetch_worker(1);
                    this.$refs.worker2.fetch_worker(2);
                    this.$refs.worker3.fetch_worker(3);
                    this.$refs.worker4.fetch_worker(4);                
                },100)
            })
            .catch((err)=>{
                Loading.hide();
            })
        },
        checkChange_compDayofweek(v){
            this.dayOfWeek = v;
            this.input.inday = '';
            var num = '0';
            if(this.dayOfWeek.sun==true){num = 1; this.input.inday = this.input.inday == '' ? num : this.input.inday + ',' + num; }
            if(this.dayOfWeek.mon==true){num = 2; this.input.inday = this.input.inday == '' ? num : this.input.inday + ',' + num; }
            if(this.dayOfWeek.tue==true){num = 3; this.input.inday = this.input.inday == '' ? num : this.input.inday + ',' + num; }
            if(this.dayOfWeek.wed==true){num = 4; this.input.inday = this.input.inday == '' ? num : this.input.inday + ',' + num; }
            if(this.dayOfWeek.thu==true){num = 5; this.input.inday = this.input.inday == '' ? num : this.input.inday + ',' + num; }
            if(this.dayOfWeek.fri==true){num = 6; this.input.inday = this.input.inday == '' ? num : this.input.inday + ',' + num; }
            if(this.dayOfWeek.sat==true){num = 7; this.input.inday = this.input.inday == '' ? num : this.input.inday + ',' + num; }
        },
        checkChange_compWeekOfMonth(v){
            this.weekOfMonth = v;
            this.input.inweek = '';
            var num = '0';
            if(this.weekOfMonth.week1==true){num = 1; this.input.inweek = this.input.inweek == '' ? num : this.input.inweek + ',' + num; }
            if(this.weekOfMonth.week2==true){num = 2; this.input.inweek = this.input.inweek == '' ? num : this.input.inweek + ',' + num; }
            if(this.weekOfMonth.week3==true){num = 3; this.input.inweek = this.input.inweek == '' ? num : this.input.inweek + ',' + num; }
            if(this.weekOfMonth.week4==true){num = 4; this.input.inweek = this.input.inweek == '' ? num : this.input.inweek + ',' + num; }
            if(this.weekOfMonth.week5==true){num = 5; this.input.inweek = this.input.inweek == '' ? num : this.input.inweek + ',' + num; }
            if(this.weekOfMonth.week6==true){num = 6; this.input.inweek = this.input.inweek == '' ? num : this.input.inweek + ',' + num; }
            if(this.weekOfMonth.firstWeek==true){num = 12; this.input.inweek = this.input.inweek == '' ? num : this.input.inweek + ',' + num; }
            if(this.weekOfMonth.lastWeek==true){num = 45; this.input.inweek = this.input.inweek == '' ? num : this.input.inweek + ',' + num; }
        },
        clearData(){
            this.input={
                id:'',
                plan_name:'',
                inday:'',
                inweek:'',
                inactive:true,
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
                time_in:'',
                time_out:'',
                tankcar:'',
                qty:'',
                isedit:'N',
            };
            this.dataTable=[];
            this.$refs.compDayofweek.resetCheckBox();
            this.$refs.compWeekOfMonth.resetCheckBox();
            this.$refs.plans.selected_data='';
            this.$refs.hospital.selected_data='';
            this.$refs.wastetype.selected_data='';
            this.$refs.car.selected_data='';
            this.$refs.factory.selected_data='';
            this.$refs.driver.selected_data='';
            this.$refs.worker1.selected_data='';
            this.$refs.worker2.selected_data='';
            this.$refs.worker3.selected_data='';
            this.$refs.worker4.selected_data='';
            this.$store.commit('planstransport/setPlansTransport',[])
            this.$refs.tablePlans.fetch_data();
        },
        btnNEWclick(){
            this.clearData();
            this.readOnlyOBJ(false);
            this.newPlan=true;
            this.editPlan=false;
            setTimeout(()=>{
                var txt = this.$refs.txtNewPlans;
                txt.focus(); 
            },100);
        },
        viewData(v){
            console.log(v);
            this.input = JSON.parse(JSON.stringify(v));
            let indxTankCar = v.tankcar == 'N' ? 0 : v.tankcar == 'Y' ? 1 : 2;
            this.input.tankcar = this.option_tankcar[indxTankCar]
            this.input.inactive = this.input.inactive == 0 ? true : this.input.inactive == true ? true : false;
            this.$refs.compDayofweek.setCheckBox(this.input.inday);
            this.$refs.compWeekOfMonth.setCheckBox(this.input.inweek);
            this.$refs.hospital.selected_data = this.input.hospital_id;
            this.$refs.wastetype.selected_data = this.input.waste_type_id;
            this.$refs.car.selected_data = this.input.car_id;
            this.$refs.factory.selected_data = this.input.factory_id;
            this.$refs.driver.selected_data = this.input.driver_id;
            this.$refs.worker1.selected_data = this.input.worker_id1;
            this.$refs.worker2.selected_data = this.input.worker_id2;
            this.$refs.worker3.selected_data = this.input.worker_id3;
            this.$refs.worker4.selected_data = this.input.worker_id4;
            this.readOnlyOBJ(true);
            this.newPlan=false;
            this.editPlan=false;
        },
        editData(v){
            console.log(v);
            this.input = JSON.parse(JSON.stringify(v));
            let indxTankCar = v.tankcar == 'N' ? 0 : v.tankcar == 'Y' ? 1 : 2;
            this.input.tankcar = this.option_tankcar[indxTankCar]
            this.input.inactive = this.input.inactive == 0 ? true : this.input.inactive == true ? true : false;
            this.$refs.compDayofweek.setCheckBox(this.input.inday);
            this.$refs.compWeekOfMonth.setCheckBox(this.input.inweek);
            this.$refs.hospital.selected_data = this.input.hospital_id;
            this.$refs.wastetype.selected_data = this.input.waste_type_id;
            this.$refs.car.selected_data = this.input.car_id;
            this.$refs.factory.selected_data = this.input.factory_id;
            this.$refs.driver.selected_data = this.input.driver_id;
            this.$refs.worker1.selected_data = this.input.worker_id1;
            this.$refs.worker2.selected_data = this.input.worker_id2;
            this.$refs.worker3.selected_data = this.input.worker_id3;
            this.$refs.worker4.selected_data = this.input.worker_id4;
            this.readOnlyOBJ(false);
            this.newPlan=false;
            this.editPlan=true;
        },        
        readOnlyOBJ(tf){
            this.readonly = tf;
            this.$refs.compDayofweek.readonly = this.readonly;
            this.$refs.compWeekOfMonth.readonly = this.readonly;
            this.$refs.hospital.readonly = this.readonly;
            this.$refs.wastetype.readonly = this.readonly;
            this.$refs.car.readonly = this.readonly;
            this.$refs.factory.readonly = this.readonly;
            this.$refs.driver.readonly = this.readonly;
            this.$refs.worker1.readonly = this.readonly;
            this.$refs.worker2.readonly = this.readonly;
            this.$refs.worker3.readonly = this.readonly;
            this.$refs.worker4.readonly = this.readonly;            
        },
        btnCancelNEWclick(){
            this.input={
                id:'',
                plan_name:'',
                inday:'',
                inweek:'',
                inactive:true,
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
                time_in:'',
                time_out:'',
                tankcar:'',
                qty:'',
                isedit:'N',
            };            
            this.$refs.compDayofweek.resetCheckBox();
            this.$refs.compWeekOfMonth.resetCheckBox();
            this.$refs.plans.selected_data='';
            this.$refs.hospital.selected_data='';
            this.$refs.wastetype.selected_data='';
            this.$refs.car.selected_data='';
            this.$refs.factory.selected_data='';
            this.$refs.driver.selected_data='';
            this.$refs.worker1.selected_data='';
            this.$refs.worker2.selected_data='';
            this.$refs.worker3.selected_data='';
            this.$refs.worker4.selected_data='';

            this.newPlan=false;
            this.editPlan=false;
            // setTimeout(()=>{
            //     this.$refs.plans.fetch_plans();
            // },100);
        },
        selectTankcarChange(){
            if(this.input.tankcar==this.option_tankcar[1] || this.input.tankcar==this.option_tankcar[2]){
                setTimeout(()=>{
                        var txt = this.$refs.txtQTY;
                        txt.focus();
                },100);            
            }
        },
        getPlansTransport(){
            Loading.show();
            const param = {plan_name:this.input.plan_name};
            console.log(param);
            this.$store.dispatch('planstransport/getPlansTransport',param)
            .then((res)=>{
                // console.log(res);
                Loading.hide();
                this.$refs.tablePlans.fetch_data();
                this.$refs.tablePlans.returnData(0);
                this.dataTable=this.$refs.tablePlans.datas;
            })
            .catch((err)=>{Loading.hide();});            
        },
        returnData(v){
            if(v==null){return null;}
            // let indxTankCar = v.tankcar == 'N' ? 0 : v.tankcar == 'Y' ? 1 : 2;
            // this.input.tankcar = this.option_tankcar[indxTankCar]
            this.input.inactive = v.inactive == 0 ? true : false;
            this.$refs.compDayofweek.setCheckBox(v.inday);
            this.$refs.compWeekOfMonth.setCheckBox(v.inweek);
        },
        selectChange(v1,v2){
            if(v1=='plans'){
                this.dataTable=[];
                this.input.plan_name=v2;
                this.readOnlyOBJ(false);
                this.editPlan=false;
                if(this.input.plan_name==''){
                    this.clearData();
                } else {
                    this.getPlansTransport();
                }
            } 
            if(v1=='hospital'){this.input.hospital_id=v2;} 
            if(v1=='factory'){this.input.factory_id=v2;} 
            if(v1=='wastetype'){this.input.waste_type_id=v2;} 
            if(v1=='driver'){this.input.driver_id=v2;} 
            if(v1=='worker1'){this.input.worker_id1=v2;} 
            if(v1=='worker2'){this.input.worker_id2=v2;} 
            if(v1=='worker3'){this.input.worker_id3=v2;} 
            if(v1=='worker4'){this.input.worker_id4=v2;} 
            if(v1=='worker5'){this.input.worker_id5=v2;} 
            if(v1=='cars'){this.input.car_id=v2;} 
        },
        checkInput(params){
            let isSave = true;
            if(params.plan_name==''){isSave=false;alert('ชื่อแผนงาน-การเก็บขน ผิดพลาด!!!');return isSave;}
            if(params.hospital_id==''){isSave=false;alert('โปรดเลือกโรงพยาบาล!!!');return isSave;}
            if(params.time_in==''){isSave=false;alert('โปรดกรอกเวลาเข้าเก็บขน!!!');return isSave;}
            if(params.time_out==''){isSave=false;alert('โปรดกรอกเวลาสิ้นสุดการเก็บขน!!!');return isSave;}
            if(params.inday==''){isSave=false;alert('โปรดเลือกวันเข้าเก็บขน!!!');return isSave;}
            if(params.inweek==''){isSave=false;alert('โปรดเลือกสัปดาห์เข้าเก็บขน!!!');return isSave;}
            if(params.waste_type_id==''){isSave=false;alert('โปรดเลือกประเภทมูลฝอย!!!');return isSave;}
            if(params.car_id==''){isSave=false;alert('โปรดเลือกทะเบียนรถเก็บขน!!!');return isSave;}
            if(params.factory_id==''){isSave=false;alert('โปรดเลือกโรงงานกำจัดมูลฝอย!!!');return isSave;}
            if(params.driver_id==''){isSave=false;alert('โปรดเลือกพนักงานขับรถ!!!');return isSave;}
            if(params.tankcar==''){isSave=false;alert('โปรดเลือกสถานะการขนย้ายถัง!!!');return isSave;}
            if(params.tankcar!='N' && parseInt(params.qty)==0){isSave=false;alert('โปรดกรอกจำนวนการขนย้ายถัง!!!');return isSave;}
            return isSave;
        },
        btnSAVEclick(){
            this.$refs.compDayofweek.checkChange_compDayofweek();
            this.$refs.compWeekOfMonth.checkChange_compWeekOfMonth();
            let params = JSON.parse(JSON.stringify(this.input));
            params.inactive = params.inactive == true ? 0 : 1;
            params.tankcar = params.tankcar == this.option_tankcar[0] ? 'N': params.tankcar;
            params.tankcar = params.tankcar == this.option_tankcar[1] ? 'Y': params.tankcar;
            params.tankcar = params.tankcar == this.option_tankcar[2] ? 'X': params.tankcar;
            params.qty = params.qty == '' ? '0' : params.qty;

            if(this.checkInput(params)==false){return;}
            console.log(params);
            Loading.show();
            this.$store.dispatch('planstransport/saveData',params)
            .then(res=>{
                Loading.hide();
                if(res.fnsuccess=='true'){
                    this.input={
                        id:'',
                        plan_name:this.input.plan_name,
                        inday:this.input.inday,
                        inweek:this.input.inweek,
                        inactive:true,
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
                        time_in:'',
                        time_out:'',
                        tankcar:'',
                        isedit:'N',
                        qty:'',
                    };            
                    // this.$refs.compDayofweek.resetCheckBox();
                    // this.$refs.compWeekOfMonth.resetCheckBox();
                    // this.$refs.plans.selected_data='';
                    this.$refs.hospital.selected_data='';
                    this.$refs.wastetype.selected_data='';
                    this.$refs.car.selected_data='';
                    this.$refs.factory.selected_data='';
                    this.$refs.driver.selected_data='';
                    this.$refs.worker1.selected_data='';
                    this.$refs.worker2.selected_data='';
                    this.$refs.worker3.selected_data='';
                    this.$refs.worker4.selected_data='';
                    this.$refs.tablePlans.fetch_data();
                    alert('บันทึกสำเร็จเรียบร้อยแล้ว.');
                } else {
                    //alert(res.msg);
                    alert(JSON.stringify(res));
                }
            })
            .catch(err=>{
            Loading.hide();
            alert(JSON.stringify(err));
            })
        },
        btnCANCELclick(){
            this.input={
                id:'',
                plan_name:'',
                inday:'',
                inweek:'',
                inactive:true,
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
                time_in:'',
                time_out:'',
                tankcar:'',
                qty:'',
            };            
            this.$refs.hospital.selected_data='';
            this.$refs.wastetype.selected_data='';
            this.$refs.car.selected_data='';
            this.$refs.factory.selected_data='';
            this.$refs.driver.selected_data='';
            this.$refs.worker1.selected_data='';
            this.$refs.worker2.selected_data='';
            this.$refs.worker3.selected_data='';
            this.$refs.worker4.selected_data='';            
            this.readOnlyOBJ(false);
            this.$refs.compDayofweek.readonly = true;
            this.$refs.compWeekOfMonth.readonly = true;
            this.editPlan=false;
        },
        btnCreateTransectionClick(){
            this.$refs.createTransection.showDialog=true;
            this.$refs.createTransection.dataTable = this.dataTable;
            this.$refs.createTransection.planName = this.input.plan_name;
            this.$refs.createTransection.transections = [];
            this.$refs.createTransection.indate = null;
            // this.$refs.createTransection.checkDATA();
        },
    },
}
</script>
<style  scoped>
    .span-id{
        color: rgb(218, 218, 218);
        /* color: rgb(255, 0, 0); */
    }
    .max-height-1{
        max-height: 72px;
        overflow: hidden;
    }
    .bg1 {
        padding: 5px 15px;
        /* background: rgba(235, 235, 235, 0.452); */
        /* background: rgba(61, 61, 61, 0.26); */
    }
    .bg2 {
        background: rgba(255, 255, 255, 0.226);
    }    
    .padd1 {
        padding: 10px 0px;
    }
    .padd-left {
        padding-left:15px;
    }
    .padd2 {
        padding-left:5px;
        padding-right:5px;
    }
    .style-bottom{
        box-shadow: 0px 0px 15px rgba(53, 53, 53, 0.062);
        /* padding-bottom: 10px; */
        margin-bottom: 10px;
        border: solid 1px rgba(0, 0, 0, 0.048);;
    }
    .font-1{
        color: rgb(112, 112, 112);
    }
    .q-toggle-left{
        position:absolute;
        margin-top: -5px;
        margin-left: 80px;
        z-index:1
    }
    .font-2{
        /* position: relative; */
        margin-top:-14px;
        margin-bottom:-12px;
        font-size: 20pt;
    }
    .hide{
        display: none;
    }
</style>