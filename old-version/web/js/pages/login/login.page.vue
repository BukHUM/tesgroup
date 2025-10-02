<template>
    <q-page>
        <div class="my-page">
            <h5>Login</h5>

            <form @submit.prevent="SubmitLogin" class="q-pa-md">
                <q-input standout="bg-teal text-white" v-model="txtUname" label="ชื่อผู้ใช้งาน" /> <br>

                <q-input standout="bg-teal text-white" v-model="txtPass" :type="isPwd ? 'password' : 'text'" :label="labelPass">
                    <template v-slot:append>
                    <q-icon
                        :name="isPwd ? 'visibility_off' : 'visibility'"
                        class="cursor-pointer"
                        @click="isPwd = !isPwd"
                    />
                    </template>
                </q-input>
                
                <br>

                <div v-if="forget">
                    <q-input standout="bg-teal text-white" v-model="txtNewPass" :type="isPwd ? 'password' : 'text'" label="รหัสผ่านใหม่">
                        <template v-slot:append>
                        <q-icon
                            :name="isPwd ? 'visibility_off' : 'visibility'"
                            class="cursor-pointer"
                            @click="isPwd = !isPwd"
                        />
                        </template>
                    </q-input> 

                    <br>

                    <q-input standout="bg-teal text-white" v-model="txtConfPass" :type="isPwd ? 'password' : 'text'" label="ยืนยันรหัสผ่านใหม่">
                        <template v-slot:append>
                        <q-icon
                            :name="isPwd ? 'visibility_off' : 'visibility'"
                            class="cursor-pointer"
                            @click="isPwd = !isPwd"
                        />
                        </template>
                    </q-input> 

                    <br>
                </div>

                <div class="row" v-if="!forget">
                    <div class="col text-left">
                        <q-btn
                            label="เปลี่ยนรหัส"
                            class="q-mt-md"
                            color="primary"
                            size="xs"
                            icon="map"
                            @click="btnNewPass_click()"
                        /> 
                        &nbsp;
                        <q-btn
                            label="ลืมรหัส"
                            class="q-mt-md"
                            color="red"
                            size="xs"
                            icon="mail"
                        />             
                    </div>
                    <div class="col text-right">
                        <q-btn
                            type="submit"
                            :loading="loadingLogin"
                            label="เข้าสู่ระบบ"
                            class="q-mt-md"
                            color="primary"
                            size="lg"
                            icon="lock_open"
                        >
                            <template v-slot:loading>
                            <q-spinner-facebook />
                            </template>
                        </q-btn>
                    </div>
                </div>
                <div class="text-right" v-if="forget">
                    <q-btn
                        label="ยกเลิก"
                        class="q-mt-md"
                        color="red"
                        size="lg"
                        icon="restore_page"
                        @click="btnCancelNewPass_click()"
                    />
                    &nbsp;
                    <q-btn
                        label="บันทึกรหัสใหม่"
                        class="q-mt-md"
                        color="primary"
                        size="lg"
                        icon="playlist_add"
                        @click="btnSaveNewPass_click()"
                    />        
                </div>
            </form>
        </div>



        <q-dialog v-model="alert">
        <q-card style="width: 500px; max-width: 80vw;">
            <q-card-section class="row items-center q-pb-none">
            <div class="text-h6">คำเตือน!!!</div>
            <q-space />
            <q-btn icon="close" color="red" flat round dense v-close-popup />
            </q-card-section>            

            <q-card-section class="q-pt-none text-center">
                <br>
                {{ msgAlert }}
                <br><br>
            </q-card-section>
        </q-card>
        </q-dialog>


        <q-dialog v-model="alertConfNewPass" persistent>
        <q-card style="width: 500px; max-width: 80vw;">
            <q-card-section class="row items-center q-pb-none">
            <div class="text-h6">บันทึกข้อมูล</div>
            <q-space />
            <q-btn icon="close" color="red" flat round dense v-close-popup />
            </q-card-section>            

            <q-card-section class="q-pt-none text-center">
                <br>
                {{ msgAlert }}
                <br><br>
            </q-card-section>

            <q-card-actions align="right">
            <q-btn flat label="ย้อนกลับ" color="red" v-close-popup />
            <!-- <q-btn flat label="ยืนยันรหัสใหม่" color="primary" @click="SaveNewPassword()" /> -->
            <q-btn
                flat
                :loading="loadingSaveNewPassword"
                label="ยืนยันการบันทึก"
                color="primary"
                @click="SaveNewPassword()"
            >
                <template v-slot:loading>
                <q-spinner-facebook />
                </template>
            </q-btn>            
            </q-card-actions>
        </q-card>
        </q-dialog>

        <preparedata ref="prepare"></preparedata>
    </q-page>
</template>
<script>
import { mapGetters } from 'vuex';
import * as myfunc from '../../store/myfunc';
import preparedata from '../../layouts/prepare.data';
import { Loading,QSpinnerGears } from 'quasar';
export default {
    components:{
        preparedata
    },    
    data(){
        return {
            isPwd: true,
            txtUname: '', //'chanon',
            txtPass: '', //'123',
            txtNewPass: '',
            txtConfPass: '',
            forget: false,
            labelPass: 'รหัสผ่าน',
            msgAlert: '',
            alert: false,
            alertConfNewPass: false,
            loadingSaveNewPassword: false,
            loadingLogin: false,
        }
    },
    methods: {
        btnNewPass_click(){
            this.forget=true;
            this.labelPass = 'รหัสผ่านเดิม';
            this.txtNewPass='';
            this.txtConfPass='';
        },
        btnCancelNewPass_click(){
            this.forget=false;
            this.labelPass = 'รหัสผ่าน';
            this.txtNewPass='';
            this.txtConfPass='';
        },
        btnSaveNewPass_click(){
            this.loadingSaveNewPassword=false;
            if(this.validateSaveNewPass()==false){
                this.alert=true;
                return;
            }
            this.msgAlert='ยืนยันบันทึกรหัสผ่านใหม่หรือไม่?'
            this.alertConfNewPass=true;
        },
        validateSaveNewPass(){
            this.msgAlert = '';
            this.txtUname = this.txtUname.trim();
            this.txtPass = this.txtPass.trim();
            this.txtNewPass = this.txtNewPass.trim();
            this.txtConfPass = this.txtConfPass.trim();
            if(this.txtUname==''){ this.msgAlert = 'โปรดกรอก ชื่อผู้ใช้งาน ก่อน!!!'; return false; }
            //if(this.txtPass==''){ this.msgAlert = 'โปรดกรอก รหัสผ่านเดิม ก่อน!!!'; return false; }
            if(this.txtNewPass==''){ this.msgAlert = 'โปรดกรอก รหัสผ่านใหม่ ก่อน!!!'; return false; }
            if(this.txtConfPass==''){ this.msgAlert = 'โปรดกรอก ยืนยันรหัสใหม่ ก่อน!!!'; return false; }
            if(this.txtNewPass!=this.txtConfPass){ this.msgAlert = 'ยืนยันรหัสใหม่ ไม่ถูกต้อง!!!'; return false; }
            return true;
        },
        SubmitLogin(){
            this.loadingLogin = true;
            let param ={ uname: this.txtUname, password: this.txtPass };
            this.$store.dispatch('users/authLogin',param)
            .then(res=>{
                this.forget=false;
                this.alertConfNewPass=false;
                this.loadingSaveNewPassword=false;
                this.labelPass = 'รหัสผ่าน';  
                this.txtNewPass='';
                this.txtConfPass='';
                this.loadingLogin = false;
                if (res==true){ 
                    this.txtPass=''; 
                    this.$refs.prepare.load().then((v)=>{
                        if(v==true){
                            this.$store.commit('users/setShowMenu',true);
                            this.$router.push('/');
                        } 
                    });
                }
                })
            .catch(err=>{
                this.forget=false;
                this.alertConfNewPass=false;
                this.loadingSaveNewPassword=false;
                this.labelPass = 'รหัสผ่าน';  
                //this.txtPass='';
                this.txtNewPass='';
                this.txtConfPass='';
                this.loadingLogin = false;
                alert(JSON.stringify(err));
                });
        },
        SaveNewPassword(){
            this.loadingSaveNewPassword=true;

            let param ={ uname: this.txtUname, password: this.txtPass };
            this.$store.dispatch('users/authLogin',param)
            .then(res=>{
                console.log(res);
                // let param ={ uname: this.txtUname, password: this.txtPass, newpassword: this.txtNewPass };
                if(res==true){
                    let param ={ uname: this.txtUname, newpassword: this.txtNewPass };
                    console.log(param);
                    this.$store.dispatch('users/saveNewPass',param)
                    .then(res=>{
                        console.log(res);
                        this.forget=false;
                        this.alertConfNewPass=false;
                        this.loadingSaveNewPassword=false;
                        this.labelPass = 'รหัสผ่าน';  
                        this.txtPass='';
                        this.txtNewPass='';
                        this.txtConfPass='';
                        })
                    .catch(err=>{
                        this.loadingSaveNewPassword=false;
                        this.alertConfNewPass=false;
                        alert(JSON.stringify(err));
                        });
                }else{
                    this.loadingSaveNewPassword=false;
                    this.alertConfNewPass=false;                    
                    alert('โปรดลองใหม่!!!');
                }
            })
            .catch(err=>{
                this.loadingSaveNewPassword=false;
                this.alertConfNewPass=false;
                alert(JSON.stringify(err));
            });
        },
    },
}
</script>
<style scoped>
.my-page{
    padding-top: 30px;
}
</style>