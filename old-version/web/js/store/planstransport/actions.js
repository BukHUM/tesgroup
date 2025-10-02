import axios from 'axios';
import * as host from '../host';


export async function getPlansTransport ({commit},param) {
    let url = host.hostURL+'api/plans/transport/get';
    let token = host.token();
    let config = { headers: { Authorization: 'Bearer ' + token } };
    //axios.defaults.headers.common['Access-Control-Allow-Origin'] = '*';
    return await 
            axios.post(url,param,config)
            .then(res => {
            // console.log(res);
            if (res.data.fnsuccess == "true"){
            commit('setPlansTransport',res.data.data);
            commit('setPlansName',res.data.plans);
            commit('setZone',res.data.zone);
            return res;
            } else {
            return [];
            }
            })
            .catch(err => {
            commit('setPlansTransport',[]);
            commit('setPlansName',[]);
            commit('setZone',[]);
            console.log(err);
            return [];
            })
        ;
}

export async function getPlansTransportDetails ({commit},param) {
    let url = host.hostURL+'api/plans/transport/details/get';
    let token = host.token();
    let config = { headers: { Authorization: 'Bearer ' + token } };
    //axios.defaults.headers.common['Access-Control-Allow-Origin'] = '*';
    return await 
            axios.post(url,param,config)
            .then(res => {
            // console.log(res);
            if (res.data.fnsuccess == "true"){
            commit('setPlanDetails',res.data.data);
            return res;
            } else {
            return [];
            }
            })
            .catch(err => {
            commit('setPlanDetails',[]);
            console.log(err);
            return [];
            })
        ;
}


export async function checkTransection ({commit},param) {
    let url = host.hostURL+'api/plans/transection/check';
    let token = host.token();
    let config = { headers: { Authorization: 'Bearer ' + token } };
    //axios.defaults.headers.common['Access-Control-Allow-Origin'] = '*';
    return await 
            axios.post(url,param,config)
            .then(res => {
            // console.log(res);
            if (res.data.fnsuccess == "true"){
            commit('setTransection',res.data.data);
            return res;
            } else {
            return [];
            }
            })
            .catch(err => {
            commit('setTransection',[]);
            console.log(err);
            return [];
            })
        ;
}


export async function saveData ({commit},param) {
    let url = host.hostURL+'api/plans/transport/save';
    let token = host.token();
    let config = { headers: { Authorization: 'Bearer ' + token } };
    //axios.defaults.headers.common['Access-Control-Allow-Origin'] = '*';
    return await 
        axios.post(url,param,config)
            .then(res => {
                commit('setTransection',res.data.data);
                commit('setPlansName',res.data.plans);                
                //console.log(res);
                return res.data;
            })
            .catch(err => {
                console.log(err);
                return [{fnsuccess:"false",msg:JSON.stringify(err),id:param.id}];
            })
        ;
}


export async function createTransectionsByPlans ({commit},param) {
    let url = host.hostURL+'api/plans/transection/create';
    let token = host.token();
    let config = { headers: { Authorization: 'Bearer ' + token } };
    //axios.defaults.headers.common['Access-Control-Allow-Origin'] = '*';
    return await 
        axios.post(url,param,config)
            .then(res => {
                return res.data;
            })
            .catch(err => {
                console.log(err);
                return [{fnsuccess:"false",msg:JSON.stringify(err),id:param.id}];
            })
        ;
}




export async function saveNewTransections ({commit},param) {
    let url = host.hostURL+'api/plans/transection/save';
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