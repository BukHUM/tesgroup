<template>
    <q-page>
        <div class="my-page">
            <div class="q-pa-md">

              <div class="dv-btn-new">
                <q-btn class="btn-new" round color="secondary" icon="add" size="lg" @click="addNewData()" >
                  <q-tooltip>เพิ่มรายการใหม่</q-tooltip>                
                </q-btn>
              </div>

              <div style="text-align: left; height:0px; position: relative; z-index:9; width: 100%; left:260px; top:15px; ">
                <div class="dv-select-search">
                    <q-select dense filled v-model="searchCOL" :options="options_search" label="ค้นหา" />
                </div>
                <div class="dv-txt-search">
                    <q-input standout="bg-teal text-white" v-model="txtSearch" dense label="ข้อความ" @change="getData()"  />
                </div>
              </div>


              <q-table
                :title="tableTITLE"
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

                      <q-btn class="btn-edit" size="sm" round color="positive"  @click="generateQRCODE_BIN(props.row)" >
                        <q-icon name="img:statics/my-icons/qr_code.svg" />
                        <q-tooltip>พิมพ์คิวอาร์โค้ด</q-tooltip>
                      </q-btn>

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
              <div class="text-h6">{{tableTITLE}} ({{actMode}})</div>
              <q-space />
              <q-btn icon="close" flat round dense v-close-popup />
            </q-card-section>            

            <q-separator />

            <q-card-section style="max-height: 60vh;" class="scroll">
              
              <div style="width:340px;display:inline-block;padding-right:30px;">
              <q-input type="date" standout="bg-teal text-white" v-model="buyitem.buy_date" dense :label="whereData=='user'?'วันที่เริ่มงาน':'วันที่ซื้อ'" />
              </div>

              <div style="width:310px;display:inline-block;">
              <q-input type="date" standout="bg-teal text-white" v-model="buyitem.exp_date" dense :label="whereData=='user'?'วันที่สิ้นสุดงาน':'วันที่หมดอายุ'" />
              </div>
              <br><br>

              <q-input standout="bg-teal text-white" v-model="buyitem.ref_doc_no" dense label="เลขที่เอกสารอ้างอิง" /><br>


              <!-- SELECT-SUPPLIER --------------------------------->
              <div v-if="whereData!='user'">
                  <div style="display:inline-block; width:calc(100% - 70px);">
                    <q-select v-if="!newsup"
                      filled
                      v-model="buyitem.sup_name"
                      use-input
                      hide-selected
                      fill-input
                      input-debounce="0"
                      :options="options_sup"
                      @filter="filterFn_sup"
                      dense
                      :label="whereData=='user'?'พนักงาน':'บริษัทจำหน่าย'"
                    >
                      <template v-slot:no-option>
                        <q-item>
                          <q-item-section class="text-grey">
                            ไม่พบข้อมูล
                          </q-item-section>
                        </q-item>
                      </template>
                    </q-select>

                  <q-input v-if="newsup" standout="bg-teal text-white" v-model="buyitem.sup_name" dense label="เลขที่เอกสารอ้างอิง" />
                  </div>

                  <div style="display:inline-block; width:60px;">
                    <button class="btn-new-sup" v-if="!newsup" @click="newsup=!newsup">new</button>
                    <button class="btn-old-sup" v-if="newsup" @click="newsup=!newsup;buyitem.sup_name=''">old</button>
                  </div>
                  <br><br>
              </div>
              <!-- SELECT-SUPPLIER --------------------------------->
          


              <!-- SELECT-CAR --------------------------------->
              <div v-if="whereData=='car'">
                <div style="display:inline-block; width:420px;">
                    <q-select
                      dense
                      filled
                      v-model="multiple_car"
                      multiple
                      :options="options_car"
                      use-chips
                      label="เลือกทะเบียนรถ"
                      style=""
                    /> 
                </div>
                <div style="display:inline-block; width:150px;margin-left:10px;">
                    <q-input standout="bg-teal text-white"   v-model="new_car" dense label="ทะเบียนรถใหม่" />
                </div>  
                <div style="display:inline-block; width:60px;">
                  <button class="btn-new-sup" v-if="!newsup" @click="addNewCar()">new</button>
                </div>
                <br><br>
              </div>
              <!-- SELECT-CAR --------------------------------->


              <!-- BIN_QTY,BIN_KG --------------------------------->
              <div v-if="whereData=='bin'">
                <div style="display:inline-block; width:200px;">
                    <q-input standout="bg-teal text-white"   v-model="buyitem.bin_qty" dense label="จำนวนถัง" />
                </div> 
                <div style="display:inline-block; width:200px;margin-left:10px;">
                    <q-input standout="bg-teal text-white" readonly  v-model="buyitem.bin_kg" dense label="น้ำหนักถัง (กก.)" />
                </div>
                <div v-if="buyitem.total_qty>0" style="display:inline-block; width:200px;margin-left:10px;">
                    <q-input standout="bg-teal text-white" v-model="buyitem.total_qty" readonly dense label="จำนวนสูงสุดในเอกสารนี้" />
                </div>
                <br><br> 
                <div style="display:inline-block; width:300px;">
                    <q-input standout="bg-teal text-white"  maxlength="25" v-model="buyitem.tag_company_name" dense label="ชื่อย่อ/หน่วยงาน แสดงในสติ๊กเกอร์คิวอาร์โค้ด" />
                </div>                 
                <br><br>    
              </div>
              <!-- BIN_QTY,BIN_KG --------------------------------->



              <!-- OTHER --------------------------------->
              <div v-if="whereData=='other'">
                <div style="display:inline-block; width:350px;padding-right:15px;">
                    <q-select filled v-model="group_other" dense :options="options_other" label="เลือกประเภททรัพย์สิน" />
                </div>                 
                <div style="display:inline-block; width:140px;">
                    <q-input standout="bg-teal text-white"   v-model="buyitem.bin_qty" dense label="จำนวนซื้อ" />
                </div> 
                <div v-if="buyitem.total_qty>0" style="display:inline-block; width:150px;margin-left:10px;">
                    <q-input standout="bg-teal text-white" v-model="buyitem.total_qty" readonly dense label="จำนวนสูงสุดในเอกสารนี้" />
                </div>
                <br><br>                                
              </div>
              <!-- OTHER --------------------------------->              
              


              <q-input standout="bg-teal text-white" v-model="buyitem.note" dense label="หมายเหตุ" /><br>

              <!-- ----------------UPLOAD IMAGE-------------------->
              <uploadimages ref="image1" :buyitem="buyitem" :no="1"></uploadimages>
              <uploadimages ref="image2" :buyitem="buyitem" :no="2"></uploadimages>
              <uploadimages ref="image3" :buyitem="buyitem" :no="3"></uploadimages>
              <uploadimages ref="image4" :buyitem="buyitem" :no="4"></uploadimages>
              <uploadimages ref="image5" :buyitem="buyitem" :no="5"></uploadimages>
              <br>
              <!-- ------------------------------------------------>

              
              
              <q-toggle size="lg" v-model="buyitem.inactive" class="q-toggle" />
              <q-input standout="bg-teal text-white" v-model="buyitem.inactive" dense label="สถานะใช้งาน" style="width:150px;" readonly />
            </q-card-section>

            <q-separator />

            <q-card-actions align="right">
              <!-- <q-btn flat label="บันทึกข้อมูล" color="primary" v-close-popup />
              <q-btn flat label="ยกเลิกการบันทึก" class="cancel" v-close-popup /> -->
              <q-btn flat label="บันทึกข้อมูล" color="primary" @click="validationVALUE()"/>
              <q-btn flat label="ยกเลิกการบันทึก" class="cancel" v-close-popup/>
            </q-card-actions>
          </q-card>
        </q-dialog>
        <!-- -------------------------------------------------------------------------------------------------------- -->


        <!-- ------------------------------------------ Dialog SAVE ------------------------------------------------------- -->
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
import * as host from '../../../store/host';
import { Loading,QSpinnerGears } from 'quasar';
import * as colmn from './columns.js';
import uploadimages from './uploadimages.component.vue';
export default {
    components:{
      uploadimages,
    },
    data() {
        return {
          actMode: '',
          openedDialog: false,
          secondDialog: false,
          imgDocBuyItem: host.imgDocBuyItem,
          pathName: '',
          txtSearch:'',
          columns: [],
          data: [],
          tableTITLE:'',
          whereData:'',
          newsup:false,
          labelExpDate:'',
          new_car:'',
          fileupload:{
            file1:'',
            file2:'',
            file3:'',
            file4:'',
            file5:'',
          },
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
            multiple_car:'', 
            bin_qty:'',
            bin_kg:'',
            total_qty:'',
            oth_qty:'',
            total_oth_qty:'',
            group_data:'',
            group_data_name:'',
            tag_company_name:'',
          },

          searchCOL:'บริษัท/ตัวแทน',
          options_search:['วันที่ซื้อ','วันที่หมดอายุ','เลขที่อ้างอิง','บริษัท/ตัวแทน'],
          options_sup: [],
          all_sup:[],
          options_car: [],
          multiple_car:[],
          options_other:['-','เครื่องพิมพ์','เครื่องชั่งดิจิตอล','อินเวอร์เตอร์'],
          group_other:'-',
          data_group_other:[],
      }
    },
    computed: {
      ...mapGetters({
          GetterBuyItem: 'buyitem/GetterBuyItem',
          GetterSupplier: 'buyitem/GetterSupplier',
          // GetterCar: 'buyitem/GetterCar',
      }),
    },
    mounted() {
        this.pathName = this.$route.path;
        let titlePage = '';
        if(this.pathName=='/buyitem/bin'){this.whereData='bin';this.columns=colmn.ColumnHeadBin();titlePage = 'รายละเอียดถังมูลฝอย';this.tableTITLE='บันทึกรายละเอียด (ถัง)';}
        if(this.pathName=='/buyitem/car'){this.whereData='car';this.columns=colmn.ColumnHeadCar();titlePage = 'รายละเอียดรถเก็บขน';this.tableTITLE='บันทึกรายละเอียด (รถ)';}
        // if(this.pathName=='/buyitem/user'){this.whereData='user';this.columns=colmn.ColumnHeadUser();titlePage = 'รายละเอียดพนักงาน';this.tableTITLE='บันทึกรายละเอียด (พนักงาน)';}
        
        if(this.pathName=='/buyitem/other'){this.whereData='other';this.columns=colmn.ColumnHeadOther();titlePage = 'รายละเอียดอื่นๆ';this.tableTITLE='บันทึกรายละเอียด (อื่นๆ)';}

        document.getElementById('headerPageNAME').innerHTML = titlePage;
        this.loadData(this.whereData);
    },
    methods: {
        generateQRCODE_BIN(data){
          //console.log(data);
          // if(this.whereData=='bin'){
          //   this.$router.push({name:"qrcodebin",params: {param: data} });
          // } else {
            //console.log(data);
            
            let buy_id = data.id;
            let url = ''; 
            if(this.whereData=='bin'){url=host.hostPDFURL + 'PDF_SMLL/?buy='+buy_id+'&sz=4';}
            if(this.whereData=='car'){url=host.hostPDFURL + 'PDF_SMLL/?buy='+buy_id+'&sz=3';}
            if(this.whereData=='other'){url=host.hostPDFURL + 'PDF_SMLL/?buy='+buy_id+'&sz=6';}
            // if(this.whereData=='user'){url=host.hostPDFURL + 'PDF_EMP/?buy='+buy_id+'&sz=3';}
            //console.log(url);
            window.open(url, "_blank");
          // }
        },
        loadData(param){
            Loading.show();
            this.$store.dispatch('buyitem/getBuyItem',{"param": param}).then((res)=>{
              Loading.hide();
              // console.log(res);
              this.getData();
              this.getItemGroup();
              })
              .catch((err)=>{
                Loading.hide()
                alert(err);
              })
        },
        group_other_change(v){
          alert(v);
        },
        getData(){
            this.filterFn_searchData();
            this.fetch_all_sup();
            // this.fetch_all_car();
            for(let i=0;i<this.data.length;i++){
            if(this.data[i].inactive+''=='0'){this.data[i].inactive=true;}
            if(this.data[i].inactive+''=='1'){this.data[i].inactive=false;}
            }
        },
        getItemGroup(){
            Loading.show();
            this.$store.dispatch('buyitem/getItemGroup',{"param": ""}).then((res)=>{
              Loading.hide();
              console.log(res);
              this.data_group_other = (res.data.data);
              console.log(this.data_group_other);
              this.options_other = [];
              this.options_other.push("-");
              this.data_group_other.forEach(d => {
                if(d.qrcode_pre_fix_code != 'bin' && d.qrcode_pre_fix_code != 'car' && d.qrcode_pre_fix_code != 'emp' ){
                  this.options_other.push(d.qrcode_pre_fix_name);
                }
              });


              this.getData();
              })
              .catch((err)=>{
                Loading.hide()
                alert(err);
              })
        },
      addNewData(){
        this.whereDataBin=true,
        this.actMode='สร้างใหม่';
        this.group_other = '-'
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
            multiple_car:'', 
            bin_qty:'',
            bin_kg:'',
            total_qty:'',
            oth_qty:'',
            total_oth_qty:'',
            group_data:'',
            group_data_name:'',
            tag_company_name:'T.E.S.GROUP',
        };
        
        this.buyitem.bin_kg = "0";
        this.openedDialog = true;
        this.newsup = false;
        this.new_car = '';
        this.options_car = [];
        this.multiple_car = [];
      },
      addNewCar(){
        if(this.new_car.indexOf(',')!=-1){
          alert('ทะเบียน error!!! ห้ามใส่ คอมม่า !!!')
          return;
        }
        let found=false;
        for(let i=0;i<this.options_car.length;i++){
          let car_no = this.options_car[i] + '';
          if(car_no.trim()==this.new_car.trim()){
            found=true;
            alert('มีทะเบียนรถนี้อยู่แล้ว!!!');
            break;
          }
        }
        if(found==false){
          this.options_car.push(this.new_car);
          this.multiple_car.push(this.new_car);
          this.new_car='';
        }
      },
      editData(d){
        console.log(d);
        this.actMode='แก้ไข';
        this.buyitem={
            id: d.id,
            buy_date: d.buy_date, // this.convYYYYMMDD(d.buy_date),
            exp_date: d.exp_date, // this.convYYYYMMDD(d.exp_date),
            ref_doc_no: d.ref_doc_no,
            sup_id: d.sup_id,
            sup_name: d.sup_name,
            img1: d.img1,
            img2: d.img2,
            img3: d.img3,
            img4: d.img4,
            img5: d.img5,
            note: d.note,
            inactive: d.inactive,
            multiple_car: d.multiple_car,
            bin_qty: d.bin_qty,
            bin_kg: d.bin_kg,
            total_qty: d.total_qty,
            oth_qty: d.oth_qty,
            total_oth_qty: d.total_oth_qty,
            group_data: d.group_data,
            group_data_name: d.group_data_name,
            tag_company_name: d.tag_company_name,
          };
          this.group_other = '-';
        if(this.buyitem.group_data!="bin" && this.buyitem.group_data!="car" && this.buyitem.group_data!="emp"){
          this.group_other = this.buyitem.group_data_name
          this.buyitem.bin_qty = this.buyitem.oth_qty;
          this.buyitem.total_qty = this.buyitem.total_oth_qty;
        }

        this.apply_multiple_car(d);
        console.log(this.buyitem);
        this.openedDialog = true;
      },
      apply_multiple_car(d){
        this.options_car=[];
        this.multiple_car=[];
        let m = d.multiple_car+'';
        if(m!=''){
          let arr = m.split(',');
          for(let i=0;i<arr.length;i++){
            d = arr[i];
            this.options_car.push(d);
            this.multiple_car.push(d);
          }
        }
      },
      convYYYYMMDD(strDATE){
        let arr = (strDATE+'').split('/')
        strDATE = arr[2]+'-'+arr[1]+'-'+arr[0];
        return strDATE;
      },
      toggle(v){
        if(v+''=='0'){ return true; }
        if(v+''=='1'){ return false; }
      },
      fetch_all_sup(){
        //console.log(this.GetterHospitalType);
        this.all_sup = [''];
        let d = this.GetterSupplier;
        for(let i=0;i<d.length;i++){
          let sup_name = d[i].sup_name;
          this.all_sup.push(sup_name);
        }
         this.options_sup = this.all_sup;
      }, 
      fetch_all_car(){
        //console.log(this.GetterHospitalType);
        // this.options_car = [];
        // let d = this.GetterCar;
        // for(let i=0;i<d.length;i++){
        //   let car_no = d[i].car_no;
        //   this.options_car.push(car_no);
        // }
      },            
      filterFn_sup (val, update, abort) {
        update(() => {
          const needle = val.toLowerCase()
          this.options_sup = this.all_sup.filter(v => v.toLowerCase().indexOf(needle) > -1)
        })
      }, 
      
      filterFn_searchData(){
        if(this.GetterBuyItem.length<=0){
          //console.log('data is empty!!!. Please check data in LayoutPage.');
          //this.$router.push('/');
        };
        let col = this.searchCOL;
        let txt = this.txtSearch.trim();
        //let data = [];
        if(txt==''){
          this.data = this.GetterBuyItem;
        }else{
          switch(col){
            case 'วันที่ซื้อ':
              this.data = this.GetterBuyItem.filter(function(d){if(d.buy_date.indexOf(txt)==-1){return false;}else{return true}});
              break;
            case 'วันที่หมดอายุ':
              this.data = this.GetterBuyItem.filter(function(d){if((d.exp_date+'').indexOf(txt)==-1){return false;}else{return true}});
              break;
            case 'เลขที่อ้างอิง':
              this.data = this.GetterBuyItem.filter(function(d){if((d.ref_doc_no+'').indexOf(txt)==-1){return false;}else{return true}});
              break;
            case 'บริษัท/ตัวแทน':
              this.data = this.GetterBuyItem.filter(function(d){if((d.sup_name+'').indexOf(txt)==-1){return false;}else{return true}});
              break;                            
          };
        }
        //this.data = data;
      },
      validationVALUE(){
        if(this.buyitem.sup_name.trim()==''){
          if(this.whereData=='user'){
            alert('โปรดเลือกพนักงาน!!!');
            return false;
          }else{
            alert('โปรดเลือกบริษัท/ผู้จัดจำหน่าย!!!');
            return false;
          }
        }
        if(this.buyitem.buy_date==''){
          if(this.whereData=='user'){
            alert('โปรดเลือกวันที่เริ่มงาน!!!');
            return false;
          }else{
            alert('โปรดเลือกวันที่ซื้อ!!!');
            return false;
          }
        }
        if(this.whereData=='car'){
          if(this.multiple_car==null){alert('ไม่มีทะเบียนรถ โปรดใส่ทะเบียนรถก่อน!!!');return;}
          if(this.multiple_car.length==0){alert('ไม่มีทะเบียนรถ โปรดใส่ทะเบียนรถก่อน!!!');return;}
        }
        if(this.whereData!='car' && this.actMode=='แก้ไข'){
          if(parseInt(this.buyitem.bin_qty)>parseInt(this.buyitem.total_qty+'')){alert('ไม่สามารถเพิ่มจำนวนถังให้มากกว่าข้อมูลเดิมได้ในรายการนี้!!! หากต้องการเพิ่มจำนวนถัง โปรดบันทึกจำนวนเดิมก่อน หลังจากนั้นสร้างรายการเพิ่มแล้วกรอกจำนวนที่เหลือ');return;}
        }
        if(this.whereData!='other'){
          if(parseInt(this.buyitem.bin_qty)==0){alert('โปรดใส่จำนวนซื้อก่อน!!!');return;}
        }


        this.secondDialog=true;
      },
      saveDataImage(id){

        const params = new FormData();
        params.append('id', id);
        params.append('group_data', this.whereData);
        if(this.$refs.image1.fileupload!=''){params.append('file_img1', this.$refs.image1.fileupload);}
        if(this.$refs.image2.fileupload!=''){params.append('file_img2', this.$refs.image2.fileupload);}
        if(this.$refs.image3.fileupload!=''){params.append('file_img3', this.$refs.image3.fileupload);}
        if(this.$refs.image4.fileupload!=''){params.append('file_img4', this.$refs.image4.fileupload);}
        if(this.$refs.image5.fileupload!=''){params.append('file_img5', this.$refs.image5.fileupload);}
        this.$store.dispatch('buyitem/uploadImage',params)
        .then(res=>{
          //  console.log(res);
            if(res.fnsuccess=='true'){
              Loading.hide();
              this.secondDialog=false;
              this.openedDialog=false;
            } else {
              Loading.hide();
              alert(JSON.stringify(res));
            }
            this.$store.commit('buyitem/setData',res.data);
            this.$store.commit('buyitem/setDataSupplier',res.supplier);
            this.getData();
        })
        .catch(err=>{
          console.log(err);
          Loading.hide();
          alert(JSON.stringify(err));
        })
      },
      conv_miltiple_var_to_json(){
        let res = [];
        for(let i=0;i<this.multiple_car.length;i++){
          let data = { car_no: this.multiple_car[i] };
          res.push(data);
        }
        console.log(res);
        return JSON.stringify(res);
      },
      searchGroupData(){
        let qrcode_pre_fix_code = this.whereData;
        if(this.whereData=="other"){
          this.data_group_other.forEach(d => {
            if(d.qrcode_pre_fix_name==this.group_other){
              // alert(d.qrcode_pre_fix_code);
              qrcode_pre_fix_code = d.qrcode_pre_fix_code;
              return;
            }
          });
        }
        return qrcode_pre_fix_code;
      },
      saveData(){
        Loading.show();
        let img1 = this.buyitem.img1;
        let img2 = this.buyitem.img2;
        let img3 = this.buyitem.img3;
        let img4 = this.buyitem.img4;
        let img5 = this.buyitem.img5;
        if(this.$refs.image1.buyitemIMG==''){img1='';}
        if(this.$refs.image2.buyitemIMG==''){img2='';}
        if(this.$refs.image3.buyitemIMG==''){img3='';}
        if(this.$refs.image4.buyitemIMG==''){img4='';}
        if(this.$refs.image5.buyitemIMG==''){img5='';}
        const params = new FormData();
        let inactive = this.buyitem.inactive==true ? 0:1;
        params.append('id', this.buyitem.id);
        params.append('buy_date', this.buyitem.buy_date+'');
        params.append('exp_date', this.buyitem.exp_date+'');
        params.append('ref_doc_no', this.buyitem.ref_doc_no);
        params.append('sup_name', this.buyitem.sup_name);
        params.append('note', this.buyitem.note);
        params.append('inactive', inactive);
        params.append('img1', img1);
        params.append('img2', img2);
        params.append('img3', img3);
        params.append('img4', img4);
        params.append('img5', img5);
        params.append('group_data', this.searchGroupData());
        params.append('multi_car', this.multiple_car);
        params.append('bin_qty', this.buyitem.bin_qty);
        params.append('bin_kg', this.buyitem.bin_kg);
        params.append('tag_company_name', this.buyitem.tag_company_name);
        this.$store.dispatch('buyitem/saveData',params)
        .then(res=>{
          console.log(res);
          if(res.fnsuccess=='true'){
            this.saveDataImage(res.id)
          } else {
            Loading.hide();
            //alert(res.msg);
            alert(JSON.stringify(res));
          }
        })
        .catch(err=>{
          console.log(err);
          Loading.hide();
          alert(JSON.stringify(err));
        })        
      },
    },
}
</script>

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
  width:150px;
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

<style  scoped>
.dv-image{
  background-color: rgb(247, 247, 247);
  padding: 15px;
}
.btn-new-sup{
    margin:0;
    padding:7px;
    position: relative;
    top:-6px;
    left:10px;
    color: blue;
    width: 60px;
}
.btn-old-sup{
    margin:0;
    padding:7px;
    position: relative;
    top:-6px;
    left:10px;
    color: black;
    width: 60px;
}
</style>