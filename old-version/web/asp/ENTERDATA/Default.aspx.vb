Imports System.Data
Partial Class ENTERDATA_Default
    Inherits System.Web.UI.Page

    Protected Sub Page_Load(sender As Object, e As EventArgs) Handles Me.Load
        If Not IsPostBack Then
            If Session("PAGE_CONF") <> "ENTERDATA" Then
                Response.Redirect("https://google.com")
                Exit Sub
            End If
            Session.Remove("PAGE_CONF")
            cboHOS.Visible = False
            pnDOC.Visible = False
            pnSAVE.Visible = False
            cboHOS.Items.Add("")
            cboDOC.Items.Add("")
            LOAD_SELECT()
        End If
    End Sub

    Private Sub LOAD_DATA()
        gv1.DataSource = Nothing
        gv1.DataBind()
        If cboCREATE.SelectedIndex > 0 Then
            Dim PATH As String = Server.MapPath(".") & "\SQL.txt"
            Dim SQL As String = Utilities.READFILE(PATH)
            SQL = SQL.Replace("--where1", "where")
            SQL = SQL.Replace("@UNAME", cboCREATE.SelectedValue)
            If cboHOS.SelectedIndex > 0 Then
                SQL = SQL.Replace("--where2", "and")
                SQL = SQL.Replace("@HOST", cboHOS.SelectedValue)
            End If
            Dim dt As New DataTable
            dt = Utilities.CONNECTDATABASE(SQL)
            For i = 0 To dt.Rows.Count - 1
                dt.Rows(i)("NO") = i + 1
            Next
            gv1.DataSource = dt
            gv1.DataBind()
        End If
    End Sub

    Private Sub LOAD_DOC_NO()
        cboDOC.Items.Clear()
        If cboCREATE.SelectedIndex = 0 Or cboHOS.SelectedIndex = 0 Then Exit Sub
        Dim dt As New DataTable

        Dim HID As String = ""
        Dim DID As String = ""
        Dim SQL1 As String = "SELECT ID FROM tb_user WHERE FULL_NAME = '" & cboCREATE.SelectedValue & "' AND INACTIVE = 0"
        dt = Utilities.CONNECTDATABASE(SQL1)
        If dt.Rows.Count > 0 Then
            DID = dt.Rows(0)("ID") & ""
        End If
        SQL1 = "SELECT ID FROM tb_hospital WHERE hospital_name = '" & cboHOS.SelectedValue & "' AND INACTIVE = 0"
        dt = Utilities.CONNECTDATABASE(SQL1)
        If dt.Rows.Count > 0 Then
            HID = dt.Rows(0)("ID") & ""
        End If


        Dim PATH As String = Server.MapPath(".") & "\SQL_DOC_NO.txt"
        Dim SQL As String = Utilities.READFILE(PATH)
        SQL = SQL.Replace("@HOSID", HID)
        SQL = SQL.Replace("@DRVID", DID)
        dt = Utilities.CONNECTDATABASE(SQL)
        cboDOC.Items.Clear()
        cboDOC.Items.Add("")
        cboDOC.Items.Add("ยกเลิก")
        For i = 0 To dt.Rows.Count - 1
            Dim TN_ID As String = dt.Rows(i)("TN_ID") & ""
            cboDOC.Items.Add(TN_ID)
        Next
    End Sub

    Private Sub LOAD_SELECT()
        Dim PATH As String = Server.MapPath(".") & "\SQL.txt"
        Dim SQL As String = Utilities.READFILE(PATH)
        Dim SQL_HOS As String = "SELECT DISTINCT a.group_name as HOS_NAME FROM (" & SQL & ") a"
        Dim SQL_CREATE_NAME As String = "SELECT DISTINCT a.created_name as CREA_NAME FROM (" & SQL & ") a"
        Dim dt As New DataTable

        SQL_HOS = SQL_HOS.Replace("order", "--order")
        dt = Utilities.CONNECTDATABASE(SQL_HOS)
        cboHOS.Items.Clear()
        cboHOS.Items.Add("")
        For i = 0 To dt.Rows.Count - 1
            cboHOS.Items.Add(dt.Rows(i)("HOS_NAME") & "")
        Next

        SQL_CREATE_NAME = SQL_CREATE_NAME.Replace("order", "--order")
        dt = Utilities.CONNECTDATABASE(SQL_CREATE_NAME)
        cboCREATE.Items.Clear()
        cboCREATE.Items.Add("")
        For i = 0 To dt.Rows.Count - 1
            cboCREATE.Items.Add(dt.Rows(i)("CREA_NAME") & "")
        Next
    End Sub


    Protected Sub cboCREATE_SelectedIndexChanged(sender As Object, e As EventArgs) Handles cboCREATE.SelectedIndexChanged, cboHOS.SelectedIndexChanged
        LOAD_DATA()
        If cboCREATE.SelectedIndex = 0 Then
            cboHOS.Visible = False
            pnDOC.Visible = False
            cboDOC.SelectedIndex = 0
            cboHOS.SelectedIndex = 0
        Else
            cboHOS.Visible = True
            If cboDOC.Items.Count > 0 Then cboDOC.SelectedIndex = 0
            If cboHOS.SelectedIndex = 0 Then
                pnDOC.Visible = False
            Else
                pnDOC.Visible = True
                LOAD_DOC_NO()
            End If
        End If
    End Sub

    Protected Sub cboDOC_SelectedIndexChanged(sender As Object, e As EventArgs) Handles cboDOC.SelectedIndexChanged

        If cboDOC.SelectedIndex = 0 Then
            pnSAVE.Visible = False
            For i = 0 To gv1.Rows.Count - 1
                Dim chk As CheckBox = gv1.Rows(i).FindControl("chk")
                chk.Checked = True
                chk.Enabled = False
            Next
        Else
            pnSAVE.Visible = True
            For i = 0 To gv1.Rows.Count - 1
                Dim chk As CheckBox = gv1.Rows(i).FindControl("chk")
                If cboDOC.SelectedValue = "ยกเลิก" Then
                    chk.Checked = False
                    chk.Enabled = False
                Else
                    chk.Checked = True
                    chk.Enabled = True
                End If
            Next
        End If
    End Sub

    Protected Sub lnkSAVE_Click(sender As Object, e As EventArgs) Handles lnkSAVE.Click
        Dim CONN As System.Data.SqlClient.SqlConnection = Utilities.CONN
        CONN.Open()
        Dim cm As New System.Data.SqlClient.SqlCommand
        Dim tn As System.Data.SqlClient.SqlTransaction
        tn = CONN.BeginTransaction(IsolationLevel.ReadCommitted)

        cm.Connection = CONN
        cm.Transaction = tn

        Dim strMSG As String = ""
        Dim PATH As String = Server.MapPath(".") & "\SQL_INSERT.txt"
        Dim SQL_INS As String = Utilities.READFILE(PATH)
        PATH = Server.MapPath(".") & "\SQL_INSERT_TANK_SCAN_HOS.txt"
        Dim SQL_INS_TANK_SCAN_HOS As String = Utilities.READFILE(PATH)
        PATH = Server.MapPath(".") & "\SQL_INSERT_TANK_SCAN_CAR.txt"
        Dim SQL_INS_TANK_SCAN_CAR As String = Utilities.READFILE(PATH)
        Dim ROWID As String = ""

        Dim SEQ As Integer = 0
        Dim TN_ID As String = cboDOC.SelectedValue


        Dim dt As New DataTable
        Dim WASTE_TYPE_ID As String = ""
        Dim CAR_ID As String = ""
        Dim HOS_ID As String = ""
        Dim DT_GROUP As String = ""

        If TN_ID <> "ยกเลิก" Then
            Dim SQL1 As String = "select car_id,waste_type_id,hospital_id from tb_transection where inactive = 0 and id = " & TN_ID
            dt = Utilities.CONNECTDATABASE(SQL1)
            WASTE_TYPE_ID = dt.Rows(0)("waste_type_id") & ""
            CAR_ID = dt.Rows(0)("car_id") & ""
            HOS_ID = dt.Rows(0)("hospital_id") & ""
            DT_GROUP = CAR_ID
        End If

        Dim SUCC As Boolean = False
        Dim SQL As String = ""
        Try
            For i = 0 To gv1.Rows.Count - 1
                Dim MNID As String = gv1.Rows(i).Cells(0).Text
                Dim chk As CheckBox = gv1.Rows(i).FindControl("chk")


                If chk.Checked And TN_ID <> "ยกเลิก" Then
                    Dim QR_ID As String = gv1.Rows(i).Cells(5).Text
                    Dim QRCODE As String = gv1.Rows(i).Cells(8).Text
                    Dim TANK_WEIGHT As String = gv1.Rows(i).Cells(9).Text
                    Dim WASTE_WEIGHT As String = gv1.Rows(i).Cells(10).Text
                    Dim TANK_WASTE_WEIGHT As String = gv1.Rows(i).Cells(11).Text


                    SEQ += 1
                    SQL = SQL_INS

                    SQL = SQL.Replace("--@tb_tank_no_scan_to_car", SQL_INS_TANK_SCAN_CAR)
                    SQL = SQL.Replace("--@tb_tank_no_scan_to_hos", SQL_TANK_SCAN_HOS(SQL_INS_TANK_SCAN_HOS, QRCODE))

                    SQL = SQL.Replace("@transection_id", TN_ID)
                    SQL = SQL.Replace("@seq", SEQ)
                    SQL = SQL.Replace("@waste_type_id", WASTE_TYPE_ID)
                    SQL = SQL.Replace("@qr_id", QR_ID)
                    SQL = SQL.Replace("@tank_weight", TANK_WEIGHT)
                    SQL = SQL.Replace("@waste_weight", WASTE_WEIGHT)
                    SQL = SQL.Replace("@tank_waste_weight", TANK_WASTE_WEIGHT)
                    SQL = SQL.Replace("@qrcode", QRCODE)
                    SQL = SQL.Replace("@is_scan", "N")
                    SQL = SQL.Replace("@update_by", 0)

                    SQL = SQL.Replace("@hos_dt_group", "hos")
                    SQL = SQL.Replace("@hos_group_id", HOS_ID)

                    SQL = SQL.Replace("@MNID", MNID)
                    SQL = SQL.Replace("@dt_group", "car")
                    SQL = SQL.Replace("@group_id", CAR_ID)


                    cm.CommandText = SQL
                    cm.ExecuteNonQuery()
                Else
                    SQL = "update tb_transection_manual set inactive = 1 where id = " & MNID
                    cm.CommandText = SQL
                    cm.ExecuteNonQuery()
                End If
            Next
            tn.Commit()
            strMSG = "บันทึกข้อมูลเรียบร้อยแล้ว"
            SUCC = True
        Catch ex As Exception
            tn.Rollback()
            strMSG = "ผิดพลาด!!! " & ex.Message
            SUCC = False
        End Try

        tn.Dispose()
        cm.Dispose()
        CONN.Dispose()
        CONN.Close()

        If SUCC Then
            cboHOS.Visible = False
            pnDOC.Visible = False
            pnSAVE.Visible = False
            cboHOS.Items.Add("")
            cboDOC.Items.Add("")
            LOAD_SELECT()
            LOAD_DOC_NO()
            LOAD_DATA()
        End If
        Utilities.JSscript(Page, "fn_save_alert", "alert('" & strMSG & "');")
    End Sub

    Private Function SQL_TANK_SCAN_HOS(SQL_INS_TANK_SCAN_HOS As String, QRCODE As String) As String
        Dim SQL As String = ""
        If QRCODE <> "01-0000000" Then
            SQL = SQL_INS_TANK_SCAN_HOS
        End If
        Return SQL
    End Function

End Class
