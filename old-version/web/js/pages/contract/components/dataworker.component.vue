<template>
  <div>
    <div class="row">
      <div class="col-6 padd-right-1">
        <q-input
          type="time"
          standout="bg-teal text-white"
          v-model="time_in"
          label="เวลาเข้า"
          dense
        />
      </div>
      <div class="col-6">
        <q-input
          type="time"
          standout="bg-teal text-white"
          v-model="time_out"
          label="เวลาออก"
          dense
        />
      </div>
    </div>

    <br />

    <div class="row">
      <div class="col-6 padd-right-1">
        <myselect ref="wastetype"></myselect>
      </div>
      <div class="col-6">
        <myselect ref="factory"></myselect>
      </div>
    </div>

    <br />

    <div class="row">
      <div class="col-6 padd-right-1">
        <myselect ref="driver"></myselect>
      </div>
      <div class="col-6">
        <myselect ref="car"></myselect>
        <!-- <q-input standout="bg-teal text-white" v-model="transection.ref_no" dense label="ทะเบียนรถ"  /> -->
      </div>
    </div>

    <br />

    <div class="row">
      <div class="col-6 padd-right-1">
        <myselect ref="worker1"></myselect>
      </div>
      <div class="col-6">
        <myselect ref="worker2"></myselect>
      </div>
    </div>

    <br />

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
        <!-- <q-input type="number" v-model="qty" standout="bg-teal text-white" dense label="จำนวนถัง"  /><br> -->
      </div>
      <div class="col-6">
        <myselect ref="tankno"></myselect>
      </div>
    </div>    

    <br />
  </div>
</template>
<script>
import { mapGetters } from "vuex";
import * as myfunc from "../../../store/myfunc";
import { Loading, QSpinnerGears } from "quasar";
import myselect from "../../transection/select.component";
export default {
  components: {
    myselect,
  },
  data() {
    return {
      contract: {
        id: "",
        contract_no: "",
        hos_id: "",
        weight: "",
        start_weight: "",
        note: "",
        start_date: "",
        end_date: "",
        limit_month_kg: "",
        alert_weight: "",
        alert_day: "",
        alert_at: "",
        gen_from_date: "",
        gen_to_date: "",
        driver_id: "",
        worker_id1: "",
        worker_id2: "",
        worker_id3: "",
        worker_id4: "",
        worker_id5: "",
        car_id: "",
        waste_type_id: "",
        factory_id: "",
        time_in: "",
        time_out: "",
        arr_chk: "",
        inactive: true,
      },
      time_in: "",
      time_out: "",
      qty:"",
    };
  },
  computed: {
    ...mapGetters({
      GetterUsers: "users/GetterUsers",
      GetterContractHospital: "hospital/GetterContractHospital",
    }),
  },
  mounted() {
      
  },
  methods: {
    fetchDataInDialog(d) {
      this.contract = d;
      myfunc.timeout(100).then((res) => {
        this.$refs.factory.fetch_factory();
        this.$refs.wastetype.fetch_wastetype();
        this.$refs.driver.fetch_driver();
        this.$refs.worker1.fetch_worker();
        this.$refs.worker2.fetch_worker();
        this.$refs.worker3.fetch_worker();
        this.$refs.worker4.fetch_worker();
        // this.$refs.worker5.fetch_worker();
        this.$refs.car.fetch_cars();
        this.$refs.tankno.fetch_tankno();

        this.$refs.factory.title = "เลือกโรงกำจัดมูลฝอย";
        this.$refs.wastetype.title = "เลือกประเภทมูลฝอย";
        this.$refs.driver.title = "เลือกพนักงานขับรถ";
        this.$refs.worker1.title = "เลือกพนักงานเก็บขน1";
        this.$refs.worker2.title = "เลือกพนักงานเก็บขน2";
        this.$refs.worker3.title = "เลือกพนักงานเก็บขน3";
        this.$refs.worker4.title = "เลือกพนักงานเก็บขน4";
        // this.$refs.worker5.title = "เลือกพนักงานเก็บขน5";
        this.$refs.car.title = "เลือกรถทะเบียน";
        this.$refs.tankno.title = 'เลือกน้ำหนักถัง';

        this.$refs.factory.selected_data = d.factory_id;
        this.$refs.wastetype.selected_data = d.waste_type_id;
        this.$refs.driver.selected_data = d.driver_id;
        this.$refs.worker1.selected_data = d.worker_id1;
        this.$refs.worker2.selected_data = d.worker_id2;
        this.$refs.worker3.selected_data = d.worker_id3;
        this.$refs.worker4.selected_data = d.worker_id4;
        this.$refs.car.selected_data = d.car_id;
        this.qty = d.qty;

        let tankno = [];
        const arr = (d.tank_ids+'').split(',');
        for(let i=0; i<arr.length; i++){
          // tankno.push(parseInt(arr[i]));
          tankno.push(arr[i].toString());
        }
        this.$refs.tankno.selected_tankno=tankno;

        this.time_in = d.time_in;
        this.time_out = d.time_out;
      });
    },
    getID(name){
        name = (name+'').toLowerCase();
        if(name=='wastetype'){return  this.$refs.wastetype.selected_data;}
        if(name=='factory'){return  this.$refs.factory.selected_data;}
        if(name=='driver'){return  this.$refs.driver.selected_data;}
        if(name=='worker1'){return  this.$refs.worker1.selected_data;}
        if(name=='worker2'){return  this.$refs.worker2.selected_data;}
        if(name=='worker3'){return  this.$refs.worker3.selected_data;}
        if(name=='worker4'){return  this.$refs.worker4.selected_data;}
        if(name=='car'){return  this.$refs.car.selected_data;}
        if(name=='timein'){return  this.time_in;}
        if(name=='timeout'){return  this.time_out;}
        if(name=='tankno'){return  this.$refs.tankno.conv_selected_tankno();}
        if(name=='qty'){return  this.qty;}
    }
  },
};
</script>
<style scoped>
.padd-right-1 {
  padding-right: 10px;
}
</style>