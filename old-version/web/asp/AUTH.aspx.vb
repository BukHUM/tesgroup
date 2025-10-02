
Partial Class AUTH
    Inherits System.Web.UI.Page

    Protected Sub Page_Load(sender As Object, e As EventArgs) Handles Me.Load

        'http://localhost:54244/AUTH.aspx?a=chanon

        If Not IsPostBack Then
            Dim AUTH As String = Request.QueryString("a") & ""
            Dim SQL As String = "SELECT ID FROM TB_USER WHERE INACTIVE = 0 AND UNAME = '" & AUTH & "' "
            Dim dt As System.Data.DataTable = Utilities.CONNECTDATABASE(SQL)
            Session("AUTH") = ""
            If dt.Rows.Count > 0 Then
                Session("AUTH") = dt.Rows(0)("ID") & ""
            End If
            Response.Redirect(".")
        Else
            Response.Redirect("https://www.google.com")
        End If
    End Sub
End Class
