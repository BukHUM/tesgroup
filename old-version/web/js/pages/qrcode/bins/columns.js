
export function ColumnBuyItem() {
        var col = [
            {
            name: 'buy_date',
            required: true,
            label: 'วันที่ซื้อ',
            
            align: 'left',
            field: 'buy_date',
            //field: row => row.hospital_code,
            //format: val => `${val}`,
            sortable: true,
            style: 'width: 100px;',
            headerStyle: 'padding-left:60px;',
            },
            {
            name: 'exp_date',
            required: true,
            label: 'วันที่หมดอายุ',
            align: 'left',
            field: 'exp_date',
            //field: row => row.hospital_code,
            //format: val => `${val}`,
            sortable: true,
            style: 'width: 100px',
            },            
            {
            name: 'ref_doc_no',
            align: 'left',
            label: 'เอกสารอ้างอิง',
            field: 'ref_doc_no',
            sortable: true,
            classes: 'col-hospital-name',
            style: 'width: 100px',
            },
            {
            name: 'sup_name',
            align: 'left',
            label: 'บริษัท/ตัวแทน จัดจำหน่าย',
            field: 'sup_name',
            sortable: true,
            classes: 'col-hospital-name',
            // style: 'width: 180px',
            },
        ];
    return col;
}



export function ColumnQrCode() {
    var col = [
        {
        name: 'gen_lot',
        required: true,
        label: '#',
        align: 'left',
        field: 'gen_lot',
        //field: row => row.hospital_code,
        //format: val => `${val}`,
        sortable: true,
        style: 'width: 50px',
        },
        {
        name: 'created_at',
        required: true,
        label: 'วันที่สร้าง',
        align: 'left',
        field: 'created_at',
        //field: row => row.hospital_code,
        //format: val => `${val}`,
        sortable: true,
        style: 'width: 100px',
        },  
        {
        name: 'exp_date',
        required: true,
        label: 'วันที่หมดอายุ',
        align: 'left',
        field: 'exp_date',
        //field: row => row.hospital_code,
        //format: val => `${val}`,
        sortable: true,
        style: 'width: 100px',
        }, 
        {
        name: 'qty',
        required: true,
        label: 'จำนวน',
        align: 'left',
        field: 'qty',
        //field: row => row.hospital_code,
        //format: val => `${val}`,
        sortable: true,
        style: 'width: 50px',
        },
        {
        name: 'tank_weight',
        required: true,
        label: 'น.น.ถัง',
        align: 'left',
        field: 'tank_weight',
        //field: row => row.hospital_code,
        //format: val => `${val}`,
        sortable: true,
        style: 'width: 50px',
        },                           
        {
        name: 'ref_doc_no',
        align: 'left',
        label: 'เอกสารอ้างอิง',
        field: 'ref_doc_no',
        sortable: true,
        classes: 'col-hospital-name',
        style: 'width: 100px',
        },
        {
        name: 'sup_name',
        align: 'left',
        label: 'บริษัท/ตัวแทน จัดจำหน่าย',
        field: 'sup_name',
        sortable: true,
        classes: 'col-hospital-name',
        // style: 'width: 180px',
        },
    ];
return col;
}