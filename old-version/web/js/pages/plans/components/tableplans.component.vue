<template>
    <div class="bg1 bg2 style-bottom">
        <div class="body">
        <table>
            <tr>
                <th>เลขที่อ้างอิง</th>
                <th>โรงพยาบาล</th>
                <th>พนักงานขับรถ</th>
                <th>โรงงานกำจัด</th>
                <th></th>
            </tr>
            <tr v-for="(d,index) in datas" :key="index">
                <td class="col-1">{{d.ref_no}}</td>
                <td class="col-2">{{d.hos_name}}</td>
                <td class="col-3">{{d.driver_name}}</td>
                <td class="col-4">{{d.fac_name}}</td>
                <td class="col-5 text-center">
                    <i v-if="d.isedit!='Y'" @click="btnVIEWclick(index)" class="material-icons icon icon-edit">search</i>
                    <!-- <i v-if="d.isedit=='Y'" @click="btnDELETEclick(index)" class="material-icons icon icon-del">delete_forever</i> -->
                    <i v-if="d.isedit=='Y'" @click="btnEDITclick(index)" class="material-icons icon icon-del">description</i>
                </td>
            </tr>
        </table>

        </div>

        <!-- <br><br><br>
        {{GetterPlansTransport}} -->
    </div>
</template>
<script>
import { mapGetters } from 'vuex';
export default {
    computed: {
      ...mapGetters({
            GetterPlansTransport: 'planstransport/GetterPlansTransport',
            GetterHospital: 'hospital/GetterHospital',
            GetterFactory:  'factory/GetterFactory',
            GetterUsers:    'users/GetterUsers',          
      }),
    },
    data() {
        return {
            datas:[{}
                // {
                //     ref_no:'01-123456',
                //     hos_name:'01-123456',
                //     driver_name:'01-123456',
                //     fac_name:'01-123456',
                // },
                // {
                //     ref_no:'01-123456',
                //     hos_name:'01-123456',
                //     driver_name:'01-123456',
                //     fac_name:'01-123456',
                // },
                // {
                //     ref_no:'01-123456',
                //     hos_name:'01-123456',
                //     driver_name:'01-123456',
                //     fac_name:'01-123456',
                // },
                // {
                //     ref_no:'01-123456',
                //     hos_name:'01-123456',
                //     driver_name:'01-123456',
                //     fac_name:'01-123456',
                // },
                // {
                //     ref_no:'01-123456',
                //     hos_name:'01-123456',
                //     driver_name:'01-123456',
                //     fac_name:'01-123456',
                // },
            ]
        }
    },
    methods: {
        fetch_data(){
            this.datas = JSON.parse(JSON.stringify(this.GetterPlansTransport));
            for (let index = 0; index < this.datas.length; index++) {
                const row = this.datas[index];
                this.datas[index].hos_name = this.getHosName(row.hospital_id);
                this.datas[index].driver_name = this.getUserName(row.driver_id);
                this.datas[index].fac_name = this.getFactoryName(row.factory_id);
            }
            if(this.datas.length <= 0){this.datas=[{}];}
        },
        getHosName(id){
            for (let index = 0; index < this.GetterHospital.length; index++) {
                const row = this.GetterHospital[index];
                //console.log(row);
                if(row.id==id){
                    return row.hospital_name;
                    break;
                }
            }
            return '';
        },
        getUserName(id){
            for (let index = 0; index < this.GetterUsers.length; index++) {
                const row = this.GetterUsers[index];
                if(row.id==id){
                    return row.full_name;
                    break;
                }
            }
            return '';
        },
        getFactoryName(id){
            for (let index = 0; index < this.GetterFactory.length; index++) {
                const row = this.GetterFactory[index];
                if(row.id==id){
                    return row.full_name;
                    break;
                }
            }
            return '';
        },              
        btnDELETEclick(index){
            // alert('ไม่สามารถลบแผนงานได้!!! ต้องได้รับการอนุมัติก่อน!!!');
        },
        btnVIEWclick(index){
            if(this.datas[index].id+''=='undefined'){return null;}
            this.$emit('viewData',this.datas[index]);
        },
        btnEDITclick(index){
            if(this.datas[index].id+''=='undefined'){return null;}
            this.$emit('editData',this.datas[index]);
        },        
        returnData(index){
            if(this.datas[index].id+''=='undefined'){return null;}
            this.$emit('returnData',this.datas[index]);
        },

    },
}
</script>
<style scoped>
    .dv-icon{
        display: inline-block;
        width: 18px;
    }
    table{
        border-collapse: collapse;
    }
    .bg0{
        background: none;
    }
    .body{
        padding-top: 8px;
        padding-bottom: 8px;
        width: 1000px;
        overflow: auto;
        color: rgb(99, 99, 99);
    }
    th{
        font-size: 12pt;
        color: rgba(99, 99, 99, 0.75);
        background: rgba(231, 231, 231, 0.45);
        border: solid 1px rgb(230, 230, 230);
    }
    td{
        padding-left: 5px;
        font-size: 9pt;
        border: solid 1px rgb(230, 230, 230);
    }
    tr:hover td{
        background: rgba(0, 162, 255, 0.05);
    }
    .col-1{
        width:150px;
    }
    .col-2{
        width:350px;
    }
    .col-3{
        width:160px;
    }
    .col-4{
        width:250px;
    }
    .col-5{
        padding: 0px 5px;
        width:55px;
    }
    .icon-del{
        color: rgb(255, 72, 0);
        margin-left: -2px;
    }
    .icon-edit{
        color: rgb(0, 174, 255);
    }
    .icon{
        font-size: 14pt;
        cursor: pointer;
    }
    .icon:hover{
        position: relative;
        height: 0;
        width: 20px;
        font-size: 24pt;
    }
</style>