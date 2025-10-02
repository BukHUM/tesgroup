export function GetterBinDamage (state) {
    return JSON.parse(JSON.stringify(state.alldata));
}

export function GetterImageBinDamage (state) {
    return JSON.parse(JSON.stringify(state.urlIMG));
}