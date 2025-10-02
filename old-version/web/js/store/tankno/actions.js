import axios from 'axios';
import * as host from '../host';


export async function getTankNo ({commit},param) {
    let url = host.hostURL+'api/tankno';
    let token = host.token();
    let config = { headers: { Authorization: 'Bearer ' + token } };
    //axios.defaults.headers.common['Access-Control-Allow-Origin'] = '*';
    return await 
        axios.get(url,config)
            .then(res => {
            //console.log(res);
            if (res.data.fnsuccess == "true"){
            commit('setTankNo',res.data.data);
            return res;
            } else {
            return [];
            }
            })
            .catch(err => {
            commit('setTankNo',[]);
            console.log(err);
            return [];
            })
        ;
}

export async function saveData ({commit},param) {
    let url = host.hostURL+'api/tankno/save';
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