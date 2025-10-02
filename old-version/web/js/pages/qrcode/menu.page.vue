<template>
    <q-page>
        <div class="my-page">
            <h1 class="text-center">
                <i class="fas fa-qrcode"></i>
                QRCODE
            </h1>
            <div class="text-center" style="background:white; padding:50px 0px;padding-top:60px;"> 
                <!-- <p>
                <button class="btn" @click="openedDialog=true">บันทึกรายละเอียด QRCODE</button>
                </p> -->
                <p>
                <!-- <button class="btn1 width-1" @click="btnMenu_Click('/qrcode/bin')">สร้าง QRCODE ถังมูลฝอย</button>
                <button class="btn1 width-1" @click="btnMenu_Click('/buyitem')">สร้าง QRCODE บัตรพนักงาน</button>
                <br>
                <button class="btn1 width-1" @click="btnMenu_Click('/buyitem')">สร้าง QRCODE รถเก็บขน</button>
                <button class="btn1 width-1" @click="btnMenu_Click('/buyitem')">สร้าง QRCODE รายการอื่นๆ</button> -->


                <button class="btn width-1" @click="btnMenu_Click('/buyitem/bin')">รายละเอียด - ถังมูลฝอย</button>
                <br><br>
                <button class="btn width-1" @click="btnMenu_Click('/buyitem/car')">รายละเอียด - รถเก็บขน</button>
                <br><br>
                <!-- <button class="btn width-1" @click="btnMenu_Click('/damage/bin')">รายการแจ้งถังชำรุด - แจ้งจำหน่าย</button> -->
                <!-- <br><br> -->

                <button class="btn width-1" @click="btnMenu_Click('/buyitem/other')">รายละเอียด - ทรัพย์สินอื่นๆ</button>
                <br><br>

                <button class="btn width-1" @click="btnMenu_Click('PRINTQRCODE')">พิมพ์คิวอาร์โค้ด</button>
                <br><br>                
                
                <button class="btn width-1" @click="btnMenu_Click('EDITZONE')">แก้ไข - ถังมูลฝอย</button>
                <br><br>                

                <button class="btn width-1" @click="btnMenu_Click('UPDATE_HOS_ZCOM')">อัพเดท - โรงพยาบาล(แอพเก่า z.com)</button>

                </p>
            </div>












        <!-- ------------------------------------------ Dialog ------------------------------------------------------- -->
        <q-dialog v-model="openedDialog" persistent >
          <q-card style="width: 700px; max-width: 80vw;">
            <q-card-section class="row items-center q-pb-none">
              <div class="text-h6">เลือกการบันทึก</div>
              <q-space />
              <q-btn icon="close" flat round dense v-close-popup />
            </q-card-section>            

            <q-separator />

            <q-card-section style="max-height: 60vh;margin: 50px 0px; margin-bottom:100px;" class="scroll text-center">
                <button class="btn width-1" @click="btnMenu_Click('/buyitem/bin')">รายละเอียดถังมูลฝอย</button>
                <br><br>
                <button class="btn width-1" @click="btnMenu_Click('/buyitem/car')">รายละเอียดรถเก็บขน</button>
                <br><br>
                <!-- <button class="btn width-1" @click="btnMenu_Click('/buyitem/user')">รายละเอียดพนักงาน</button>
                <br><br> -->
                <!-- <button class="btn width-1" @click="btnMenu_Click('/buyitem/other')">รายละเอียดอื่นๆ</button> -->
            </q-card-section>
          </q-card>
        </q-dialog>
        <!-- -------------------------------------------------------------------------------------------------------- -->


        </div>
    </q-page>
</template>
<script>
import * as host from '../../store/host';
export default {
    data(){
        return{
            openedDialog: false,
        }
    },
    methods: {
        btnMenu_Click(path){
            if(path=='EDITZONE'){
                window.open(host.hostEDITZONE, '_blank');
            }else{
                if(path=='PRINTQRCODE'){
                    window.open(host.hostPDFURL + 'PDF_SMLL/?qr=a', '_blank');
                }else{
                    if(path=='UPDATE_HOS_ZCOM'){
                        window.open(host.hostPDFURL + 'IONIC/UPDATE/auth.aspx?auth=user@tes.user', '_blank');
                    }else{
                        this.$router.push(path);
                    }
                }
            }
        },
    }
}
</script>
<style lang="stylus" scoped>
.my-page{
    padding-top: 30px;
}
.btn {
    padding: 15px 25px;
    width :810px;
    font-size : 14pt;
}
.btn1 {
    font-size : 14pt;
    padding: 15px 25px;
    margin :5px;
}
.width-1{ 
    width :500px;
}
</style>