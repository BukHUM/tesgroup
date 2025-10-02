import axios from 'axios';
import * as host from '../host';


export async function getWasteType ({commit},param) {
    let url = host.hostURL+'api/wastetype';
    let token = host.token();
    let config = { headers: { Authorization: 'Bearer ' + token } };
    //axios.defaults.headers.common['Access-Control-Allow-Origin'] = '*';
    return await 
        axios.get(url,config)
            .then(res => {
            //console.log(res);
            if (res.data.fnsuccess == "true"){
            commit('setWasteType',res.data.data);
            return res;
            } else {
            return [];
            }
            })
            .catch(err => {
            commit('setWasteType',[]);
            console.log(err);
            return [];
            })
        ;
}

export async function saveData ({commit},param) {
    let url = host.hostURL+'api/wastetype/save';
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