<template>
    <div class="row bg1">
        <div class="col-2 label-1">
            Day Of Week :
        </div>
        <div class="col-10">
            <q-checkbox v-model="dayOfWeek.sun" label="อาทิตย์" class="chk-1" @input="clearCheckBox();dayOfWeek.sun=true;checkChange_compDayofweek()" :disable="readonly" />
            <q-checkbox v-model="dayOfWeek.mon" label="จันทร์"  class="chk-1" @input="clearCheckBox();dayOfWeek.mon=true;checkChange_compDayofweek()" :disable="readonly" />
            <q-checkbox v-model="dayOfWeek.tue" label="อังคาร" class="chk-1" @input="clearCheckBox();dayOfWeek.tue=true;checkChange_compDayofweek()" :disable="readonly" />
            <q-checkbox v-model="dayOfWeek.wed" label="พุธ" class="chk-1" @input="clearCheckBox();dayOfWeek.wed=true;checkChange_compDayofweek()" :disable="readonly" />
            <q-checkbox v-model="dayOfWeek.thu" label="พฤหัส" class="chk-1" @input="clearCheckBox();dayOfWeek.thu=true;checkChange_compDayofweek()" :disable="readonly" />
            <q-checkbox v-model="dayOfWeek.fri" label="ศุกร์" class="chk-1" @input="clearCheckBox();dayOfWeek.fri=true;checkChange_compDayofweek()" :disable="readonly" />
            <q-checkbox v-model="dayOfWeek.sat" label="เสาร์" class="chk-1" @input="clearCheckBox();dayOfWeek.sat=true;checkChange_compDayofweek()" :disable="readonly" />
        </div>
    </div>
</template>
<script>
export default {
    //props:['dayOfWeek'],
    data(){
        return{
            readonly:false,
            dayOfWeek:{
                sun:false,
                mon:false,
                tue:false,
                wed:false,
                thu:false,
                fri:false,
                sat:false,
            },
        }
    },
    methods: {
        checkChange_compDayofweek(){
            if(this.dayOfWeek.sun==true){this.dayOfWeek = {sun:true,mon:false,tue:false,wed:false,thu:false,fri:false,sat:false,};}
            if(this.dayOfWeek.mon==true){this.dayOfWeek = {sun:false,mon:true,tue:false,wed:false,thu:false,fri:false,sat:false,};}
            if(this.dayOfWeek.tue==true){this.dayOfWeek = {sun:false,mon:false,tue:true,wed:false,thu:false,fri:false,sat:false,};}
            if(this.dayOfWeek.wed==true){this.dayOfWeek = {sun:false,mon:false,tue:false,wed:true,thu:false,fri:false,sat:false,};}
            if(this.dayOfWeek.thu==true){this.dayOfWeek = {sun:false,mon:false,tue:false,wed:false,thu:true,fri:false,sat:false,};}
            if(this.dayOfWeek.fri==true){this.dayOfWeek = {sun:false,mon:false,tue:false,wed:false,thu:false,fri:true,sat:false,};}
            if(this.dayOfWeek.sat==true){this.dayOfWeek = {sun:false,mon:false,tue:false,wed:false,thu:false,fri:false,sat:true,};}
            this.$emit('checkChange_compDayofweek',this.dayOfWeek);
        },
        clearCheckBox(){
            this.dayOfWeek = {sun:false,mon:false,tue:false,wed:false,thu:false,fri:false,sat:false,};
        },
        resetCheckBox(){
            this.clearCheckBox();
            this.readonly=false;
            this.checkChange_compDayofweek();
        },
        setCheckBox(inDay){
            this.dayOfWeek = {
                sun:false,
                mon:false,
                tue:false,
                wed:false,
                thu:false,
                fri:false,
                sat:false,
            };            
            let arr_inday = inDay.split(",");
            for (let index = 0; index < arr_inday.length; index++) {
                const arr = arr_inday[index];
                if(arr=='1'){this.dayOfWeek.sun=true;}
                if(arr=='2'){this.dayOfWeek.mon=true;}
                if(arr=='3'){this.dayOfWeek.tue=true;}
                if(arr=='4'){this.dayOfWeek.wed=true;}
                if(arr=='5'){this.dayOfWeek.thu=true;}
                if(arr=='6'){this.dayOfWeek.fri=true;}
                if(arr=='7'){this.dayOfWeek.sat=true;}
            }
            this.readonly=true;
        },
    },
}
</script>
<style  scoped>
    .label-1 {
        padding-top: 10px;
    }
    .chk-1{
        width:110px;
    }
</style>