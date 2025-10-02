Imports System.Data

Partial Class EDIT_ZONE_Default
    Inherits System.Web.UI.Page

    Protected Sub Page_Load(sender As Object, e As EventArgs) Handles Me.Load
        If Not IsPostBack Then
            'Session("PAGE") = "ZONE"
            If Session("PAGE") <> "ZONE" Then
                'Response.Redirect("https://www.google.com")
                Response.Redirect("http://tesgroup.dyndns-ip.com:8011/")
                Exit Sub
            End If
            Session.Remove("PAGE")
            Session("PAGE_CONF") = "CONF"
            cboEDIT_TYPE.Attributes.Add("onchange", "LOADING();")
            txtHOS_SEARCH.Attributes.Add("onchange", "LOADING();lnkHOS_SEARCH_click()")
            txtQRCODE_FROM.Attributes.Add("onchange", "LOADING();txtQRCODE_onchange()")
            txtQRCODE_TO.Attributes.Add("onchange", "LOADING();txtQRCODE_onchange()")
            lnkCANCEL.Attributes.Add("onclick", "LOADING();")
            lnkSAVE.Attributes.Add("onclick", "LOADING();")
            LOAD_DATA()
        End If
    End Sub

    Private Sub LOAD_DATA()
        LOAD_HOS()
        LOAD_QRCODE()
        LOAD_ONSITE()
        LOAD_CAR()
    End Sub
    Private Sub LOAD_HOS()
        Dim SQL As String = ""
        txtHOS_SEARCH.Text = txtHOS_SEARCH.Text.Trim
        SQL = "select id,hospital_name from tb_hospital where inactive = 0 and hospital_name <> '' and hospital_name like '%" & txtHOS_SEARCH.Text & "%' order by hospital_name"
        If cboEDIT_TYPE.SelectedIndex = 4 Then
            SQL = "select id,full_name as hospital_name from tb_factory where inactive = 0 and full_name like '%" & txtHOS_SEARCH.Text & "%' order by full_name"
        End If
        Dim dtHOS As DataTable = Utilities.CONNECTDATABASE(SQL)
        For i = 0 To dtHOS.Rows.Count - 1
            Dim HOSPITAL_NAME As String = dtHOS.Rows(i)("HOSPITAL_NAME") & ""
            dtHOS.Rows(i)("HOSPITAL_NAME") = HOSPITAL_NAME.Trim
        Next
        Try
            dtHOS.DefaultView.Sort = "HOSPITAL_NAME"
        Catch ex As Exception
        End Try
        gvHOS.DataSource = dtHOS
        gvHOS.DataBind()
    End Sub

    Private Sub LOAD_ONSITE()
        Dim SQL As String = ""
        SQL = "select distinct zone_id from tb_hospital where inactive = 0 order by zone_id"
        Dim dtSITE As DataTable = Utilities.CONNECTDATABASE(SQL)
        cboONSITE.DataSource = dtSITE
        cboONSITE.DataBind()
    End Sub

    Private Sub LOAD_CAR()
        Dim SQL As String = ""
        SQL = "select id,car_no from tb_car where inactive = 0 order by car_no"
        Dim dtCAR As DataTable = Utilities.CONNECTDATABASE(SQL)
        cboCAR.DataSource = dtCAR
        cboCAR.DataBind()
    End Sub

    Private Sub LOAD_QRCODE()
        txtQRCODE_FROM.Text = txtQRCODE_FROM.Text.Trim
        txtQRCODE_TO.Text = txtQRCODE_TO.Text.Trim
        Dim PATH As String = Server.MapPath(".") & "\SQL_DATA.txt"
        Dim SQL As String = Utilities.READFILE(PATH)

        Dim F_QR As String = "01-" & Val(txtQRCODE_FROM.Text).ToString("0000000")
        Dim T_QR As String = "01-" & Val(txtQRCODE_TO.Text).ToString("0000000")

        If Val(txtQRCODE_TO.Text) = 0 Then
            SQL = SQL.Replace("--and1", "and qrcode like '%" & txtQRCODE_FROM.Text & "' ")
        Else
            SQL = SQL.Replace("--and1", "and (qrcode between '" & F_QR & "' and '" & T_QR & "') ")
        End If
        Dim dt As DataTable = Utilities.CONNECTDATABASE(SQL)
        gvQR.DataSource = dt
        gvQR.DataBind()
        setCHECK_BOX_QRCODE()
    End Sub

    Private Sub setCHECK_BOX_QRCODE()
        If txtQRCODE_SELECT.Text.Trim = "" Then Exit Sub
        Dim arr As String() = txtQRCODE_SELECT.Text.Trim.Split(",")
        For a = 0 To arr.Length - 1
            Dim QR As String = arr(a).Trim
            For i = 0 To gvQR.Rows.Count - 1
                If gvQR.Rows(i).Cells(1).Text.Trim = QR Then
                    Dim chk As CheckBox = gvQR.Rows(i).FindControl("chk1")
                    chk.Checked = True
                    Exit For
                End If
            Next
        Next
    End Sub

    Protected Sub lnkHOS_SEARCH_Click(sender As Object, e As EventArgs) Handles lnkHOS_SEARCH.Click
        lblRES.Text = ""
        LOAD_HOS()
        pngvHOS.CssClass = ""
    End Sub

    Protected Sub gvHOS_RowDataBound(sender As Object, e As GridViewRowEventArgs) Handles gvHOS.RowDataBound
        e.Row.Attributes.Add("onclick", "gvHOS_click(" & e.Row.RowIndex & ");")
    End Sub

    Protected Sub lnkgvHOS_SEARCH_Click(sender As Object, e As EventArgs) Handles lnkgvHOS_SEARCH.Click
        lblRES.Text = ""
        Dim ROW As Integer = hidROW_gvHOS.Value
        Dim HOS_NAME As String = gvHOS.Rows(ROW).Cells(1).Text
        txtHOS_SEARCH.Text = HOS_NAME.Trim
        'LOAD_HOS()
        pngvHOS.CssClass = "HIDE"
    End Sub

    Protected Sub lnkSHOW_gvHOS_Click(sender As Object, e As EventArgs) Handles lnkSHOW_gvHOS.Click
        lblRES.Text = ""
        pngvHOS.CssClass = ""
    End Sub

    Protected Sub lnkHIDE_gvHOS_Click(sender As Object, e As EventArgs) Handles lnkHIDE_gvHOS.Click
        lblRES.Text = ""
        pngvHOS.CssClass = "HIDE"
    End Sub

    Protected Sub lnkQRCODE_Click(sender As Object, e As EventArgs) Handles lnkQRCODE.Click
        lblRES.Text = ""
        LOAD_QRCODE()
    End Sub

    Protected Sub lnkSELECT_ALL_Click(sender As Object, e As EventArgs) Handles lnkSELECT_ALL.Click
        lblRES.Text = ""
        txtQRCODE_SELECT.Text = ""
        For i = 0 To gvQR.Rows.Count - 1
            Dim chk As CheckBox = gvQR.Rows(i).FindControl("chk1")
            chk.Checked = True
            If txtQRCODE_SELECT.Text <> "" Then txtQRCODE_SELECT.Text &= ", "
            txtQRCODE_SELECT.Text &= gvQR.Rows(i).Cells(1).Text.Trim
        Next
    End Sub

    Protected Sub chk1_CheckedChanged(sender As Object, e As EventArgs)
        lblRES.Text = ""
        Dim chk As CheckBox = sender
        Dim arrID As String() = chk.ClientID.Split("_")
        Dim ROW As Integer = arrID(2)
        Dim QRCODE As String = gvQR.Rows(ROW).Cells(1).Text.Trim

        txtQRCODE_SELECT.Text = txtQRCODE_SELECT.Text.Trim
        If chk.Checked = True Then
            Dim arr As String() = txtQRCODE_SELECT.Text.Split(",")
            Dim FOUND As Boolean = False
            For i = 0 To arr.Length - 1
                If arr(i).Trim = QRCODE Then
                    FOUND = True
                    Exit For
                End If
            Next
            If FOUND = False Then
                If txtQRCODE_SELECT.Text <> "" Then txtQRCODE_SELECT.Text &= ", "
                txtQRCODE_SELECT.Text &= QRCODE
            End If
        Else
            Dim arr As String() = txtQRCODE_SELECT.Text.Split(",")
            txtQRCODE_SELECT.Text = ""
            For i = 0 To arr.Length - 1
                If arr(i).Trim <> QRCODE Then
                    If txtQRCODE_SELECT.Text <> "" Then txtQRCODE_SELECT.Text &= ", "
                    txtQRCODE_SELECT.Text &= arr(i).Trim
                End If
            Next
        End If
    End Sub

    Protected Sub lnkCANCEL_Click(sender As Object, e As EventArgs) Handles lnkCANCEL.Click
        txtQRCODE_SELECT.Text = ""
        txtHOS_SEARCH.Text = ""
        hidROW_gvHOS.Value = ""
        hidROW_gvQR.Value = ""
        txtQRCODE_FROM.Text = ""
        txtQRCODE_TO.Text = ""
        lblRES.Text = ""
        lnkSAVE.Visible = True
        LOAD_DATA()
    End Sub

    Protected Sub cboEDIT_TYPE_SelectedIndexChanged(sender As Object, e As EventArgs) Handles cboEDIT_TYPE.SelectedIndexChanged, lnkEDIT_TYPE.Click
        If cboEDIT_TYPE.SelectedValue = "คำร้องขอเปลี่ยนข้อมูล" Then
            Session("PAGE_CONF") = "CONF"
            Response.Redirect("../CONF/")
            Exit Sub
        End If
        If cboEDIT_TYPE.SelectedValue = "บันทึกรายการฉุกเฉิน นน.เก็บขน" Then
            Session("PAGE_CONF") = "ENTERDATA"
            Response.Redirect("../../ENTERDATA/")
            Exit Sub
        End If


        lblRES.Text = ""
        pnZONE.CssClass = "HIDE"
        pnHOS.CssClass = "HIDE"
        pnCAR.CssClass = "HIDE"
        pnDATA.CssClass = "HIDE"
        lblTitleHOS.Text = "แก้ไขผู้ครอบครองถัง/เจ้าของถัง"
        txtHOS_SEARCH.Text = ""
        hidROW_gvHOS.Value = ""
        If cboEDIT_TYPE.SelectedIndex > 0 Then pnDATA.CssClass = ""
        'If cboEDIT_TYPE.SelectedIndex = 1 Then pnHOS.CssClass = ""
        'If cboEDIT_TYPE.SelectedIndex = 2 Then pnZONE.CssClass = ""
        'If cboEDIT_TYPE.SelectedIndex = 3 Then pnHOS.CssClass = "" : lblTitleHOS.Text = cboEDIT_TYPE.SelectedItem.Text
        'If cboEDIT_TYPE.SelectedIndex = 4 Then pnHOS.CssClass = "" : lblTitleHOS.Text = cboEDIT_TYPE.SelectedItem.Text
        'If cboEDIT_TYPE.SelectedIndex = 5 Then pnCAR.CssClass = ""
        LOAD_HOS()
    End Sub

    Protected Sub lnkSAVE_Click(sender As Object, e As EventArgs) Handles lnkSAVE.Click
        lblRES.Text = "โปรดเลือกข้อมูลที่ต้องการแก้ไขด้านบนก่อน!!!"
        If cboEDIT_TYPE.SelectedIndex = 0 Then Exit Sub

        lblRES.Text = "โปรดเลือกคิวอาร์โค้ดที่ต้องการแก้ไขก่อน!!!"
        If txtQRCODE_SELECT.Text.Trim = "" Then Exit Sub

        Dim arrQR As String() = txtQRCODE_SELECT.Text.Trim.Split(",")
        Dim SQL As String = "select id,qrcode from tb_tank_qrcde where inactive = 0"
        Dim dt As DataTable = Utilities.CONNECTDATABASE(SQL)
        Dim ROW_gvHOS As Integer = 0
        Dim HOS_ID As String = ""
        Dim QR_ERR As String = ""


        If hidROW_gvHOS.Value.Trim <> "" Then
            ROW_gvHOS = hidROW_gvHOS.Value
            HOS_ID = gvHOS.Rows(ROW_gvHOS).Cells(0).Text.Trim
        End If


        If cboEDIT_TYPE.SelectedIndex = 1 Then
            lblRES.Text = "โปรดเคลียร์การทำรายการก่อน แล้วลองใหม่อีกครั้ง !!!"
            If hidROW_gvHOS.Value.Trim <> "" Then Exit Sub
            Try
                For i = 0 To arrQR.Length - 1
                    Dim QR As String = arrQR(i).Trim
                    Dim QR_ID As String = getQR_ID(QR, dt)
                    If QR_ID = "" Then
                        If QR_ERR <> "" Then QR_ERR &= ", "
                        QR_ERR &= QR
                    Else
                        Dim SQL_INS As String = "update tb_tank_qrcde set inactive = 9, hospital_id = '" & HOS_ID & "' where id = " & QR_ID & "; select 1 as updated;"
                        Dim dtTMP = Utilities.CONNECTDATABASE(SQL_INS)
                    End If
                Next
                If QR_ERR <> "" Then
                    lblRES.Text = "QR ผิดพลาดบางรายการ!!! " & QR_ERR
                Else
                    lblRES.Text = "บันทึกเรียบร้อยแล้ว."
                End If


                ''Dim SQL_INS As String = "insert into tb_tank_no_scan (tn_id,qr_id,qr,dt_group,group_id,latitude,longitude,update_by,tndtl_id) VALUES (0," & QR_ID & ",'" & QR & "','" & dt_group & "'," & group_id & ",0,0,0,0); select 1 as updated;"
                'Dim SQL_INS As String = "update tb_tqnk_qrcde set hospital_id = '" & HOS_ID & "' where inactive = 0 and id = " & QR_ID & "; select 1 as updated;"
                'Dim dtTMP = Utilities.CONNECTDATABASE(SQL_INS)
                'Next
                'lblRES.Text = "บันทึกเรียบร้อยแล้ว."
            Catch ex As Exception
                lblRES.Text = "ผิดพลาดบางรายการ!!! " & ex.Message
            End Try
        End If

        If cboEDIT_TYPE.SelectedIndex = 2 Then
            Dim ONSITE As String = cboONSITE.SelectedValue.Trim
            lblRES.Text = "โปรดเลือกสายก่อน แล้วลองใหม่อีกครั้ง !!!"
            If ONSITE = "" Then Exit Sub
            Try
                For i = 0 To arrQR.Length - 1
                    Dim QR As String = arrQR(i).Trim
                    Dim QR_ID As String = getQR_ID(QR, dt)
                    If QR_ID = "" Then
                        If QR_ERR <> "" Then QR_ERR &= ", "
                        QR_ERR &= QR
                    Else
                        Dim SQL_INS As String = "update tb_tank_qrcde set inactive = 0, onsite = '" & ONSITE & "' where id = " & QR_ID & "; select 1 as updated;"
                        Dim dtTMP = Utilities.CONNECTDATABASE(SQL_INS)
                    End If
                Next
                If QR_ERR <> "" Then
                    lblRES.Text = "QR ผิดพลาดบางรายการ!!! " & QR_ERR
                Else
                    lblRES.Text = "บันทึกเรียบร้อยแล้ว."
                End If
                ''Dim SQL_INS As String = "insert into tb_tank_no_scan (tn_id,qr_id,qr,dt_group,group_id,latitude,longitude,update_by,tndtl_id) VALUES (0," & QR_ID & ",'" & QR & "','" & dt_group & "'," & group_id & ",0,0,0,0); select 1 as updated;"
                'Dim SQL_INS As String = "update tb_tank_qrcde set onsite = '" & ONSITE & "' where inactive = 0 and id = " & QR_ID & "; select 1 as updated;"
                'Dim dtTMP = Utilities.CONNECTDATABASE(SQL_INS)
                'Next
                'lblRES.Text = "บันทึกเรียบร้อยแล้ว."
            Catch ex As Exception
                lblRES.Text = "ผิดพลาดบางรายการ!!! " & ex.Message
            End Try
        End If

        If cboEDIT_TYPE.SelectedIndex = 3 Or cboEDIT_TYPE.SelectedIndex = 4 Or cboEDIT_TYPE.SelectedIndex = 5 Then
            lblRES.Text = "โปรดเคลียร์การทำรายการก่อน แล้วลองใหม่อีกครั้ง !!!"
            'If hidROW_gvHOS.Value.Trim <> "" Then Exit Sub

            Dim dt_group As String = "hos"
            If cboEDIT_TYPE.SelectedIndex = 4 Then dt_group = "fac"
            If cboEDIT_TYPE.SelectedIndex = 5 Then dt_group = "car" : HOS_ID = cboCAR.SelectedValue
            Try
                For i = 0 To arrQR.Length - 1
                    Dim QR As String = arrQR(i).Trim
                    Dim QR_ID As String = getQR_ID(QR, dt)
                    If QR_ID = "" Then
                        If QR_ERR <> "" Then QR_ERR &= ", "
                        QR_ERR &= QR
                    Else
                        Dim SQL_INS As String = "insert into tb_tank_no_scan (tn_id,qr_id,qr,dt_group,group_id,latitude,longitude,update_by,tndtl_id,inactive) VALUES (0," & QR_ID & ",'" & QR & "','" & dt_group & "'," & HOS_ID & ",0,0,0,0,1); select 1 as updated;"
                        Dim dtTMP = Utilities.CONNECTDATABASE(SQL_INS)
                    End If
                Next
                If QR_ERR <> "" Then
                    lblRES.Text = "QR ผิดพลาดบางรายการ!!! " & QR_ERR
                Else
                    lblRES.Text = "บันทึกเรียบร้อยแล้ว."
                End If
            Catch ex As Exception
                lblRES.Text = "ผิดพลาดบางรายการ!!! " & ex.Message
            End Try
        End If

        lnkSAVE.Visible = True
        If lblRES.Text = "บันทึกเรียบร้อยแล้ว." Then lnkSAVE.Visible = False

        LOAD_DATA()
    End Sub

    Private Function getQR_ID(QR As String, dt As DataTable) As String
        Dim QR_ID As String = ""
        For i = 0 To dt.Rows.Count - 1
            If dt.Rows(i)("QRCODE") & "" = QR Then
                QR_ID = dt.Rows(i)("ID") & ""
                Exit For
            End If
        Next
        Return QR_ID
    End Function

End Class
