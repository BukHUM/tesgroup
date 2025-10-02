export function GetterFactory (state) {
    return JSON.parse(JSON.stringify(state.alldata));
}