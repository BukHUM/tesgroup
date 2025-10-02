//export const hostURL = 'http://192.168.1.156:3010/wwwAPI/';
//export const hostPDFURL = 'http://192.168.1.156:3010/eqmPDF/';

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
