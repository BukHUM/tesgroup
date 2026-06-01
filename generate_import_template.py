from openpyxl import Workbook
from openpyxl.styles import Alignment, Font, PatternFill
from openpyxl.utils import get_column_letter
from openpyxl.workbook.defined_name import DefinedName
from openpyxl.worksheet.datavalidation import DataValidation


def add_sheet(wb, name, headers, widths=None, sample_row=None, notes=None):
    ws = wb.create_sheet(title=name)
    ws.append(headers)
    if sample_row is not None:
        ws.append(sample_row)

    ws.freeze_panes = "A2"
    ws.row_dimensions[1].height = 20
    ws.auto_filter.ref = f"A1:{get_column_letter(len(headers))}1"

    header_fill = PatternFill("solid", fgColor="1F2937")  # slate-800
    header_font = Font(color="FFFFFF", bold=True)
    header_align = Alignment(vertical="center")

    for col_idx, _ in enumerate(headers, 1):
        cell = ws.cell(row=1, column=col_idx)
        cell.fill = header_fill
        cell.font = header_font
        cell.alignment = header_align
        # Optional columns (no *) are italic for readability
        if "*" not in str(cell.value):
            cell.font = Font(color="FFFFFF", bold=True, italic=True)

        width = 18
        if widths and col_idx - 1 < len(widths) and widths[col_idx - 1] is not None:
            width = widths[col_idx - 1]
        ws.column_dimensions[get_column_letter(col_idx)].width = width

    if notes:
        start_col = len(headers) + 2
        ws.cell(row=1, column=start_col, value="NOTES").font = Font(bold=True)
        for i, line in enumerate(notes, 2):
            ws.cell(row=i, column=start_col, value=line)
        ws.column_dimensions[get_column_letter(start_col)].width = 60

    return ws


def main():
    file_name = "tesgroup_import_template_th.xlsx"

    wb = Workbook()
    wb.remove(wb.active)  # remove default sheet

    regions = add_sheet(
        wb,
        "ภูมิภาค",
        [
            "region_code*",
            "region_name_th*",
            "region_name_en",
            "is_active* (TRUE/FALSE)",
            "remark",
        ],
        widths=[16, 28, 28, 22, 28],
        sample_row=["R01", "ภาคกลาง", "Central", True, ""],
        notes=[
            "ใช้ region_code เป็นรหัสอ้างอิง (ห้ามซ้ำ)",
            "* = จำเป็นต้องกรอก",
        ],
    )

    departments = add_sheet(
        wb,
        "สายงาน",
        [
            "department_code*",
            "department_name_th*",
            "department_name_en",
            "region_code*",
            "is_active* (TRUE/FALSE)",
            "remark",
        ],
        widths=[18, 30, 28, 16, 22, 28],
        sample_row=["DEP001", "สายงาน A", "Department A", "R01", True, ""],
        notes=[
            "1 สายงาน เลือกได้ 1 ภูมิภาค (อ้างอิงด้วย region_code)",
            "ใช้ department_code เป็นรหัสอ้างอิง (ห้ามซ้ำ)",
        ],
    )

    hospitals = add_sheet(
        wb,
        "โรงพยาบาล",
        [
            "hospital_code*",
            "hospital_name_th*",
            "hospital_name_en",
            "department_code*",
            "region_code*",
            "address",
            "province",
            "is_active* (TRUE/FALSE)",
            "remark",
        ],
        widths=[18, 34, 30, 18, 16, 34, 18, 22, 28],
        sample_row=[
            "H0001",
            "รพ. ตัวอย่าง",
            "Sample Hospital",
            "DEP001",
            "R01",
            "",
            "",
            True,
            "",
        ],
        notes=[
            "1 โรงพยาบาล มี 1 สายงาน (department_code)",
            "แนะนำให้ region_code ของโรงพยาบาลสอดคล้องกับ region_code ของสายงานที่เลือก",
        ],
    )

    disposal_sites = add_sheet(
        wb,
        "โรงกำจัด",
        [
            "disposal_site_code*",
            "disposal_site_name_th*",
            "disposal_site_name_en",
            "region_code*",
            "address",
            "province",
            "is_active* (TRUE/FALSE)",
            "remark",
        ],
        widths=[20, 36, 30, 16, 34, 18, 22, 28],
        sample_row=[
            "D0001",
            "โรงกำจัดตัวอย่าง",
            "Sample Disposal Site",
            "R01",
            "",
            "",
            True,
            "",
        ],
        notes=[
            "1 ภูมิภาค มีได้หลายโรงกำจัด (โรงกำจัดเลือกได้ 1 ภูมิภาค ด้วย region_code)",
            "ใช้ disposal_site_code เป็นรหัสอ้างอิง (ห้ามซ้ำ)",
        ],
    )

    users = add_sheet(
        wb,
        "ผู้ใช้งาน",
        [
            "employee_code*",
            "username*",
            "email",
            "first_name*",
            "last_name*",
            "phone",
            "department_code*",
            "hospital_code",
            "disposal_site_code",
            "is_active* (TRUE/FALSE)",
            "remark",
        ],
        widths=[18, 22, 28, 20, 20, 18, 18, 18, 20, 22, 28],
        sample_row=[
            "E0001",
            "user01",
            "user01@example.com",
            "สมชาย",
            "ใจดี",
            "",
            "DEP001",
            "H0001",
            "D0001",
            True,
            "",
        ],
        notes=[
            "1 คน 1 สายงาน (department_code)",
            "hospital_code: ใส่ได้ถ้าต้องการผูกผู้ใช้งานกับโรงพยาบาล",
            "disposal_site_code: ใส่ได้ถ้าต้องการผูกผู้ใช้งานกับโรงกำจัด",
        ],
    )

    instructions = add_sheet(
        wb,
        "วิธีใช้งาน",
        ["topic", "detail"],
        widths=[18, 90],
    )
    for row in [
        (
            "Import order",
            "ภูมิภาค -> สายงาน -> โรงพยาบาล/โรงกำจัด -> ผู้ใช้งาน (เพื่อให้รหัสอ้างอิงมีอยู่ก่อน)",
        ),
        ("Key rules", "ทุก *_code ต้องไม่ซ้ำ และใช้เป็นตัวอ้างอิงข้ามชีท"),
        (
            "Relations",
            "สายงานเลือกได้ 1 ภูมิภาค; โรงพยาบาลมี 1 สายงาน; โรงกำจัดเลือกได้ 1 ภูมิภาค; ผู้ใช้งานมี 1 สายงาน",
        ),
        ("Excel tips", "กรอกคอลัมน์ *_code โดยเลือกจาก dropdown เพื่อลดการพิมพ์ผิด"),
    ]:
        instructions.append(list(row))

    # Add a hidden helper sheet for validation lists
    lists = wb.create_sheet(title="_Lists")
    lists.sheet_state = "hidden"
    lists["A1"] = "region_code"
    lists["B1"] = "department_code"
    lists["C1"] = "hospital_code"
    lists["D1"] = "disposal_site_code"

    max_rows = 1000
    for i in range(2, max_rows + 1):
        lists[f"A{i}"] = f'=IF(\'ภูมิภาค\'!A{i}="","",\'ภูมิภาค\'!A{i})'
        lists[f"B{i}"] = f'=IF(\'สายงาน\'!A{i}="","",\'สายงาน\'!A{i})'
        lists[f"C{i}"] = f'=IF(\'โรงพยาบาล\'!A{i}="","",\'โรงพยาบาล\'!A{i})'
        lists[f"D{i}"] = f'=IF(\'โรงกำจัด\'!A{i}="","",\'โรงกำจัด\'!A{i})'

    wb.defined_names.add(
        DefinedName("RegionCodes", attr_text=f"'_Lists'!$A$2:$A${max_rows}")
    )
    wb.defined_names.add(
        DefinedName("DepartmentCodes", attr_text=f"'_Lists'!$B$2:$B${max_rows}")
    )
    wb.defined_names.add(
        DefinedName("HospitalCodes", attr_text=f"'_Lists'!$C$2:$C${max_rows}")
    )
    wb.defined_names.add(
        DefinedName("DisposalSiteCodes", attr_text=f"'_Lists'!$D$2:$D${max_rows}")
    )

    # Validations
    region_dv = DataValidation(type="list", formula1="=RegionCodes", allow_blank=False)
    department_dv = DataValidation(
        type="list", formula1="=DepartmentCodes", allow_blank=False
    )
    hospital_dv = DataValidation(type="list", formula1="=HospitalCodes", allow_blank=True)
    disposal_site_dv = DataValidation(
        type="list", formula1="=DisposalSiteCodes", allow_blank=True
    )

    departments.add_data_validation(region_dv)
    region_dv.add(f"D2:D{max_rows}")

    hospitals.add_data_validation(department_dv)
    department_dv.add(f"D2:D{max_rows}")

    hospitals.add_data_validation(region_dv)
    region_dv.add(f"E2:E{max_rows}")

    users.add_data_validation(department_dv)
    department_dv.add(f"G2:G{max_rows}")

    users.add_data_validation(hospital_dv)
    hospital_dv.add(f"H2:H{max_rows}")

    users.add_data_validation(disposal_site_dv)
    disposal_site_dv.add(f"I2:I{max_rows}")

    disposal_sites.add_data_validation(region_dv)
    region_dv.add(f"D2:D{max_rows}")

    wb.save(file_name)
    print(file_name)


if __name__ == "__main__":
    main()

