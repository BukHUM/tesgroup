// export const hostURL = 'http://192.168.1.9:8010/wwwAPI/';
// export const hostPDFURL = 'http://192.168.1.9:8010/eqmPDF/';
// export const hostEDITZONE = 'http://192.168.1.9:8010/eqmPDF/EDIT/EXT?p=ZONE';


// export const hostURL = 'http://110.171.32.189:8010/wwwAPI/';
// export const hostPDFURL = 'http://110.171.32.189:8010/eqmPDF/';
// export const hostEDITZONE = 'http://110.171.32.189:8010/eqmPDF/EDIT/EXT?p=ZONE';



export const hostURL = 'http://tesgroup.dyndns-ip.com:8010/wwwAPI/';
export const hostPDFURL = 'http://tesgroup.dyndns-ip.com:8010/eqmPDF/';
export const hostEDITZONE = 'http://tesgroup.dyndns-ip.com:8010/eqmPDF/EDIT/EXT?p=ZONE';



//export const hostURL = 'http://127.0.0.1:8000/';
//export const hostURL = 'http://localhost:8000/';
//export const hostURL = 'https://mt.yaguso.com/';
// export const hostURL = 'http://192.168.1.163/wwwAPI';
export const imgItemURL = hostURL+'storage/uploads/users/';
export const imgDocBuyItem = hostURL+'storage/uploads/documents/buyitem/';


export const tokenName = 'tes_token';
export const secretCode = 'tes_secret';

export function token(){
    const tes_token  = (localStorage.getItem(tokenName)+'').replace('null','').replace('undefined','')
    const tes_secret = (localStorage.getItem(secretCode)+'').replace('null','').replace('undefined','')
    const decode  = tes_secret.substr(tes_secret.length-6,6);
    const secret1 = parseInt(decode.substr(0,2))+10;
    const secret2 = (parseInt(decode.substr(decode.length-3,3)) / 2) - secret1;
    const token2  = tes_secret.substr(secret2,secret2)
    const token1  = tes_token.substr (0, secret1);
    const token3  = tes_token.substr (secret1+secret2, tes_token.length-(secret1+secret2));
    const token = token1 + token2 + token3;
    //console.log(secret1 + ' / ' + secret2 + ' / ' + token2 + ' / ' + token1) ;
    //console.log(token);
    return token;
}

export function getPermit(vPageName,vGetterUsers,vGetterDepartment_level){
    var dep = vGetterDepartment_level; //this.GetterDepartment_level;
    var user = vGetterUsers; //this.GetterUsers;
    var user_level = user[0].user_level;
    var user_permit = {
      open:false,
      insert:false,
      update:false,
    };
    console.log('user_level =' + user[0].user_level);
    dep.forEach(d => {
        if(user_level==d.dep_id){
            //console.log(JSON.stringify(d));
            var webpage = [];
            if(vPageName=='user'){webpage = (d.web_user+'').toUpperCase().split(",");}
            if(vPageName=='hospital'){webpage = (d.web_hospital+'').toUpperCase().split(",");}
            if(vPageName=='factory'){webpage = (d.web_factory+'').toUpperCase().split(",");}
            if(vPageName=='tank'){webpage = (d.web_tank+'').toUpperCase().split(",");}
            if(vPageName=='waste_type'){webpage = (d.web_waste_type+'').toUpperCase().split(",");}
            if(vPageName=='transection'){webpage = (d.web_transection+'').toUpperCase().split(",");}
            if(vPageName=='qrcode'){webpage = (d.web_qrcode+'').toUpperCase().split(",");}
            if(vPageName=='report'){webpage = (d.web_report+'').toUpperCase().split(",");}


            user_permit.open = webpage[0]=='Y'?true:false;
            if(user_permit.open==true){
                if(webpage.length>1){
                    // console.log('webpage[1]=>'+webpage[1]);
                    user_permit.insert = webpage[1]=='NEW'?true:false;
                    user_permit.update = webpage[1]=='UPDATE'?true:false;
                    // console.log(JSON.stringify(user_permit));
                }
                if(webpage.length>2){
                    // console.log('webpage[2]=>'+webpage[2]);
                    if(user_permit.insert==false){user_permit.insert = webpage[2]=='NEW'?true:false;}
                    if(user_permit.update==false){user_permit.update = webpage[2]=='UPDATE'?true:false;}
                    // console.log(JSON.stringify(user_permit));
                }
            }
        }
    });
    // console.log(JSON.stringify(user_permit));
    // console.log(JSON.stringify(dep));
    // console.log(JSON.stringify('GetterDepartment_level: ->' + JSON.stringify(this.GetterDepartment_level)));
    return user_permit;
}

export function getUpdateName(id,vGetterUsers){
    //console.log('id->  ' + id);
    var name = '';
    vGetterUsers.forEach(d => {
        if(id==d.id){
            name = d.full_name;
        }
    });
    return name;
}

