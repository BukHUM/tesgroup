
Imports System.Data

Partial Class EDIT_ZONE_CONF_Default
    Inherits System.Web.UI.Page

    Protected Sub Page_Load(sender As Object, e As EventArgs) Handles Me.Load
        If Not IsPostBack Then

        End If
    End Sub

    Protected Sub lnkUPDATE_Click(sender As Object, e As EventArgs) Handles lnkUPDATE.Click
        pn1.Visible = False
        lnkSAVE.Visible = True
        lblAlert.Text = ""
        If cboSEL.SelectedIndex <> 0 Then pn1.Visible = True
    End Sub

    Protected Sub lnkSAVE_Click(sender As Object, e As EventArgs) Handles lnkSAVE.Click
        SAVE_DATA()
    End Sub

    Private Sub SAVE_DATA()
        lnkSAVE.Visible = True
        Dim inactive As String = 0
        If cboSEL.SelectedIndex = 1 Then inactive = 1

        Dim SQL As String = ""
        Dim dt As New DataTable
        Dim txtAlert As String = ""
        Try
            SQL = "update tb_tank_qrcde set inactive = 0 where inactive = 9; select 1 as updated;"
            dt = Utilities.CONNECTDATABASE(SQL)
            SQL = "update tb_tank_no_scan set inactive = " & inactive & " where inactive = 9; select 2 as updated;"
            dt = Utilities.CONNECTDATABASE(SQL)
            txtAlert = "อัพเดทข้อมูลเรียบร้อยแล้ว"
            lnkSAVE.Visible = False
        Catch ex As Exception
            txtAlert = "Error!!! " & ex.Message
        End Try
        lblAlert.Text = txtAlert
    End Sub


End Class
