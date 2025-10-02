Public Class WebForm5
    Inherits System.Web.UI.Page

    Protected Sub Page_Load(ByVal sender As Object, ByVal e As System.EventArgs) Handles Me.Load
        Dim no As String = Request.QueryString("no") & ""
        Dim qr As String = Request.QueryString("qr") & ""
        Dim lot As String = Request.QueryString("buy") & ""
        Session("car_no") = no
        Session("qr") = qr
        Session("buy_id") = lot

        Response.Redirect("qrcode_car.aspx")
    End Sub

End Class
