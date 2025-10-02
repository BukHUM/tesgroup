<template>
    <div class="row bg1" >
        <div class="col-2 label-1">
            Week Of Month :
        </div>
        <div class="col-10">
            <q-checkbox v-model="weekOfMonth.week1" label="สัปดาห์ที่ 1" class="chk-1" @input="resetCheckBoxWeekFirst_Last();checkChange_compWeekOfMonth();" :disable="readonly" />
            <q-checkbox v-model="weekOfMonth.week2" label="สัปดาห์ที่ 2" class="chk-1" @input="resetCheckBoxWeekFirst_Last();checkChange_compWeekOfMonth();" :disable="readonly" />
            <q-checkbox v-model="weekOfMonth.week3" label="สัปดาห์ที่ 3" class="chk-1" @input="resetCheckBoxWeekFirst_Last();checkChange_compWeekOfMonth();" :disable="readonly" />
            <q-checkbox v-model="weekOfMonth.week4" label="สัปดาห์ที่ 4" class="chk-1" @input="resetCheckBoxWeekFirst_Last();checkChange_compWeekOfMonth();" :disable="readonly" />
            <q-checkbox v-model="weekOfMonth.week5" label="สัปดาห์ที่ 5" class="chk-1" @input="resetCheckBoxWeekFirst_Last();checkChange_compWeekOfMonth();" :disable="readonly" />
            <q-checkbox v-model="weekOfMonth.week6" label="สัปดาห์ที่ 6" class="chk-1" @input="resetCheckBoxWeekFirst_Last();checkChange_compWeekOfMonth();" :disable="readonly" />
            <div></div>
            <q-checkbox v-model="weekOfMonth.firstWeek" label="สัปดาห์แรกของเดือนเท่านั้น" class="chk-2" @input="resetCheckBoxWeek123456();checkChange_compWeekOfMonth();" :disable="readonly" />
            <q-checkbox v-model="weekOfMonth.lastWeek" label="สัปดาห์สุดท้ายของเดือนเท่านั้น" class="chk-2" @input="resetCheckBoxWeek123456();checkChange_compWeekOfMonth();" :disable="readonly" />
        </div>
    </div>
</template>
<script>
export default {
    //props:['dayOfWeek'],
    data(){
        return{
            readonly:false,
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
        }
    },
    methods: {
        checkChange_compWeekOfMonth(){
            this.$emit('checkChange_compWeekOfMonth',this.weekOfMonth);
        },
        resetCheckBoxWeek123456(){
            this.weekOfMonth = {
                week1:false,
                week2:false,
                week3:false,
                week4:false,
                week5:false,
                week6:false,
                firstWeek:this.weekOfMonth.firstWeek,
                lastWeek:this.weekOfMonth.lastWeek,
            };
        },
        resetCheckBoxWeekFirst_Last(){
            this.weekOfMonth = {
                week1:this.weekOfMonth.week1,
                week2:this.weekOfMonth.week2,
                week3:this.weekOfMonth.week3,
                week4:this.weekOfMonth.week4,
                week5:this.weekOfMonth.week5,
                week6:this.weekOfMonth.week6,
                firstWeek:false,
                lastWeek:false,
            };
        },        
        resetCheckBox(){
            this.weekOfMonth = {
                week1:false,
                week2:false,
                week3:false,
                week4:false,
                week5:false,
                week6:false,
                firstWeek:false,
                lastWeek:false,
            };
            this.readonly=false;
        },
        setCheckBox(inWeek){
            this.weekOfMonth = {
                week1:false,
                week2:false,
                week3:false,
                week4:false,
                week5:false,
                week6:false,
                firstWeek:false,
                lastWeek:false,
            };           
            let arr_inWeek = inWeek.split(",");
            for (let index = 0; index < arr_inWeek.length; index++) {
                const arr = arr_inWeek[index];
                if(arr=='1'){this.weekOfMonth.week1=true;}
                if(arr=='2'){this.weekOfMonth.week2=true;}
                if(arr=='3'){this.weekOfMonth.week3=true;}
                if(arr=='4'){this.weekOfMonth.week4=true;}
                if(arr=='5'){this.weekOfMonth.week5=true;}
                if(arr=='6'){this.weekOfMonth.week6=true;}
                if(arr=='12'){this.weekOfMonth.firstWeek=true;}
                if(arr=='45'){this.weekOfMonth.lastWeek=true;}
            }
            this.readonly=true;
        },        
    },
}
</script>
<style  scoped>
    .row-marg-top {
        margin-top: 15px;
    }
    .label-1 {
        padding-top: 10px;
    }
    .chk-1{
        width:110px;
    }
    .chk-2{
        width:220px;
        /* color: rgb(141, 141, 141); */
    }    
</style>