export function GetterPlansTransport (state) {
    return JSON.parse(JSON.stringify(state.alldata));
}

export function GetterPlansName (state) {
    return JSON.parse(JSON.stringify(state.plans));
}

export function GetterZone (state) {
    return JSON.parse(JSON.stringify(state.zone));
}
export function GetterTransections (state) {
    return JSON.parse(JSON.stringify(state.transections));
}

export function GetterPlanDetails (state) {
    return JSON.parse(JSON.stringify(state.plan_details));
}