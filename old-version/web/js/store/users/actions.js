import axios from 'axios';
import * as host from '../host';
import { Loading,QSpinnerGears } from 'quasar';

export async function getUsers ({commit},param) {
    let url = host.hostURL+'api/myuser';
    let token = host.token();
    let config = { headers: { Authorization: 'Bearer ' + token } };
    //axios.defaults.headers.common['Access-Control-Allow-Origin'] = '*';
    return await 
        axios.get(url,config)
            .then(res => {
            //console.log(res);
            if (res.data.fnsuccess == "true"){
            commit('setUsers',res.data);
            return res;
            } else {
            return [];
            }
            })
            .catch(err => {
            commit('setUsers',[]);
            console.log(err);
            return [];
            })
        ;
}

export async function getDepartment ({commit},param) {
    let url = host.hostURL+'api/department';
    let token = host.token();
    let config = { headers: { Authorization: 'Bearer ' + token } };
    //axios.defaults.headers.common['Access-Control-Allow-Origin'] = '*';
    return await 
        axios.get(url,config)
            .then(res => {
            //console.log(res);
            if (res.data.fnsuccess == "true"){
            commit('setDepartment',res.data.data);
            return res;
            } else {
            return [];
            }
            })
            .catch(err => {
            commit('setDepartment',[]);
            console.log(err);
            return [];
            })
        ;
}


export async function uploadImage ({commit},param) {
    let url = host.hostURL+'api/myuser/uploadimage';
    //let token = host.token();
    //let config = { headers: { Authorization: 'Bearer ' + token } };
    //axios.defaults.headers.common['Access-Control-Allow-Origin'] = '*';
    return await 
        axios.post(url, param, {headers: { 'Content-Type': 'multipart/form-data' }})
            .then(res => {
            console.log(res);
            if (res.data.fnsuccess == "true"){
            //commit('setDepartment',res.data.data);
            return res;
            } else {
            return [];
            }
            })
            .catch(err => {
            //commit('setDepartment',[]);
            console.log(err);
            return [];
            })
        ;
}



export async function saveData ({commit},param) {
    let url = host.hostURL+'api/myuser/save';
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


export async function authLogin ({commit},param) {
    let url = host.hostURL+'api/auth/login';
    localStorage.setItem('tes_token','');
    //axios.defaults.headers.common['Access-Control-Allow-Origin'] = '*';
    return await 
        axios.post(url,param)
            .then(res => {
            //console.log(res);
            if (res.data.fnsuccess+'' == "true"){
            const token = res.data.tes_token+'';
            const secret = res.data.secret+'';
            localStorage.setItem('tes_token',token);
            localStorage.setItem('tes_secret',secret);
            commit('setUser',res.data.user);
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


export async function saveNewPass ({commit},param) {
    //console.log(param);
    let token = host.token();
    //console.log(token);
    let config = { headers: { Authorization: 'Bearer ' + token } };    
    let url = host.hostURL+'api/auth/saveNewPassword';
    return await 
        axios.post(url,param,config)
            .then(res => {
            //console.log(res);
            if (res.data.fnsuccess == "true"){
            //localStorage.setItem('tes_token',res.data.tes_token);
            return res;
            } else {
            return [];
            }
            })
            .catch(err => {
            console.log(err);
            return [];
            })
        ;
}


export async function chkLocalToken ({commit},page) {
    commit('setUser',[]);
    //let token = (localStorage.getItem('tes_token')+'').replace('null','').replace('undefined','');
    let token = host.token();
    //commit('setToken',token);
    //console.log(token);
    if(token==''){
        if(this.$router.currentRoute.path != '/login'){this.$router.push('/login');};
        return;
    };
    
    //return 'loginPage';
    let url = host.hostURL+'api/auth/getUserLogin';
    let config = { headers: { Authorization: 'Bearer ' + token } };
    //console.log(config);
    
    Loading.show();
    return await 
        axios.get(url,config)
            .then(res => {
            //console.log(res);
            if (res.data.fnsuccess+'' == "true"){
                Loading.hide();
                commit('setUser',res.data.user);
                if(this.$router.currentRoute.path != page){this.$router.push(page);};
                return res;
            } else {
                Loading.hide();
                commit('setUser',[]);
                if(this.$router.currentRoute.path != '/login'){this.$router.push('/login');};
                return [];
            }
            })
            .catch(err => {
            Loading.hide();
            console.log(err);
            commit('setUser',[]);
            if(this.$router.currentRoute.path != '/login'){this.$router.push('/login');};
            return [];
            })
        ;
}