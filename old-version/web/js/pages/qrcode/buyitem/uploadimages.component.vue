<template>
    <div class="dv-image">

        <div class="dv-user-img">
        <div class="dv-user-img-sub">
            <q-img :src="imgDocBuyItem + 'doc' + buyitem.id + '/' + buyitemIMG"></q-img>
            <!-- <q-img :src="image"></q-img> -->
        </div>
        </div>
        <div class="dv-upload">
            <q-uploader
            
            :label="imageno"
            accept=".jpg, .png, .pdf, image/*"
            url=""
            @added="file_selected"
            @removed="file_removed"
            />
        </div>

        <div style="clear: both;"></div>
        <br>
        <div style="width:calc(100% - 70px);display:inline-block;">
        <q-input standout="bg-teal text-white" readonly v-model="buyitemIMG" dense :label="imageno"  />
        </div>
        <div style="width:70px;display:inline-block;">
        <button class="btn-del" @click="buyitemIMG=''">ลบภาพ</button>
        </div>
    </div>
</template>
<script>
import * as host from '../../../store/host';
export default {
    props:[
        'buyitem',
        'no',
        ],
    data(){
        return{
            imgDocBuyItem: host.imgDocBuyItem,
            fileupload:'',
            imageno:'รูปภาพ-'+this.no,
            buyitemIMG:this.get_buyitemIMG(),
        }
    },
    methods: {
        file_selected(file){this.fileupload = file[0];},
        file_removed(file){this.fileupload = '';},
        get_buyitemIMG(){
            let buyitemIMG = '';
            if(this.no==1){buyitemIMG=this.buyitem.img1;}
            if(this.no==2){buyitemIMG=this.buyitem.img2;}
            if(this.no==3){buyitemIMG=this.buyitem.img3;}
            if(this.no==4){buyitemIMG=this.buyitem.img4;}
            if(this.no==5){buyitemIMG=this.buyitem.img5;}
            return buyitemIMG;
        },
    },
    
}
</script>
<style scoped>
.dv-image{
  padding:15px 0px;
  background-color:rgba(0, 0, 0, 0.04);
  margin-bottom: 20px;
}
.dv-user-img,.dv-upload{
  display:flex;
  float: left;
  width:50%;
}
.dv-user-img{
  text-align: center;
}
.dv-user-img-sub{
  width: 100%;
  max-width: 250px;;
  margin: 0 auto;
}
.btn-del{
    padding:8px;
    position: relative;
    top:-7px;
    color: red;
}
</style>