/*
export function someMutation (state) {
}
*/

export const setHospital = (state, values) => {
  state.alldata = values;
}

export const setHospital_type = (state, values) => {
  state.hospital_type = values;
}

export const setPayment_type = (state, values) => {
  state.payment_type = values;
}

export const setParent_zone = (state, values) => {
  state.parent_zone = values;
}

export const setContractData = (state, values) => {
  state.contract_data = values;
}

export const setContractHospital = (state, values) => {
  state.contract_hos = values;
}

export const setContractTransection = (state, values) => {
  state.contract_transection = values;
}

export const setHospitalAllZone = (state, values) => {
  state.hospital_all_zone = values;
}
