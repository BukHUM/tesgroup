Imports System.Data

Partial Class PDF_SMLL_listqrcode
    Inherits System.Web.UI.Page

    Protected Sub Page_Load(sender As Object, e As EventArgs) Handles Me.Load
        If Not IsPostBack Then
            If Session("listqrcode") <> "all" Then
                Session.Clear()
                Response.Redirect("https://google.com")
            Else
                cboSIZE.SelectedIndex = 1
                subSET_cboQR_PRE_FIX()
                LOAD_DATA()
            End If
        End If
    End Sub

    Private Sub LOAD_DATA()
        Dim PRE_FIX_ID As String = cboQR_PRE_FIX.SelectedValue
        Dim dtPRE_FIX As DataTable = Session("dtPRE_FIX")
        Dim SQL As String = ""
        For i = 0 To dtPRE_FIX.Rows.Count - 1
            If PRE_FIX_ID = dtPRE_FIX.Rows(i)("qrcode_pre_fix_id") & "" Then
                SQL = "select qrcode from " & dtPRE_FIX.Rows(i)("use_table") & " where inactive = 0 and qrcode like '" & PRE_FIX_ID & "-%'"
                Exit For
            End If
        Next

        If SQL <> "" Then
            Try
                Dim dt As DataTable = Utilities.CONNECTDATABASE(SQL)
                dt = Utilities.ADD_COLUMN_NO(dt)
                Session("dtSEL") = dt
                gv1.DataSource = dt
                gv1.DataBind()
            Catch ex As Exception
                gv1.DataSource = Nothing
                gv1.DataBind()
            End Try
        End If
    End Sub
    Private Sub subSET_cboQR_PRE_FIX()
        Dim SQL As String = "select * from tb_qrcode_pre_fix where inactive = 0"
        Dim dt As DataTable = Utilities.CONNECTDATABASE(SQL)
        Session("dtPRE_FIX") = dt
        cboQR_PRE_FIX.DataSource = dt
        cboQR_PRE_FIX.DataBind()
    End Sub

    Protected Sub lnkPRINT_Click(sender As Object, e As EventArgs) Handles lnkPRINT.Click
        Dim dt As DataTable = Session("dtSEL")
        dt.Columns.Add("SEL")
        For i = 0 To gv1.Rows.Count - 1
            Dim chk As CheckBox = gv1.Rows(i).FindControl("chk1")
            dt.Rows(i)("SEL") = "0"
            If chk.Checked Then
                dt.Rows(i)("SEL") = "1"
            End If
        Next
        Try
            dt = dt.Select("SEL = '1'").CopyToDataTable
            Session.Clear()
            Session("dtSEL") = dt
            Session("size") = cboSIZE.SelectedValue
            Response.Redirect("qrcode.aspx")
        Catch ex As Exception
            dt = Nothing
        End Try
    End Sub

    Protected Sub cboQR_PRE_FIX_SelectedIndexChanged(sender As Object, e As EventArgs) Handles cboQR_PRE_FIX.SelectedIndexChanged
        LOAD_DATA()
    End Sub
End Class
