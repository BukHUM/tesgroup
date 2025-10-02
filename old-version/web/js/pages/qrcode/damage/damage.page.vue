<template>
    <q-page class="font-color">
        <div class="my-page">
            <div class="q-pa-md">
                <div class="title center">
                    รายการถังชำรุด / แจ้งจำหน่าย
                </div>


                <div style="margin-top:30px;"><!-- TABLE -->
                    <div style="text-align: left; height:0px; position: absolute; z-index:9; margin-left: 300px;margin-top: 10px; max-width: 650px;">
                        <div class="dv-select-search">
                            <q-select dense filled v-model="searchCOL" :options="options_search" label="ค้นหา" />
                        </div>
                        <div class="dv-txt-search" style="width:450px;">
                            <q-input standout="bg-teal text-white" v-model="txtSearch" dense label="ข้อความ" @change="getData()"  />
                        </div>
                    </div>
                    <q-table
                        title="รายการถังชำรุด / แจ้งจำหน่าย"
                        :data="datas"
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


                            <q-btn class="btn-edit" size="sm" round color="orange" icon="camera_alt" @click="PreviewImage(props.row)" >
                                <!-- <q-icon name="img:statics/my-icons/qr_code.svg" /> -->
                                <q-tooltip>ดูรูปภาพประกอบ</q-tooltip>
                            </q-btn>
                            <q-btn v-if="props.row.status!=3 || permission=='99'" class="btn-edit" size="sm" round color="negative" icon="clear" @click="qrid=props.row.id;status=0;openedDialog=true;" >
                                <!-- <q-icon name="img:statics/my-icons/qr_code.svg" /> -->
                                <q-tooltip>ยกเลิกรายการแจ้ง</q-tooltip>
                            </q-btn>
                            <q-btn v-if="props.row.status==1 && permission!='99'" class="btn-edit" size="sm" round color="primary" icon="done" @click="qrid=props.row.id;status=2;openedDialog=true;" >
                                <q-tooltip>ยืนยันตรวจสอบเรียบร้อยแล้ว</q-tooltip>
                            </q-btn>
                            <q-btn v-if="props.row.status==2 && permission!='99'" class="btn-edit" size="sm" round color="primary" icon="hourglass_empty" >
                                <q-tooltip>รออนุมัติ</q-tooltip>
                            </q-btn>
                            <q-btn v-if="props.row.status==2 && permission=='99'" class="btn-edit" size="sm" round color="positive" icon="done_outline" @click="qrid=props.row.id;status=3;openedDialog=true;" >
                                <q-tooltip>อนุมัติมูลการจำหน่าย</q-tooltip>
                            </q-btn>
                            <q-btn v-if="props.row.status==3" class="btn-edit" size="sm" round color="primary" icon="spellcheck" >
                                <q-tooltip>อนุมัติแล้ว</q-tooltip>
                            </q-btn>
                            </q-td>
                        </q-tr>
                        </template>
                    </q-table>
                </div> <!-- TABLE -->



                <!-- ------------------------------------------ Dialog ------------------------------------------------------- -->
                <q-dialog v-model="secondDialog" persistent transition-show="scale" transition-hide="scale">
                    <q-card style="width: 700px; max-width: 80vw; min-height:640px;">
                        <q-card-section class="row items-center q-pb-none" style="padding-bottom:12px;">
                        <div class="text-h6">ภาพประกอบ #{{qrcode}}</div>
                        <q-space />
                        <q-btn icon="close" flat round dense v-close-popup />
                        </q-card-section>            

                        <q-separator />

                        <div style="text-align:center;padding: 10px 0px;">
                            <img v-if="img1!=''" :src="img1" alt="" class="img-damage" @click="openImageNewTab(img1)">
                            <img v-if="img2!=''" :src="img2" alt="" class="img-damage" @click="openImageNewTab(img2)">
                            <img v-if="img3!=''" :src="img3" alt="" class="img-damage" @click="openImageNewTab(img3)">
                            <img v-if="img4!=''" :src="img4" alt="" class="img-damage" @click="openImageNewTab(img4)">
                            <img v-if="img5!=''" :src="img5" alt="" class="img-damage" @click="openImageNewTab(img5)">
                        </div>



                    </q-card>
                </q-dialog>
                <!-- -------------------------------------------------------------------------------------------------------- -->



                <!-- ------------------------------------------ Dialog ------------------------------------------------------- -->
                <q-dialog v-model="openedDialog" persistent transition-show="scale" transition-hide="scale">
                <q-card class="bg-teal text-white" style="width: 300px">
                    <q-card-section>
                    <div class="text-h6" v-if="status=='0'">ยกเลิกข้อมูล</div>
                    <div class="text-h6" v-if="status=='2'">ส่งรายการขออนุมัติ</div>
                    <div class="text-h6" v-if="status=='3'">อนุมัติจำหน่าย</div>
                    </q-card-section>
                    <q-separator /><br>
                    <q-card-section class="q-pt-none" v-if="status=='0'">ยืนยันการยกเลิกข้อมูล คลิก ยืนยัน !!!</q-card-section>
                    <q-card-section class="q-pt-none" v-if="status=='2'">ยืนยันการส่งรายการขออนุมัติข้อมูล คลิก ยืนยัน !!!</q-card-section>
                    <q-card-section class="q-pt-none" v-if="status=='3'">ยืนยันอนุมัติข้อมูลการจำหน่าย คลิก ยืนยัน !!!</q-card-section>
                    <q-card-actions align="right" class="bg-white text-teal">
                    <q-btn flat label="ยืนยัน" color="primary" @click="saveStatus();secondDialog=false;" />
                    <q-btn flat label="ย้อนกลับ" class="cancel" v-close-popup />
                    </q-card-actions>
                </q-card>
                </q-dialog>
                <!-- -------------------------------------------------------------------------------------------------------- -->


            </div>
        </div>
    </q-page>
</template>

<script>
import { mapGetters } from 'vuex';
import * as host from '../../../store/host';
import { Loading,QSpinnerGears } from 'quasar';
import * as column from './columns.js';
// import uploadimages from './uploadimages.component.vue';
export default {
    components:{
    //   uploadimages,
    },
    data() {
        return {
            openedDialog:false,
            secondDialog:false,
            qrcode:'',
            qrid:'',
            datas:[],
            columns: [],
            txtSearch:'',
            searchCOL:'คิวอาร์โค้ด',
            options_search:['วันที่แจ้ง','คิวอาร์โค้ด','ชื่อผู้แจ้ง'],
            img1:'',
            img2:'',
            img3:'',
            img4:'',
            img5:'',
            status:'',
            permission:'',
      }
    },
    computed: {
      ...mapGetters({
          GetterBinDamage: 'damage/GetterBinDamage',
          GetterImageBinDamage: 'damage/GetterImageBinDamage',
          GetterDataLogin: 'users/GetterDataLogin',
      }),
    },
    mounted() {
        document.getElementById('headerPageNAME').innerHTML = "รายการแจ้งถังชำรุด - แจ้งจำหน่าย";
        this.columns=column.ColumnHeadDamage()
        this.loadData();
    },
    methods: {
        loadData(){
            Loading.show();
            var param = "";
            this.$store.dispatch('damage/getBinDamageWaitApprove',{"param": param}).then((res)=>{
              Loading.hide();
            //   console.log(res);
            //   console.log(this.GetterDataLogin);
              this.datas = this.GetterBinDamage;
              this.permission=this.GetterDataLogin[0].permission;
              for (let i = 0; i < this.datas.length; i++) {
                  const d = this.datas[i];
                  d.seq = i+1;
              }
              })
              .catch((err)=>{
                Loading.hide();
                alert(err);
              })
        },
        PreviewImage(data){
            Loading.show();
            this.img1='';
            this.img2='';
            this.img3='';
            this.img4='';
            this.img5='';
            this.qrcode = data.qrcode;
            this.secondDialog = true;
            var param = {"qrcode":this.qrcode};
            this.$store.dispatch('damage/getImageBinDamageWaitApprove',param).then((res)=>{
                Loading.hide();
                if(this.GetterImageBinDamage.img1!=''){this.img1 = host.hostURL+this.GetterImageBinDamage.img1;}
                if(this.GetterImageBinDamage.img2!=''){this.img2 = host.hostURL+this.GetterImageBinDamage.img2;}
                if(this.GetterImageBinDamage.img3!=''){this.img3 = host.hostURL+this.GetterImageBinDamage.img3;}
                if(this.GetterImageBinDamage.img4!=''){this.img4 = host.hostURL+this.GetterImageBinDamage.img4;}
                if(this.GetterImageBinDamage.img5!=''){this.img5 = host.hostURL+this.GetterImageBinDamage.img5;}
            }).catch((err)=>{
                console.log(err);
                Loading.hide();
            });
        },
        openImageNewTab(url){
            window.open(url);
        },
        saveStatus(){
            this.openedDialog=false;
            Loading.show();
            let qrid = this.qrid;
            var param = {"qrid":qrid,"status":this.status};
            console.log(param);
            this.$store.dispatch('damage/saveData',param).then((res)=>{
                Loading.hide();
                if(res==true){
                    this.datas = this.GetterBinDamage;
                    for (let i = 0; i < this.datas.length; i++) {
                        const d = this.datas[i];
                        d.seq = i+1;
                    }
                }
            })
            .catch((err)=>{
                console.log(err);
                Loading.hide();
            });
        }
    },
}
</script>



<style  scoped>
.font-color{
    color: rgb(100, 100, 100);
}
.title{
    font-size: 28px;
    
}
.center{
    text-align: center;
}
.img-damage{
    width: 45%;
    margin: 10px;
    cursor: pointer;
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
  width:calc(100% - 520px);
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

