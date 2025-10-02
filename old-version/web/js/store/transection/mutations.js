export const setTransection = (state, values) => {
    state.alldata = values;
}

export const setCars = (state, values) => {
    state.cars = values;
}

export const setTransectionDTL = (state, values) => {
    state.detail = values;
}

export const setTransectionPlant = (state, values) => {
    if(values==null){
        state.data_contract = [];
        state.data_tn_contract = [];
    } else {
        state.data_contract = values.data_contract;
        state.data_tn_contract = values.data_tn_contract;
    }
}

export const setAllHospitalPlan = (state, values) => {
    state.all_hos_plan = values;
}

export const setAllDatePlan = (state, values) => {
    state.all_date_plan = values;
}

export const setDataTnPlan = (state, values) => {
    state.data_tn_plan = values;
}