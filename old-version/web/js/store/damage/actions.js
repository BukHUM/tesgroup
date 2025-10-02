import axios from 'axios';
import * as host from '../host';


export async function getBinDamageWaitApprove ({commit},param) {
    let url = host.hostURL+'api/damage/binswaitapprove/get';
    let token = host.token();
    let config = { headers: { Authorization: 'Bearer ' + token } };
    //axios.defaults.headers.common['Access-Control-Allow-Origin'] = '*';
    return await 
        axios.post(url,param,config)
            .then(res => {
            //console.log(res);
            if (res.data.fnsuccess == "true"){
            commit('setBinDamage',res.data.data);
            return res;
            } else {
            return [];
            }
            })
            .catch(err => {
            commit('setBinDamage',[]);
            console.log(err);
            return [];
            })
        ;
}


export async function getImageBinDamageWaitApprove ({commit},param) {
    let url = host.hostURL+'api/damage/binswaitapprove/image/get';
    let token = host.token();
    let config = { headers: { Authorization: 'Bearer ' + token } };
    //axios.defaults.headers.common['Access-Control-Allow-Origin'] = '*';
    return await 
        axios.post(url,param,config)
            .then(res => {
            console.log(res);
            if (res.data.fnsuccess == "true"){
            commit('setImageBinDamage',res.data);
            return true;
            } else {
            return false;
            }
            })
            .catch(err => {
                console.log(err);
                commit('setImageBinDamage',[]);
            return false;
            })
        ;
}


export async function saveData ({commit},param) {
    let url = host.hostURL+'api/damage/binswaitapprove/save';
    let token = host.token();
    let config = { headers: { Authorization: 'Bearer ' + token } };
    //axios.defaults.headers.common['Access-Control-Allow-Origin'] = '*';
    return await 
        axios.post(url,param,config)
            .then(res => {
            //console.log(res);
            if (res.data.fnsuccess == "true"){
                commit('setBinDamage',res.data.data);
                return true;
                } else {
                return false;
                }
            })
            .catch(err => {
            console.log(err);
            return false;
            })
        ;
}