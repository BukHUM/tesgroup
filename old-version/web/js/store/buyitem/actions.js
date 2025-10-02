import axios from 'axios';
import * as host from '../host';


export async function getBuyItem ({commit},param) {
    let url = host.hostURL+'api/buyitem/get'; 
    let token = host.token();
    let config = { headers: { Authorization: 'Bearer ' + token } };
    //axios.defaults.headers.common['Access-Control-Allow-Origin'] = '*';
    return await 
        //axios.get(url,config)
        axios.post(url,param,config)
            .then(res => {
            // console.log(res);
            if (res.data.fnsuccess == "true"){
            commit('setData',res.data.data);
            commit('setDataSupplier',res.data.supplier);
            //commit('setDataCar',res.data.car);
            return res;
            } else {
            return [];
            }
            })
            .catch(err => {
            commit('setData',[]);
            commit('setDataSupplier',[]);
            //commit('setDataCar',[]);
            console.log(err);
            return [];
            });
}

export async function saveData ({commit},param) {
    let url = host.hostURL+'api/buyitem/save';
    let token = host.token();
    let config = { headers: { Authorization: 'Bearer ' + token } };
    //axios.defaults.headers.common['Access-Control-Allow-Origin'] = '*';
    return await 
        axios.post(url,param,config)
            .then(res => {
            //console.log(res);
            return res.data;
            })
            .catch(err => {
            console.log(err);
            return [{fnsuccess:"false",msg:JSON.stringify(err),id:param.id}];
            })
        ;
}


export async function uploadImage ({commit},param) {
    let url = host.hostURL+'api/buyitem/uploadimage';
    return await 
        axios.post(url, param, {headers: { 'Content-Type': 'multipart/form-data' }})
            .then(res => {
            console.log(res);
            return res.data;
            })
            .catch(err => {
            //commit('setDepartment',[]);
            console.log(err);
            return [];
            })
        ;
}



export async function getQRcodeBin ({commit},param) {
    let url = host.hostURL+'api/buyitems/qrcode/bin'; 
    let token = host.token();
    let config = { headers: { Authorization: 'Bearer ' + token } };
    //axios.defaults.headers.common['Access-Control-Allow-Origin'] = '*';
    return await 
        axios.get(url,config)
            .then(res => {
            // console.log(res);
            if (res.data.fnsuccess == "true"){
            commit('setData',res.data.data);
            commit('setDataSupplier',res.data.supplier);
            return res;
            } else {
            return [];
            }
            })
            .catch(err => {
            commit('setData',[]);
            commit('setDataSupplier',[]);
            console.log(err);
            return [];
            });
}



export async function getTankQrCodeGenLot ({commit},param) {
    let url = host.hostURL+'api/tankqrcode/genlot/get'; 
    let token = host.token();
    let config = { headers: { Authorization: 'Bearer ' + token } };
    //axios.defaults.headers.common['Access-Control-Allow-Origin'] = '*';
    return await 
        axios.get(url,config)
            .then(res => {
            // console.log(res);
            if (res.data.fnsuccess == "true"){
            commit('setDataQrcodeBin',res.data.data);
            return res;
            } else {
            return [];
            }
            })
            .catch(err => {
            commit('setDataQrcodeBin',[]);
            console.log(err);
            return [];
            });
}

export async function deleteData ({commit},param) {
    let url = host.hostURL+'api/tankqrcode/genlot/delete';
    let token = host.token();
    let config = { headers: { Authorization: 'Bearer ' + token } };
    //axios.defaults.headers.common['Access-Control-Allow-Origin'] = '*';
    return await 
        axios.post(url,param,config)
            .then(res => {
                if (res.data.fnsuccess == "true"){
                    commit('setDataQrcodeBin',res.data.data);
                    return res.data;
                } else {
                    commit('setDataQrcodeBin',[]);
                    console.log(res);
                    return [];
                }
            })
            .catch(err => {
            console.log(err);
            return [];
            // return [{fnsuccess:"false",msg:JSON.stringify(err),id:param.id}];
            })
        ;
}

export async function saveTankQrCodeGenLot ({commit},param) {
    let url = host.hostURL+'api/tankqrcode/genlot/save';
    let token = host.token();
    let config = { headers: { Authorization: 'Bearer ' + token } };
    //axios.defaults.headers.common['Access-Control-Allow-Origin'] = '*';
    return await 
        axios.post(url,param,config)
            .then(res => {
                //console.log(res);
                if (res.data.fnsuccess == "true"){
                    commit('setDataQrcodeBin',res.data.data);
                    return res.data;
                } else {
                    commit('setDataQrcodeBin',[]);
                    console.log(res);
                    return [];
                }
            })
            .catch(err => {
            console.log(err);
            return [];
            // return [{fnsuccess:"false",msg:JSON.stringify(err),id:param.id}];
            })
        ;
}

export async function getTankQrCodeGenLotWhere ({commit},param) {
    let url = host.hostURL+'api/tankqrcode/genlot/where'; 
    let token = host.token();
    let config = { headers: { Authorization: 'Bearer ' + token } };
    //axios.defaults.headers.common['Access-Control-Allow-Origin'] = '*';
    return await 
        axios.post(url,param,config)
            .then(res => {
            return res;
            })
            .catch(err => {
            console.log(err);
            return [];
            });
}

export async function getItemGroup ({commit},param) {
    let url = host.hostURL+'api/buyitems/prefix/get'; 
    let token = host.token();
    let config = { headers: { Authorization: 'Bearer ' + token } };
    //axios.defaults.headers.common['Access-Control-Allow-Origin'] = '*';
    return await 
        axios.post(url,param,config)
            .then(res => {
            return res;
            })
            .catch(err => {
            console.log(err);
            return [];
            });
}