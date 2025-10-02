<template>
    <div>

        <div class="float-1 block-1 mar-right-1">
            <q-checkbox v-model="selectDay" @input="chkSelectDayClick(0);" size="sm" :label="'วัน'+thaiDay()" />
            <div class="block-1"><q-checkbox v-model="weekDay.weekA" size="sm" @input="chkNoClick(0,weekDay.weekA);" :label="'ทุกวัน'+thaiDay()" /></div>
            <div class="block-1"><q-checkbox v-model="weekDay.no1"   size="sm" @input="chkNoClick(1,weekDay.no1);" :label="thaiDay()+'แรก'" /></div>
            <div class="block-1"><q-checkbox v-model="weekDay.no2"   size="sm" @input="chkNoClick(2,weekDay.no2);" :label="thaiDay()+'ที่ 2'" /></div>
            <div class="block-1"><q-checkbox v-model="weekDay.no3"   size="sm" @input="chkNoClick(3,weekDay.no3);" :label="thaiDay()+'ที่ 3'" /></div>
            <div class="block-1"><q-checkbox v-model="weekDay.no4"   size="sm" @input="chkNoClick(4,weekDay.no4);" :label="thaiDay()+'ที่ 4'" /></div>
            <div class="block-1"><q-checkbox v-model="weekDay.no5"   size="sm" @input="chkNoClick(5,weekDay.no5);" :label="thaiDay()+'ที่ 5'" /></div>
            <div class="block-1"><q-checkbox v-model="weekDay.noL1"  size="sm" @input="chkNoClick(11,weekDay.noL1);" :label="thaiDay()+'สุดท้าย'" /></div>
            <div class="block-1"><q-checkbox v-model="weekDay.noL2"  size="sm" @input="chkNoClick(12,weekDay.noL2);" :label="'2'+thaiDay()+'สุดท้าย'" /></div>
            <div class="block-1"><q-checkbox v-model="weekDay.noL3"  size="sm" @input="chkNoClick(13,weekDay.noL3);" :label="'3'+thaiDay()+'สุดท้าย'" /></div>
            <br><br>
            <div class="block-1"><q-checkbox v-model="weekDay.week1" size="sm" @input="chkWeekClick(1,weekDay.week1);" :label="'สัปดาห์ที่ 1'" /></div>
            <div class="block-1"><q-checkbox v-model="weekDay.week2" size="sm" @input="chkWeekClick(2,weekDay.week2);" :label="'สัปดาห์ที่ 2'" /></div>
            <div class="block-1"><q-checkbox v-model="weekDay.week3" size="sm" @input="chkWeekClick(3,weekDay.week3);" :label="'สัปดาห์ที่ 3'" /></div>
            <div class="block-1"><q-checkbox v-model="weekDay.week4" size="sm" @input="chkWeekClick(4,weekDay.week4);" :label="'สัปดาห์ที่ 4'" /></div>
            <div class="block-1"><q-checkbox v-model="weekDay.week5" size="sm" @input="chkWeekClick(5,weekDay.week5);" :label="'สัปดาห์ที่ 5'" /></div>
            <div class="block-1"><q-checkbox v-model="weekDay.week6" size="sm" @input="chkWeekClick(6,weekDay.week6);" :label="'สัปดาห์ที่ 6'" /></div>

            <div class="block-1"><q-checkbox v-model="weekDay.weekL1" size="sm" @input="chkWeekClick(11,weekDay.weekL1);" :label="'สัปดาห์สุดท้าย'" /></div>
            <div class="block-1"><q-checkbox v-model="weekDay.weekL2" size="sm" @input="chkWeekClick(12,weekDay.weekL2);" :label="'2สัปดาห์สุดท้าย'" /></div>
            <div class="block-1"><q-checkbox v-model="weekDay.weekL3" size="sm" @input="chkWeekClick(13,weekDay.weekL3);" :label="'3สัปดาห์สุดท้าย'" /></div>
            
            <div class="box-day">
                <q-toggle class="toggle-1" size="xs" v-for="d in transectionDate " :color="d.new==true?'blue':'red'" :key="d.id" :disable="d.opened" v-model="d.can_use" :label="d.tn_date"/><br>
            </div>
        </div>







    </div>
</template>
<script>
import * as myfunc from '../../../store/myfunc';
export default {
    data() {
        return {
            arr_chk:"",
            selectDay:false,
            dayNum:0,
            weekDay:{
                weekA:false, // all week
                no1:false,
                no2:false,
                no3:false,
                no4:false,
                no5:false,
                no6:false,
                noL1:false, // Last
                noL2:false, // Last
                noL3:false, // Last
                week1:false,
                week2:false,
                week3:false,
                week4:false,
                week5:false,
                week6:false,
                weekL1:false, // Last
                weekL2:false, // Last
                weekL3:false, // Last
            },
            transectionDate:[
                // {
                    // can_use: "0",
                    // contract_id: "4",
                    // hos_id: "1",
                    // id: "1",
                    // inactive: "0",
                    // tn_date: "2020-10-25",
                    // week: "1",
                    // opened: 1,
                    // new: true,
                // }
            ],
      }
    },
    methods: {
        fetchData(dayNum,d){
            this.transectionDate = [];
            d.data.forEach(el => {
                if(el.week==dayNum){
                    let tmp = JSON.parse(JSON.stringify(el));
                    tmp.can_use = tmp.can_use=="0"?true:false;
                    tmp.opened = tmp.opened=="0"?false:true;
                    tmp.new = false;
                    this.transectionDate.push(tmp);
                }
            });
            this.dayNum = dayNum;
            this.arr_chk = d.arr_chk;
            this.setCheckBox();
        },
        fetchDataByCreateClick(d){
            this.transectionDate = [];
            d.data.forEach(el => {
                if(el.week==this.dayNum){
                    let tmp = JSON.parse(JSON.stringify(el));
                    tmp.can_use = tmp.can_use=="0"?true:false;
                    tmp.opened = tmp.opened=="0"?false:true;
                    tmp.new = false;
                    this.transectionDate.push(tmp);
                }
            });
        },        
        setCheckBox(){
            this.selectDay = false;
            this.arr_chk = (this.arr_chk+'').replace('null','');
            if(this.arr_chk==""){return;}
            let arr = this.arr_chk.split(",");
            let sel = false;
            arr.forEach(d => {
                if(d==(this.dayNum+"/weekA")){this.weekDay.weekA=true;sel=true;}
                if(d==(this.dayNum+"/week1")){this.weekDay.week1=true;sel=true;}
                if(d==(this.dayNum+"/week2")){this.weekDay.week2=true;sel=true;}
                if(d==(this.dayNum+"/week3")){this.weekDay.week3=true;sel=true;}
                if(d==(this.dayNum+"/week4")){this.weekDay.week4=true;sel=true;}
                if(d==(this.dayNum+"/week5")){this.weekDay.week5=true;sel=true;}
                if(d==(this.dayNum+"/week6")){this.weekDay.week6=true;sel=true;}
                if(d==(this.dayNum+"/weekL1")){this.weekDay.weekL1=true;sel=true;}
                if(d==(this.dayNum+"/weekL2")){this.weekDay.weekL2=true;sel=true;}
                if(d==(this.dayNum+"/weekL3")){this.weekDay.weekL3=true;sel=true;}

                if(d==(this.dayNum+"/no1")){this.weekDay.no1=true;sel=true;}
                if(d==(this.dayNum+"/no2")){this.weekDay.no2=true;sel=true;}
                if(d==(this.dayNum+"/no3")){this.weekDay.no3=true;sel=true;}
                if(d==(this.dayNum+"/no4")){this.weekDay.no4=true;sel=true;}
                if(d==(this.dayNum+"/no5")){this.weekDay.no5=true;sel=true;}
                if(d==(this.dayNum+"/no6")){this.weekDay.no6=true;sel=true;}
                if(d==(this.dayNum+"/noL1")){this.weekDay.noL1=true;sel=true;}
                if(d==(this.dayNum+"/noL2")){this.weekDay.noL2=true;sel=true;}
                if(d==(this.dayNum+"/noL3")){this.weekDay.noL3=true;sel=true;}
            });
            this.selectDay = sel;
        },
        thaiDay(){
            var th = [
                'อาทิตย์',
                'จันทร์',
                'อังคาร',
                'พุธ',
                'พฤหัส',
                'ศุกร์',
                'เสาร์',
            ];
            return th[this.dayNum];
        },
        thDay(){
            var th = [
                'อา.',
                'จ.',
                'อ.',
                'พ.',
                'พฤ.',
                'ศ.',
                'ส.',
            ];
            return th[this.dayNum];
        },        
        createDate(fromDate,toDate){
            // this.transectionDate = [];
            if (this.selectDay==false){return;}
            this.createDateByNO(fromDate,toDate);
            this.createDateByWeek(fromDate,toDate);
            // console.log(this.transectionDate);
        },
        createDateByNO(fromDate,toDate){
            let fromDate1 = new Date(fromDate);
            let fDate = new Date(fromDate1.getFullYear(), fromDate1.getMonth(), 1);
            let lastDate = new Date(fromDate1.getFullYear(), fromDate1.getMonth(), 1);

            let tDate = new Date(toDate);

            // console.log(fDate);
            // console.log(tDate);

            let no = 0;
            while (fDate<=tDate) {
                if(fromDate1.getMonth()!=fDate.getMonth()){
                    fromDate1 = new Date(fDate.getFullYear(), fDate.getMonth(), 1);
                    no=0;
                }
                if(fDate.getDay()==this.dayNum){
                    let isCreate = false;

                    // Loop หาสัปดาห์สุดท้าย 1,2,3 ----------------------------------------
                    let isLastWeek = false;
                    let tmpDate = new Date(fDate.getFullYear(), fDate.getMonth() + 1, 0);
                    let loop = -1;
                    if(this.weekDay.noL1){loop=7;}
                    if(this.weekDay.noL2){loop=14;}
                    if(this.weekDay.noL3){loop=21;}
                    for (let index = 0; index < loop; index++) {
                        if(fDate.getDate()==tmpDate.getDate()){
                            isLastWeek = true;
                            break;
                        }
                        tmpDate.setDate(tmpDate.getDate()-1);
                    } // ---------------------------------------------------------------

                    no++;
                    if(fDate>=fromDate1){
                        if(this.weekDay.weekA){isCreate=true;} else {
                            if(this.weekDay.no1 && no==1){isCreate=true;}
                            if(this.weekDay.no2 && no==2){isCreate=true;}
                            if(this.weekDay.no3 && no==3){isCreate=true;}
                            if(this.weekDay.no4 && no==4){isCreate=true;}
                            if(this.weekDay.no5 && no==5){isCreate=true;}
                            if(this.weekDay.no6 && no==6){isCreate=true;}
                            if(this.weekDay.noL1 && isLastWeek){isCreate=true;}
                            if(this.weekDay.noL2 && isLastWeek){isCreate=true;}
                            if(this.weekDay.noL3 && isLastWeek){isCreate=true;}
                        }
                    }
                    
                    let yyyymmdd = fDate.getFullYear() + '-' + (fDate.getMonth()+1) + '-' + fDate.getDate();
                    yyyymmdd = myfunc.formattedYMD(yyyymmdd);

                    this.transectionDate.forEach(t => {
                        if(t.tn_date==yyyymmdd){
                            isCreate=false;
                        }
                    });

                    if(isCreate){
                        // console.log(yyyymmdd + '  /  ' + no);
                        let data = {
                            can_use:true,
                            contract_id: "",
                            hos_id: "",
                            id:'new_'+this.transectionDate.length,
                            inactive: "0",
                            tn_date:yyyymmdd,
                            week: this.dayNum,
                            new: true,
                            opened: false,
                        };
                        this.transectionDate.push(data);
                    };
                };
                fDate.setDate(fDate.getDate()+1);
                // break;
            }
            // console.log(this.transectionDate);
        },
        createDateByWeek(fromDate,toDate){
            let fromDate1 = new Date(fromDate);
            let fDate = new Date(fromDate1.getFullYear(), fromDate1.getMonth(), 1);

            let tDate = new Date(toDate);

            let no = 0;
            let lastNo = 0;
            while (fDate<=tDate) {
                
                if(fDate.getDay()==this.dayNum){
                    let isCreate = false;

                    let lastDate = new Date(fDate.getFullYear(), fDate.getMonth()+1, 0);
                    no = this.getWeekNo(fDate.getFullYear() + '-' + (fDate.getMonth()+1) + '-' + fDate.getDate()); // Math.floor(fDate.getDate() / 7)+1;
                    lastNo = this.getWeekNo(lastDate.getFullYear() + '-' + (lastDate.getMonth()+1) + '-' + lastDate.getDate());
                    
                    if(fDate>=fromDate1){
                        // if(this.weekDay.weekA){isCreate=true;} else {
                            if(this.weekDay.week1 && no==1){isCreate=true;}
                            if(this.weekDay.week2 && no==2){isCreate=true;}
                            if(this.weekDay.week3 && no==3){isCreate=true;}
                            if(this.weekDay.week4 && no==4){isCreate=true;}
                            if(this.weekDay.week5 && no==5){isCreate=true;}
                            if(this.weekDay.week6 && no==6){isCreate=true;}
                            if(this.weekDay.weekL1 && lastNo-no<=0){isCreate=true;}
                            if(this.weekDay.weekL2 && lastNo-no<=1){isCreate=true;}
                            if(this.weekDay.weekL3 && lastNo-no<=2){isCreate=true;}
                        // }
                    }
                    
                    let yyyymmdd = fDate.getFullYear() + '-' + (fDate.getMonth()+1) + '-' + fDate.getDate();
                    yyyymmdd = myfunc.formattedYMD(yyyymmdd);

                    this.transectionDate.forEach(t => {
                        if(t.tn_date==yyyymmdd){
                            isCreate=false;
                        }
                    });

                    if(isCreate){
                        // console.log(yyyymmdd + '  /  ' + no);
                        let data = {
                            can_use:true,
                            contract_id: "",
                            hos_id: "",
                            id:'new_'+this.transectionDate.length,
                            inactive: "0",
                            tn_date:yyyymmdd,
                            week: this.dayNum,
                            new: true,
                            opened: false,
                        };
                        this.transectionDate.push(data);
                    };
                };
                fDate.setDate(fDate.getDate()+1);
                // break;
            }
            // console.log(this.transectionDate);
        },
        getWeekNo(strDate){
            let curDate = new Date(strDate);
            let fDate = new Date(curDate.getFullYear(), curDate.getMonth(), 1);
            let tDate = new Date(curDate.getFullYear(), curDate.getMonth()+1, 0);
            let no = 1;
            fDate.setDate(fDate.getDate()+1);
            while (fDate<=curDate) {
                fDate.setDate(fDate.getDate()+1);
                if(fDate.getDay()==2){no++;}
            }
            // console.log(strDate + '  /  ' + no);
            return no;
        },
        chkWeekClick(no,tf){
            if(tf){this.weekDay.weekA=false;this.selectDay=true;}
            if(no==11){
                if(tf){this.weekDay.weekL2=false;this.weekDay.weekL3=false;}
            }
            if(no==12){
                if(tf){this.weekDay.weekL1=false;this.weekDay.weekL3=false;}
            }
            if(no==13){
                if(tf){this.weekDay.weekL2=false;this.weekDay.weekL1=false;}
            }
            this.checkSelectCheckBox();
            this.$emit("createDate","");
        },
        chkNoClick(no,tf){
            if(tf){this.selectDay=true;}
            if(no==0){
                if(tf){
                    this.weekDay.no1=false;this.weekDay.no2=false;this.weekDay.no3=false;
                    this.weekDay.no4=false;this.weekDay.no5=false;this.weekDay.no6=false;
                    this.weekDay.noL1=false;this.weekDay.noL2=false;this.weekDay.noL3=false;
                    this.weekDay.week1=false;this.weekDay.week2=false;this.weekDay.week3=false;
                    this.weekDay.week4=false;this.weekDay.week5=false;this.weekDay.week6=false;
                    this.weekDay.weekL1=false;this.weekDay.weekL2=false;this.weekDay.weekL3=false;
                }
            } else {
                if(tf){this.weekDay.weekA=false;}
            }
            this.checkSelectCheckBox();
            this.transectionDate=[];
            this.$emit("createDate","");
        },
        chkSelectDayClick(index){
            if(this.selectDay==false){
                this.weekDay.weekA=false;
                this.weekDay.no1=false;this.weekDay.no2=false;this.weekDay.no3=false;
                this.weekDay.no4=false;this.weekDay.no5=false;this.weekDay.no6=false;
                this.weekDay.noL1=false;this.weekDay.noL2=false;this.weekDay.noL3=false;
                this.weekDay.week1=false;this.weekDay.week2=false;this.weekDay.week3=false;
                this.weekDay.week4=false;this.weekDay.week5=false;this.weekDay.week6=false;
                this.weekDay.weekL1=false;this.weekDay.weekL2=false;this.weekDay.weekL3=false;
            } else {
                this.weekDay.weekA=true;
            } 
            
            this.transectionDate=[];
            this.$emit("createDate","");           
        },
        checkSelectCheckBox(){
            let chk = false;
            this.arr_chk = "";
            if(this.weekDay.weekA){chk=true;this.arr_chk+=this.dayNum+"/weekA,";}
            if(this.weekDay.week1){chk=true;this.arr_chk+=this.dayNum+"/week1,";}
            if(this.weekDay.week2){chk=true;this.arr_chk+=this.dayNum+"/week2,";}
            if(this.weekDay.week3){chk=true;this.arr_chk+=this.dayNum+"/week3,";}
            if(this.weekDay.week4){chk=true;this.arr_chk+=this.dayNum+"/week4,";}
            if(this.weekDay.week5){chk=true;this.arr_chk+=this.dayNum+"/week5,";}
            if(this.weekDay.week6){chk=true;this.arr_chk+=this.dayNum+"/week6,";}
            if(this.weekDay.weekL1){chk=true;this.arr_chk+=this.dayNum+"/weekL1,";}
            if(this.weekDay.weekL2){chk=true;this.arr_chk+=this.dayNum+"/weekL2,";}
            if(this.weekDay.weekL3){chk=true;this.arr_chk+=this.dayNum+"/weekL3,";}

            if(this.weekDay.no1){chk=true;this.arr_chk+=this.dayNum+"/no1,";}
            if(this.weekDay.no2){chk=true;this.arr_chk+=this.dayNum+"/no2,";}
            if(this.weekDay.no3){chk=true;this.arr_chk+=this.dayNum+"/no3,";}
            if(this.weekDay.no4){chk=true;this.arr_chk+=this.dayNum+"/no4,";}
            if(this.weekDay.no5){chk=true;this.arr_chk+=this.dayNum+"/no5,";}
            if(this.weekDay.no6){chk=true;this.arr_chk+=this.dayNum+"/no6,";}
            if(this.weekDay.noL1){chk=true;this.arr_chk+=this.dayNum+"/noL1,";}
            if(this.weekDay.noL2){chk=true;this.arr_chk+=this.dayNum+"/noL2,";}
            if(this.weekDay.noL3){chk=true;this.arr_chk+=this.dayNum+"/noL3,";}

            this.selectDay=chk;
            return this.arr_chk;
        }
    },
}
</script>
<style scoped>

.block-1{
  display: inline-block;
  width: 120px;
  height: 15px;
}
.mar-right-1{
  margin-right: 10px;;
}
.box-day{
  margin-top: 10px;;
  border-top: solid 1px gainsboro;
  padding-top: 8px;
  font-size: 6pt;
}
.float-1{
  float: left;
  font-size: 9pt;
}
.toggle-1{
  position:unset;
  height:20px;
  margin-left:-10px;
}
</style>