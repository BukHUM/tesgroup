
Partial Class REPORTS_TANK_POS_PICK_TO_CAR_Default
    Inherits System.Web.UI.Page

    Protected Sub Page_Load(sender As Object, e As EventArgs) Handles Me.Load
        If Not IsPostBack Then
            Session("no") = Request.QueryString("no") & ""
            Session("doc") = Request.QueryString("doc") & ""
            Session("fd") = Request.QueryString("fd") & ""
            Session("td") = Request.QueryString("td") & ""
            Session("hs") = Request.QueryString("hs") & ""
            Session("fc") = Request.QueryString("fc") & ""
            Session("dv") = Request.QueryString("dv") & ""
            Session("wk") = Request.QueryString("wk") & ""
            Session("zn") = Request.QueryString("zn") & ""
            Session("cr") = Request.QueryString("cr") & ""
            Response.Redirect("PICK.aspx")
        End If
    End Sub

End Class
