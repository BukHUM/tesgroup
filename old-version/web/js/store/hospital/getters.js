export function GetterHospital (state) {
    return JSON.parse(JSON.stringify(state.alldata));
}
export function GetterHospitalType (state) {
    return JSON.parse(JSON.stringify(state.hospital_type));
}
export function GetterPaymentType (state) {
    return JSON.parse(JSON.stringify(state.payment_type));
}
export function GetterParentZone (state) {
    return JSON.parse(JSON.stringify(state.parent_zone));
}
export function GetterContractData (state) {
    return JSON.parse(JSON.stringify(state.contract_data));
}
export function GetterContractHospital (state) {
    return JSON.parse(JSON.stringify(state.contract_hos));
}
export function GetterContractTransection (state) {
    return JSON.parse(JSON.stringify(state.contract_transection));
}
export function GetterHospitalAllZone (state) {
    return JSON.parse(JSON.stringify(state.hospital_all_zone));
}