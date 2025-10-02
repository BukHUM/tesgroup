Public Class _default
    Inherits System.Web.UI.Page

    Protected Sub Page_Load(ByVal sender As Object, ByVal e As System.EventArgs) Handles Me.Load
        Dim buy As String = Request.QueryString("buy") & ""
        Dim qr As String = Request.QueryString("qr") & ""
        Dim pf As String = Request.QueryString("pf") & "" 'pre fix



        Session("buy_id") = buy
        Session("qr") = qr
        Session("pf") = pf
        Response.Redirect("qrcode.aspx")
    End Sub

End Class
