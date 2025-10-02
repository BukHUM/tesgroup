export function formatCurency(value){
    let v = parseFloat(value).toFixed(2).toString();
    const arr = v.split(".");
    v = arr[0];
    let data = "";
    let r = 0;
    for(let i=1;i<=v.length;i++){
        if(r==3){
            data=","+data;
            r = 1;
        } else { r++; }
        data = v.substr(v.length-i,1)+data;
    }
    data += "." + arr[1];
    return data;
}



export async function timeout(ms) {
    await new Promise(resolve => setTimeout(resolve, ms));
    return true;
}


export function convYYYYMMDD(strDATE){
    let arr = (strDATE+'').split('/')
    strDATE = arr[2]+'-'+arr[1]+'-'+arr[0];
    return strDATE;
}


export function formattedNowDMY() {
    let d = new Date();
    let month = String(d.getMonth() + 1);
    let day = String(d.getDate());
    const year = String(d.getFullYear());

    if (month.length < 2) month = '0' + month;
    if (day.length < 2) day = '0' + day;

    return `${day}-${month}-${year}`;
}


export function formattedNowYMD() {
    let d = new Date();
    let month = String(d.getMonth() + 1);
    let day = String(d.getDate());
    const year = String(d.getFullYear());

    if (month.length < 2) month = '0' + month;
    if (day.length < 2) day = '0' + day;

    return `${year}-${month}-${day}`;
}

export function formattedYMD(strDATE) {
    let d = new Date(strDATE);
    let month = String(d.getMonth() + 1);
    let day = String(d.getDate());
    const year = String(d.getFullYear());

    if (month.length < 2) month = '0' + month;
    if (day.length < 2) day = '0' + day;

    return `${year}-${month}-${day}`;
}


  


// import { LocalStorage } from 'quasar'
// export function getLocalStorage(key){
//     return LocalStorage.getItem(key)+"";
// }
// export function setLocalStorage(key,value){
//     LocalStorage.set(key,value);
//     return LocalStorage.getItem(key)+"";
// }