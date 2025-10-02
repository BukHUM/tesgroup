<template>
    <div>
        <div class="dv-content-buyitem">
          <q-table
            title="ประวัติการบันทึกข้อมูล"
            :data="dataQrCode"
            :columns="columnsQrCode"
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

                  <!-- <q-btn class="btn-edit" size="sm" round color="positive"  @click="generateQRCODE_BIN(props.row.id)" >
                    <q-icon name="img:statics/my-icons/qr_code.svg" />
                    <q-tooltip>QRCODE</q-tooltip>
                  </q-btn> -->

                  <q-btn class="btn-edit" size="sm" round color="positive"  @click="generateQRCODE_BIN(props.row)" >
                    <q-icon name="img:statics/my-icons/qr_code.svg" />
                    <q-tooltip>พิมพ์คิวอาร์โค้ด</q-tooltip>
                  </q-btn>                  

                  <q-btn class="btn-edit" size="sm" round color="negative" icon="delete" @click="gen_lot=props.row.gen_lot;secondDialog=true;" >
                    <q-tooltip>ลบรายการ</q-tooltip>
                  </q-btn>

                  <q-btn class="btn-edit" size="sm" round color="primary" icon="create" @click="editData(props.row)" >
                    <q-tooltip>แก้ไขรายการ</q-tooltip>
                  </q-btn>
                </q-td>
              </q-tr>
            </template>
          </q-table>          
        </div>

        <!-- ------------------------------------------ Dialog ------------------------------------------------------- -->
        <q-dialog v-model="secondDialog" persistent transition-show="scale" transition-hide="scale">
          <q-card class="bg-teal text-white" style="width: 300px">
            <q-card-section>
              <div class="text-h6">ลบข้อมูล</div>
            </q-card-section>

            <q-card-section class="q-pt-none">
              ยืนยันลบข้อมูลหรือไม่ !!!
            </q-card-section>

            <q-card-actions align="right" class="bg-white text-teal">
              <q-btn flat label="ยืนยัน" color="primary" @click="deleteData();secondDialog=false;" />
              <q-btn flat label="ย้อนกลับ" class="cancel" v-close-popup />
            </q-card-actions>
          </q-card>
        </q-dialog>
        <!-- -------------------------------------------------------------------------------------------------------- -->


    </div>
</template>
<script>
import * as colmn from './columns.js';
import { Loading,QSpinnerGears } from 'quasar';
export default {
    data(){
        return{
            dataQrCode: [],
            columnsQrCode: [],
            secondDialog:false,
            gen_lot:'',
        }
    },
    methods: {
        editData(data){
          this.$emit('editClick', data);
        },
        getData(data){
          this.columnsQrCode = colmn.ColumnQrCode();
          this.dataQrCode = data;
        },
        deleteData(){
          let param = { "gen_lot" : this.gen_lot };
          Loading.show();
          this.$store.dispatch('buyitem/deleteData',param)
          .then(res=>{
            if(res.fnsuccess=='true'){
              Loading.hide();
              this.dataQrCode=res.data;
              this.$emit('deleteClick', '');
            } else {
              Loading.hide();
              //alert(res.msg);
              alert('เกิดผิดพลาด ไม่สามารถลบรายการได้!!!');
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
.dv-content-buyitem{
  margin-top: 3px;
  min-height: 300px;
  /* background-color: rgb(238, 238, 238); */
}
</style>

// ------- standard style --------
<style scoped>
.my-page{
    padding-top: 30px;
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
  width:180px;
}
.dv-txt-search{
  display:inline-block;
  margin-left:15px;
  position: relative;
  /* top: 5px; */
  width:calc(100% - 195px);
  margin-bottom: 10px;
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
// ------- standard style --------