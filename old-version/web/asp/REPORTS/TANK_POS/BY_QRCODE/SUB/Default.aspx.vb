Imports System.Data

Partial Class REPORTS_TANK_POS_BY_QRCODE_SUB_Default
    Inherits System.Web.UI.Page

    Protected Sub Page_Load(sender As Object, e As EventArgs) Handles Me.Load
        If Not IsPostBack Then
            LOAD_DATA()
        End If
    End Sub

    Private Sub LOAD_DATA()


        Dim PATH As String = Server.MapPath(".") & "\SQL.txt"
        Dim SQL As String = Utilities.READFILE(PATH)
        SQL = REPL_PARAMS(SQL)
        Dim dt As DataTable = Utilities.CONNECTDATABASE(SQL)
        dt = Utilities.ADD_COLUMN_NO(dt)
        gv1.DataSource = dt
        gv1.DataBind()
    End Sub


    Private Function REPL_PARAMS(SQL As String) As String
        Dim QR_ID As String = Request.QueryString("cd") & ""
        Dim QRCODE As String = Request.QueryString("qr") & ""

        lblWHERE.Text = "แสดงรายการตามเลขคิวอาร์โค้ด #" & QRCODE
        pnTxtWhere.Visible = True
        SQL = SQL.Replace("@QR_ID", QR_ID)

        Return SQL
    End Function


    'Protected Sub gv1_RowDataBound(sender As Object, e As GridViewRowEventArgs) Handles gv1.RowDataBound
    '    e.Row.Attributes.Add("onclick", "openSubReport('?cd=" & e.Row.Cells(2).Text & "');")
    'End Sub
End Class

