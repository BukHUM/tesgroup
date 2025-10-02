Imports System.Data

Partial Class _Default
    Inherits System.Web.UI.Page

    Protected Sub Page_Load(sender As Object, e As EventArgs) Handles Me.Load
        If Not IsPostBack Then
            Session("AUTH") = "45"
            'Dim AUTH As String = Session("AUTH") & ""
            'If AUTH.Trim = "" Then
            '    Response.Redirect("https://www.google.com")
            '    Return
            'End If
            txtDOC_NO.Attributes.Add("onclick", "showGV('dvGVDOCNO');")
            txtHOS.Attributes.Add("onclick", "showGV('dvGVHOS');")
            txtZONE.Attributes.Add("onclick", "showGV('dvGVZONE');")
            txtFAC.Attributes.Add("onclick", "showGV('dvGVFAC');")
            txtDRIVER.Attributes.Add("onclick", "showGV('dvGVDRIVER');")
            txtWORKER.Attributes.Add("onclick", "showGV('dvGVWORKER');")
            txtCAR.Attributes.Add("onclick", "showGV('dvGVCAR');")


            txtDOC_NO.Attributes.Add("onchange", "LOADING();")
            txtHOS.Attributes.Add("onchange", "LOADING();")
            txtZONE.Attributes.Add("onchange", "LOADING();")
            txtFAC.Attributes.Add("onchange", "LOADING();")
            txtDRIVER.Attributes.Add("onchange", "LOADING();")
            txtWORKER.Attributes.Add("onchange", "LOADING();")
            txtCAR.Attributes.Add("onchange", "LOADING();")
            txtWASTE.Attributes.Add("onchange", "LOADING();")
            'cboREPORT.Attributes.Add("onchange", "LOADING();")
            'txtFDATE.Text = Now.ToString("yyyy-MM-dd")
            'txtTDATE.Text = Now.ToString("yyyy-MM-dd")

            'pnWORKER.CssClass = "HIDE"

            SET_DATA_TO_cboREPORT()
            LOAD_DATA()
        End If
    End Sub

    Private Sub LOAD_DATA()
        LOAD_DOC_NO()
        LOAD_ZONE()
        LOAD_HOSPITAL()
        LOAD_FACTORY()
        LOAD_DRIVER()
        LOAD_WORKER()
        LOAD_CAR()
        LOAD_WASTE_TYPE()

        ENABLETEXTBOX()
    End Sub

    Private Sub LOAD_DOC_NO()
        txtDOC_NO.Text = txtDOC_NO.Text.Trim
        Dim HOSID As String = GETID(txtHOS.Text.Trim, gvHOS)

        Dim SQL As String = "SELECT top 500 ID, FORMAT(ID,'000000000') as NAME FROM tb_transection where inactive = 0 and format(id,'000000000') like '%" & (txtDOC_NO.Text) & "%' @HOSID group by ID order by ID DESC"
        If txtFDATE.Text <> "" And txtTDATE.Text <> "" Then
            SQL = "SELECT top 500 ID, FORMAT(ID,'000000000') as NAME FROM tb_transection where inactive = 0 and doc_date >= '" & txtFDATE.Text & "' and doc_date <= '" & txtTDATE.Text & "' @HOSID group by ID order by ID DESC"
        End If
        'MsgBox(HOSID)
        If HOSID = "" Then
            SQL = SQL.Replace("@HOSID", "")
        Else
            HOSID = HOSID.Replace("hs=", "").Replace("&", "")
            SQL = SQL.Replace("@HOSID", "and hospital_id = " & HOSID)
        End If

        Dim dt As DataTable = Utilities.CONNECTDATABASE(SQL)
        gvDOCNO.DataSource = dt
        gvDOCNO.DataBind()
    End Sub

    Private Sub LOAD_ZONE()
        Dim SQL As String = "SELECT DISTINCT ZONE_ID AS ID, ZONE_ID AS NAME FROM tb_hospital where inactive = 0 and ZONE_ID <> '' order by ZONE_ID"
        Dim dt As DataTable = Utilities.CONNECTDATABASE(SQL)
        gvZONE.DataSource = dt
        gvZONE.DataBind()
    End Sub

    Private Sub LOAD_HOSPITAL()
        Dim SQL As String = "SELECT id, hospital_name AS NAME FROM tb_hospital where inactive = 0 and hospital_name <> '' and hospital_name like '%" & txtHOS.Text & "%' order by hospital_name"
        Dim dt As DataTable = Utilities.CONNECTDATABASE(SQL)
        For i = 0 To dt.Rows.Count - 1
            dt.Rows(i)("NAME") = (dt.Rows(i)("NAME") & "").ToString.Trim
        Next
        gvHOS.DataSource = dt
        gvHOS.DataBind()
    End Sub

    Private Sub LOAD_FACTORY()
        Dim SQL As String = "SELECT id, full_name AS NAME FROM tb_factory where inactive = 0 and full_name <> '' and full_name like '%" & txtFAC.Text & "%' order by full_name"
        Dim dt As DataTable = Utilities.CONNECTDATABASE(SQL)
        For i = 0 To dt.Rows.Count - 1
            dt.Rows(i)("NAME") = (dt.Rows(i)("NAME") & "").ToString.Trim
        Next
        gvFAC.DataSource = dt
        gvFAC.DataBind()
    End Sub

    Private Sub LOAD_DRIVER()
        Dim SQL As String = "SELECT id, full_name AS NAME FROM tb_user where inactive = 0 and full_name <> '' and user_level = '501' and full_name like '%" & txtDRIVER.Text & "%' order by full_name"
        Dim dt As DataTable = Utilities.CONNECTDATABASE(SQL)
        For i = 0 To dt.Rows.Count - 1
            dt.Rows(i)("NAME") = (dt.Rows(i)("NAME") & "").ToString.Trim
        Next
        gvDRIVER.DataSource = dt
        gvDRIVER.DataBind()
    End Sub

    Private Sub LOAD_WORKER()
        Dim SQL As String = "SELECT id, full_name AS NAME FROM tb_user where inactive = 0 and full_name <> '' and user_level = '101' and full_name like '%" & txtWORKER.Text & "%' order by full_name"
        Dim dt As DataTable = Utilities.CONNECTDATABASE(SQL)
        For i = 0 To dt.Rows.Count - 1
            dt.Rows(i)("NAME") = (dt.Rows(i)("NAME") & "").ToString.Trim
        Next
        gvWORKER.DataSource = dt
        gvWORKER.DataBind()
    End Sub

    Private Sub LOAD_WASTE_TYPE()
        Dim SQL As String = "SELECT id, waste_name AS NAME FROM tb_waste_type where inactive = 0 and waste_name <> '' and waste_name like '%" & txtWASTE.Text & "%' order by waste_name"
        Dim dt As DataTable = Utilities.CONNECTDATABASE(SQL)
        For i = 0 To dt.Rows.Count - 1
            dt.Rows(i)("NAME") = (dt.Rows(i)("NAME") & "").ToString.Trim
        Next
        gvWASTE.DataSource = dt
        gvWASTE.DataBind()
    End Sub

    Private Sub LOAD_CAR()
        Dim SQL As String = "SELECT id, car_no AS NAME FROM tb_car where inactive = 0 and car_no <> '' and car_no like '%" & txtCAR.Text & "%' order by car_no"
        Dim dt As DataTable = Utilities.CONNECTDATABASE(SQL)
        For i = 0 To dt.Rows.Count - 1
            dt.Rows(i)("NAME") = (dt.Rows(i)("NAME") & "").ToString.Trim
        Next
        gvCAR.DataSource = dt
        gvCAR.DataBind()
    End Sub


    Private Sub SET_DATA_TO_cboREPORT()
        Dim PATH As String = Server.MapPath(".") & "\REPORT_NAME.txt"
        Dim REPORT_NAME As String = Utilities.READFILE(PATH)
        Dim arrREPORT_NAME As String() = REPORT_NAME.Split(";")
        For i = 0 To arrREPORT_NAME.Length - 1
            If arrREPORT_NAME(i).Trim <> "" Then
                Dim arr As String() = arrREPORT_NAME(i).Trim.Split("|")
                Dim lst As New ListItem(arr(0).Trim, arr(1).Trim)
                cboREPORT.Items.Add(lst)
            End If
        Next

        Dim AUTH As String = Session("AUTH") & ""
        If AUTH <> "" Then
            If CHECK_AUTH(AUTH) Then
                PATH = Server.MapPath(".") & "\REPORT_NAME_EXTRA.txt"
                REPORT_NAME = Utilities.READFILE(PATH)
                arrREPORT_NAME = REPORT_NAME.Split(";")
                For i = 0 To arrREPORT_NAME.Length - 1
                    If arrREPORT_NAME(i).Trim <> "" Then
                        Dim arr As String() = arrREPORT_NAME(i).Trim.Split("|")
                        Dim lst As New ListItem(arr(0).Trim, arr(1).Trim)
                        cboREPORT.Items.Add(lst)
                    End If
                Next
            End If
        End If
    End Sub

    Private Function CHECK_AUTH(AUTH As String) As Boolean
        Dim RES As Boolean = False
        If AUTH.Trim <> "" Then
            Dim SQL As String = ""
            SQL = "SELECT USER_LEVEL FROM TB_USER WHERE INACTIVE = 0 AND ID = " & AUTH
            Dim dt As System.Data.DataTable = Utilities.CONNECTDATABASE(SQL)
            If dt.Rows.Count > 0 Then
                Dim USER_LEVEL As String = dt.Rows(0)("USER_LEVEL") & ""
                SQL = "SELECT DEP_ID FROM TB_DEPARTMENT WHERE INACTIVE IN (99)"
                Dim dtDEP As System.Data.DataTable = Utilities.CONNECTDATABASE(SQL)
                For i = 0 To dtDEP.Rows.Count - 1
                    If dtDEP.Rows(i)("DEP_ID") & "" = USER_LEVEL Then
                        RES = True
                        Exit For
                    End If
                Next
            End If
        End If
        Return RES
    End Function

    Private Sub ENABLETEXTBOX()
        txtFDATE.Enabled = False
        txtTDATE.Enabled = False
        txtDOC_NO.Enabled = False
        txtZONE.Enabled = False
        txtHOS.Enabled = False
        txtFAC.Enabled = False
        txtDRIVER.Enabled = False
        txtWORKER.Enabled = False
        txtCAR.Enabled = False
        txtWASTE.Enabled = False

        Dim PATH As String = Server.MapPath(".") & "\REPORT_NAME.txt"
        Dim REPORT_NAME As String = Utilities.READFILE(PATH)

        Dim arrREPORT_NAME As String() = REPORT_NAME.Split(";")
        Dim i As Integer = cboREPORT.SelectedIndex

        If i >= arrREPORT_NAME.Length - 1 Then
            i = cboREPORT.SelectedIndex - (arrREPORT_NAME.Length - 1)
            PATH = Server.MapPath(".") & "\REPORT_NAME_EXTRA.txt"
            REPORT_NAME = Utilities.READFILE(PATH)
            arrREPORT_NAME = REPORT_NAME.Split(";")
        End If

        Dim arr As String() = arrREPORT_NAME(i).Trim.Split("|")
        If arr.Length > 2 Then
            Dim arrEN As String() = arr(2).Split(",")
            For r = 0 To arrEN.Length - 1
                If arrEN(r).Trim = "date" Then
                    txtFDATE.Enabled = True
                    txtTDATE.Enabled = True
                    pnDATE.Visible = True
                End If
                If arrEN(r).Trim = "docno" Then txtDOC_NO.Enabled = True
                If arrEN(r).Trim = "zone" Then txtZONE.Enabled = True
                If arrEN(r).Trim = "hos" Then txtHOS.Enabled = True
                If arrEN(r).Trim = "fac" Then txtFAC.Enabled = True
                If arrEN(r).Trim = "driver" Then txtDRIVER.Enabled = True
                If arrEN(r).Trim = "worker" Then txtWORKER.Enabled = True
                If arrEN(r).Trim = "car" Then txtCAR.Enabled = True
                If arrEN(r).Trim = "waste" Then txtWASTE.Enabled = True
            Next
        End If
    End Sub

    Protected Sub gvDOCNO_RowDataBound(sender As Object, e As GridViewRowEventArgs) Handles gvDOCNO.RowDataBound, gvZONE.RowDataBound, gvHOS.RowDataBound, gvFAC.RowDataBound, gvDRIVER.RowDataBound, gvWORKER.RowDataBound, gvCAR.RowDataBound, gvWASTE.RowDataBound
        Dim gv As GridView = sender
        Dim gvNAME As String = gv.ID & "/" & e.Row.RowIndex
        e.Row.Attributes.Add("onclick", "gvClick('" & gvNAME & "');")
    End Sub

    Protected Sub lnkGV_CLICK_Click(sender As Object, e As EventArgs) Handles lnkGV_CLICK.Click
        Dim arrROW As String() = hidROW.Value.Split("/")
        Dim gvNAME As GridView() = {gvDOCNO, gvZONE, gvHOS, gvFAC, gvDRIVER, gvWORKER, gvCAR, gvWASTE}
        Dim txtBOX As TextBox() = {txtDOC_NO, txtZONE, txtHOS, txtFAC, txtDRIVER, txtWORKER, txtCAR, txtWASTE}
        If arrROW.Length > 1 Then
            For n = 0 To gvNAME.Length - 1
                If arrROW(0).Trim.ToUpper = gvNAME(n).ID.ToUpper Then
                    Dim r As Integer = arrROW(1)
                    txtBOX(n).Text = gvNAME(n).Rows(r).Cells(1).Text
                    Exit For
                End If
            Next
        End If
        If txtHOS.Text.Trim <> "" Then LOAD_DOC_NO()
        Utilities.JSscript(Page, "fn_CHKENABLE_SET_BTNDISABLE", "setTimeout(function () { CHKENABLE_SET_BTNDISABLE(); }, 50);")
    End Sub

    Protected Sub txtDOC_NO_TextChanged(sender As Object, e As EventArgs) Handles txtDOC_NO.TextChanged
        'txtFDATE.Text = ""
        'txtTDATE.Text = ""
        LOAD_DOC_NO()
        Utilities.JSscript(Page, "fn_showGVDOCNO", "setTimeout(function () { showGV('dvGVDOCNO'); }, 50);")
    End Sub

    Protected Sub txtHOS_TextChanged(sender As Object, e As EventArgs) Handles txtHOS.TextChanged
        LOAD_HOSPITAL()
        Utilities.JSscript(Page, "fn_showGVHOS", "setTimeout(function () { showGV('dvGVHOS'); }, 50);")
    End Sub

    Protected Sub txtFAC_TextChanged(sender As Object, e As EventArgs) Handles txtFAC.TextChanged
        LOAD_FACTORY()
        Utilities.JSscript(Page, "fn_showGVFAC", "setTimeout(function () { showGV('dvGVFAC'); }, 50);")
    End Sub

    Protected Sub txtDRIVER_TextChanged(sender As Object, e As EventArgs) Handles txtDRIVER.TextChanged
        LOAD_DRIVER()
        Utilities.JSscript(Page, "fn_showGVDRIVER", "setTimeout(function () { showGV('dvGVDRIVER'); }, 50);")
    End Sub

    Protected Sub txtWORKER_TextChanged(sender As Object, e As EventArgs) Handles txtWORKER.TextChanged
        LOAD_WORKER()
        Utilities.JSscript(Page, "fn_showGVWORKER", "setTimeout(function () { showGV('dvGVWORKER'); }, 50);")
    End Sub

    Protected Sub txtCAR_TextChanged(sender As Object, e As EventArgs) Handles txtCAR.TextChanged
        LOAD_CAR()
        Utilities.JSscript(Page, "fn_showGVCAR", "setTimeout(function () { showGV('dvGVCAR'); }, 50);")
    End Sub
    Protected Sub txtWASTE_TextChanged(sender As Object, e As EventArgs) Handles txtWASTE.TextChanged
        LOAD_WASTE_TYPE()
        Utilities.JSscript(Page, "fn_showGVWASTE", "setTimeout(function () { showGV('dvGVWASTE'); }, 50);")
    End Sub
    Protected Sub txtZONE_TextChanged(sender As Object, e As EventArgs) Handles txtZONE.TextChanged
        LOAD_ZONE()
        Utilities.JSscript(Page, "fn_showGVZONE", "setTimeout(function () { showGV('dvGVZONE'); }, 50);")
    End Sub

    Protected Sub cboREPORT_SelectedIndexChanged(sender As Object, e As EventArgs) Handles cboREPORT.SelectedIndexChanged
        txtFDATE.Text = ""
        txtTDATE.Text = ""
        txtDOC_NO.Text = ""
        txtZONE.Text = ""
        txtHOS.Text = ""
        txtFAC.Text = ""
        txtDRIVER.Text = ""
        txtWORKER.Text = ""
        txtCAR.Text = ""
        txtWASTE.Text = ""
        pnDOCA5.Visible = False
        If cboREPORT.SelectedIndex = 0 Then pnDOCA5.Visible = True
        LOAD_DATA()
        'ENABLETEXTBOX()
        Utilities.JSscript(Page, "fn_CHKENABLE_SET_BTNDISABLE", "setTimeout(function () { CHKENABLE_SET_BTNDISABLE(); }, 50);")
    End Sub

    Protected Sub lnkLOAD_Click(sender As Object, e As EventArgs) Handles lnkLOAD.Click
        trimALLTextBox()

        If cboREPORT.SelectedValue = "REPORT_DOCA5" Then
            If (txtDOC_NO.Text = "" And (txtFDATE.Text = "" Or txtTDATE.Text = "")) Then
                Utilities.JSscript(Page, "fn_alert", "alert('ตัวเลือกผิดพลาด!!! โปรดเลือก โรงพยาบาล และ วันที่ หรือ เลขที่เอกสาร ใหม่อีกครั้ง!!!');")
            Else
                Utilities.JSscript(Page, "fn_REPORT_DOCA5", "setTimeout(function () { CHKENABLE_SET_BTNDISABLE(); window.open('REPORTS/DOCA5/?" & URL_PARAMS() & "'); }, 50);")
            End If
        End If
        If cboREPORT.SelectedValue = "REPORT_DOCA5_DTL" Then
            Utilities.JSscript(Page, "fn_REPORT_DOCA5_DTL", "setTimeout(function () { CHKENABLE_SET_BTNDISABLE(); window.open('REPORTS/DOCA5/detail.aspx?" & URL_PARAMS() & "'); }, 50);")
        End If
        If cboREPORT.SelectedValue = "REPORT_MANIFEST_REPORT1" Then
            Utilities.JSscript(Page, "fn_REPORT_MANIFEST_REPORT1", "setTimeout(function () { CHKENABLE_SET_BTNDISABLE(); window.open('REPORTS/MANIFEST/REPORT1/REPORT1.aspx?" & URL_PARAMS() & "'); }, 50);")
        End If
        If cboREPORT.SelectedValue = "REPORT_TANK_POS_BY_NAME" Then
            Utilities.JSscript(Page, "fn_REPORT_TANK_POS_BY_NAME", "setTimeout(function () { CHKENABLE_SET_BTNDISABLE(); window.open('REPORTS/TANK_POS/BY_NAME/?" & URL_PARAMS() & "'); }, 50);")
        End If
        If cboREPORT.SelectedValue = "REPORT_TANK_POS_BY_QRCODE" Then
            Utilities.JSscript(Page, "fn_REPORT_TANK_POS_BY_QRCODE", "setTimeout(function () { CHKENABLE_SET_BTNDISABLE(); window.open('REPORTS/TANK_POS/BY_QRCODE/?" & URL_PARAMS() & "'); }, 50);")
        End If
        If cboREPORT.SelectedValue = "REPORT_TANK_POS_BY_NAME" Then
            Utilities.JSscript(Page, "fn_REPORT_TANK_POS_BY_NAME", "setTimeout(function () { CHKENABLE_SET_BTNDISABLE(); window.open('REPORTS/TANK_POS/BY_NAME/?" & URL_PARAMS() & "'); }, 50);")
        End If
        If cboREPORT.SelectedValue = "REPORT_TANK_POS_FIRST_WEIGHT" Then
            Utilities.JSscript(Page, "fn_REPORT_TANK_POS_FIRST_WEIGHT", "setTimeout(function () { CHKENABLE_SET_BTNDISABLE(); window.open('REPORTS/TANK_POS/FIRST_WEIGHT/?" & URL_PARAMS() & "'); }, 50);")
        End If
        If cboREPORT.SelectedValue = "REPORT_EMP_RATE" Then
            Utilities.JSscript(Page, "fn_REPORT_EMP_RATE", "setTimeout(function () { CHKENABLE_SET_BTNDISABLE(); window.open('REPORTS/EMP_RATE/?" & URL_PARAMS() & "'); }, 50);")
        End If
        If cboREPORT.SelectedValue = "REPORT_PICK_TO_CAR" Then
            Utilities.JSscript(Page, "fn_REPORT_PICK_TO_CAR", "setTimeout(function () { CHKENABLE_SET_BTNDISABLE(); window.open('REPORTS/TANK_POS/PICK_TO_CAR/?" & URL_PARAMS() & "'); }, 50);")
        End If
    End Sub

    Private Sub trimALLTextBox()
        txtFDATE.Text = txtFDATE.Text.Trim
        txtTDATE.Text = txtTDATE.Text.Trim
        txtDOC_NO.Text = txtDOC_NO.Text.Trim
        txtZONE.Text = txtZONE.Text.Trim
        txtHOS.Text = txtHOS.Text.Trim
        txtFAC.Text = txtFAC.Text.Trim
        txtDRIVER.Text = txtDRIVER.Text.Trim
        txtWORKER.Text = txtWORKER.Text.Trim
        txtCAR.Text = txtCAR.Text.Trim
        txtWASTE.Text = txtWASTE.Text.Trim
    End Sub

    Private Function URL_PARAMS() As String
        'Dim DOCNO As String = Request.QueryString("no") & ""
        'Dim FDATE As String = Request.QueryString("fd") & ""
        'Dim TDATE As String = Request.QueryString("td") & ""
        'Dim HOSID As String = Request.QueryString("hs") & ""
        'Dim FACID As String = Request.QueryString("fc") & ""
        'Dim DVID As String = Request.QueryString("dv") & ""
        'Dim WKID As String = Request.QueryString("wk") & ""
        'Dim ZONEID As String = Request.QueryString("zn") & ""

        trimALLTextBox()


        Dim PARAMS As String = ""
        If txtFDATE.Text <> "" Then
            PARAMS &= "fd=" & txtFDATE.Text & "&"
            If txtTDATE.Text = "" Then
                PARAMS &= "&td=" & txtFDATE.Text & "&"
            Else
                PARAMS &= "&td=" & txtTDATE.Text & "&"
            End If
        End If
        PARAMS &= GETID(txtDOC_NO.Text, gvDOCNO)
        PARAMS &= GETID(txtZONE.Text, gvZONE)
        PARAMS &= GETID(txtHOS.Text, gvHOS)
        PARAMS &= GETID(txtFAC.Text, gvFAC)
        PARAMS &= GETID(txtDRIVER.Text, gvDRIVER)
        PARAMS &= GETID(txtWORKER.Text, gvWORKER)
        PARAMS &= GETID(txtCAR.Text, gvCAR)
        PARAMS &= GETID(txtWASTE.Text, gvWASTE)

        If cboDOCA5.SelectedIndex = 0 Then
            PARAMS &= "&a5="
        Else
            PARAMS &= "&a5=" & cboDOCA5.SelectedValue
        End If


        Return PARAMS
    End Function

    Private Function GETID(txt As String, gv As GridView) As String
        Dim ID As String = ""
        For i = 0 To gv.Rows.Count - 1
            If gv.Rows(i).Cells(1).Text.Trim = txt.Trim Then
                ID = gv.Rows(i).Cells(0).Text.Trim
                Exit For
            End If
        Next
        If ID <> "" Then
            If gv.ID = "gvDOCNO" Then ID = "doc=" & ID & "&no=" & ID & "&"
            If gv.ID = "gvZONE" Then ID = "zn=" & ID & "&"
            If gv.ID = "gvHOS" Then ID = "hs=" & ID & "&"
            If gv.ID = "gvFAC" Then ID = "fc=" & ID & "&"
            If gv.ID = "gvDRIVER" Then ID = "dv=" & ID & "&"
            If gv.ID = "gvWORKER" Then ID = "wk=" & ID & "&"
            If gv.ID = "gvCAR" Then ID = "cr=" & ID & "&"
            If gv.ID = "gvWASTE" Then ID = "wt=" & ID & "&"
        Else
            If gv.ID = "gvDOCNO" Then ID = "doc=" & txt & "&no=" & txt & "&"
        End If
        Return ID
    End Function

    Protected Sub lnkCLEAR_Click(sender As Object, e As EventArgs) Handles lnkCLEAR.Click
        txtFDATE.Text = ""
        txtTDATE.Text = ""
        txtDOC_NO.Text = ""
        txtZONE.Text = ""
        txtHOS.Text = ""
        txtFAC.Text = ""
        txtDRIVER.Text = ""
        txtWORKER.Text = ""
        txtCAR.Text = ""
        txtWASTE.Text = ""
        cboDOCA5.SelectedIndex = 0
        LOAD_DATA()
        Utilities.JSscript(Page, "fn_CHKENABLE_SET_BTNDISABLE", "setTimeout(function () { CHKENABLE_SET_BTNDISABLE(); }, 50);")
    End Sub

    Protected Sub txtFDATE_TextChanged(sender As Object, e As EventArgs) Handles txtFDATE.TextChanged, txtTDATE.TextChanged
        txtDOC_NO.Text = ""
        LOAD_DOC_NO()
    End Sub

End Class
