export function GetterBuyItem (state) {
    return JSON.parse(JSON.stringify(state.alldata));
}

export function GetterSupplier (state) {
    return JSON.parse(JSON.stringify(state.alldataSupplier));
}

export function GetterQRcodeBin (state) {
    return JSON.parse(JSON.stringify(state.alldataQrcodeBin));
}

// export function GetterCar (state) {
//     return JSON.parse(JSON.stringify(state.alldataCar));
// }