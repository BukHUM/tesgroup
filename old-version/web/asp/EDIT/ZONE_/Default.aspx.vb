Imports System.Data

Partial Class EDIT_ZONE_Default
    Inherits System.Web.UI.Page

    Protected Sub Page_Load(sender As Object, e As EventArgs) Handles Me.Load
        If Not IsPostBack Then
            txtSEARCH.Attributes.Add("onchange", "txtSEARCH_onchange()")
            lnkSEARCH.Attributes.Add("onclick", "LOADING()")
            lnkSAVE.Attributes.Add("onclick", "LOADING()")
            lnkCANCEL.Attributes.Add("onclick", "LOADING()")

            lnkSAVE_STATUS.Attributes.Add("onclick", "LOADING()")
            lnkCANCEL_STATUS.Attributes.Add("onclick", "LOADING()")
            lnkSHOW_dvGV1.Attributes.Add("onclick", "LOADING()")

            txtHOS.Attributes.Add("onchange", "LOADING()")
            cboGROUPTYPE.Attributes.Add("onchange", "LOADING()")
            lstHOS.Attributes.Add("onchange", "LOADING();lstHOS_dblClick()")

            txtGROUPNAME.Attributes.Add("onchange", "LOADING();txtGROUPNAME_onchange()")

            txtHOS.Text = "THAI ENVIRONMENT SYSTEM"

            LOAD_DATA()
        End If
    End Sub

    Private Sub LOAD_DATA()
        pn1.Visible = False
        Dim PATH As String = Server.MapPath(".") & "\SQL_DATA.txt"
        Dim SQL As String = Utilities.READFILE(PATH)
        Dim dt As DataTable = Utilities.CONNECTDATABASE(SQL)
        gv1.DataSource = dt
        gv1.DataBind()

        txtHOS.Text = txtHOS.Text.Trim
        SQL = "select id,hospital_name from tb_hospital where inactive = 0 and hospital_name like '%" & txtHOS.Text & "%' order by hospital_name"
        Dim dtHOS As DataTable = Utilities.CONNECTDATABASE(SQL)
        lstHOS.DataSource = dtHOS
        lstHOS.DataBind()


        SQL = "select distinct zone_id from tb_hospital where inactive = 0 order by zone_id"
        Dim dtSITE As DataTable = Utilities.CONNECTDATABASE(SQL)
        cboONSITE.DataSource = dtSITE
        cboONSITE.DataBind()
    End Sub


    Protected Sub lnkListHOSClick_Click(sender As Object, e As EventArgs) Handles lnkListHOSClick.Click
        pn1.Visible = False
        lstHOS.SelectedValue = hidHOS.Value
        txtHOS.Text = lstHOS.SelectedItem.Text
        lblHOSID.Text = lstHOS.SelectedValue
    End Sub

    Protected Sub lnkEDIT_Click(sender As Object, e As EventArgs)
        pn1.Visible = False
        dvGV1.Visible = False
        Dim lnk As LinkButton = sender
        Dim arr As String() = lnk.ClientID.Split("_")
        Dim ROW As Integer = arr(2)
        Dim ID As Long = gv1.Rows(ROW).Cells(1).Text
        hidDOC_ID.Value = ID

        hidHOS.Value = gv1.Rows(ROW).Cells(0).Text.Trim
        Dim SQL = "select id,hospital_name from tb_hospital where inactive = 0 and id = " & hidHOS.Value & " order by hospital_name"
        Dim dtHOS As DataTable = Utilities.CONNECTDATABASE(SQL)
        lstHOS.DataSource = dtHOS
        lstHOS.DataBind()

        lstHOS.SelectedValue = hidHOS.Value
        txtHOS.Text = lstHOS.SelectedItem.Text
        lblHOSID.Text = lstHOS.SelectedValue
        lblQRCODE.Text = gv1.Rows(ROW).Cells(2).Text
        cboONSITE.Text = gv1.Rows(ROW).Cells(4).Text
    End Sub

    Protected Sub lnkSAVE_Click(sender As Object, e As EventArgs) Handles lnkSAVE.Click
        pn1.Visible = False
        Dim ID As String = hidDOC_ID.Value
        Dim HOS_ID As String = lblHOSID.Text
        Dim ONSITE As String = cboONSITE.SelectedValue

        Dim SQL As String = ""
        Dim dt As New DataTable
        Try
            SQL = "UPDATE tb_tank_qrcde SET onsite = '" & ONSITE & "', hospital_id = " & HOS_ID & " WHERE ID = " & ID & "; select * from tb_tank_qrcde where id = " & ID
            dt = Utilities.CONNECTDATABASE(SQL)
            lblRES.Text = "บันทึกเรียบร้อยแล้ว."

            Dim PATH As String = Server.MapPath(".") & "\SQL_DATA.txt"
            SQL = Utilities.READFILE(PATH)
            SQL = SQL.Replace("--and1", "and a.id = " & ID)
            dt = Utilities.CONNECTDATABASE(SQL)
            gv1.DataSource = dt
            gv1.DataBind()
        Catch ex As Exception
            lblRES.Text = "ERROR!!!. " & ex.Message
            pn1.Visible = True
        End Try
    End Sub

    Protected Sub txtHOS_TextChanged(sender As Object, e As EventArgs) Handles txtHOS.TextChanged
        pn1.Visible = False
        Dim SQL = "select id,hospital_name from tb_hospital where inactive = 0 and hospital_name <> '' and hospital_name like '%" & txtHOS.Text.Trim & "%' order by hospital_name"
        Dim dtHOS As DataTable = Utilities.CONNECTDATABASE(SQL)
        lstHOS.DataSource = dtHOS
        lstHOS.DataBind()
    End Sub

    Protected Sub lnkSEARCH_Click(sender As Object, e As EventArgs) Handles lnkSEARCH.Click
        pn1.Visible = False
        hidSEARCH.Value = hidSEARCH.Value.Trim
        txtSEARCH.Text = hidSEARCH.Value
        Dim PATH As String = Server.MapPath(".") & "\SQL_DATA.txt"
        Dim SQL As String = Utilities.READFILE(PATH)
        SQL = SQL.Replace("--and1", "and a.qrcode like '%" & txtSEARCH.Text & "'")
        Dim dt As DataTable = Utilities.CONNECTDATABASE(SQL)
        gv1.DataSource = dt
        gv1.DataBind()
    End Sub

    Protected Sub lnkCANCEL_Click(sender As Object, e As EventArgs) Handles lnkCANCEL.Click
        lblQRCODE.Text = "01-XXXXXXX"
        lblHOSID.Text = ""
        lblRES.Text = ""
        txtHOS.Text = ""
        hidDOC_ID.Value = ""
        hidHOS.Value = ""
        cboONSITE.Text = ""

        txtHOS.Text = "THAI ENVIRONMENT SYSTEM"
        LOAD_DATA()
    End Sub

    Protected Sub cboGROUPTYPE_SelectedIndexChanged(sender As Object, e As EventArgs) Handles cboGROUPTYPE.SelectedIndexChanged
        txtGROUPNAME.Text = txtGROUPNAME.Text.Trim

        If cboGROUPTYPE.SelectedIndex = 0 Then
            cboGROUPNAME.DataSource = New DataTable
            cboGROUPNAME.DataBind()
        End If
        If cboGROUPTYPE.SelectedIndex = 1 Then
            Dim SQL As String = "select id,hospital_name as group_name from tb_hospital where inactive = 0 and hospital_name <> '' order by hospital_name"
            If txtGROUPNAME.Text <> "" Then
                SQL = "select id,hospital_name as group_name from tb_hospital where inactive = 0 and hospital_name like '%" & txtGROUPNAME.Text & "%' order by hospital_name"
            End If
            Dim dt As DataTable = Utilities.CONNECTDATABASE(SQL)
            cboGROUPNAME.DataSource = dt
            cboGROUPNAME.DataBind()
        End If
        If cboGROUPTYPE.SelectedIndex = 2 Then
            Dim SQL As String = "select id,full_name as group_name from tb_factory where inactive = 0 order by full_name"
            If txtGROUPNAME.Text <> "" Then
                SQL = "select id,full_name as group_name from tb_factory where inactive = 0 and full_name like '%" & txtGROUPNAME.Text & "%' order by full_name"
            End If
            Dim dt As DataTable = Utilities.CONNECTDATABASE(SQL)
            cboGROUPNAME.DataSource = dt
            cboGROUPNAME.DataBind()
        End If


    End Sub

    Protected Sub lnkCANCEL_STATUS_Click(sender As Object, e As EventArgs) Handles lnkCANCEL_STATUS.Click
        cboGROUPTYPE.SelectedIndex = 0
        cboGROUPNAME.DataSource = New DataTable
        cboGROUPNAME.DataBind()
        lblRES_STATUS.Text = ""
        lblGROUPID.Text = ""
        txtGROUPNAME.Text = ""
    End Sub

    Protected Sub lnkSAVE_STATUS_Click(sender As Object, e As EventArgs) Handles lnkSAVE_STATUS.Click
        lblRES_STATUS.Text = ""
        lblQRCODE.Text = lblQRCODE.Text.Trim
        If cboGROUPTYPE.SelectedIndex = 0 Then Exit Sub
        If lblQRCODE.Text = "01-XXXXXXX" Then Exit Sub
        Dim SQL As String = "select id from tb_tank_qrcde where inactive = 0 and qrcode = '" & lblQRCODE.Text & "'"
        Dim dt As DataTable = Utilities.CONNECTDATABASE(SQL)
        If dt.Rows.Count <= 0 Then Exit Sub
        Dim QR_ID As String = dt.Rows(0)("ID") & ""

        Dim dt_group As String = ""
        Dim group_id As String = cboGROUPNAME.SelectedValue
        If cboGROUPTYPE.SelectedIndex = 1 Then dt_group = "hos"
        If cboGROUPTYPE.SelectedIndex = 2 Then dt_group = "fac"
        Dim SQL_INS As String = "insert into tb_tank_no_scan (tn_id,qr_id,qr,dt_group,group_id,latitude,longitude,update_by,tndtl_id) VALUES (0," & QR_ID & ",'" & lblQRCODE.Text & "','" & dt_group & "'," & group_id & ",0,0,0,0); select 1 as updated;"
        dt = Utilities.CONNECTDATABASE(SQL_INS)
        lblRES_STATUS.Text = "บันทึกเรียบร้อยแล้ว"
    End Sub

    Protected Sub lnkSEARCH_GROUPNAME_Click(sender As Object, e As EventArgs) Handles lnkSEARCH_GROUPNAME.Click
        cboGROUPTYPE_SelectedIndexChanged(Nothing, Nothing)
    End Sub

    Protected Sub cboGROUPNAME_SelectedIndexChanged(sender As Object, e As EventArgs) Handles cboGROUPNAME.SelectedIndexChanged
        txtGROUPNAME.Text = cboGROUPNAME.SelectedItem.Text.Trim
        lblGROUPID.Text = cboGROUPNAME.SelectedValue
    End Sub

    Protected Sub lnkSHOW_dvGV1_Click(sender As Object, e As EventArgs) Handles lnkSHOW_dvGV1.Click
        dvGV1.Visible = True
    End Sub

    Protected Sub lnkCLOSE_dvGV1_Click(sender As Object, e As EventArgs) Handles lnkCLOSE_dvGV1.Click
        dvGV1.Visible = False
    End Sub
End Class
