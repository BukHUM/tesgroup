
Partial Class EDIT_EXT_Default
    Inherits System.Web.UI.Page

    Protected Sub Page_Load(sender As Object, e As EventArgs) Handles Me.Load
        If Request.QueryString("p") = "ZONE" Then
            Session("PAGE") = "ZONE"
            Response.Redirect("../ZONE")
            Exit Sub
        End If

        Response.Redirect("https://google.com")
    End Sub
End Class
