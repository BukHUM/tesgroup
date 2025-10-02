import axios from 'axios';
import * as host from '../host';


export async function getDataPrepare ({commit},param) {
    let url = host.hostURL+'api/data/prepare';
    let token = host.token();
    let config = { headers: { Authorization: 'Bearer ' + token } };
    //console.log(param);
    
    //axios.defaults.headers.common['Access-Control-Allow-Origin'] = '*';
    return await 
        axios.post(url,param,config)
            .then(res => {
            //console.log(res);
            if (res.data.fnsuccess == "true"){
                let d = res.data;
                // console.log(d);
                return d;
            } else {
                console.log(res);
                return [];
            }
            })
            .catch(err => {
                console.log(err);
            return [];
            })
        ;
}


export async function getTransection ({commit},param) {
    let url = host.hostURL+'api/transections';
    let token = host.token();
    let config = { headers: { Authorization: 'Bearer ' + token } };
    //console.log(param);
    
    //axios.defaults.headers.common['Access-Control-Allow-Origin'] = '*';
    return await 
        axios.post(url,param,config)
            .then(res => {
            //console.log(res);
            if (res.data.fnsuccess == "true"){
            let d = res.data.data;
            for (let i = 0; i < d.length; i++) {
                if(d[i].inactive==0){d[i].inactive=true;}else{d[i].inactive=false;}
            }
            //console.log(d);
            commit('setTransection',d);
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


export async function getTransectionByDAY ({commit},param) {
    let url = host.hostURL+'api/transectionsByDAY';
    let token = host.token();
    let config = { headers: { Authorization: 'Bearer ' + token } };
    //console.log(param);
    
    //axios.defaults.headers.common['Access-Control-Allow-Origin'] = '*';
    return await 
        axios.post(url,param,config)
            .then(res => {
            console.log(res);
            if (res.data.fnsuccess == "true"){
            let d = res.data.data;
            for (let i = 0; i < d.length; i++) {
                if(d[i].inactive==0){d[i].inactive=true;}else{d[i].inactive=false;}
            }
            //console.log(d);
            commit('setTransection',d);
            return res;
            } else {
            commit('setTransection',[]);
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

export async function getCars ({commit},param) {
    let url = host.hostURL+'api/cars';
    let token = host.token();
    let config = { headers: { Authorization: 'Bearer ' + token } };
    //axios.defaults.headers.common['Access-Control-Allow-Origin'] = '*';
    return await 
        axios.post(url,param,config)
            .then(res => {
            //console.log(res);
            if (res.data.fnsuccess == "true"){
            commit('setCars',res.data.data);
            return res;
            } else {
            return [];
            }
            })
            .catch(err => {
            commit('setCars',[]);
            console.log(err);
            return [];
            })
        ;
}

export async function saveData ({commit},param) {
    let url = host.hostURL+'api/transection/save';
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

export async function saveRequest ({commit},param) {
    let url = host.hostURL+'api/transection/saveAction';
    let token = host.token();
    let config = { headers: { Authorization: 'Bearer ' + token } };
    //axios.defaults.headers.common['Access-Control-Allow-Origin'] = '*';
    return await 
        axios.post(url,param,config)
            .then(res => {
            console.log(res);
            return res.data;
            })
            .catch(err => {
            console.log(err);
            return [{fnsuccess:"false",msg:JSON.stringify(err),id:param.id}];
            })
        ;
}


export async function getDetail ({commit},param) {
    let url = host.hostURL+'api/transectionDTL';
    let token = host.token();
    let config = { headers: { Authorization: 'Bearer ' + token } };
    //console.log(param);
    
    //axios.defaults.headers.common['Access-Control-Allow-Origin'] = '*';
    return await 
        axios.post(url,param,config)
            .then(res => {
            console.log(res);
            if (res.data.fnsuccess == "true"){
            let d = res.data.data;
            for (let i = 0; i < d.length; i++) {
                if(d[i].inactive==0){d[i].inactive=true;}else{d[i].inactive=false;}
            }
            //console.log(d);
            commit('setTransectionDTL',d);
            return res;
            } else {
            return [];
            }
            })
            .catch(err => {
            commit('setTransectionDTL',[]);
            console.log(err);
            return [];
            })
        ;
}

export async function getTransectionPlanByHos ({commit},param) {
    let url = host.hostURL+'api/transections/plan/hos/get';
    let token = host.token();
    let config = { headers: { Authorization: 'Bearer ' + token } };
    //console.log(param);
    
    //axios.defaults.headers.common['Access-Control-Allow-Origin'] = '*';
    return await 
        axios.post(url,param,config)
            .then(res => {
            console.log(res);
            if (res.data.fnsuccess == "true"){
            // let d = res.data.data;
            // for (let i = 0; i < d.length; i++) {
            //     if(d[i].inactive==0){d[i].inactive=true;}else{d[i].inactive=false;}
            // }
            //console.log(d);
            commit('setTransectionPlant',res.data);
            return res;
            } else {
            return [];
            }
            })
            .catch(err => {
            commit('setTransectionPlant',null);
            console.log(err);
            return [];
            })
        ;
}

export async function getAllHospitalPlan ({commit},param) {
    let url = host.hostURL+'api/transections/plan/allhosname/get';
    let token = host.token();
    let config = { headers: { Authorization: 'Bearer ' + token } };
    //console.log(param);
    return await 
        axios.post(url,param,config)
            .then(res => {
            console.log(res);
            if (res.data.fnsuccess == "true"){
                commit('setAllHospitalPlan',res.data.data_hos);
                return res;
            } else {
                return [];
            }
            })
            .catch(err => {
                commit('setAllHospitalPlan',null);
                console.log(err);
            return [];
            })
        ;
}

export async function getAllDatePlan ({commit},param) {
    let url = host.hostURL+'api/transections/plan/alldate/get';
    let token = host.token();
    let config = { headers: { Authorization: 'Bearer ' + token } };
    //console.log(param);
    return await 
        axios.post(url,param,config)
            .then(res => {
            if (res.data.fnsuccess == "true"){
                commit('setAllHospitalPlan',res.data.data_hos);
                return res;
            } else {
                return [];
            }
            })
            .catch(err => {
                commit('setAllHospitalPlan',null);
                console.log(err);
            return [];
            })
        ;
}

export async function getPlanByDate ({commit},param) {
    let url = host.hostURL+'api/transections/plan/bydate/get';
    let token = host.token();
    let config = { headers: { Authorization: 'Bearer ' + token } };
    //console.log(param);
    return await 
        axios.post(url,param,config)
            .then(res => {
            if (res.data.fnsuccess == "true"){
                commit('setDataTnPlan',res.data.data);
                return res;
            } else {
                return [];
            }
            })
            .catch(err => {
                commit('setDataTnPlan',null);
                console.log(err);
                return [];
            })
        ;
}

export async function savePlanByDate ({commit},param) {
    let url = host.hostURL+'api/transections/plan/bydate/save';
    let token = host.token();
    let config = { headers: { Authorization: 'Bearer ' + token } };
    //console.log(param);
    return await 
        axios.post(url,param,config)
            .then(res => {
            console.log(res);
            if (res.data.fnsuccess == "true"){
                commit('setDataTnPlan',res.data.data);
                return res;
            } else {
                return [];
            }
            })
            .catch(err => {
                commit('setDataTnPlan',null);
                console.log(err);
                return [];
            })
        ;
}

