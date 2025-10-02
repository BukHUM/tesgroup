<template>
    <q-page>
        <div class="my-page">
            <div class="q-pa-md">

              <div class="dv-btn-new">
                <q-btn class="btn-new" round color="secondary" icon="add" size="lg" @click="addNewData()" >
                  <q-tooltip>เพิ่มรายการใหม่</q-tooltip>                
                </q-btn>
              </div>

              <div style="text-align: left; height:0px; position: relative; z-index:9; width: 100%; left:230px; top:15px; ">
                <div class="dv-select-search">
                    <q-select dense filled v-model="searchCOL" :options="options_search" label="ค้นหา" />
                </div>
                <div class="dv-txt-search">
                    <q-input standout="bg-teal text-white" v-model="txtSearch" dense label="ข้อความ" @change="getData()"  />
                </div>
              </div>


              <q-table
                title="เบอร์,น้ำหนัก ถังมูลฝอย"
                :data="data"
                :columns="columns"
                row-key="id"
              >

                <template v-slot:header="props">
                  <q-tr :props="props">
                    <q-th
                      v-for="col in props.cols"
                      :key="col.name"
                      :props="props"
                    >
                      {{ col.label }}
                    </q-th>
                    <q-th auto-width />
                  </q-tr>
                </template>

                <template v-slot:body="props">
                  <q-tr :props="props">
                    <q-td
                      v-for="col in props.cols"
                      :key="col.name"
                      :props="props"
                    >
                        <div :class="props.row.inactive==false ? 'inactive-false':''">{{col.value}}</div>
                    </q-td>
                    <q-td auto-width>
                      <q-btn class="btn-edit" size="sm" round color="primary" icon="create" @click="editData(props.row)" >
                        <q-tooltip>แก้ไขรายการ</q-tooltip>
                      </q-btn>
                    </q-td>
                  </q-tr>
                </template>
              </q-table>
            </div>
        </div>

        <!-- ------------------------------------------ Dialog ------------------------------------------------------- -->
        <q-dialog v-model="openedDialog" persistent >
          <q-card style="width: 700px; max-width: 80vw;">
            <q-card-section class="row items-center q-pb-none">
              <div class="text-h6">ข้อมูลเบอร์,น้ำหนักถังมูลฝอย ({{actMode}})</div>
              <q-space />
              <q-btn icon="close" flat round dense v-close-popup />
            </q-card-section>            

            <q-separator />

            <q-card-section style="max-height: 60vh;" class="scroll">
              <!-- <p v-for="n in 15" :key="n">Lorem ipsum dolor sit amet consectetur adipisicing elit. Rerum repellendus sit voluptate voluptas eveniet porro. Rerum blanditiis perferendis totam, ea at omnis vel numquam exercitationem aut, natus minima, porro labore.</p> -->
              <q-input standout="bg-teal text-white" v-model="tankno.tank_no" dense label="ชื่อย่อโรงกำจัด"  /><br>
              <q-input standout="bg-teal text-white" v-model="tankno.tank_weight" dense label="ชื่อเต็มโรงกำจัด"  /><br>
              <q-input standout="bg-teal text-white" v-model="tankno.note" dense label="หมายเหตุ"  /><br>
              
              <q-toggle size="lg" v-model="tankno.inactive" class="q-toggle" />
              <q-input standout="bg-teal text-white" v-model="tankno.inactive" dense label="สถานะใช้งาน" style="width:150px;" readonly />
            </q-card-section>

            <q-separator />

            <q-card-actions align="right">
              <!-- <q-btn flat label="บันทึกข้อมูล" color="primary" v-close-popup />
              <q-btn flat label="ยกเลิกการบันทึก" class="cancel" v-close-popup /> -->
              <q-btn flat label="บันทึกข้อมูล" color="primary" @click="secondDialog=true"/>
              <q-btn flat label="ยกเลิกการบันทึก" class="cancel" v-close-popup/>
            </q-card-actions>
          </q-card>
        </q-dialog>
        <!-- -------------------------------------------------------------------------------------------------------- -->


        <!-- ------------------------------------------ Dialog ------------------------------------------------------- -->
        <q-dialog v-model="secondDialog" persistent transition-show="scale" transition-hide="scale">
          <q-card class="bg-teal text-white" style="width: 300px">
            <q-card-section>
              <div class="text-h6">บันทึกข้อมูล</div>
            </q-card-section>

            <q-card-section class="q-pt-none">
              ยืนยันการบันทึกข้อมูล คลิก ยืนยัน !!!
            </q-card-section>

            <q-card-actions align="right" class="bg-white text-teal">
              <q-btn flat label="ยืนยัน" color="primary" @click="saveData();secondDialog=false;" />
              <q-btn flat label="ย้อนกลับ" class="cancel" v-close-popup />
            </q-card-actions>
          </q-card>
        </q-dialog>
        <!-- -------------------------------------------------------------------------------------------------------- -->


    </q-page>
</template>

<script>
import { mapGetters } from 'vuex';
import * as myfunc from '../../store/myfunc';
import { Loading,QSpinnerGears } from 'quasar';
export default {
    data() {
        return {
          actMode: '',
          openedDialog: false,
          secondDialog: false,
          txtSearch:'',
          columns: [
              {
              name: 'tank_no',
              required: true,
              label: 'เบอร์ถังมูลฝอย',
              align: 'left',
              field: 'tank_no',
              //field: row => row.hospital_code,
              //format: val => `${val}`,
              sortable: true,
              style: 'width: 200px',
              },
              {
              name: 'tank_weight',
              align: 'right',
              label: 'น้ำหนักถังมูลฝอย',
              field: 'tank_weight',
              sortable: true,
              classes: 'col-hospital-name',
              style: 'width: 100px',              },
              {
              name: 'note',
              align: 'left',
              label: 'หมายเหตุ',
              field: 'note',
              sortable: true,
              classes: 'col-hospital-name',
              },
              
            //   {
            //   name: 'factory_code',
            //   align: 'left',
            //   label: 'รหัสโรงกำจัด',
            //   field: 'factory_code',
            //   sortable: true,
            //   classes: 'col-zone-id',
            //   style: 'width: 50px',
            //   },

              // {
              // name: 'iron',
              // label: 'Iron (%)',
              // field: 'iron',
              // sortable: true,
              // sort: (a, b) => parseInt(a, 10) - parseInt(b, 10)
              // }
          ],
          data: [],
          tankno:{
            tank_no: '', 
            tank_weight: '', 
            note: '', 
            inactive: true, 
          },
          searchCOL:'เบอร์ถังมูลฝอย',
          options_search:['เบอร์ถังมูลฝอย','น้ำหนักถังมูลฝอย'],
      }
    },
    computed: {
      ...mapGetters({
          GetterTankNo: 'tankno/GetterTankNo',
      }),
    },
    mounted() {
      document.getElementById('headerPageNAME').innerHTML = 'เบอร์,น้ำหนักถังมูลฝอย';
      this.getData();
    },
    methods: {
      getData(){
        this.filterFn_searchData();
        for(let i=0;i<this.data.length;i++){
          if(this.data[i].inactive+''=='0'){this.data[i].inactive=true;}
          if(this.data[i].inactive+''=='1'){this.data[i].inactive=false;}
        }
      },      
      addNewData(){
        this.actMode='สร้างใหม่';
        this.tankno = {
            tank_no: '', 
            tank_weight: '', 
            note: '', 
            inactive: true, 
        };
        this.openedDialog = true;
      },
      editData(d){
        this.actMode='แก้ไข';
        this.tankno = {
            id: d.id,
            tank_no: d.tank_no, 
            tank_weight: d.tank_weight, 
            note: d.note, 
            inactive: d.inactive, 
          };
        console.log(this.tankno);
        this.openedDialog = true;
      },
      toggle(v){
        if(v+''=='0'){ return true; }
        if(v+''=='1'){ return false; }
      },
      filterFn_searchData(){
        if(this.GetterTankNo.length<=0){
          console.log('data is empty!!!. Please check data in LayoutPage.');
          this.$router.push('/');
        };
        let col = this.searchCOL;
        let txt = this.txtSearch.trim();
        //let data = [];
        if(txt==''){
          this.data = this.GetterTankNo;
        }else{
          switch(col){
            case 'เบอร์ถังมูลฝอย':
              this.data = this.GetterTankNo.filter(function(d){if(d.tank_no.indexOf(txt)==-1){return false;}else{return true}});
              break;
            case 'น้ำหนักถังมูลฝอย':
              this.data = this.GetterTankNo.filter(function(d){if((d.tank_weight+'').indexOf(txt)==-1){return false;}else{return true}});
              break;
          };
        }
        //this.data = data;
      },
      saveData(){
        let tankno = JSON.parse(JSON.stringify(this.tankno));
        tankno.inactive = tankno.inactive==true ? 0:1;
        console.log(tankno);
        Loading.show();
        this.$store.dispatch('tankno/saveData',tankno)
        .then(res=>{
          if(res.fnsuccess=='true'){
            this.secondDialog=false;
            this.openedDialog=false;
            this.$store.dispatch('tankno/getTankNo')
            .then(res=>{Loading.hide();this.getData();})
            .catch(err=>{Loading.hide();alert(JSON.stringify(err));});

          } else {
            Loading.hide();
            //alert(res.msg);
            alert(JSON.stringify(res));
          }
        })
        .catch(err=>{
          Loading.hide();
          alert(JSON.stringify(err));
        })
      },


    },
}
</script>

<style scoped>
.my-page{
    padding-top: 30px;
}

.col-hospital-code{
    width: 50px;
}
.col-zone-id{
    max-width: 50px;
}
.col-tel{
    max-width: 100px;
}
.q-toggle{
  position:absolute;
  left:95px;
  margin-top: -5px;
  z-index:1
}
.cancel{
  color:rgb(255, 140, 140);
}
.dv-btn-new{
  position: relative;
  z-index: 1;
  text-align:right;
  padding-right:15px;
  height: 0px;
  } .btn-new{
    margin-top:15px;
}
.btn-edit{
  margin-right:15px;
}
.padding-left-1{
  padding-left:15px;
  width:70%;
}
.inactive-false{
    color: rgb(209, 209, 209);
}
.dv-select-search{
  display:inline-block;
  width:150px;
}
.dv-txt-search{
  display:inline-block;
  margin-left:15px;
  width:calc(100% - 500px);
}
</style>




<style lang="sass">
.my-sticky-header-column-table
  /* height or max-height is important */
  /*height: 75vh*/

  /* specifying max-width so the example can
    highlight the sticky column on any browser window */
  /*max-width: 600px*/
  width: 100%

  td:first-child
    /* bg color is important for td; just specify one */
    background-color: #c1f4cd !important

  tr th
    position: sticky
    /* higher than z-index for td below */
    z-index: 2
    /* bg color is important; just specify one */
    background: #fff

  /* this will be the loading indicator */
  thead tr:last-child th
    /* height of all previous header rows */
    top: 48px
    /* highest z-index */
    z-index: 3
  thead tr:first-child th
    top: 0
    z-index: 1
  tr:first-child th:first-child
    /* highest z-index */
    z-index: 3

  td:first-child
    z-index: 1

  td:first-child, th:first-child
    position: sticky
    left: 0
</style>