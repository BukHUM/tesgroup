export function GetterUsers (state) {
    return JSON.parse(JSON.stringify(state.alldata));
}

export function GetterDataLogin (state) {
    return JSON.parse(JSON.stringify(state.user));
}

export function GetterPathImage (state) {
    return JSON.parse(JSON.stringify(state.path_image));
}

export function GetterDepartment (state) {
    return JSON.parse(JSON.stringify(state.department));
}

export function GetterDepartment_level (state) {
    return JSON.parse(JSON.stringify(state.department_level));
}

export function GetterToken (state) {
    return state.token;
}

export function GetterShowMenu (state) {
    return JSON.parse(JSON.stringify(state.showmenu));
}