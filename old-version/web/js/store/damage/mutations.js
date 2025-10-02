export const setBinDamage = (state, values) => {
    state.alldata = values;
  }


  export const setImageBinDamage = (state, values) => {
    let img1 = values["img1"]+'';
    let img2 = values["img2"]+'';
    let img3 = values["img3"]+'';
    let img4 = values["img4"]+'';
    let img5 = values["img5"]+'';
    let path = values["path"]+'';

    if(img1!=""){img1=path+img1;}
    if(img2!=""){img2=path+img2;}
    if(img3!=""){img3=path+img3;}
    if(img4!=""){img4=path+img4;}
    if(img5!=""){img5=path+img5;}

    state.urlIMG.img1 = img1;
    state.urlIMG.img2 = img2;
    state.urlIMG.img3 = img3;
    state.urlIMG.img4 = img4;
    state.urlIMG.img5 = img5;
  }  
  