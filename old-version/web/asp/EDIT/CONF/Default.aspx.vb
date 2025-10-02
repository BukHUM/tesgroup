Imports System.Data

Partial Class EDIT_CONF_Default
    Inherits System.Web.UI.Page

    Protected Sub Page_Load(sender As Object, e As EventArgs) Handles Me.Load
        If Not IsPostBack Then
            If Session("PAGE_CONF") <> "CONF" Then
                'Response.Redirect("https://www.google.com")
                Response.Redirect("http://tesgroup.dyndns-ip.com:8011/")
                Exit Sub
            End If
            Session.Remove("PAGE_CONF")
            LOAD_USER_REQUEST()
        End If
    End Sub

    Private Sub LOAD_USER_REQUEST()
        Dim PATH As String = Server.MapPath(".") & "\SQL_USER_REQUEST.txt"
        Dim SQL As String = Utilities.READFILE(PATH)
        Dim dt As DataTable = Utilities.CONNECTDATABASE(SQL)
        cboSEL.Items.Clear()
        cboSEL.Items.Add(New ListItem("", ""))
        For i = 0 To dt.Rows.Count - 1
            Dim ID As String = dt.Rows(i)("ID") & ""
            Dim NAME As String = dt.Rows(i)("NAME") & ""
            cboSEL.Items.Add(New ListItem(NAME, ID))
        Next
    End Sub
    Private Sub LOAD_TANK_REQUEST_CHANGE()
        Dim PATH As String = Server.MapPath(".") & "\SQL_TANK_REQUEST_CHANGE.txt"
        Dim SQL As String = Utilities.READFILE(PATH)
        SQL = SQL.Replace("@UID", cboSEL.SelectedValue)
        Dim dt As DataTable = Utilities.CONNECTDATABASE(SQL)
        dt = Utilities.ADD_COLUMN_NO(dt)
        gv1.DataSource = dt
        gv1.DataBind()
    End Sub

    Protected Sub lnkUPDATE_Click(sender As Object, e As EventArgs) Handles lnkUPDATE.Click
        pn1.Visible = False
        lnkSAVE.Visible = True
        lblAlert.Text = ""
        gv1.DataSource = Nothing
        gv1.DataBind()

        If cboSEL.SelectedIndex = 0 Then Exit Sub
        pn1.Visible = True
        LOAD_TANK_REQUEST_CHANGE()
    End Sub

    Protected Sub lnkSAVE_Click(sender As Object, e As EventArgs) Handles lnkSAVE.Click
        Dim CONN As System.Data.SqlClient.SqlConnection = Utilities.CONN
        CONN.Open()
        Dim cm As New System.Data.SqlClient.SqlCommand
        Dim tn As System.Data.SqlClient.SqlTransaction
        tn = CONN.BeginTransaction(IsolationLevel.ReadCommitted)

        cm.Connection = CONN
        cm.Transaction = tn

        Dim PATH As String = Server.MapPath(".") & "\SQL_INSERT.txt"
        Dim SQL_INS As String = Utilities.READFILE(PATH)
        Dim ROWID As String = ""
        Try
            For i = 0 To gv1.Rows.Count - 1
                Dim ID As String = gv1.Rows(i).Cells(0).Text
                Dim QR_ID As String = gv1.Rows(i).Cells(4).Text
                Dim QRCODE As String = gv1.Rows(i).Cells(5).Text
                Dim DT_GROUP As String = gv1.Rows(i).Cells(1).Text
                Dim GROUP_ID As String = gv1.Rows(i).Cells(2).Text
                If ROWID = "" Then ROWID = ID

                Dim SQL As String = SQL_INS
                Dim TN_ID As String = "-5"
                If txtTN_ID.Text.Trim <> "" Then TN_ID = txtTN_ID.Text

                If DT_GROUP = "zon" Then
                    SQL = "update tb_tank_qrcde set onsite = '" & GROUP_ID & "' where inactive = 0 and id = " & QR_ID & "; "
                    SQL &= "update tb_tank_request_change set [status] = @status where id = @id; "
                Else
                    SQL = SQL.Replace("@tn_id", TN_ID)
                    SQL = SQL.Replace("@qr_id", QR_ID)
                    SQL = SQL.Replace("@qrcode", QRCODE)
                    SQL = SQL.Replace("@dt_group", DT_GROUP)
                    SQL = SQL.Replace("@group_id", GROUP_ID)

                End If

                SQL = SQL.Replace("@status", ROWID)
                SQL = SQL.Replace("@id", ID)

                cm.CommandText = SQL
                cm.ExecuteNonQuery()
            Next
            tn.Commit()
            lblAlert.Text = "บันทึกข้อมูลเรียบร้อยแล้ว"
            lnkSAVE.Visible = False
        Catch ex As Exception
            tn.Rollback()
            lblAlert.Text = "ผิดพลาด!!! " & ex.Message
        End Try

        tn.Dispose()
        cm.Dispose()
        CONN.Dispose()
        CONN.Close()

        'LOAD_USER_REQUEST()
        LOAD_TANK_REQUEST_CHANGE()
    End Sub

    Protected Sub cboSEL_SelectedIndexChanged(sender As Object, e As EventArgs) Handles cboSEL.SelectedIndexChanged
        pn1.Visible = False
    End Sub
End Class
