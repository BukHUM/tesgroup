<template>
  <q-page>
    <div class="my-page">
        <div class="txt-head-1">สร้าง QR-CODE ถังมูลฝอย</div>
        <!-- COLUMN1 -------------------------------------------------------------------------------->
        <div class="dv-col-1">
          <div style="display:none1;">
            <div class="dv-select-search">
                <q-select dense filled v-model="searchCOL" :options="options_search" label="ค้นหา" />
            </div>
            <div class="dv-txt-search">
                <q-input standout="bg-teal text-white" v-model="txtSearch" dense label="ข้อความ" @change="getData()"  />
            </div>
            <div class="dv-list-data-search">

              <q-table
                title="รายละเอียดถังมูลฝอย"
                :data="dataBuyItem"
                :columns="columnsBuyItem"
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
                        <div :class="props.row.inactive!='0' ? 'inactive-false':''">  
                          <div :class="buyitem.id==props.row.id?'txt-table-selected':''">
                            <q-icon v-if="col.name=='buy_date'" class="icon-select" :name="buyitem.id!=props.row.id ?'list_alt':'done_outline'" @click="selectBuyItem(props.row)">
                            <q-tooltip>เลือกรายการนี้</q-tooltip>
                            </q-icon>                            
                            {{col.value}}
                          </div>
                        </div>
                    </q-td>
                    <q-td auto-width>

                      <!-- <q-btn class="btn-edit" size="sm" round color="positive"  @click="generateQRCODE_BIN(props.row.id)" >
                        <q-icon name="img:statics/my-icons/qr_code.svg" />
                        <q-tooltip>QRCODE</q-tooltip>
                      </q-btn> -->

                      <!-- <q-btn class="btn-edit" size="sm" round color="primary" icon="create" @click="editData(props.row)" >
                        <q-tooltip>แก้ไขรายการ</q-tooltip>
                      </q-btn> -->
                    </q-td>
                  </q-tr>
                </template>
              </q-table>
            </div>
          </div>
        </div>
        <!-- COLUMN1 -------------------------------------------------------------------------------->

        <!-- COLUMN2 -------------------------------------------------------------------------------->
        <div class="dv-col-2">
          <div class="dv-txt-title-qty">จำนวน QR-CODE ที่ต้องการสร้าง:</div>
          <div class="dv-content-qty">
            <div class="dv-txt-qty"><q-input standout="bg-teal text-white" class="font-1" type="number" v-model="txtQTY" label="จำนวน" @keyup="calcFROM_TO_QRCODE()" /></div>
            <div class="dv-txt-weight"><q-input standout="bg-teal text-white" class="font-1" type="number" v-model="txtWEIGHT" label="น้ำหนักต่อถัง" /></div>
            <br>

            <div class="dv-txt-current-1-qr style-0">
              <div class="dv-txt-title1-qr"><span class="txt-title1-qr">QR-CODE ล่าสุด</span><br><span class="txt-data1-qr">{{txtCURRENT_QR}}</span></div>
              <div class="dv-txt-title1-qr"><span class="txt-title1-qr">QR-CODE จากเลข</span><br><span class="txt-data1-qr">{{txtFROM_QR}}</span></div>
              <div class="dv-txt-title1-qr"><span class="txt-title1-qr">QR-CODE ถึงเลข</span><br><span class="txt-data1-qr">{{txtTO_QR}}</span></div>
              <div style="clear:both;"></div>
            </div>

            <div class="dv-txt-current-1-qr style-1" v-if="buyitem.id!=''" >
              <div class="dv-txt-title1-qr"><span class="txt-title1-qr">เอกสารอ้างอิง</span><br><span class="txt-data1-qr">{{buyitem.ref_doc_no}}</span></div>
              <div class="dv-txt-title1-qr"><span class="txt-title1-qr">วันที่ซื้อ</span><br><span class="txt-data1-qr">{{buyitem.buy_date}}</span></div>
              <div class="dv-txt-title1-qr"><span class="txt-title1-qr">วันที่หมดอายุ</span><br><span class="txt-data1-qr">{{buyitem.exp_date}}</span></div> <br><br>
              <div class="dv-txt-title1-qr"><span class="txt-title1-qr">บริษัท/ผู้จัดจำหน่าย</span><br><span class="txt-data1-qr">{{buyitem.sup_name}}</span></div>
              <div style="clear:both;"></div>
            </div>

            <div class="dv-btn-create" v-if="edit_gen_lot==''">
              <q-btn :color="buyitem.id!=''?'primary':'negative'" :label="buyitem.id!=''?'สร้าง QR-CODE':'สร้าง QR-CODE โดยไม่มีรายละเอียด'" @click="confirmSaveDialog=true" />
            </div>
            <div class="dv-btn-create" v-if="edit_gen_lot!=''">
              <q-btn :color="buyitem.id!=''?'accent':'warning'" :label="buyitem.id!=''?'แก้ไข QR-CODE':'แก้ไข QR-CODE โดยไม่มีรายละเอียด'" @click="confirmSaveDialog=true" />
              &nbsp;
              <q-btn :color="buyitem.id!=''?'accent':'warning'" label="ยกเลิกแก้ไข" @click="cancelEditData()" />
            </div>            


          </div>
        </div>
        <!-- COLUMN2 -------------------------------------------------------------------------------->


        <div style="clear:both;"></div>

        <tableQrCode ref="tbQrCode" @editClick="editGenLot" @deleteClick="deleteClickInChild" />



        <!-- --------------------------------------- Dialog Confirm SAVE ------------------------------------------ -->
        <q-dialog v-model="confirmSaveDialog" persistent transition-show="scale" transition-hide="scale">
          <q-card class="bg-teal text-white" style="width: 300px">
            <q-card-section>
              <div v-if="edit_gen_lot==''" class="text-h6">สร้าง/บันทึก QR-CODE</div>
              <div v-if="edit_gen_lot!=''" class="text-h6">แก้ไข/บันทึก QR-CODE</div>
            </q-card-section>

            <q-card-section class="q-pt-none">
              <div v-if="edit_gen_lot==''">ยืนยันสร้าง/บันทึก QR-CODE หรือไม่ !!!</div>
              <div v-if="edit_gen_lot!=''">ยืนยันแก้ไข/บันทึก QR-CODE หรือไม่ !!!</div>
            </q-card-section>

            <q-card-actions align="right" class="bg-white text-teal">
              <q-btn flat label="ยืนยัน" color="primary" @click="createQRCODE();secondDialog=false;" />
              <q-btn flat label="ย้อนกลับ" class="cancel" v-close-popup />
            </q-card-actions>
          </q-card>
        </q-dialog>
        <!-- ---------------------------------------------------------------------------------------------------- -->

    </div>
  </q-page>
</template>
<script>
import { mapGetters } from 'vuex';
import * as host from '../../../store/host';
import * as myFUNC from '../../../store/myfunc'
import { Loading,QSpinnerGears } from 'quasar';
import * as colmn from './columns.js';
import tableQrCode from './table.qrcode.component'
export default {
    name: 'qrcodebin',
    props: [
      'param'
    ],
    components:{
      tableQrCode
    },
    data(){
      return{
        txtQTY:'',
        txtWEIGHT:'',
        txtCURRENT_QR:'01-0000000',
        txtFROM_QR:'01-0000000',
        txtTO_QR:'01-0000000',
        options_search:['วันที่สร้าง','วันที่ซื้อ','วันที่หมดอายุ','เอกสารอ้างอิง','บริษัทจัดจำหน่าย','น้ำหนักถัง','QR-CODE'],
        searchCOL:'วันที่สร้าง',
        txtSearch:'',
        dataBuyItem: [],
        columnsBuyItem: [],
        edit_gen_lot:'',
        edit_qty:'',
        qrcodeCur:'',
        qrcodeFrom:'',
        qrcodeTo:'',
        confirmSaveDialog:false,
        buyitem:{
          id: '',
          buy_date: '',
          exp_date: '',
          ref_doc_no: '',
          sup_id: '',
          sup_name: '',
          img1: '',
          img2: '',
          img3: '',
          img4: '',
          img5: '',
          note: '',
          inactive: true, 
        },        
      }
    },
    computed: {
      ...mapGetters({
          GetterBuyItem: 'buyitem/GetterBuyItem',
          GetterQRcodeBin: 'buyitem/GetterQRcodeBin',
      }),
    },
    mounted() {
      document.getElementById('headerPageNAME').innerHTML = 'สร้าง QR-CODE ถังมูลฝอย';
      if(this.param!=undefined){
        this.buyitem = this.param; 
        //this.dataBuyItem=this.param;
      }
      this.txtCREATE_DATE = myFUNC.formattedNowYMD();
      this.getData();
    },    
    methods:{
      deleteClickInChild(data){
        this.cancelEditData();
      },
      cancelEditData(){
        this.buyitem={
          id: '',
          buy_date: '',
          exp_date: '',
          ref_doc_no: '',
          sup_id: '',
          sup_name: '',
          img1: '',
          img2: '',
          img3: '',
          img4: '',
          img5: '',
          note: '',
          inactive: true, 
        };
        this.txtCURRENT_QR=this.qrcodeCur,
        this.txtFROM_QR='01-00000000',
        this.txtTO_QR='01-00000000',
        this.txtQTY='',
        this.txtWEIGHT=''

        this.edit_gen_lot='';
        this.edit_qty='';
      },
      editGenLot(data){
        console.log(data);
        this.edit_gen_lot = data.gen_lot;
        let param = {"gen_lot":this.edit_gen_lot};
        Loading.show();
        this.$store.dispatch('buyitem/getTankQrCodeGenLotWhere',param)
        .then((res)=>{
          Loading.hide();
          console.log(res);
          if(res.data.fnsuccess=='true'){
            this.buyitem.id=(res.data.data[0].buy_id+'').replace("null","");
            this.buyitem.buy_date=(res.data.data[0].buy_date+'').replace("null","")
            this.buyitem.exp_date=(res.data.data[0].exp_date+'').replace("null","")
            this.buyitem.ref_doc_no=(res.data.data[0].ref_doc_no+'').replace("null","")
            this.buyitem.sup_id=(res.data.data[0].sup_id+'').replace("null","")
            this.buyitem.sup_name=(res.data.data[0].sup_name+'').replace("null","")
            this.txtWEIGHT=(res.data.data[0].tank_weight+'').replace("null","")
            this.txtQTY=(res.data.data[0].qty+'').replace("null","")
            this.txtFROM_QR=(res.data.data[0].from_qr+'').replace("null","")
            this.txtTO_QR=(res.data.data[0].to_qr+'').replace("null","")
            this.edit_qty=this.txtQTY;
        // return;

            if(this.buyitem.id=='0'){this.buyitem.id='';}
            this.txtCURRENT_QR = 'แก้ไข';
          } else {
            alert(JSON.stringify(res.data.msg));
            this.edit_gen_lot = '';
            this.edit_qty='';
          }
        })
        .catch((err)=>{
          Loading.hide();
          alert(JSON.stringify(err));
          this.edit_gen_lot = '';
          this.edit_qty='';
        })
      },
      selectBuyItem(data){
        //console.log(data);
        if(this.buyitem.id==data.id){
          this.buyitem={
            id: '',
            buy_date: '',
            exp_date: '',
            ref_doc_no: '',
            sup_id: '',
            sup_name: '',
            img1: '',
            img2: '',
            img3: '',
            img4: '',
            img5: '',
            note: '',
            inactive: true, 
          }          
        }else{
          this.buyitem = data;
        }
      },
      getData(){
        this.columnsBuyItem = colmn.ColumnBuyItem();
        
        Loading.show();      
        this.$store.dispatch('buyitem/getTankQrCodeGenLot',{})
        .then((res)=>{
          //console.log(res);
          this.qrcodeCur=res.data.current_qrcode[0].qrcode;
          this.calcFROM_TO_QRCODE();

          this.$refs.tbQrCode.getData(this.GetterQRcodeBin);
          let isdata = false;
          if(this.GetterBuyItem!=undefined){isdata=true;}
          if(isdata==true){
            if(this.GetterBuyItem.length==0){isdata=false;}
          }
          if(isdata==true){
            Loading.hide();
            this.dataBuyItem = this.GetterBuyItem;
          }else{
            this.$store.dispatch('buyitem/getBuyItem',{})
            .then((res)=>{
              //console.log(res);
              Loading.hide();
              this.dataBuyItem = this.GetterBuyItem;
            })
            .catch((err)=>{
              Loading.hide();
              alert('เกิดข้อผิดพลาด!!!');
            });        
          };        
        })
        .catch((err)=>{
          Loading.hide();
          alert('เกิดข้อผิดพลาด!!!');
        });
      },
      createQRCODE(){
        this.confirmSaveDialog=false;
        var self = this;
        setTimeout(function(){
          let isSAVE = true;
          if(self.txtQTY+''==''||self.txtQTY+''=='0'){isSAVE=false;}
          if(self.txtWEIGHT+''==''||self.txtWEIGHT+''=='0'){isSAVE=false;}
          if(isSAVE==false){alert('โปรดตรวจสอบจำนวนและน้ำหนักใหม่!!!');return;}

          if(self.edit_gen_lot!=''){
            if(parseInt(self.edit_qty)<parseInt(self.txtQTY)){
              alert('ข้อมูลเดิมมีถังเพียง ' + self.edit_qty + 'ถังเท่านั้น คุณแก้ไขจำนวนถังได้ไม่เกินจำนวนเดิม!!! หากต้องการเพิ่มจำนวนถัง โปรดบันทึกถังในรายการนี้ '+self.edit_qty+' ถังก่อน จากนั้นให้ทำรายการใหม่ ใส่จำนวนที่เหลือ '+(parseInt(self.txtQTY)-parseInt(self.edit_qty))+' ถังลงในรายการใหม่!!!');
              self.txtQTY = self.edit_qty;
              self.calcFROM_TO_QRCODE()
              return
            }
          }


          Loading.show();   
          let param = {"qty":self.txtQTY,  "tank_weight":self.txtWEIGHT,  "buy_id":self.buyitem.id,  "gen_lot":self.edit_gen_lot};
          //param = {"qty":5,  "tank_weight":111.11,  "buy_id":"3",  "gen_lot":3};
          //console.log(param);
          self.$store.dispatch('buyitem/saveTankQrCodeGenLot',param)
          .then((res)=>{
            Loading.hide();
            // console.log(self.GetterQRcodeBin);
            // self.$refs.tbQrCode.getData(self.GetterQRcodeBin);
            // self.buyitem={
            //   id: '',
            //   buy_date: '',
            //   exp_date: '',
            //   ref_doc_no: '',
            //   sup_id: '',
            //   sup_name: '',
            //   img1: '',
            //   img2: '',
            //   img3: '',
            //   img4: '',
            //   img5: '',
            //   note: '',
            //   inactive: true, 
            // };
            // self.txtCURRENT_QR='01-0000000',
            // self.txtFROM_QR='01-0000000',
            // self.txtTO_QR='01-0000000',
            // self.txtQTY='',
            // self.txtWEIGHT=''

            // self.edit_gen_lot='';
            // self.edit_qty='';

          })
          .catch((err)=>{});
          Loading.hide(); 
          self.confirmSaveDialog=false;
        },100)
      },
      calcFROM_TO_QRCODE(){
        let no = parseInt(this.txtQTY);
        if(this.edit_gen_lot==''){
          this.txtCURRENT_QR=this.qrcodeCur;
          if(no>0){
            let qrcodeNo = parseInt((this.txtCURRENT_QR+'').substr(-7))+1;
            let qrcodeFrom = '01-'+('0000000'+qrcodeNo).substr(-7)
            let qrcodeTo = '01-'+('0000000'+(qrcodeNo+no)).substr(-7)
            this.txtFROM_QR = qrcodeFrom;
            this.txtTO_QR = qrcodeTo;
            this.qrcodeFrom = qrcodeFrom;
            this.qrcodeTo = qrcodeTo;
          } else {
            this.txtFROM_QR = '01-0000000';
            this.txtTO_QR = '01-0000000';
          }

        } else {
          if(no>0){
            no-=1;
            let qrcodeNo = parseInt((this.txtFROM_QR+'').substr(-7));
            let qrcodeTo = '01-'+('0000000'+(qrcodeNo+no)).substr(-7)
            this.txtTO_QR = qrcodeTo;
          } else {
            this.txtTO_QR = '01-0000000';
          }
        }
      },
    }
}
</script>
<style scoped>
.txt-table-selected{
  color: dodgerblue;
}
.dv-btn-create{
  padding: 10px;
  text-align: right;
}
.style-0{
  background-color: rgb(248, 255, 248);
  padding: 5px 15px;
  margin-top: 15px;
}
.style-0 .txt-data1-qr{
  color: rgb(133, 218, 117);
}
.style-1{
  background-color: rgb(240, 246, 255);
  padding: 5px 15px;
}
.dv-txt-title1-qr{
  float: left;
  width: 140px;
}
.dv-txt-current-1-qr{
  color: rgb(185, 185, 185);
  /* margin-top: 15px; */
}
.txt-title1-qr{
  font-size:8pt;
  color: rgb(148, 148, 148);
}
.txt-data1-qr{
  position: relative;
  top: -5px;
  /* color: rgb(153, 153, 153); */
}
.dv-txt-ref-doc{
  display: inline-block;
  width: 125px;
}
.dv-txt-date-buy{
  display: inline-block;
  width: 165px;
}
/* .dv-content-buyitem{
  height: 180px;
  background-color: rgb(246, 255, 246);
  padding: 10px;
  padding-top: 10px;
  box-shadow: 0px 0px 5px rgb(190, 190, 190);
} */
.dv-txt-current-qr{
  margin-top: 10px;
  display: inline-block;
  width: 150px;
}
.dv-txt-date{
  display: inline-block;
  width: 200px;
  margin-top: 10px;
  margin-left: 0px;
}
.dv-txt-weight{
  display: inline-block;
  width: 200px;
  margin-left: 10px;
}
.dv-content-qty{
  padding: 10px;
}
.txt-head-1{
  font-size: 18pt;
  font-weight: bold;
  margin-bottom: 20px;
}
.dv-txt-title-qty{
  font-size: 12pt;
  font-weight: bold;
  padding: 10px;
  border-bottom:solid 1px rgb(224, 224, 224);
  background-color: rgb(255, 255, 228);
}
.dv-txt-qty{
  display: inline-block;
  width: 150px;
}
.font-1{
  font-size: 24pt;
}
.dv-col-1{
  float: left;
  /* display: inline-block; */
  width: 500px;
  height: 400px;
  border: solid 1px rgb(224, 224, 224);
}
.dv-col-2{
  float: left;
  margin-left: 3px;
  /* display: inline-block; */
  width: 497px;
  height: 400px;
  border: solid 1px rgb(224, 224, 224);
}
.dv-list-data-search{
  padding: 5px;
  width: 100%;
  height: 345px;
  overflow: auto;
  background-color: rgb(255, 248, 240);
}
.padd-left-10{
  padding-left: 10px;
}
.icon-select{
  font-size:24pt;
  color:rgb(40, 235, 14);
  /* position: relative; */
  margin-top: -3px;
  margin-right: 5px;
  /* background:rgb(0, 233, 0); */
  /* border-radius: 50px 50px; */
  cursor: pointer;
}
.icon-select:hover{
  color:rgb(0, 140, 255);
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