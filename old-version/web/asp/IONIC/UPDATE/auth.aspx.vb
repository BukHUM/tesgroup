
Partial Class IONIC_UPDATE_auth
    Inherits System.Web.UI.Page

    Protected Sub Page_Load(sender As Object, e As EventArgs) Handles Me.Load
        '  http://localhost:62272/IONIC/UPDATE/auth.aspx?auth=user@tes.user
        Dim auth As String = Request.QueryString("auth") & ""
        If auth = "user@tes.user" Then
            Session("auth_uodate") = "AUTH_OK"
            Response.Redirect(".")
        Else
            Response.Redirect("https://google.com")
        End If
    End Sub
End Class
