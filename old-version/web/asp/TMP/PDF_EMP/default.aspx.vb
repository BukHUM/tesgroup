Public Class _default1
    Inherits System.Web.UI.Page

    Protected Sub Page_Load(ByVal sender As Object, ByVal e As System.EventArgs) Handles Me.Load
        Dim user_code As String = Request.QueryString("code") & ""
        Dim qr As String = Request.QueryString("qr") & ""
        Dim buy_id As String = Request.QueryString("buy") & ""
        Session("user_code") = user_code
        Session("qr") = qr
        Session("buy_id") = buy_id
        Response.Redirect("qrcode_emp.aspx")
    End Sub

End Class
