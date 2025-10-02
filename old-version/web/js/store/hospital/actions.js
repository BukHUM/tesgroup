import axios from 'axios';
import * as host from '../host';


export async function getHospital ({commit},param) {
    let url = host.hostURL+'api/hospitals';
    let token = host.token();
    let config = { headers: { Authorization: 'Bearer ' + token } };
    //axios.defaults.headers.common['Access-Control-Allow-Origin'] = '*';
    return await 
        axios.get(url,config)
            .then(res => {
            console.log(res);
            if (res.data.fnsuccess == "true"){
            commit('setHospital',res.data.data);
            return res;
            } else {
            return [];
            }
            })
            .catch(err => {
            commit('setHospital',[]);
            console.log(err);
            return [];
            })
        ;
}

export async function getHospitalType ({commit},param) {
    let url = host.hostURL+'api/hospital/type';
    let token = host.token();
    let config = { headers: { Authorization: 'Bearer ' + token } };
    //axios.defaults.headers.common['Access-Control-Allow-Origin'] = '*';
    return await 
        axios.get(url,config)
            .then(res => {
            //console.log(res);
            if (res.data.fnsuccess == "true"){
            commit('setHospital_type',res.data.data);
            return res;
            } else {
            return [];
            }
            })
            .catch(err => {
            commit('setHospital_type',[]);
            console.log(err);
            return [];
            })
        ;
}

export async function getPaymentType ({commit},param) {
    let url = host.hostURL+'api/hospital/payment';
    let token = host.token();
    let config = { headers: { Authorization: 'Bearer ' + token } };
    //axios.defaults.headers.common['Access-Control-Allow-Origin'] = '*';
    return await 
        axios.get(url,config)
            .then(res => {
            //console.log(res);
            if (res.data.fnsuccess == "true"){
            commit('setPayment_type',res.data.data);
            return res;
            } else {
            return [];
            }
            })
            .catch(err => {
            commit('setPayment_type',[]);
            console.log(err);
            return [];
            })
        ;
}

export async function getParentZone ({commit},param) {
    let url = host.hostURL+'api/predata/parentzone/get';
    let token = host.token();
    let config = { headers: { Authorization: 'Bearer ' + token } };
    //axios.defaults.headers.common['Access-Control-Allow-Origin'] = '*';
    return await 
        axios.get(url,config)
            .then(res => {
            //console.log(res);
            if (res.data.fnsuccess == "true"){
            commit('setParent_zone',res.data.data);
            return res;
            } else {
            return [];
            }
            })
            .catch(err => {
            commit('setParent_zone',[]);
            console.log(err);
            return [];
            })
        ;
}

export async function getContractData ({commit},param) {
    let url = host.hostURL+'api/hospital/contract/get';
    let token = host.token();
    let config = { headers: { Authorization: 'Bearer ' + token } };
    //axios.defaults.headers.common['Access-Control-Allow-Origin'] = '*';
    return await 
        axios.post(url,param,config)
            .then(res => {
            // console.log(res);
            if (res.data.fnsuccess == "true"){
            commit('setContractData',res.data.data);
            return res;
            } else {
            return [];
            }
            })
            .catch(err => {
            commit('setContractData',[]);
            console.log(err);
            return [];
            })
        ;
}



export async function saveData ({commit},param) {
    let url = host.hostURL+'api/hospital/save';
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


export async function saveDataContract ({commit},param) {
    let url = host.hostURL+'api/hospital/contract/save';
    let token = host.token();
    let config = { headers: { Authorization: 'Bearer ' + token } };
    //axios.defaults.headers.common['Access-Control-Allow-Origin'] = '*';
    return await 
        axios.post(url,param,config)
            .then(res => {
            // console.log(res);
            commit('setContractData',res.data.data);
            return res.data;
            })
            .catch(err => {
            console.log(err);
            return [{fnsuccess:"false",msg:JSON.stringify(err),id:param.id}];
            })
        ;
}


export async function getTransectionContract ({commit},param) {
    let url = host.hostURL+'api/hospital/contract/transection/get';
    let token = host.token();
    let config = { headers: { Authorization: 'Bearer ' + token } };
    //axios.defaults.headers.common['Access-Control-Allow-Origin'] = '*';
    return await 
        axios.post(url,param,config)
            .then(res => {
            console.log(res);
            commit('setContractTransection',res.data.data);
            return res.data;
            })
            .catch(err => {
            console.log(err);
            return [{fnsuccess:"false",msg:JSON.stringify(err),id:param.id}];
            })
        ;
}

export async function getHospitalAllZone ({commit},param) {
    let url = host.hostURL+'api/hospital/allzone/get';
    let token = host.token();
    let config = { headers: { Authorization: 'Bearer ' + token } };
    //axios.defaults.headers.common['Access-Control-Allow-Origin'] = '*';
    return await 
        axios.post(url,param,config)
            .then(res => {
            // console.log(res);
            if (res.data.fnsuccess == "true"){
            commit('setHospitalAllZone',res.data.data);
            return res;
            } else {
            return [];
            }
            })
            .catch(err => {
            commit('setHospitalAllZone',[]);
            console.log(err);
            return [];
            })
        ;
}