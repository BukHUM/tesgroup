
export function ColumnHeadDamage() {
        var col = [
            {
            name: 'seq',
            required: true,
            label: '#',
            align: 'left',
            field: 'seq',
            sortable: true,
            style: 'width: 100px',
            },
            {
            name: 'createdate',
            required: true,
            label: 'วันที่แจ้ง',
            align: 'left',
            field: 'createdate',
            sortable: true,
            style: 'width: 100px',
            },            
            {
            name: 'qrcode',
            align: 'left',
            label: 'คิวอาร์โค้ด',
            field: 'qrcode',
            sortable: true,
            classes: 'col-qrcode',
            style: 'width: 100px',
            },
            {
            name: 'tankweight',
            align: 'left',
            label: 'นน.ถัง',
            field: 'tankweight',
            sortable: true,
            classes: 'col-qrcode',
            style: 'width: 100px',
            },
            {
            name: 'user_name',
            align: 'left',
            label: 'ผู้แจ้ง',
            field: 'user_name',
            sortable: true,
            classes: 'col-user-name',
            // style: 'width: 180px',
            },
        ];
    return col;
}
