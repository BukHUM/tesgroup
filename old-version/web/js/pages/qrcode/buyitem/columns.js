
export function ColumnHeadBin() {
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

export function ColumnHeadCar() {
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

export function ColumnHeadUser() {
    var col = [
            {
            name: 'buy_date',
            required: true,
            label: 'วันที่สมัครงาน',
            align: 'left',
            field: 'buy_date',
            //field: row => row.hospital_code,
            //format: val => `${val}`,
            sortable: true,
            style: 'width: 100px',
            },
            {
            name: 'exp_date',
            required: true,
            label: 'วันที่สิ้นสุด',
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
    ];
return col;
}


export function ColumnHeadOther() {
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
            style: 'width: 100px',
            },
            {
            name: 'group_data_name',
            required: true,
            label: 'ทรัพย์สิน',
            align: 'left',
            field: 'group_data_name',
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