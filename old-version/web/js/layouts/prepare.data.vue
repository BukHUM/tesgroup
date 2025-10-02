<template>
    <div style="display:none;"></div>
</template>
<script>
import { mapGetters } from 'vuex';
import * as host from '../store/host';
export default {
  computed:{
    ...mapGetters({
        GetterUsers: 'users/GetterDataLogin',
        GetterDepartment: 'users/GetterDepartment',
        GetterDepartment_level: 'users/GetterDepartment_level',
    }),
  },    
    methods: {
        async load() {
            const token = (localStorage.getItem(host.tokenName)+'').replace('null','').replace('undefined','');
            if(token!=''){
                var res = false;
                await this.$store.dispatch('transection/getDataPrepare') // โหลด Prepare
                .then((d)=>{
                    if(d!=[]){
                        this.$store.commit('hospital/setHospital',d.hospital);
                        this.$store.commit('hospital/setHospital_type',d.hospitalType);
                        this.$store.commit('hospital/setPayment_type',d.hospitalPayment);
                        this.$store.commit('hospital/setParent_zone',d.parent_zone);

                        this.$store.commit('factory/setFactory',d.factory);
                        this.$store.commit('tankno/setTankNo',d.tank_no);
                        this.$store.commit('wastetype/setWasteType',d.wastetype);
                        this.$store.commit('users/setUsersAllData',d.myuser);
                        this.$store.commit('users/setUsersPathImage',d.path_image);
                        this.$store.commit('users/setDepartment',d.department);
                        this.$store.commit('transection/setCars',d.car);

                        res = this.checkPermit();
                    } else {
                        this.$store.commit('hospital/setHospital',[]);
                        this.$store.commit('hospital/setHospital_type',[]);
                        this.$store.commit('hospital/setPayment_type',[]);
                        this.$store.commit('factory/setFactory',[]);
                        this.$store.commit('tankno/setTankNo',[]);
                        this.$store.commit('wastetype/setWasteType',[]);
                        this.$store.commit('users/setUsersAllData',[]);
                        this.$store.commit('users/setUsersPathImage',[]);
                        this.$store.commit('users/setDepartment',[]);
                        this.$store.commit('transection/setCars',[]);
                        res = false;
                    }
                })
                .catch((err)=>{
                        this.$store.commit('hospital/setHospital',[]);
                        this.$store.commit('hospital/setHospital_type',[]);
                        this.$store.commit('hospital/setPayment_type',[]);
                        this.$store.commit('factory/setFactory',[]);
                        this.$store.commit('tankno/setTankNo',[]);
                        this.$store.commit('wastetype/setWasteType',[]);
                        this.$store.commit('users/setUsersAllData',[]);
                        this.$store.commit('users/setUsersPathImage',[]);
                        this.$store.commit('users/setDepartment',[]);
                        this.$store.commit('transection/setCars',[]);
                        res = false;
                });

                // this.$store.dispatch('hospital/getHospital') // โหลด โรงพยาบาล
                // .then(()=>{
                // this.$store.dispatch('hospital/getHospitalType') // โหลด ประเภทโรงพยาบาล
                // .then(()=>{
                // this.$store.dispatch('hospital/getPaymentType') // โหลด ประเภทการชำระ
                // .then(()=>{
                // this.$store.dispatch('factory/getFactory') // โหลด โรงกำจัดมูลฝอย
                // .then(()=>{
                // this.$store.dispatch('tankno/getTankNo') // โหลด เบอร์น้ำหนักถัง
                // .then(()=>{
                // this.$store.dispatch('wastetype/getWasteType') // โหลด ประเภทมูลฝอย
                // .then(()=>{
                // this.$store.dispatch('users/getUsers') // โหลด ผู้ใช้งาน
                // .then(()=>{
                // this.$store.dispatch('users/getDepartment') // โหลด ตำแหน่งงาน    
                // .then(()=>{
                // this.$store.dispatch('transection/getCars'); // โหลด ทะเบียนรถยนต์            
                // });
                // });
                // });
                // });
                // });
                // });
                // });
                // });

                return res;
            }
        },
        checkPermit(){
            var dep = this.GetterDepartment;
            var user = this.GetterUsers;
            var user_level = user[0].user_level;
            var permit_level = '';
            var res = false;
            dep.forEach(d => {
                if(user_level==d.dep_id){
                    if(d.web_login=='Y'){
                        res = true
                        var data = [];
                        data.push(d);
                        this.$store.commit('users/setDepartment_level',data);
                    }
                }
            });
            // console.log(JSON.stringify(dep));
            // console.log(JSON.stringify('GetterDepartment_level: ->' + JSON.stringify(this.GetterDepartment_level)));
            return res;
        },
    },
}
</script>