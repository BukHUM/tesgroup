export function GetterTransection (state) {
    return JSON.parse(JSON.stringify(state.alldata));
}

export function GetterCars (state) {
    return JSON.parse(JSON.stringify(state.cars));
}

export function GetterDetail (state) {
    return JSON.parse(JSON.stringify(state.detail));
}

export function GetterDataContract (state) {
    return JSON.parse(JSON.stringify(state.data_contract));
}

export function GetterDataTnContract (state) {
    return JSON.parse(JSON.stringify(state.data_tn_contract));
}

export function GetterAllHospitalPlan (state) {
    return JSON.parse(JSON.stringify(state.all_hos_plan));
}

export function GetterAllDatePlan (state) {
    return JSON.parse(JSON.stringify(state.all_date_plan));
}

export function GetterDataTnPlan (state) {
    return JSON.parse(JSON.stringify(state.data_tn_plan));
}