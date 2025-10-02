<template>
    <div >
        <div :class="classObject1">
            <q-select
            :readonly="readonly"
            filled
            v-model="selected_data"
            use-input
            hide-selected
            fill-input
            input-debounce="0"
            :options="options_data"
            @filter="filterFn_data"
            dense
            emit-value
            map-options            
            :label="title"
            >
            <template v-slot:no-option>
                <q-item>
                <q-item-section class="text-grey">
                    ไม่พบข้อมูล
                </q-item-section>
                </q-item>
            </template>
            </q-select>
            <!-- {{selected_data}} -->
        </div>

        <div :class="classObject2">
            <q-select
                :readonly="readonly"
                filled
                v-model="selected_tankno"
                :options="options_data"
                :label="title"
                multiple
                emit-value
                map-options
                dense
            >
                <template v-slot:option="scope">
                <q-item
                    v-bind="scope.itemProps"
                    v-on="scope.itemEvents"
                >
                    <q-item-section>
                    <q-item-label v-html="scope.opt.label" ></q-item-label>
                    </q-item-section>
                    <q-item-section side>
                    <q-toggle v-model="selected_tankno" :val="scope.opt.value"/>
                    </q-item-section>
                </q-item>
                </template>
            </q-select>
            <!-- {{selected_tankno}} -->
        </div>

    </div>
</template>
<script>
import { mapGetters } from 'vuex';
import * as myfunc from '../../store/myfunc';
import { Loading,QSpinnerGears } from 'quasar';
export default {
    props:[
        'name',
    ],
    computed: {
        ...mapGetters({
            GetterHospital: 'hospital/GetterHospital',
            GetterFactory:  'factory/GetterFactory',
            GetterUsers:    'users/GetterUsers',
            GetterWasteType:'wastetype/GetterWasteType',
            GetterCars:     'transection/GetterCars',
            GetterTankNo:   'tankno/GetterTankNo',
        }),
    },
    data() {
        return {
            readonly:false,
            title:'เลือก...',
            selected_tankno:[],
            selected_data:'',
            all_data:'',
            options_data:[],
            classObject1:'',
            classObject2:'',
        }
    },
    mounted() {
        //this.fetch_driver();
        if(this.name=='hospital'){this.fetch_hospital()}
        if(this.name=='factory'){this.fetch_factory()}
        if(this.name=='wastetype'){this.fetch_wastetype()}
        if(this.name=='driver'){this.fetch_driver()}
        if(this.name=='worker'){this.fetch_worker()}
        if(this.name=='car'){this.fetch_cars()}
        if(this.name=='tankno'){this.fetch_tankno();}
    },
    methods: {
        fetch_hospital(){
            this.classObject1='';
            this.classObject2='hide';
            
            let d = this.GetterHospital.filter(data => data.inactive == 0);;
            this.all_data = [''];
            for(let i=0;i<d.length;i++){
                //let data = d[i].hospital_name;
                let data ={label:d[i].hospital_name+'',value:d[i].id+''};
                this.all_data.push(data);
            }
            this.options_data = this.all_data;
        },
        fetch_factory(){
            this.classObject1='';
            this.classObject2='hide';
            let d = this.GetterFactory.filter(data => data.inactive == 0);;
            this.all_data = [''];
            for(let i=0;i<d.length;i++){
                //let data = d[i].shot_name;
                let data ={label:d[i].shot_name+'',value:d[i].id+''};
                this.all_data.push(data);
            }
            this.options_data = this.all_data;
        },
        fetch_wastetype(){
            this.classObject1='';
            this.classObject2='hide';
            let d = this.GetterWasteType.filter(data => data.inactive == 0);
            this.all_data = [''];
            for(let i=0;i<d.length;i++){
                //let data = d[i].waste_name;
                let data ={label:d[i].waste_name+'',value:d[i].id+''};
                this.all_data.push(data);
            }
            this.options_data = this.all_data;
        },
        fetch_driver(){
            this.classObject1='';
            this.classObject2='hide';
            let d = this.GetterUsers.filter(data => data.inactive == 0).filter(data => data.user_level == '501');
            this.all_data = [''];
            for(let i=0;i<d.length;i++){
                //let data = d[i].full_name;
                let data ={label:d[i].full_name+'',value:d[i].id+''};
                this.all_data.push(data);
            }
            this.options_data = this.all_data;
        },
        fetch_worker(){
            this.classObject1='';
            this.classObject2='hide';
            let d = this.GetterUsers.filter(data => data.inactive == 0).filter(data => data.user_level == '101');
            this.all_data = [''];
            for(let i=0;i<d.length;i++){
                //let data = d[i].full_name;
                let data ={label:d[i].full_name+'',value:d[i].id+''};
                this.all_data.push(data);
            }
            this.options_data = this.all_data;
        },
        fetch_cars(){
            this.classObject1='';
            this.classObject2='hide';
            let d = this.GetterCars.filter(data => data.inactive == 0);
            this.all_data = [''];
            for(let i=0;i<d.length;i++){
                //let data = d[i].car_no;
                let data ={label:d[i].car_no+'',value:d[i].id+''};
                this.all_data.push(data);
            }
            this.options_data = this.all_data;
        },
        fetch_tankno(){
            this.classObject1='hide';
            this.classObject2='';
            let d = this.GetterTankNo.filter(data => data.inactive == 0);
            this.all_data = [];
            for(let i=0;i<d.length;i++){
                let data ={label:d[i].tank_weight+'',value:d[i].id+''};
                this.all_data.push(data);
            }
            this.options_data = this.all_data;
        },
        conv_selected_tankno(){
            let data = '';
            console.log(this.selected_tankno);
            this.selected_tankno.forEach((value, index) => {
                if(data!=''){data += ',';}
                data += value+'';
            });
            return data;
        },

        getLabelOption(){
            let label = "";
            this.options_data.forEach(d => {
                if(d.value==this.selected_data){
                    label = d.label;
                }
            });
            return label;
        },
        getLabelOptionTankNo(){
            let label = '';
            this.selected_tankno.forEach((value, index) => {
                this.options_data.forEach(d => {
                    if(d.value==value){
                        if(label!=''){label += ',';}
                        label += d.label+'';
                    }
                });                
            });
            return label;
        },        
      



        filterFn_data (val, update, abort) {
            update(() => {
                const needle = val.toLowerCase()
                this.options_data = this.all_data.filter(v => (v.label+'').toLowerCase().indexOf(needle) > -1)
            })
        },
    },
}
</script>
<style scoped>
.hide{
    display: none;
}
.visible{
    
}
</style>