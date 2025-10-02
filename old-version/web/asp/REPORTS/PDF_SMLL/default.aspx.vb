Public Class PDF_SMLL_Default
    Inherits System.Web.UI.Page

    Protected Sub Page_Load(ByVal sender As Object, ByVal e As System.EventArgs) Handles Me.Load
        'MsgBox("123")
        Dim buy As String = Request.QueryString("buy") & ""
        Dim qr As String = Request.QueryString("qr") & ""
        Dim fx As String = Request.QueryString("fx") & ""
        Dim pf As String = Request.QueryString("pf") & "" 'pre fix
        Dim size As String = Request.QueryString("sz") & ""

        Session("buy_id") = buy
        Session("qr") = qr
        Session("pf") = pf
        Session("fx") = fx
        Session("size") = size
        Session("listqrcode") = ""

        'MsgBox(Request.Url.Authority)

        If buy & qr & pf & fx = "" Then Exit Sub
        If qr = "a" Then
            Session("listqrcode") = "all"
            Response.Redirect("listqrcode.aspx")
        Else
            Response.Redirect("qrcode.aspx")
        End If
    End Sub

End Class